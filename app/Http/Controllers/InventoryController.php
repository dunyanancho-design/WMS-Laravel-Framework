<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        $warehouseId  = $request->input('warehouse_id');
        $categoryId   = $request->input('category_id');
        $search       = trim((string) $request->input('q', ''));
        $expiryFilter = $request->input('expiry'); // all | expired | soon_30 | safe
        $hideZero     = $request->boolean('hide_zero', true);

        $today = Carbon::today();

        $query = WarehouseStock::query()
            ->with(['warehouse', 'location', 'product.category', 'lot'])
            ->leftJoin('product_lots', 'warehouse_stocks.product_lot_id', '=', 'product_lots.id')
            ->leftJoin('products', 'warehouse_stocks.product_id', '=', 'products.id')
            ->when($hideZero, fn ($q) => $q->where('warehouse_stocks.quantity', '>', 0))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_stocks.warehouse_id', $warehouseId))
            ->when($categoryId, fn ($q) => $q->where('products.category_id', $categoryId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('products.sku', 'like', "%{$search}%")
                        ->orWhere('products.name', 'like', "%{$search}%")
                        ->orWhere('product_lots.lot_number', 'like', "%{$search}%");
                });
            })
            ->when($expiryFilter === 'expired', function ($q) use ($today) {
                $q->whereNotNull('product_lots.expired_at')
                    ->whereDate('product_lots.expired_at', '<', $today);
            })
            ->when($expiryFilter === 'soon_30', function ($q) use ($today) {
                $q->whereNotNull('product_lots.expired_at')
                    ->whereDate('product_lots.expired_at', '>=', $today)
                    ->whereDate('product_lots.expired_at', '<=', $today->copy()->addDays(30));
            })
            ->when($expiryFilter === 'safe', function ($q) use ($today) {
                $q->where(function ($sub) use ($today) {
                    $sub->whereNull('product_lots.expired_at')
                        ->orWhereDate('product_lots.expired_at', '>', $today->copy()->addDays(30));
                });
            })
            ->orderByRaw('CASE WHEN product_lots.expired_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('product_lots.expired_at', 'asc')
            ->orderBy('products.sku', 'asc')
            ->select('warehouse_stocks.*');

        $stocks = $query->get()->map(function ($stock) use ($today) {
            $lot = $stock->lot;
            $cost = $lot?->unit_cost ?? $stock->product?->unit_cost ?? 0;
            $stock->line_value = (float) $stock->quantity * (float) $cost;

            $agingBase = $lot?->received_at ?? $lot?->manufactured_at ?? $stock->created_at;
            $stock->computed_aging_days = $agingBase
                ? Carbon::parse($agingBase)->startOfDay()->diffInDays($today)
                : null;

            if ($lot?->expired_at) {
                $expDate = Carbon::parse($lot->expired_at)->startOfDay();
                $daysLeft = $today->diffInDays($expDate, false);
                $stock->days_to_expiry = $daysLeft;

                if ($daysLeft < 0) {
                    $stock->expiry_status = 'expired';
                } elseif ($daysLeft <= 30) {
                    $stock->expiry_status = 'soon_30';
                } else {
                    $stock->expiry_status = 'safe';
                }
            } else {
                $stock->days_to_expiry = null;
                $stock->expiry_status  = 'none';
            }

            return $stock;
        });

        $summary = [
            'rows_count'     => $stocks->count(),
            'total_qty'      => $stocks->sum('quantity'),
            'total_value'    => $stocks->sum('line_value'),
            'expired_count'  => $stocks->where('expiry_status', 'expired')->count(),
            'soon_30_count'  => $stocks->where('expiry_status', 'soon_30')->count(),
        ];

        return view('inventory.index', compact(
            'warehouses',
            'categories',
            'warehouseId',
            'categoryId',
            'search',
            'expiryFilter',
            'hideZero',
            'stocks',
            'summary'
        ));
    }
}