<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รับเข้าสินค้า (Inbound) — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <x-navbar />

    @php
        $oldItems = old('items', [[
            'product_id'      => '',
            'location_id'     => '',
            'quantity'        => 1,
            'unit_cost'       => '',
            'lot_number'      => '',
            'manufactured_at' => '',
            'expired_at'      => '',
        ]]);
    @endphp

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h1 class="text-xl font-bold text-slate-900">รับเข้าสินค้า (Inbound / Goods Receipt)</h1>
                <p class="text-sm text-slate-500">รองรับหลายรายการใน 1 เอกสาร • แยกพิกัด (Bin) และ Lot/Expiry</p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs sm:text-sm text-slate-600 hover:text-slate-900 font-medium">
                ← กลับหน้า Dashboard
            </a>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-sm">
                <p class="font-semibold mb-1">กรุณาตรวจสอบข้อมูลให้ครบถ้วน:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="inbound-form" method="POST" action="{{ route('inbound.store') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-6">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

            <!-- ส่วนหัวเอกสาร -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่เอกสารรับเข้า *</label>
                    <input type="text" name="document_no" value="{{ old('document_no', $suggestedDocNo) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">คลังสินค้า *</label>
                    <select name="warehouse_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500">
                        <option value="">-- เลือกคลังสินค้า --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" @selected(old('warehouse_id') == $wh->id)>
                                {{ $wh->code }} - {{ $wh->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">วันที่รับเข้า</label>
                    <input type="date" name="received_at" value="{{ old('received_at', now()->toDateString()) }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่อ้างอิง (PO / ใบส่งของ)</label>
                    <input type="text" name="reference" value="{{ old('reference') }}" placeholder="เช่น PO-2026-205"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <!-- รายการสินค้า (Dynamic Rows) -->
            <div class="border-t border-slate-100 pt-5 space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">รายการสินค้ารับเข้า</h2>
                        <p class="text-xs text-slate-500">กดปุ่มเพิ่มรายการเพื่อรับเข้าหลาย SKU หรือหลายล็อตในบิลเดียว</p>
                    </div>
                    <button type="button" id="add-inbound-row"
                        class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-xs font-semibold">
                        + เพิ่มรายการ
                    </button>
                </div>

                <div id="inbound-rows" class="space-y-3">
                    @foreach($oldItems as $idx => $row)
                        <div class="inbound-row border border-slate-200 rounded-xl p-4 bg-slate-50/70 space-y-3" data-index="{{ $idx }}">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700 row-label">รายการที่ #{{ $idx + 1 }}</span>
                                <button type="button" onclick="removeInboundRow(this)"
                                    class="text-xs text-rose-600 hover:text-rose-800 font-medium">
                                    ลบรายการ
                                </button>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                <div class="md:col-span-5">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">สินค้า *</label>
                                    <select name="items[{{ $idx }}][product_id]" required
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="">-- เลือกสินค้า --</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}" @selected(($row['product_id'] ?? '') == $prod->id)>
                                                [{{ $prod->sku }}] {{ $prod->name }} ({{ $prod->unit }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-3">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">พิกัด (Bin)</label>
                                    <select name="items[{{ $idx }}][location_id]"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="">-- ไม่ระบุ --</option>
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc->id }}" @selected(($row['location_id'] ?? '') == $loc->id)>
                                                {{ $loc->code }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">จำนวน *</label>
                                    <input type="number" name="items[{{ $idx }}][quantity]" min="1" value="{{ $row['quantity'] ?? 1 }}" required
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>

                                <div class="md:col-span-2">
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">ต้นทุน/หน่วย</label>
                                    <input type="number" step="0.01" min="0" name="items[{{ $idx }}][unit_cost]" value="{{ $row['unit_cost'] ?? '' }}" placeholder="อัตโนมัติ"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">Lot Number</label>
                                    <input type="text" name="items[{{ $idx }}][lot_number]" list="existing-lots" value="{{ $row['lot_number'] ?? '' }}" placeholder="เช่น LOT-202612-09"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">วันที่ผลิต (MFG)</label>
                                    <input type="date" name="items[{{ $idx }}][manufactured_at]" value="{{ $row['manufactured_at'] ?? '' }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600 mb-1">วันหมดอายุ (EXP)</label>
                                    <input type="date" name="items[{{ $idx }}][expired_at]" value="{{ $row['expired_at'] ?? '' }}"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <datalist id="existing-lots">
                    @foreach($lots as $lot)
                        <option value="{{ $lot->lot_number }}">{{ $lot->product?->sku }}</option>
                    @endforeach
                </datalist>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุ</label>
                <textarea name="note" rows="2" placeholder="รายละเอียดเพิ่มเติม..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-emerald-500">{{ old('note') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                    ยกเลิก
                </a>
                <button id="inbound-submit-btn" type="submit" class="px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold shadow-sm">
                    บันทึกรับเข้าทั้งหมด
                </button>
            </div>
        </form>
    </main>

    <script>
        let inboundIndex = {{ count($oldItems) }};

        const productOptionsHtml = `{!! collect($products)->map(fn($p) => '<option value="'.$p->id.'">['.e($p->sku).'] '.e($p->name).' ('.e($p->unit).')</option>')->implode('') !!}`;
        const locationOptionsHtml = `{!! collect($locations)->map(fn($l) => '<option value="'.$l->id.'">'.e($l->code).'</option>')->implode('') !!}`;

        document.getElementById('add-inbound-row').addEventListener('click', () => {
            const i = inboundIndex++;
            const container = document.getElementById('inbound-rows');
            const div = document.createElement('div');
            div.className = 'inbound-row border border-slate-200 rounded-xl p-4 bg-slate-50/70 space-y-3';
            div.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-700 row-label">รายการที่ #${container.children.length + 1}</span>
                    <button type="button" onclick="removeInboundRow(this)" class="text-xs text-rose-600 hover:text-rose-800 font-medium">ลบรายการ</button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                    <div class="md:col-span-5">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">สินค้า *</label>
                        <select name="items[${i}][product_id]" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">-- เลือกสินค้า --</option>${productOptionsHtml}
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">พิกัด (Bin)</label>
                        <select name="items[${i}][location_id]" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">-- ไม่ระบุ --</option>${locationOptionsHtml}
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">จำนวน *</label>
                        <input type="number" name="items[${i}][quantity]" min="1" value="1" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">ต้นทุน/หน่วย</label>
                        <input type="number" step="0.01" min="0" name="items[${i}][unit_cost]" placeholder="อัตโนมัติ" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">Lot Number</label>
                        <input type="text" name="items[${i}][lot_number]" list="existing-lots" placeholder="เช่น LOT-202612-09" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">วันที่ผลิต (MFG)</label>
                        <input type="date" name="items[${i}][manufactured_at]" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 mb-1">วันหมดอายุ (EXP)</label>
                        <input type="date" name="items[${i}][expired_at]" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    </div>
                </div>
            `;
            container.appendChild(div);
            refreshInboundLabels();
        });

        function removeInboundRow(btn) {
            const container = document.getElementById('inbound-rows');
            if (container.children.length <= 1) {
                alert('ต้องมีอย่างน้อย 1 รายการครับ');
                return;
            }
            btn.closest('.inbound-row').remove();
            refreshInboundLabels();
        }

        function refreshInboundLabels() {
            document.querySelectorAll('#inbound-rows .row-label').forEach((el, idx) => {
                el.textContent = `รายการที่ #${idx + 1}`;
            });
        }

        const inboundForm = document.getElementById('inbound-form');
        const inboundSubmitBtn = document.getElementById('inbound-submit-btn');
        inboundForm.addEventListener('submit', () => {
            if (inboundSubmitBtn.disabled) {
                return;
            }
            inboundSubmitBtn.disabled = true;
            inboundSubmitBtn.textContent = 'กำลังบันทึก...';
        });
    </script>
</body>
</html>