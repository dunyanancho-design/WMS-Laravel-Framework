<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยอดคงเหลือ & Lot Explorer — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <x-navbar />

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">ยอดคงเหลือ & Lot Explorer</h1>
                <p class="text-sm text-slate-500">ตรวจสอบสต็อกแยกตามคลัง พิกัด ล็อต อายุคงคลัง (Aging) และวันหมดอายุ (FEFO)</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('inbound.create') }}" class="text-xs px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                    + รับเข้า
                </a>
                <a href="{{ route('outbound.create') }}" class="text-xs px-3 py-2 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-semibold">
                    - เบิกออก
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">แถวสต็อกที่พบ</p>
                <p class="text-xl font-bold text-slate-900 mt-1">{{ number_format($summary['rows_count']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">ยอดรวมหน่วย</p>
                <p class="text-xl font-bold text-slate-900 mt-1">{{ number_format($summary['total_qty']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">มูลค่ารวม</p>
                <p class="text-xl font-bold text-emerald-600 mt-1">฿{{ number_format($summary['total_value'], 2) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">ใกล้หมดอายุ (≤ 30 วัน)</p>
                <p class="text-xl font-bold text-amber-600 mt-1">{{ number_format($summary['soon_30_count']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">หมดอายุแล้ว</p>
                <p class="text-xl font-bold text-rose-600 mt-1">{{ number_format($summary['expired_count']) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" action="{{ route('inventory.index') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-3">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค้นหา (SKU / ชื่อ / Lot)</label>
                <input type="text" name="q" value="{{ $search }}" placeholder="พิมพ์คำค้นหา..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">คลังสินค้า</label>
                <select name="warehouse_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">ทุกคลัง</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected($warehouseId == $wh->id)>{{ $wh->code }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">หมวดหมู่</label>
                <select name="category_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">ทุกหมวดหมู่</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected($categoryId == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">สถานะวันหมดอายุ</label>
                <select name="expiry" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="all" @selected($expiryFilter === 'all' || ! $expiryFilter)>ทั้งหมด</option>
                    <option value="expired" @selected($expiryFilter === 'expired')>หมดอายุแล้ว</option>
                    <option value="soon_30" @selected($expiryFilter === 'soon_30')>ใกล้หมดอายุ ≤ 30 วัน</option>
                    <option value="safe" @selected($expiryFilter === 'safe')>ปกติ / ไม่มีวันหมดอายุ</option>
                </select>
            </div>

            <div class="md:col-span-3 flex items-center justify-between gap-2">
                <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                    <input type="checkbox" name="hide_zero" value="1" @checked($hideZero) class="rounded border-slate-300">
                    ซ่อนยอด 0
                </label>
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('inventory.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50">
                        ล้าง
                    </a>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-xs font-semibold">
                        กรองข้อมูล
                    </button>
                </div>
            </div>
        </form>

        <!-- Inventory Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-3 px-4">สินค้า</th>
                            <th class="py-3 px-4">คลัง / พิกัด</th>
                            <th class="py-3 px-4">Lot / วันหมดอายุ</th>
                            <th class="py-3 px-4 text-center">Aging</th>
                            <th class="py-3 px-4 text-right">คงเหลือ</th>
                            <th class="py-3 px-4 text-right">มูลค่า</th>
                            <th class="py-3 px-4 text-center">สถานะ FEFO</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stocks as $stock)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900">{{ $stock->product?->name }}</div>
                                    <div class="text-xs text-slate-500 font-mono">
                                        {{ $stock->product?->sku }}
                                        @if($stock->product?->category)
                                            • {{ $stock->product->category->name }}
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <div class="font-semibold text-slate-800">{{ $stock->warehouse?->code }}</div>
                                    <div class="font-mono text-slate-600">Bin: {{ $stock->location?->code ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <div class="font-mono text-slate-900">{{ $stock->lot?->lot_number ?? '-' }}</div>
                                    <div class="text-slate-500">
                                        EXP: {{ $stock->lot?->expired_at ? \Illuminate\Support\Carbon::parse($stock->lot->expired_at)->format('d/m/Y') : '-' }}
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center text-xs font-mono text-slate-700">
                                    {{ $stock->computed_aging_days !== null ? $stock->computed_aging_days . ' วัน' : '-' }}
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900">
                                    {{ number_format($stock->quantity) }} <span class="text-xs font-normal text-slate-500">{{ $stock->product?->unit }}</span>
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs text-emerald-700">
                                    ฿{{ number_format($stock->line_value, 2) }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($stock->expiry_status === 'expired')
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-600 text-white">
                                            หมดอายุแล้ว
                                        </span>
                                    @elseif($stock->expiry_status === 'soon_30')
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                            เหลือ {{ $stock->days_to_expiry }} วัน
                                        </span>
                                    @elseif($stock->expiry_status === 'safe')
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                            ปกติ ({{ $stock->days_to_expiry }} วัน)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-xs bg-slate-100 text-slate-500">
                                            ไม่มี EXP
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500">ไม่พบข้อมูลสต็อกตามตัวกรองที่เลือก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>