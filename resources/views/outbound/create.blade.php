<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เบิกสินค้าออก (Outbound / FEFO) — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <x-navbar />

    @php
        $oldItems = old('items', [[
            'stock_id' => '',
            'quantity' => 1,
        ]]);
    @endphp

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-xl font-bold text-slate-900">เบิกสินค้าออก (Outbound / Goods Issue)</h1>
                <p class="text-sm text-slate-500">รองรับหลายรายการใน 1 เอกสาร • จัดลำดับ FEFO • คุมยอดไม่ให้ติดลบ</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs sm:text-sm text-slate-600 hover:text-slate-900 font-medium">
                ← กลับหน้า Dashboard
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-sm">
                <p class="font-semibold mb-1">ไม่สามารถทำรายการเบิกได้:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="outbound-form" method="POST" action="{{ route('outbound.store') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-5">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่เอกสารเบิกออก *</label>
                    <input type="text" name="document_no" value="{{ old('document_no', $suggestedDocNo) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่อ้างอิง (WO / ใบเบิก)</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" placeholder="เช่น WO-2026-088"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุ</label>
                    <input type="text" name="note" value="{{ old('note') }}" placeholder="เช่น เบิกใช้งานหน้างาน"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">รายการสินค้าที่ต้องการเบิก</h2>
                        <p class="text-xs text-slate-500">เพิ่มแถวได้เอง หรือกด "เพิ่มลงบิล" จากตาราง FEFO ด้านล่าง</p>
                    </div>
                    <button type="button" id="add-outbound-row"
                        class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-xs font-semibold">
                        + เพิ่มรายการ
                    </button>
                </div>

                <div id="outbound-rows" class="space-y-2.5">
                    @foreach($oldItems as $idx => $row)
                        <div class="outbound-row grid grid-cols-1 md:grid-cols-12 gap-3 items-end border border-slate-200 rounded-xl p-3.5 bg-slate-50/70">
                            <div class="md:col-span-8">
                                <label class="block text-[11px] font-medium text-slate-600 mb-1">รายการสต็อก (คลัง / พิกัด / ล็อต) *</label>
                                <select name="items[{{ $idx }}][stock_id]" required
                                    class="outbound-stock-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">-- เลือกรายการสต็อกคงเหลือ --</option>
                                    @foreach($availableStocks as $st)
                                        <option value="{{ $st->id }}" data-max="{{ $st->quantity }}" @selected(($row['stock_id'] ?? '') == $st->id)>
                                            [{{ $st->product?->sku }}] {{ $st->product?->name }}
                                            | Bin: {{ $st->location?->code ?? '-' }}
                                            | Lot: {{ $st->lot?->lot_number ?? '-' }}
                                            | EXP: {{ $st->lot?->expired_at ? $st->lot->expired_at->format('d/m/Y') : '-' }}
                                            | คงเหลือ: {{ $st->quantity }} {{ $st->product?->unit }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-medium text-slate-600 mb-1">จำนวนเบิก *</label>
                                <input type="number" name="items[{{ $idx }}][quantity]" min="1" value="{{ $row['quantity'] ?? 1 }}" required
                                    class="outbound-qty-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            </div>
                            <div class="md:col-span-2 flex justify-end">
                                <button type="button" onclick="removeOutboundRow(this)"
                                    class="w-full md:w-auto px-3 py-2 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium">
                                    ลบ
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                    ยกเลิก
                </a>
                <button id="outbound-submit-btn" type="submit" class="px-5 py-2 rounded-lg bg-orange-600 hover:bg-orange-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold shadow-sm">
                    ยืนยันการเบิกทั้งหมด
                </button>
            </div>
        </form>

        <!-- ตารางแนะนำลำดับ FEFO -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-slate-800">รายการสต็อกคงเหลือเรียงตามลำดับ FEFO</h2>
                    <p class="text-xs text-slate-500">กด "เพิ่มลงบิล" เพื่อเติมรายการลงฟอร์มเบิกด้านบน</p>
                </div>

                <form method="GET" action="{{ route('outbound.create') }}" class="flex flex-wrap items-center gap-2">
                    <select name="warehouse_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <option value="">ทุกคลัง</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" @selected($selectedWarehouseId == $wh->id)>{{ $wh->code }}</option>
                        @endforeach
                    </select>

                    <select name="product_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <option value="">ทุกสินค้า</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}" @selected($selectedProductId == $prod->id)>{{ $prod->sku }} - {{ $prod->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-3 px-4">สินค้า</th>
                            <th class="py-3 px-4">คลัง / พิกัด</th>
                            <th class="py-3 px-4">ล็อต / วันหมดอายุ</th>
                            <th class="py-3 px-4 text-right">คงเหลือ</th>
                            <th class="py-3 px-4 text-center">เพิ่มลงบิล</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($availableStocks as $st)
                            <tr>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900">{{ $st->product?->name }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $st->product?->sku }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs text-slate-600">
                                    <div>{{ $st->warehouse?->code }}</div>
                                    <div class="font-mono">Bin: {{ $st->location?->code ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    <div class="font-mono text-slate-800">{{ $st->lot?->lot_number ?? '-' }}</div>
                                    @if($st->lot?->expired_at)
                                        <div class="text-rose-600 font-medium">EXP: {{ $st->lot->expired_at->format('d/m/Y') }}</div>
                                    @else
                                        <div class="text-slate-400">ไม่มีวันหมดอายุ</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900">
                                    {{ number_format($st->quantity) }} {{ $st->product?->unit }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <button type="button"
                                        onclick="addStockToOutbound({{ $st->id }}, {{ $st->quantity }})"
                                        class="px-3 py-1 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-xs font-medium">
                                        เพิ่มลงบิล
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-500">ไม่มีสต็อกคงเหลือตามเงื่อนไขที่เลือก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        let outboundIndex = {{ count($oldItems) }};

        const stockOptionsHtml = `{!! collect($availableStocks)->map(function($st) {
            $label = '['.e($st->product?->sku).'] '.e($st->product?->name)
                .' | Bin: '.e($st->location?->code ?? '-')
                .' | Lot: '.e($st->lot?->lot_number ?? '-')
                .' | EXP: '.e($st->lot?->expired_at ? $st->lot->expired_at->format('d/m/Y') : '-')
                .' | คงเหลือ: '.$st->quantity.' '.e($st->product?->unit);
            return '<option value="'.$st->id.'" data-max="'.$st->quantity.'">'.$label.'</option>';
        })->implode('') !!}`;

        function buildOutboundRow(index, stockId = '', qty = 1) {
            const div = document.createElement('div');
            div.className = 'outbound-row grid grid-cols-1 md:grid-cols-12 gap-3 items-end border border-slate-200 rounded-xl p-3.5 bg-slate-50/70';
            div.innerHTML = `
                <div class="md:col-span-8">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">รายการสต็อก (คลัง / พิกัด / ล็อต) *</label>
                    <select name="items[${index}][stock_id]" required class="outbound-stock-select w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- เลือกรายการสต็อกคงเหลือ --</option>${stockOptionsHtml}
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-600 mb-1">จำนวนเบิก *</label>
                    <input type="number" name="items[${index}][quantity]" min="1" value="${qty}" required class="outbound-qty-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div class="md:col-span-2 flex justify-end">
                    <button type="button" onclick="removeOutboundRow(this)" class="w-full md:w-auto px-3 py-2 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-medium">ลบ</button>
                </div>
            `;
            if (stockId !== '') {
                div.querySelector('.outbound-stock-select').value = String(stockId);
            }
            return div;
        }

        document.getElementById('add-outbound-row').addEventListener('click', () => {
            document.getElementById('outbound-rows').appendChild(buildOutboundRow(outboundIndex++, '', 1));
        });

        function addStockToOutbound(stockId, maxQty) {
            const container = document.getElementById('outbound-rows');
            const selects = Array.from(container.querySelectorAll('.outbound-stock-select'));

            // ถ้าแถวแรกยังว่างอยู่ ให้เติมแถวแรกเลย
            if (selects.length === 1 && selects[0].value === '') {
                selects[0].value = String(stockId);
                const qtyInput = container.querySelector('.outbound-qty-input');
                qtyInput.max = maxQty;
                return;
            }

            // ถ้ามี stock_id นี้ในบิลอยู่แล้ว ไม่สร้างแถวซ้ำ
            const existing = selects.find(s => s.value === String(stockId));
            if (existing) {
                existing.closest('.outbound-row').classList.add('ring-2', 'ring-emerald-400');
                setTimeout(() => existing.closest('.outbound-row').classList.remove('ring-2', 'ring-emerald-400'), 900);
                return;
            }

            const row = buildOutboundRow(outboundIndex++, stockId, 1);
            row.querySelector('.outbound-qty-input').max = maxQty;
            container.appendChild(row);
        }

        function removeOutboundRow(btn) {
            const container = document.getElementById('outbound-rows');
            if (container.children.length <= 1) {
                alert('ต้องมีอย่างน้อย 1 รายการครับ');
                return;
            }
            btn.closest('.outbound-row').remove();
        }

        const outboundForm = document.getElementById('outbound-form');
        const outboundSubmitBtn = document.getElementById('outbound-submit-btn');
        outboundForm.addEventListener('submit', () => {
            if (outboundSubmitBtn.disabled) {
                return;
            }
            outboundSubmitBtn.disabled = true;
            outboundSubmitBtn.textContent = 'กำลังบันทึก...';
        });
    </script>
</body>
</html>