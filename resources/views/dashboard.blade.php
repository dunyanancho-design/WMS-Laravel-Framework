<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WMS Dashboard — ระบบบริหารจัดการคลังสินค้า</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <!-- เรียกใช้แถบเมนูกลาง พร้อม Dropdown เลือกคลังสินค้า -->
    <x-navbar>
        <x-slot:rightSlot>
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <label for="warehouse_id" class="text-xs text-slate-300 hidden sm:inline">คลัง:</label>
                <select name="warehouse_id" id="warehouse_id" onchange="this.form.submit()"
                    class="bg-slate-800 border border-slate-700 text-xs sm:text-sm text-white rounded-lg px-2.5 py-1.5 focus:outline-none focus:border-emerald-400">
                    <option value="">ทุกคลังสินค้า</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected($warehouseId == $wh->id)>
                            {{ $wh->code }} - {{ $wh->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </x-slot:rightSlot>
    </x-navbar>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <!-- KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <p class="text-xs font-medium text-slate-500">SKU ที่มีสต็อกคงเหลือ</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($activeSkuCount) }} <span class="text-sm font-normal text-slate-500">รายการ</span></p>
            </div>

            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <p class="text-xs font-medium text-slate-500">มูลค่าสินค้าคงคลังรวม</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">฿{{ number_format($totalStockValue, 2) }}</p>
            </div>

            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <p class="text-xs font-medium text-slate-500">สินค้าถึงจุดสั่งซื้อ / หมดสต็อก</p>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($lowStockCount) }} <span class="text-sm font-normal text-slate-500">รายการ</span></p>
            </div>

            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <p class="text-xs font-medium text-slate-500">ล็อตใกล้หมดอายุ (≤ 30 วัน)</p>
                <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($expiringLotCount) }} <span class="text-sm font-normal text-slate-500">ล็อต</span></p>
            </div>
        </div>

        <!-- Alerts Grid: Low Stock & Expiring Lots -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Low / Out of Stock -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-semibold text-slate-800">สินค้าต้องสั่งซื้อเพิ่ม / หมดสต็อก</h2>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-medium">
                        {{ $lowStockCount }} รายการ
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($lowOrOutProducts as $item)
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-medium text-slate-900">{{ $item->name }}</p>
                                <p class="text-xs text-slate-500">SKU: {{ $item->sku }} • ขั้นต่ำ: {{ $item->low_stock_threshold }} {{ $item->unit }}</p>
                            </div>
                            <span class="text-sm font-bold px-2.5 py-1 rounded-lg {{ $item->current_qty <= 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                คงเหลือ {{ $item->current_qty }} {{ $item->unit }}
                            </span>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-slate-500 text-center">สต็อกทุกรายการอยู่ในเกณฑ์ปกติ</p>
                    @endforelse
                </div>
            </div>

            <!-- Expiring / FEFO Watch -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-semibold text-slate-800">ล็อตใกล้หมดอายุ (เฝ้าระวัง FEFO)</h2>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-medium">
                        {{ $expiringLotCount }} ล็อต
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($expiringLots as $lot)
                        @php
                            $qty = $lot->stocks->sum('quantity');
                            $daysLeft = now()->startOfDay()->diffInDays($lot->expired_at->startOfDay(), false);
                        @endphp
                        <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-medium text-slate-900">{{ $lot->product->name }}</p>
                                <p class="text-xs text-slate-500">
                                    Lot: <span class="font-mono">{{ $lot->lot_number }}</span> •
                                    หมดอายุ: {{ $lot->expired_at->format('d/m/Y') }} •
                                    Aging: {{ $lot->aging_days }} วัน
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $daysLeft <= 0 ? 'bg-rose-600 text-white' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $daysLeft <= 0 ? 'หมดอายุแล้ว' : "เหลือ {$daysLeft} วัน" }}
                                </span>
                                <p class="text-xs text-slate-500 mt-1">คงเหลือ {{ $qty }} {{ $lot->product->unit }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-slate-500 text-center">ไม่มีล็อตที่ใกล้หมดอายุภายใน 30 วัน</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Recent Stock Movements -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">ความเคลื่อนไหวสต็อกล่าสุด</h2>
                <div class="flex items-center gap-2">
                    <a href="{{ route('inbound.create') }}" class="text-xs px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-medium">
                        + รับเข้า
                    </a>
                    <a href="{{ route('outbound.create') }}" class="text-xs px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-medium">
                        - เบิกออก
                    </a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-3 px-4">เลขที่เอกสาร</th>
                            <th class="py-3 px-4">ประเภท</th>
                            <th class="py-3 px-4">สินค้า</th>
                            <th class="py-3 px-4">พิกัด / ล็อต</th>
                            <th class="py-3 px-4 text-right">เปลี่ยนแปลง</th>
                            <th class="py-3 px-4 text-right">คงเหลือหลังทำรายการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentMovements as $mv)
                            <tr>
                                <td class="py-3 px-4 font-mono text-xs">{{ $mv->document_no }}</td>
                                <td class="py-3 px-4">
                                    @if($mv->quantity_delta >= 0)
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-medium">รับเข้า ({{ $mv->type }})</span>
                                    @else
                                        <span class="px-2 py-0.5 text-xs rounded-full bg-orange-100 text-orange-700 font-medium">เบิกออก ({{ $mv->type }})</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900">{{ $mv->product?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $mv->product?->sku }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-600">
                                    <div>Bin: <span class="font-mono">{{ $mv->location?->code ?? '-' }}</span></div>
                                    <div>Lot: <span class="font-mono">{{ $mv->lot?->lot_number ?? '-' }}</span></div>
                                </td>
                                <td class="py-3 px-4 text-right font-semibold {{ $mv->quantity_delta >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $mv->quantity_delta >= 0 ? '+' : '' }}{{ number_format($mv->quantity_delta) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono">{{ number_format($mv->balance_after) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-500">ยังไม่มีความเคลื่อนไหวสต็อก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>