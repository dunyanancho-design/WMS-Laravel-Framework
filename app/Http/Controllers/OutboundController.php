<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OutboundController extends Controller
{
    public function create(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $products   = Product::where('is_active', true)->orderBy('name')->get();

        $selectedWarehouseId = $request->input('warehouse_id');
        $selectedProductId   = $request->input('product_id');

        $availableStocks = WarehouseStock::query()
            ->with(['warehouse', 'location', 'product', 'lot'])
            ->leftJoin('product_lots', 'warehouse_stocks.product_lot_id', '=', 'product_lots.id')
            ->where('warehouse_stocks.quantity', '>', 0)
            ->when($selectedWarehouseId, fn ($q) => $q->where('warehouse_stocks.warehouse_id', $selectedWarehouseId))
            ->when($selectedProductId, fn ($q) => $q->where('warehouse_stocks.product_id', $selectedProductId))
            ->orderByRaw('CASE WHEN product_lots.expired_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('product_lots.expired_at', 'asc')
            ->orderBy('product_lots.received_at', 'asc')
            ->orderBy('warehouse_stocks.id', 'asc')
            ->select('warehouse_stocks.*')
            ->get();

        $suggestedDocNo = 'GI-' . now()->format('Ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        return view('outbound.create', compact(
            'warehouses',
            'products',
            'selectedWarehouseId',
            'selectedProductId',
            'availableStocks',
            'suggestedDocNo'
        ));
    }

    public function store(Request $request, StockService $stockService)
    {
        $validated = $request->validate([
            'idempotency_key'      => ['nullable', 'string', 'max:100'],
            'document_no'        => ['required', 'string', 'max:50'],
            'reference'          => ['nullable', 'string', 'max:100'],
            'note'               => ['nullable', 'string', 'max:500'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.stock_id'   => ['required', 'exists:warehouse_stocks,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ]);

        // รวมยอดตาม stock_id เผื่อผู้ใช้เลือกซ้ำ 2 แถวในบิลเดียว และเรียง id เพื่อลดโอกาส deadlock[cite: 16]
        $mergedQuantities = [];
        foreach ($validated['items'] as $item) {
            $stockId = (int) $item['stock_id'];
            $mergedQuantities[$stockId] = ($mergedQuantities[$stockId] ?? 0) + (int) $item['quantity'];
        }
        ksort($mergedQuantities);

        $userId  = (int) $request->user()->id;
        $baseKey = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($baseKey === '') {
            $baseKey = 'outbound:' . $userId . ':' . hash('sha256', json_encode([
                'document_no' => $validated['document_no'],
                'reference'   => $validated['reference'] ?? null,
                'items'       => $mergedQuantities,
            ]));
        }

        try {
            DB::transaction(function () use ($validated, $mergedQuantities, $userId, $baseKey, $stockService) {
                foreach ($mergedQuantities as $stockId => $qtyOut) {
                    $stock = WarehouseStock::with(['product', 'lot'])
                        ->whereKey($stockId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $unitCost = $stock->lot?->unit_cost ?? $stock->product?->unit_cost ?? 0;
                    $lineKey  = substr(hash('sha256', $baseKey . ':stock:' . $stockId), 0, 120);

                    $stockService->adjust([
                        'document_no'     => $validated['document_no'],
                        'type'            => 'out',
                        'warehouse_id'    => $stock->warehouse_id,
                        'location_id'     => $stock->location_id,
                        'product_id'      => $stock->product_id,
                        'product_lot_id'  => $stock->product_lot_id,
                        'user_id'         => $userId,
                        'idempotency_key' => $lineKey,
                        'quantity_delta'  => -$qtyOut,
                        'unit_cost'       => $unitCost,
                        'reference'       => $validated['reference'] ?? null,
                        'note'            => $validated['note'] ?? null,
                    ]);
                }
            });
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors(['items' => $e->getMessage()]);
        }

        $lineCount = count($mergedQuantities);

        return redirect()
            ->route('dashboard')
            ->with('status', "บันทึกเบิกสินค้าเอกสาร {$validated['document_no']} จำนวน {$lineCount} รายการเรียบร้อยแล้ว");
    }
}