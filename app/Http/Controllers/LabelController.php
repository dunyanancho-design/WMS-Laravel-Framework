<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\ProductLot;
use Illuminate\Http\Request;

class LabelController extends Controller
{
    public function index(Request $request)
    {
        $type     = $request->input('type', 'product'); // product | lot | location
        $copies   = max(1, min(24, (int) $request->input('copies', 4)));
        $search   = trim((string) $request->input('q', ''));
        $selected = $request->input('selected', []);

        $products  = Product::where('is_active', true)->orderBy('sku')->get();
        $lots      = ProductLot::with('product')->orderByDesc('id')->get();
        $locations = Location::where('is_active', true)->with('warehouse')->orderBy('code')->get();

        $labels = collect();

        if ($type === 'lot') {
            $items = $lots->when($search !== '', function ($col) use ($search) {
                return $col->filter(fn ($l) => str_contains(strtolower($l->lot_number . ' ' . ($l->product?->sku ?? '') . ' ' . ($l->product?->name ?? '')), strtolower($search)));
            });

            if (! empty($selected)) {
                $items = $items->whereIn('id', $selected);
            }

            foreach ($items->take(20) as $lot) {
                $payload = json_encode([
                    'type' => 'LOT',
                    'sku'  => $lot->product?->sku,
                    'lot'  => $lot->lot_number,
                    'exp'  => $lot->expired_at ? \Illuminate\Support\Carbon::parse($lot->expired_at)->format('Y-m-d') : null,
                ], JSON_UNESCAPED_UNICODE);

                for ($i = 0; $i < $copies; $i++) {
                    $labels->push([
                        'tag'      => 'LOT LABEL',
                        'code'     => $lot->lot_number,
                        'title'    => $lot->product?->name ?? 'สินค้า',
                        'subtitle' => 'SKU: ' . ($lot->product?->sku ?? '-') . ($lot->expired_at ? ' • EXP: ' . \Illuminate\Support\Carbon::parse($lot->expired_at)->format('d/m/Y') : ''),
                        'payload'  => $payload,
                    ]);
                }
            }
        } elseif ($type === 'location') {
            $items = $locations->when($search !== '', function ($col) use ($search) {
                return $col->filter(fn ($loc) => str_contains(strtolower($loc->code . ' ' . ($loc->warehouse?->code ?? '')), strtolower($search)));
            });

            if (! empty($selected)) {
                $items = $items->whereIn('id', $selected);
            }

            foreach ($items->take(20) as $loc) {
                $payload = json_encode([
                    'type'      => 'BIN',
                    'warehouse' => $loc->warehouse?->code,
                    'location'  => $loc->code,
                ], JSON_UNESCAPED_UNICODE);

                for ($i = 0; $i < $copies; $i++) {
                    $labels->push([
                        'tag'      => 'BIN LOCATION',
                        'code'     => $loc->code,
                        'title'    => 'คลัง ' . ($loc->warehouse?->code ?? '-'),
                        'subtitle' => 'Zone ' . ($loc->zone ?? '-') . ' / Rack ' . ($loc->rack ?? '-') . ' / Bin ' . ($loc->bin ?? '-'),
                        'payload'  => $payload,
                    ]);
                }
            }
        } else {
            $items = $products->when($search !== '', function ($col) use ($search) {
                return $col->filter(fn ($p) => str_contains(strtolower($p->sku . ' ' . $p->name . ' ' . ($p->barcode ?? '')), strtolower($search)));
            });

            if (! empty($selected)) {
                $items = $items->whereIn('id', $selected);
            }

            foreach ($items->take(20) as $product) {
                $payload = json_encode([
                    'type'    => 'SKU',
                    'sku'     => $product->sku,
                    'barcode' => $product->barcode,
                ], JSON_UNESCAPED_UNICODE);

                for ($i = 0; $i < $copies; $i++) {
                    $labels->push([
                        'tag'      => 'PRODUCT SKU',
                        'code'     => $product->sku,
                        'title'    => $product->name,
                        'subtitle' => 'หน่วย: ' . $product->unit . ($product->barcode ? ' • Barcode: ' . $product->barcode : ''),
                        'payload'  => $payload,
                    ]);
                }
            }
        }

        return view('labels.index', compact(
            'type',
            'copies',
            'search',
            'selected',
            'products',
            'lots',
            'locations',
            'labels'
        ));
    }
}