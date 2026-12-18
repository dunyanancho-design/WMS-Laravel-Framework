<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $products   = Product::where('is_active', true)->orderBy('sku')->get();

        $filters = [
            'q'            => trim((string) $request->input('q', '')),
            'type'         => (string) $request->input('type', ''),
            'warehouse_id' => $request->input('warehouse_id'),
            'product_id'   => $request->input('product_id'),
            'date_from'    => $request->input('date_from'),
            'date_to'      => $request->input('date_to'),
        ];

        $query = $this->buildFilteredQuery($filters);

        $summary = [
            'total_rows'   => (clone $query)->count(),
            'inbound_qty'  => (clone $query)->where('quantity_delta', '>', 0)->sum('quantity_delta'),
            'outbound_qty' => abs((int) (clone $query)->where('quantity_delta', '<', 0)->sum('quantity_delta')),
        ];

        $movements = $query
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('movements.index', compact(
            'warehouses',
            'products',
            'filters',
            'summary',
            'movements'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = [
            'q'            => trim((string) $request->input('q', '')),
            'type'         => (string) $request->input('type', ''),
            'warehouse_id' => $request->input('warehouse_id'),
            'product_id'   => $request->input('product_id'),
            'date_from'    => $request->input('date_from'),
            'date_to'      => $request->input('date_to'),
        ];

        $rows = $this->buildFilteredQuery($filters)
            ->orderByDesc('id')
            ->get();

        $filename = 'stock-movements-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM เพื่อให้ Excel เปิดภาษาไทยไม่เพี้ยน
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'วันที่เวลา',
                'เลขที่เอกสาร',
                'ประเภท',
                'คลัง',
                'พิกัด (Bin)',
                'SKU',
                'ชื่อสินค้า',
                'Lot',
                'เปลี่ยนแปลง',
                'คงเหลือหลังทำรายการ',
                'ต้นทุน/หน่วย',
                'อ้างอิง',
                'หมายเหตุ',
            ]);

            foreach ($rows as $mv) {
                fputcsv($handle, [
                    optional($mv->created_at)->format('Y-m-d H:i:s'),
                    $mv->document_no,
                    $mv->type,
                    $mv->warehouse?->code,
                    $mv->location?->code,
                    $mv->product?->sku,
                    $mv->product?->name,
                    $mv->lot?->lot_number,
                    $mv->quantity_delta,
                    $mv->balance_after,
                    $mv->unit_cost,
                    $mv->reference,
                    $mv->note,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildFilteredQuery(array $filters)
    {
        return StockMovement::query()
            ->with(['warehouse', 'location', 'product', 'lot'])
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = $filters['q'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('document_no', 'like', "%{$term}%")
                        ->orWhere('reference', 'like', "%{$term}%")
                        ->orWhere('note', 'like', "%{$term}%")
                        ->orWhereHas('product', fn ($p) => $p->where('sku', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%"))
                        ->orWhereHas('lot', fn ($l) => $l->where('lot_number', 'like', "%{$term}%"));
                });
            })
            ->when($filters['type'] !== '', fn ($q) => $q->where('type', $filters['type']))
            ->when($filters['warehouse_id'], fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']))
            ->when($filters['product_id'], fn ($q) => $q->where('product_id', $filters['product_id']))
            ->when($filters['date_from'], fn ($q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn ($q) => $q->whereDate('created_at', '<=', $filters['date_to']));
    }
}