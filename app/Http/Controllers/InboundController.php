<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InboundController extends Controller
{
    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $locations  = Location::where('is_active', true)->with('warehouse')->orderBy('code')->get();
        $products   = Product::where('is_active', true)->orderBy('name')->get();
        $lots       = ProductLot::with('product')->orderByDesc('id')->get();

        $suggestedDocNo = 'GR-' . now()->format('Ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);

        return view('inbound.create', compact(
            'warehouses',
            'locations',
            'products',
            'lots',
            'suggestedDocNo'
        ));
    }

    public function store(Request $request, StockService $stockService)
    {
        $validated = $request->validate([
            'idempotency_key'         => ['nullable', 'string', 'max:100'],
            'document_no'             => ['required', 'string', 'max:50'],
            'warehouse_id'            => ['required', 'exists:warehouses,id'],
            'received_at'             => ['nullable', 'date'],
            'reference'               => ['nullable', 'string', 'max:100'],
            'note'                    => ['nullable', 'string', 'max:500'],
            'items'                   => ['required', 'array', 'min:1'],
            'items.*.product_id'      => ['required', 'exists:products,id'],
            'items.*.location_id'     => ['nullable', 'exists:locations,id'],
            'items.*.quantity'        => ['required', 'integer', 'min:1'],
            'items.*.unit_cost'       => ['nullable', 'numeric', 'min:0'],
            'items.*.lot_number'      => ['nullable', 'string', 'max:60'],
            'items.*.manufactured_at' => ['nullable', 'date'],
            'items.*.expired_at'      => ['nullable', 'date'],
        ]);

        $receivedAt = $validated['received_at'] ?? Carbon::today()->toDateString();
        $userId     = (int) $request->user()->id;
        $baseKey    = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($baseKey === '') {
            $baseKey = 'inbound:' . $userId . ':' . hash('sha256', json_encode([
                'document_no'  => $validated['document_no'],
                'warehouse_id' => $validated['warehouse_id'],
                'received_at'  => $receivedAt,
                'reference'    => $validated['reference'] ?? null,
                'items'        => $validated['items'],
            ]));
        }

        DB::transaction(function () use ($validated, $receivedAt, $userId, $baseKey, $stockService) {
            foreach ($validated['items'] as $index => $item) {
                $product  = Product::findOrFail($item['product_id']);
                $unitCost = (isset($item['unit_cost']) && $item['unit_cost'] !== '')
                    ? (float) $item['unit_cost']
                    : (float) ($product->unit_cost ?? 0);

                $lotId = null;
                $lotNumber = trim((string) ($item['lot_number'] ?? ''));

                if ($lotNumber !== '') {
                    $lot = ProductLot::firstOrCreate(
                        [
                            'product_id' => $product->id,
                            'lot_number' => $lotNumber,
                        ],
                        [
                            'manufactured_at' => $item['manufactured_at'] ?? null,
                            'received_at'     => $receivedAt,
                            'expired_at'      => $item['expired_at'] ?? null,
                            'unit_cost'       => $unitCost,
                        ]
                    );

                    $lot->update(array_filter([
                        'manufactured_at' => $item['manufactured_at'] ?? $lot->manufactured_at,
                        'expired_at'      => $item['expired_at'] ?? $lot->expired_at,
                        'unit_cost'       => $unitCost,
                    ], fn ($v) => ! is_null($v)));

                    $lotId = $lot->id;
                }

                $lineKey = substr(hash('sha256', $baseKey . ':line:' . $index), 0, 120);

                $stockService->adjust([
                    'document_no'     => $validated['document_no'],
                    'type'            => 'in',
                    'warehouse_id'    => $validated['warehouse_id'],
                    'location_id'     => $item['location_id'] ?? null,
                    'product_id'      => $product->id,
                    'product_lot_id'  => $lotId,
                    'user_id'         => $userId,
                    'idempotency_key' => $lineKey,
                    'quantity_delta'  => (int) $item['quantity'],
                    'unit_cost'       => $unitCost,
                    'reference'       => $validated['reference'] ?? null,
                    'note'            => $validated['note'] ?? null,
                ]);
            }
        });

        $lineCount = count($validated['items']);

        return redirect()
            ->route('dashboard')
            ->with('status', "บันทึกรับเข้าเอกสาร {$validated['document_no']} จำนวน {$lineCount} รายการเรียบร้อยแล้ว");
    }
}