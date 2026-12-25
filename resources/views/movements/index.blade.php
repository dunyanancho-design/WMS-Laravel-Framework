<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติความเคลื่อนไหวสต็อก — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <x-navbar />

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">ประวัติความเคลื่อนไหวสต็อก (Stock Movements Ledger)</h1>
                <p class="text-sm text-slate-500">สมุดบัญชีรับเข้า เบิกออก ย้ายพิกัด ปรับยอด และใบกลับยอดย้อนหลังทั้งหมด</p>
            </div>
            <a href="{{ route('movements.export', request()->query()) }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                Export CSV
            </a>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">จำนวนรายการตามตัวกรอง</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($summary['total_rows']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">ยอดรับเข้า / เพิ่มรวม</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">+{{ number_format($summary['inbound_qty']) }}</p>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <p class="text-xs text-slate-500">ยอดเบิกออก / ลดรวม</p>
                <p class="text-2xl font-bold text-rose-600 mt-1">-{{ number_format($summary['outbound_qty']) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" action="{{ route('movements.index') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-3">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ค้นหา (เลขที่เอกสาร / SKU / Lot / อ้างอิง)</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="เช่น GR-, GI-, REV-, LOT-"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">ประเภท</label>
                <select name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">ทุกประเภท</option>
                    @foreach([
                        'in' => 'รับเข้า (in)',
                        'out' => 'เบิกออก (out)',
                        'transfer_in' => 'ย้ายเข้า (transfer_in)',
                        'transfer_out' => 'ย้ายออก (transfer_out)',
                        'adjust' => 'ปรับยอด (adjust)',
                        'reversal' => 'กลับยอด (reversal)',
                    ] as $val => $label)
                        <option value="{{ $val }}" @selected($filters['type'] === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">คลังสินค้า</label>
                <select name="warehouse_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">ทุกคลัง</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected($filters['warehouse_id'] == $wh->id)>{{ $wh->code }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-medium text-slate-600 mb-1">จากวันที่</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="md:col-span-3 flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">ถึงวันที่</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <a href="{{ route('movements.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50">
                    ล้าง
                </a>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-xs font-semibold">
                    กรอง
                </button>
            </div>
        </form>

        <!-- Movements Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-3 px-4">วันที่เวลา</th>
                            <th class="py-3 px-4">เลขที่เอกสาร</th>
                            <th class="py-3 px-4">ประเภท</th>
                            <th class="py-3 px-4">สินค้า</th>
                            <th class="py-3 px-4">คลัง / พิกัด / Lot</th>
                            <th class="py-3 px-4 text-right">เปลี่ยนแปลง</th>
                            <th class="py-3 px-4 text-right">คงเหลือหลังทำ</th>
                            <th class="py-3 px-4">อ้างอิง / หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($movements as $mv)
                            @php
                                $badgeClass = match($mv->type) {
                                    'in', 'transfer_in' => 'bg-emerald-100 text-emerald-700',
                                    'out', 'transfer_out' => 'bg-orange-100 text-orange-700',
                                    'reversal' => 'bg-purple-100 text-purple-700',
                                    default => 'bg-sky-100 text-sky-700',
                                };
                                $isVoided = ! is_null($mv->voided_at);
                            @endphp
                            <tr class="{{ $isVoided ? 'bg-rose-50/50 text-slate-500' : '' }}">
                                <td class="py-3 px-4 text-xs text-slate-500 whitespace-nowrap font-mono">
                                    {{ optional($mv->created_at)->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-4 font-mono text-xs font-medium whitespace-nowrap">
                                    @if($mv->document_no)
                                        <a href="{{ route('movements.document', $mv->document_no) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="text-indigo-600 hover:text-indigo-800 underline underline-offset-2"
                                            title="เปิดหน้าพิมพ์ใบรายการ {{ $mv->document_no }}">
                                            {{ $mv->document_no }}
                                        </a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap space-y-1">
                                    <div>
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $badgeClass }}">
                                            {{ $mv->type }}
                                        </span>
                                    </div>
                                    @if($isVoided)
                                        <div>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700">
                                                VOIDED
                                            </span>
                                            @if($mv->reversalMovement?->document_no)
                                                <span class="text-[10px] font-mono text-rose-600">
                                                    → {{ $mv->reversalMovement->document_no }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900">{{ $mv->product?->name }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $mv->product?->sku }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-600">
                                    <div>{{ $mv->warehouse?->code }} • Bin: <span class="font-mono">{{ $mv->location?->code ?? '-' }}</span></div>
                                    <div>Lot: <span class="font-mono">{{ $mv->lot?->lot_number ?? '-' }}</span></div>
                                </td>
                                <td class="py-3 px-4 text-right font-semibold whitespace-nowrap {{ $mv->quantity_delta >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $mv->quantity_delta >= 0 ? '+' : '' }}{{ number_format($mv->quantity_delta) }}
                                </td>
                                <td class="py-3 px-4 text-right font-mono text-xs whitespace-nowrap">
                                    {{ number_format($mv->balance_after) }}
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-500 max-w-xs">
                                    @if($mv->reference)
                                        <div class="font-mono text-slate-700">{{ $mv->reference }}</div>
                                    @endif
                                    <div class="truncate" title="{{ $mv->note }}">{{ $mv->note ?? '-' }}</div>
                                    @if($isVoided && $mv->void_reason)
                                        <div class="text-[11px] text-rose-600 truncate" title="{{ $mv->void_reason }}">
                                            เหตุผลยกเลิก: {{ $mv->void_reason }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-500">ไม่พบประวัติความเคลื่อนไหวตามตัวกรอง</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($movements->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/60">
                    {{ $movements->links() }}
                </div>
            @endif
        </div>
    </main>
</body>
</html>