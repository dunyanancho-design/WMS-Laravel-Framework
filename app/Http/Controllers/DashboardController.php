<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductLot;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $warehouseId = $request->input('warehouse_id');
        $warehouses  = Warehouse::where('is_active', true)->orderBy('name')->get();

        // Query ยอดคงเหลือตามคลังที่เลือก (ถ้าไม่เลือก = ทุกคลัง)
        $stockQuery = WarehouseStock::query()
            ->with(['product.category', 'location', 'lot', 'warehouse'])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $stocks = $stockQuery->get();

        // 1. KPI: จำนวน SKU ที่มีสต็อกอยู่
        $activeSkuCount = $stocks->where('quantity', '>', 0)
            ->pluck('product_id')
            ->unique()
            ->count();

        // 2. KPI: มูลค่าสต็อกรวม (คำนวณจากยอดคงเหลือ * ต้นทุน)
        $totalStockValue = $stocks->sum(function ($stock) {
            $cost = $stock->lot?->unit_cost ?? $stock->product?->unit_cost ?? 0;
            return $stock->quantity * $cost;
        });

        // 3. KPI: สินค้าใกล้หมดหรือหมดสต็อก (เทียบยอดรวมของแต่ละ SKU กับ low_stock_threshold)
        $products = Product::where('is_active', true)->with('category')->get();
        $lowOrOutProducts = $products->filter(function ($product) use ($stocks) {
            $qty = $stocks->where('product_id', $product->id)->sum('quantity');
            return $qty <= $product->low_stock_threshold;
        })->map(function ($product) use ($stocks) {
            $product->current_qty = $stocks->where('product_id', $product->id)->sum('quantity');
            return $product;
        })->sortBy('current_qty');

        $lowStockCount = $lowOrOutProducts->count();

        // 4. KPI: ล็อตที่ใกล้หมดอายุภายใน 30 วัน หรือหมดอายุแล้ว
        $expiringLots = ProductLot::query()
            ->with(['product', 'stocks' => fn ($q) => $q->when($warehouseId, fn ($sq) => $sq->where('warehouse_id', $warehouseId))])
            ->whereNotNull('expired_at')
            ->where('expired_at', '<=', Carbon::now()->addDays(30))
            ->orderBy('expired_at')
            ->get()
            ->filter(fn ($lot) => $lot->stocks->sum('quantity') > 0);

        $expiringLotCount = $expiringLots->count();

        // 5. รายการความเคลื่อนไหวล่าสุด 10 รายการ
        $recentMovements = StockMovement::query()
            ->with(['product', 'location', 'lot', 'warehouse'])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->latest('id')
            ->take(10)
            ->get();

        return view('dashboard', compact(
            'warehouses',
            'warehouseId',
            'activeSkuCount',
            'totalStockValue',
            'lowStockCount',
            'lowOrOutProducts',
            'expiringLotCount',
            'expiringLots',
            'recentMovements'
        ));
    }
}