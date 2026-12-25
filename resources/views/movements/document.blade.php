<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เอกสารความเคลื่อนไหวสต็อก {{ $documentNo }} — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
            }
            .print-shadow-none {
                box-shadow: none !important;
                border-color: #cbd5e1 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <div class="no-print">
        <x-navbar />
    </div>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 no-print">
            <div class="flex items-center gap-3">
                <a href="{{ route('movements.index') }}"
                    class="px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">
                    ← กลับหน้า Ledger
                </a>
                <div>
                    <h1 class="text-lg font-bold text-slate-900">เอกสารความเคลื่อนไหวสต็อก</h1>
                    <p class="text-xs text-slate-500 font-mono">{{ $documentNo }}</p>
                </div>
            </div>

            <button type="button" onclick="window.print()"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-xs font-semibold shadow-sm">
                พิมพ์เอกสาร
            </button>
        </div>

        @if(session('status'))
            <div class="no-print rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->has('reverse'))
            <div class="no-print rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first('reverse') }}
            </div>
        @endif

        <section class="bg-white rounded-xl border border-slate-200 shadow-sm print-shadow-none p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-slate-200 pb-4">
                <div>
                    <p class="text-xs uppercase tracking-wider text-slate-400">Stock Movement Document</p>
                    <h2 class="text-2xl font-bold font-mono text-slate-900 mt-1">{{ $documentNo }}</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        ประเภท: <span class="font-mono font-semibold text-slate-700">{{ $first->type }}</span>
                        @if($first->reference)
                            • อ้างอิง: <span class="font-mono text-slate-700">{{ $first->reference }}</span>
                        @endif
                    </p>
                </div>
                <div class="text-xs text-slate-600 space-y-1 sm:text-right">
                    <div>คลังสินค้า: <span class="font-semibold text-slate-900">{{ $first->warehouse?->name ?? '-' }}</span></div>
                    <div>ผู้ทำรายการ: <span class="text-slate-900">{{ $first->user?->name ?? '-' }}</span></div>
                    <div>วันที่สร้าง: <span class="font-mono text-slate-900">{{ optional($first->created_at)->format('d/m/Y H:i') }}</span></div>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                    <div class="text-[11px] text-slate-500">จำนวนบรรทัด</div>
                    <div class="text-lg font-bold text-slate-900 mt-0.5">{{ number_format($summary['line_count']) }}</div>
                </div>
                <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-3">
                    <div class="text-[11px] text-emerald-700">ยอดรับเข้า / เพิ่ม</div>
                    <div class="text-lg font-bold text-emerald-700 mt-0.5">+{{ number_format($summary['inbound_qty']) }}</div>
                </div>
                <div class="rounded-lg bg-rose-50 border border-rose-200 p-3">
                    <div class="text-[11px] text-rose-700">ยอดเบิกออก / ลด</div>
                    <div class="text-lg font-bold text-rose-700 mt-0.5">-{{ number_format($summary['outbound_qty']) }}</div>
                </div>
                <div class="rounded-lg bg-slate-50 border border-slate-200 p-3">
                    <div class="text-[11px] text-slate-500">ผลต่างสุทธิ</div>
                    <div class="text-lg font-bold font-mono text-slate-900 mt-0.5">
                        {{ $summary['net_delta'] >= 0 ? '+' : '' }}{{ number_format($summary['net_delta']) }}
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase border-y border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">#</th>
                            <th class="py-2.5 px-3">สินค้า / SKU</th>
                            <th class="py-2.5 px-3">พิกัด / Lot</th>
                            <th class="py-2.5 px-3 text-right">เปลี่ยนแปลง</th>
                            <th class="py-2.5 px-3 text-right">ก่อนทำ</th>
                            <th class="py-2.5 px-3 text-right">คงเหลือ</th>
                            <th class="py-2.5 px-3">สถานะ / กลับยอด</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($movements as $mv)
                            @php
                                $isVoided = ! is_null($mv->voided_at);
                                $isReversal = $mv->type === 'reversal' || ! is_null($mv->reversal_of_id);
                                $isTransfer = in_array($mv->type, ['transfer_in', 'transfer_out'], true);
                                $canReverse = ! $isVoided && ! $isReversal && ! $isTransfer;
                            @endphp
                            <tr class="{{ $isVoided ? 'bg-rose-50/50 text-slate-500' : '' }}">
                                <td class="py-3 px-3 font-mono text-xs text-slate-400">{{ $mv->id }}</td>
                                <td class="py-3 px-3">
                                    <div class="font-medium text-slate-900">{{ $mv->product?->name }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $mv->product?->sku }}</div>
                                </td>
                                <td class="py-3 px-3 text-xs text-slate-600">
                                    <div>Bin: <span class="font-mono">{{ $mv->location?->code ?? '-' }}</span></div>
                                    <div>Lot: <span class="font-mono">{{ $mv->lot?->lot_number ?? '-' }}</span></div>
                                </td>
                                <td class="py-3 px-3 text-right font-semibold font-mono {{ $mv->quantity_delta >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $mv->quantity_delta >= 0 ? '+' : '' }}{{ number_format($mv->quantity_delta) }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-xs">{{ number_format($mv->balance_before) }}</td>
                                <td class="py-3 px-3 text-right font-mono text-xs">{{ number_format($mv->balance_after) }}</td>
                                <td class="py-3 px-3 text-xs space-y-2">
                                    @if($isVoided)
                                        <div class="text-rose-700 font-semibold">
                                            VOIDED โดย {{ $mv->voidedBy?->name ?? ('#' . $mv->voided_by) }}
                                        </div>
                                        @if($mv->void_reason)
                                            <div class="text-rose-600">เหตุผล: {{ $mv->void_reason }}</div>
                                        @endif
                                        @if($mv->reversalMovement?->document_no)
                                            <a href="{{ route('movements.document', $mv->reversalMovement->document_no) }}"
                                                class="text-indigo-600 underline font-mono">
                                                {{ $mv->reversalMovement->document_no }}
                                            </a>
                                        @endif
                                    @elseif($isReversal)
                                        <div class="text-purple-700 font-semibold">ใบกลับยอด (Reversal)</div>
                                        @if($mv->reversalOf?->document_no)
                                            <a href="{{ route('movements.document', $mv->reversalOf->document_no) }}"
                                                class="text-indigo-600 underline font-mono">
                                                อ้างอิง {{ $mv->reversalOf->document_no }}
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-emerald-700 font-medium">ปกติ</span>
                                    @endif

                                    @can('manage-users')
                                        @if($canReverse)
                                            <form method="POST" action="{{ route('admin.movements.reverse', $mv) }}"
                                                class="no-print flex flex-col sm:flex-row gap-1.5 pt-1"
                                                onsubmit="return confirm('ยืนยันสร้างใบกลับยอดสำหรับรายการ #{{ $mv->id }}?');">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500"
                                                    placeholder="เหตุผลในการกลับยอด..."
                                                    class="rounded border border-slate-300 px-2 py-1 text-xs w-full sm:w-44">
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold whitespace-nowrap">
                                                    Void / Reverse
                                                </button>
                                            </form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($first->note)
                <div class="text-xs text-slate-600 border-t border-slate-100 pt-3">
                    <span class="font-semibold text-slate-700">หมายเหตุ:</span> {{ $first->note }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>