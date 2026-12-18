<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('code')->get();
        $locations  = Location::with('warehouse')->orderBy('code')->get();
        $products   = Product::with('category')->orderBy('sku')->get();

        return view('master.index', compact(
            'categories',
            'warehouses',
            'locations',
            'products'
        ));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:categories,slug'],
        ]);

        $slug = $validated['slug'] ? Str::slug($validated['slug']) : Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'cat-' . Str::lower(Str::random(6));
        }

        // ป้องกัน slug ซ้ำกรณีชื่อไทยล้วน
        $baseSlug = $slug;
        $counter  = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        Category::create([
            'name'      => $validated['name'],
            'slug'      => $slug,
            'is_active' => true,
        ]);

        return redirect()->route('master.index')->with('status', 'เพิ่มหมวดหมู่สินค้าเรียบร้อยแล้ว');
    }

    public function toggleCategory(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        return redirect()->route('master.index')->with('status', 'อัปเดตสถานะหมวดหมู่เรียบร้อยแล้ว');
    }

    public function storeWarehouse(Request $request)
    {
        $validated = $request->validate([
            'code'    => ['required', 'string', 'max:20', 'unique:warehouses,code'],
            'name'    => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        Warehouse::create([
            'code'      => strtoupper(trim($validated['code'])),
            'name'      => $validated['name'],
            'address'   => $validated['address'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('master.index')->with('status', 'เพิ่มคลังสินค้าเรียบร้อยแล้ว');
    }

    public function toggleWarehouse(Warehouse $warehouse)
    {
        $warehouse->update(['is_active' => ! $warehouse->is_active]);

        return redirect()->route('master.index')->with('status', 'อัปเดตสถานะคลังสินค้าเรียบร้อยแล้ว');
    }

    public function storeLocation(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'code'         => ['required', 'string', 'max:50', 'unique:locations,code'],
            'zone'         => ['nullable', 'string', 'max:30'],
            'rack'         => ['nullable', 'string', 'max:30'],
            'bin'          => ['nullable', 'string', 'max:30'],
        ]);

        Location::create([
            'warehouse_id' => $validated['warehouse_id'],
            'code'         => strtoupper(trim($validated['code'])),
            'zone'         => $validated['zone'] ?? null,
            'rack'         => $validated['rack'] ?? null,
            'bin'          => $validated['bin'] ?? null,
            'is_active'    => true,
        ]);

        return redirect()->route('master.index')->with('status', 'เพิ่มพิกัดจัดเก็บ (Bin) เรียบร้อยแล้ว');
    }

    public function toggleLocation(Location $location)
    {
        $location->update(['is_active' => ! $location->is_active]);

        return redirect()->route('master.index')->with('status', 'อัปเดตสถานะพิกัดจัดเก็บเรียบร้อยแล้ว');
    }

    public function storeProduct(Request $request)
    {
        $validated = $request->validate([
            'category_id'         => ['nullable', 'exists:categories,id'],
            'sku'                 => ['required', 'string', 'max:50', 'unique:products,sku'],
            'barcode'             => ['nullable', 'string', 'max:100'],
            'name'                => ['required', 'string', 'max:200'],
            'unit'                => ['required', 'string', 'max:30'],
            'unit_cost'           => ['nullable', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'track_lot'           => ['nullable', 'boolean'],
            'shelf_life_days'     => ['nullable', 'integer', 'min:1'],
        ]);

        Product::create([
            'category_id'         => $validated['category_id'] ?? null,
            'sku'                 => strtoupper(trim($validated['sku'])),
            'barcode'             => $validated['barcode'] ?? null,
            'name'                => $validated['name'],
            'unit'                => $validated['unit'],
            'unit_cost'           => $validated['unit_cost'] ?? 0,
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? 5,
            'track_lot'           => $request->boolean('track_lot'),
            'shelf_life_days'     => $validated['shelf_life_days'] ?? null,
            'is_active'           => true,
        ]);

        return redirect()->route('master.index')->with('status', 'เพิ่มสินค้าใหม่เรียบร้อยแล้ว');
    }

    public function toggleProduct(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return redirect()->route('master.index')->with('status', 'อัปเดตสถานะสินค้าเรียบร้อยแล้ว');
    }
}