<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการข้อมูลหลัก (Master Data) — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <x-navbar />

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div>
            <h1 class="text-xl font-bold text-slate-900">จัดการข้อมูลหลัก (Master Data)</h1>
            <p class="text-sm text-slate-500">หมวดหมู่สินค้า คลังสินค้า พิกัดจัดเก็บ (Bin) และรายการสินค้า (SKU)</p>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-sm">
                <p class="font-semibold mb-1">กรุณาตรวจสอบข้อมูล:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Products Section -->
        <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h2 class="font-semibold text-slate-900">สินค้า (Products / SKU)</h2>
                    <p class="text-xs text-slate-500">จำนวน {{ $products->count() }} รายการ</p>
                </div>
            </div>

            <form method="POST" action="{{ route('master.products.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">SKU *</label>
                    <input type="text" name="sku" required placeholder="เช่น BRG-6206" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">ชื่อสินค้า *</label>
                    <input type="text" name="name" required placeholder="ชื่อสินค้า" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">หมวดหมู่</label>
                    <select name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- ไม่ระบุ --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">หน่วย *</label>
                    <input type="text" name="unit" value="ชิ้น" required class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">ต้นทุน/หน่วย</label>
                    <input type="number" step="0.01" min="0" name="unit_cost" value="0" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Barcode</label>
                    <input type="text" name="barcode" placeholder="Optional" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">จุดสั่งซื้อขั้นต่ำ</label>
                    <input type="number" min="0" name="low_stock_threshold" value="5" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">อายุเก็บ (วัน)</label>
                    <input type="number" min="1" name="shelf_life_days" placeholder="เช่น 365" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-3 flex items-end pb-1">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="track_lot" value="1" class="rounded border-slate-300">
                        เปิดใช้งานติดตาม Lot / FEFO
                    </label>
                </div>
                <div class="md:col-span-3 flex items-end">
                    <button type="submit" class="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                        + เพิ่มสินค้า
                    </button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-2.5 px-3">SKU</th>
                            <th class="py-2.5 px-3">ชื่อสินค้า</th>
                            <th class="py-2.5 px-3">หมวดหมู่</th>
                            <th class="py-2.5 px-3 text-right">ต้นทุน</th>
                            <th class="py-2.5 px-3 text-center">ขั้นต่ำ</th>
                            <th class="py-2.5 px-3 text-center">Lot</th>
                            <th class="py-2.5 px-3 text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($products as $prod)
                            <tr>
                                <td class="py-2.5 px-3 font-mono text-xs">{{ $prod->sku }}</td>
                                <td class="py-2.5 px-3 font-medium text-slate-900">{{ $prod->name }} <span class="text-xs text-slate-400">({{ $prod->unit }})</span></td>
                                <td class="py-2.5 px-3 text-xs text-slate-600">{{ $prod->category?->name ?? '-' }}</td>
                                <td class="py-2.5 px-3 text-right font-mono text-xs">฿{{ number_format($prod->unit_cost, 2) }}</td>
                                <td class="py-2.5 px-3 text-center text-xs">{{ $prod->low_stock_threshold }}</td>
                                <td class="py-2.5 px-3 text-center text-xs">
                                    @if($prod->track_lot)
                                        <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-700 font-medium">FEFO</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <form method="POST" action="{{ route('master.products.toggle', $prod) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $prod->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $prod->is_active ? 'ใช้งาน' : 'ปิด' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Warehouses & Categories -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Warehouses -->
            <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-3">คลังสินค้า (Warehouses)</h2>
                <form method="POST" action="{{ route('master.warehouses.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @csrf
                    <input type="text" name="code" required placeholder="รหัส เช่น WH-02" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    <input type="text" name="name" required placeholder="ชื่อคลังสินค้า" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-sm font-semibold py-2">+ เพิ่มคลัง</button>
                </form>
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach($warehouses as $wh)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span class="font-mono text-xs font-semibold text-slate-700">{{ $wh->code }}</span>
                                <span class="ml-2 text-slate-900">{{ $wh->name }}</span>
                            </div>
                            <form method="POST" action="{{ route('master.warehouses.toggle', $wh) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $wh->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $wh->is_active ? 'ใช้งาน' : 'ปิด' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Categories -->
            <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-3">หมวดหมู่สินค้า (Categories)</h2>
                <form method="POST" action="{{ route('master.categories.store') }}" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" required placeholder="ชื่อหมวดหมู่ เช่น อะไหล่ไฟฟ้า" class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" class="rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-sm font-semibold px-4 py-2">+ เพิ่ม</button>
                </form>
                <div class="divide-y divide-slate-100 text-sm">
                    @foreach($categories as $cat)
                        <div class="py-2.5 flex items-center justify-between">
                            <div>
                                <span class="text-slate-900 font-medium">{{ $cat->name }}</span>
                                <span class="ml-2 font-mono text-xs text-slate-400">{{ $cat->slug }}</span>
                            </div>
                            <form method="POST" action="{{ route('master.categories.toggle', $cat) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $cat->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $cat->is_active ? 'ใช้งาน' : 'ปิด' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <!-- Locations / Bins -->
        <section class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
            <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-3">พิกัดจัดเก็บ (Locations / Bins)</h2>
            <form method="POST" action="{{ route('master.locations.store') }}" class="grid grid-cols-1 md:grid-cols-6 gap-2">
                @csrf
                <select name="warehouse_id" required class="md:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-- เลือกคลัง --</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->code }} - {{ $wh->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="code" required placeholder="รหัส Bin เช่น WH01-A02-S01" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                <input type="text" name="zone" placeholder="Zone" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="rack" placeholder="Rack" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold py-2">+ เพิ่มพิกัด</button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-2.5 px-3">รหัสพิกัด</th>
                            <th class="py-2.5 px-3">คลัง</th>
                            <th class="py-2.5 px-3">Zone / Rack / Bin</th>
                            <th class="py-2.5 px-3 text-center">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($locations as $loc)
                            <tr>
                                <td class="py-2.5 px-3 font-mono text-xs font-semibold">{{ $loc->code }}</td>
                                <td class="py-2.5 px-3 text-xs">{{ $loc->warehouse?->code }}</td>
                                <td class="py-2.5 px-3 text-xs text-slate-600">{{ $loc->zone ?? '-' }} / {{ $loc->rack ?? '-' }} / {{ $loc->bin ?? '-' }}</td>
                                <td class="py-2.5 px-3 text-center">
                                    <form method="POST" action="{{ route('master.locations.toggle', $loc) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $loc->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $loc->is_active ? 'ใช้งาน' : 'ปิด' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>