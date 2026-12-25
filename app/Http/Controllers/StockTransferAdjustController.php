<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockTransferAdjustController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $locations  = Location::where('is_active', true)->with('warehouse')->orderBy('code')->get();

        $selectedWarehouseId = $request->input('warehouse_id');

        $stocks = WarehouseStock::query()
            ->with(['warehouse', 'location', 'product', 'lot'])
            ->when($selectedWarehouseId, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
            ->orderBy('product_id')
            ->orderBy('warehouse_id')
            ->orderBy('location_id')
            ->get();

        $suggestedTransferDoc = 'TR-' . now()->format('Ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $suggestedAdjustDoc   = 'AJ-' . now()->format('Ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        return view('stock.transfer-adjust', compact(
            'warehouses',
            'locations',
            'selectedWarehouseId',
            'stocks',
            'suggestedTransferDoc',
            'suggestedAdjustDoc'
        ));
    }

    public function transfer(Request $request, StockService $stockService)
    {
        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'document_no'     => ['required', 'string', 'max:50'],
            'source_stock_id' => ['required', 'exists:warehouse_stocks,id'],
            'to_location_id'  => ['nullable', 'exists:locations,id'],
            'quantity'        => ['required', 'integer', 'min:1'],
            'reference'       => ['nullable', 'string', 'max:100'],
            'note'            => ['nullable', 'string', 'max:500'],
        ]);

        $userId  = (int) $request->user()->id;
        $baseKey = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($baseKey === '') {
            $baseKey = 'transfer:' . $userId . ':' . hash('sha256', json_encode([
                'document_no'     => $validated['document_no'],
                'source_stock_id' => (int) $validated['source_stock_id'],
                'to_location_id'  => $validated['to_location_id'] ?? null,
                'quantity'        => (int) $validated['quantity'],
                'reference'       => $validated['reference'] ?? null,
            ]));
        }

        try {
            DB::transaction(function () use ($validated, $userId, $baseKey, $stockService) {
                $source = WarehouseStock::with(['product', 'lot', 'location'])
                    ->whereKey($validated['source_stock_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $toLocationId = isset($validated['to_location_id']) && $validated['to_location_id'] !== ''
                    ? (int) $validated['to_location_id']
                    : null;

                if ((int) $source->location_id === (int) $toLocationId) {
                    throw new RuntimeException('พิกัดปลายทางต้องแตกต่างจากพิกัดต้นทางครับ');
                }

                if ($toLocationId) {
                    $toLocation = Location::findOrFail($toLocationId);
                    if ((int) $toLocation->warehouse_id !== (int) $source->warehouse_id) {
                        throw new RuntimeException('การย้ายพิกัดต้องอยู่ในคลังสินค้าเดียวกันครับ');
                    }
                }

                $qty      = (int) $validated['quantity'];
                $unitCost = $source->lot?->unit_cost ?? $source->product?->unit_cost ?? 0;

                $outKey = substr(hash('sha256', $baseKey . ':out'), 0, 120);
                $inKey  = substr(hash('sha256', $baseKey . ':in'), 0, 120);

                // 1. ตัดออกจากพิกัดเดิม
                $stockService->adjust([
                    'document_no'     => $validated['document_no'],
                    'type'            => 'transfer_out',
                    'warehouse_id'    => $source->warehouse_id,
                    'location_id'     => $source->location_id,
                    'product_id'      => $source->product_id,
                    'product_lot_id'  => $source->product_lot_id,
                    'user_id'         => $userId,
                    'idempotency_key' => $outKey,
                    'quantity_delta'  => -$qty,
                    'unit_cost'       => $unitCost,
                    'reference'       => $validated['reference'] ?? null,
                    'note'            => $validated['note'] ?? 'ย้ายออกไปยังพิกัด #' . ($toLocationId ?? 'ไม่ระบุ'),
                ]);

                // 2. เพิ่มเข้าพิกัดใหม่
                $stockService->adjust([
                    'document_no'     => $validated['document_no'],
                    'type'            => 'transfer_in',
                    'warehouse_id'    => $source->warehouse_id,
                    'location_id'     => $toLocationId,
                    'product_id'      => $source->product_id,
                    'product_lot_id'  => $source->product_lot_id,
                    'user_id'         => $userId,
                    'idempotency_key' => $inKey,
                    'quantity_delta'  => $qty,
                    'unit_cost'       => $unitCost,
                    'reference'       => $validated['reference'] ?? null,
                    'note'            => $validated['note'] ?? 'ย้ายมาจากพิกัด #' . ($source->location_id ?? 'ไม่ระบุ'),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors(['transfer' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock.transfer-adjust')
            ->with('status', "ย้ายพิกัดเอกสาร {$validated['document_no']} เรียบร้อยแล้ว");
    }

    public function adjust(Request $request, StockService $stockService)
    {
        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'document_no'     => ['required', 'string', 'max:50'],
            'stock_id'        => ['required', 'exists:warehouse_stocks,id'],
            'mode'            => ['required', 'in:set,delta'],
            'quantity'        => ['required', 'integer'],
            'reference'       => ['nullable', 'string', 'max:100'],
            'note'            => ['nullable', 'string', 'max:500'],
        ]);

        $userId  = (int) $request->user()->id;
        $baseKey = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($baseKey === '') {
            $baseKey = 'adjust:' . $userId . ':' . hash('sha256', json_encode([
                'document_no' => $validated['document_no'],
                'stock_id'    => (int) $validated['stock_id'],
                'mode'        => $validated['mode'],
                'quantity'    => (int) $validated['quantity'],
                'reference'   => $validated['reference'] ?? null,
            ]));
        }

        try {
            DB::transaction(function () use ($validated, $userId, $baseKey, $stockService) {
                $stock = WarehouseStock::with(['product', 'lot'])
                    ->whereKey($validated['stock_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $inputQty = (int) $validated['quantity'];

                if ($validated['mode'] === 'set') {
                    if ($inputQty < 0) {
                        throw new RuntimeException('ยอดตรวจนับจริงต้องไม่น้อยกว่า 0 ครับ');
                    }
                    $delta = $inputQty - (int) $stock->quantity;
                } else {
                    $delta = $inputQty;
                }

                if ($delta === 0) {
                    throw new RuntimeException('ยอดคงเหลือไม่เปลี่ยนแปลง จึงไม่ได้สร้างรายการปรับยอดครับ');
                }

                $unitCost = $stock->lot?->unit_cost ?? $stock->product?->unit_cost ?? 0;
                $adjKey   = substr(hash('sha256', $baseKey . ':adjust'), 0, 120);

                $stockService->adjust([
                    'document_no'     => $validated['document_no'],
                    'type'            => 'adjust',
                    'warehouse_id'    => $stock->warehouse_id,
                    'location_id'     => $stock->location_id,
                    'product_id'      => $stock->product_id,
                    'product_lot_id'  => $stock->product_lot_id,
                    'user_id'         => $userId,
                    'idempotency_key' => $adjKey,
                    'quantity_delta'  => $delta,
                    'unit_cost'       => $unitCost,
                    'reference'       => $validated['reference'] ?? null,
                    'note'            => $validated['note'] ?? 'ปรับยอดตรวจนับสต็อก',
                ]);
            });
        } catch (RuntimeException $e) {
            return back()
                ->withInput()
                ->withErrors(['adjust' => $e->getMessage()]);
        }

        return redirect()
            ->route('stock.transfer-adjust')
            ->with('status', "ปรับยอดสต็อกเอกสาร {$validated['document_no']} เรียบร้อยแล้ว");
    }
}