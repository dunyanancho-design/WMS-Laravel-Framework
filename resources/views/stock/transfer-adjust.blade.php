<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ย้ายพิกัด / ปรับยอดสต็อก — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <x-navbar />

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">ย้ายพิกัด & ปรับยอดตรวจนับ (Transfer & Adjustment)</h1>
                <p class="text-sm text-slate-500">ย้ายสินค้าข้าม Bin (transfer_out / transfer_in) และปรับยอดตามผลตรวจนับจริง (adjust)</p>
            </div>

            <form method="GET" action="{{ route('stock.transfer-adjust') }}" class="flex items-center gap-2">
                <select name="warehouse_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    <option value="">ทุกคลังสินค้า</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" @selected($selectedWarehouseId == $wh->id)>{{ $wh->code }} - {{ $wh->name }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl p-4 text-sm">
                <p class="font-semibold mb-1">ไม่สามารถทำรายการได้:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- ฟอร์ม 1: ย้ายพิกัด (Bin Transfer) -->
            <form id="transfer-form" method="POST" action="{{ route('stock.transfer') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

                <div class="border-b border-slate-100 pb-3">
                    <h2 class="font-semibold text-slate-900">1. ย้ายพิกัดจัดเก็บ (Bin Transfer)</h2>
                    <p class="text-xs text-slate-500">ย้ายสินค้าและล็อตเดิมไปยังพิกัดใหม่ในคลังเดียวกัน</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่เอกสาร *</label>
                        <input type="text" name="document_no" value="{{ old('document_no', $suggestedTransferDoc) }}" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">อ้างอิง</label>
                        <input type="text" name="reference" value="{{ old('reference') }}" placeholder="เช่น RELOC-01"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">สต็อกต้นทาง *</label>
                    <select name="source_stock_id" id="transfer_source_stock_id" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- เลือกรายการสต็อกต้นทาง --</option>
                        @foreach($stocks as $st)
                            <option value="{{ $st->id }}" @selected(old('source_stock_id') == $st->id)>
                                [{{ $st->warehouse?->code }}] {{ $st->product?->sku }} - {{ $st->product?->name }}
                                | Bin: {{ $st->location?->code ?? '-' }}
                                | Lot: {{ $st->lot?->lot_number ?? '-' }}
                                | คงเหลือ: {{ $st->quantity }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">พิกัดปลายทาง (Bin)</label>
                        <select name="to_location_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">-- ไม่ระบุพิกัดเฉพาะ --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" @selected(old('to_location_id') == $loc->id)>
                                    [{{ $loc->warehouse?->code }}] {{ $loc->code }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">จำนวนที่ย้าย *</label>
                        <input type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุ</label>
                    <input type="text" name="note" value="{{ old('note') }}" placeholder="เหตุผลในการย้ายพิกัด"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button id="transfer-submit-btn" type="submit" class="w-full py-2.5 rounded-lg bg-sky-600 hover:bg-sky-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold">
                    ยืนยันการย้ายพิกัด
                </button>
            </form>

            <!-- ฟอร์ม 2: ปรับยอดตรวจนับ (Stock Adjustment) -->
            <form id="adjust-form" method="POST" action="{{ route('stock.adjust') }}" class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">

                <div class="border-b border-slate-100 pb-3">
                    <h2 class="font-semibold text-slate-900">2. ปรับยอดตรวจนับ (Stock Adjustment)</h2>
                    <p class="text-xs text-slate-500">ตั้งยอดคงเหลือใหม่ตามผลตรวจนับจริง หรือปรับผลต่าง (+/-)</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">เลขที่เอกสาร *</label>
                        <input type="text" name="document_no" value="{{ old('document_no', $suggestedAdjustDoc) }}" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">อ้างอิง</label>
                        <input type="text" name="reference" value="{{ old('reference') }}" placeholder="เช่น COUNT-2026-12"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">เลือกรายการสต็อก *</label>
                    <select name="stock_id" id="adjust_stock_id" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">-- เลือกรายการสต็อก --</option>
                        @foreach($stocks as $st)
                            <option value="{{ $st->id }}" @selected(old('stock_id') == $st->id)>
                                [{{ $st->warehouse?->code }}] {{ $st->product?->sku }} - {{ $st->product?->name }}
                                | Bin: {{ $st->location?->code ?? '-' }}
                                | Lot: {{ $st->lot?->lot_number ?? '-' }}
                                | คงเหลือ: {{ $st->quantity }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">โหมดการปรับยอด *</label>
                        <select name="mode" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="set" @selected(old('mode', 'set') === 'set')>ตั้งยอดคงเหลือใหม่ (นับได้เท่าไหร่)</option>
                            <option value="delta" @selected(old('mode') === 'delta')>ปรับผลต่าง (+/- เช่น -2 หรือ +5)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">จำนวน *</label>
                        <input type="number" name="quantity" value="{{ old('quantity', 0) }}" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">หมายเหตุ / สาเหตุ</label>
                    <input type="text" name="note" value="{{ old('note') }}" placeholder="เช่น ชำรุด / ตรวจนับประจำเดือน"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button id="adjust-submit-btn" type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 hover:bg-slate-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold">
                    ยืนยันการปรับยอดสต็อก
                </button>
            </form>
        </div>

        <!-- ตารางสต็อกปัจจุบันสำหรับเลือกใช้งานเร็ว -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-800">รายการสต็อกปัจจุบัน</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="py-3 px-4">คลัง / Bin</th>
                            <th class="py-3 px-4">สินค้า</th>
                            <th class="py-3 px-4">Lot</th>
                            <th class="py-3 px-4 text-right">คงเหลือ</th>
                            <th class="py-3 px-4 text-center">เลือกทำรายการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stocks as $st)
                            <tr>
                                <td class="py-3 px-4 text-xs">
                                    <div class="font-semibold">{{ $st->warehouse?->code }}</div>
                                    <div class="font-mono text-slate-600">{{ $st->location?->code ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-900">{{ $st->product?->name }}</div>
                                    <div class="text-xs text-slate-500 font-mono">{{ $st->product?->sku }}</div>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs">{{ $st->lot?->lot_number ?? '-' }}</td>
                                <td class="py-3 px-4 text-right font-bold">{{ number_format($st->quantity) }}</td>
                                <td class="py-3 px-4 text-center space-x-1">
                                    <button type="button" onclick="pickForTransfer({{ $st->id }})"
                                        class="px-2.5 py-1 rounded-lg bg-sky-100 text-sky-800 hover:bg-sky-200 text-xs font-medium">
                                        ย้าย
                                    </button>
                                    <button type="button" onclick="pickForAdjust({{ $st->id }}, {{ $st->quantity }})"
                                        class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-800 hover:bg-slate-300 text-xs font-medium">
                                        ปรับยอด
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-500">ไม่มีข้อมูลสต็อก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        function pickForTransfer(stockId) {
            document.getElementById('transfer_source_stock_id').value = String(stockId);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function pickForAdjust(stockId, currentQty) {
            document.getElementById('adjust_stock_id').value = String(stockId);
            const qtyInput = document.querySelector('form[action="{{ route('stock.adjust') }}"] input[name="quantity"]');
            if (qtyInput) {
                qtyInput.value = currentQty;
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function bindSubmitLock(formId, btnId) {
            const form = document.getElementById(formId);
            const btn = document.getElementById(btnId);
            if (!form || !btn) {
                return;
            }
            form.addEventListener('submit', () => {
                if (btn.disabled) {
                    return;
                }
                btn.disabled = true;
                btn.textContent = 'กำลังบันทึก...';
            });
        }

        bindSubmitLock('transfer-form', 'transfer-submit-btn');
        bindSubmitLock('adjust-form', 'adjust-submit-btn');
    </script>
</body>
</html>