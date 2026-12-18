<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สร้างและพิมพ์ป้าย QR / Barcode — Laravel WMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @media print {
            body {
                background: #ffffff !important;
            }
            .no-print {
                display: none !important;
            }
            .print-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
                gap: 10px !important;
            }
            .label-card {
                break-inside: avoid;
                page-break-inside: avoid;
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen">
    <div class="no-print">
        <x-navbar />
    </div>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">สร้างและพิมพ์ป้ายฉลาก QR Code</h1>
                <p class="text-sm text-slate-500">เลือกประเภทรายการ กำหนดจำนวนดวง แล้วสั่งพิมพ์ป้ายสินค้า ล็อต หรือพิกัดจัดเก็บ</p>
            </div>
            <button type="button" onclick="window.print()"
                class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-slate-900 hover:bg-slate-700 text-white text-sm font-semibold shadow-sm">
                พิมพ์ป้ายฉลาก ({{ $labels->count() }} ดวง)
            </button>
        </div>

        <!-- Controls -->
        <form method="GET" action="{{ route('labels.index') }}" class="no-print bg-white rounded-xl shadow-sm border border-slate-200 p-5 space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">ประเภทป้าย</label>
                    <select name="type" onchange="this.form.submit()" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="product" @selected($type === 'product')>สินค้า (Product SKU)</option>
                        <option value="lot" @selected($type === 'lot')>ล็อตสินค้า (Lot / EXP)</option>
                        <option value="location" @selected($type === 'location')>พิกัดจัดเก็บ (Bin Location)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">ค้นหา</label>
                    <input type="text" name="q" value="{{ $search }}" placeholder="SKU / Lot / Bin..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">จำนวนดวงต่อรายการ</label>
                    <input type="number" name="copies" min="1" max="24" value="{{ $copies }}"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div class="flex items-end gap-2">
                    <a href="{{ route('labels.index', ['type' => $type]) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-xs text-slate-600 hover:bg-slate-50">
                        ล้าง
                    </a>
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                        สร้างป้าย
                    </button>
                </div>
            </div>

            <!-- เลือกรายการเฉพาะ (ถ้าไม่เลือกจะแสดงรายการที่ค้นหาสูงสุด 20 รายการ) -->
            <div class="border-t border-slate-100 pt-3">
                <p class="text-xs font-medium text-slate-600 mb-2">เลือกรายการเฉพาะที่ต้องการพิมพ์ (เว้นว่างเพื่อพิมพ์ทั้งหมดที่กรอง):</p>
                <div class="flex flex-wrap gap-2 max-h-36 overflow-y-auto pr-1">
                    @if($type === 'lot')
                        @foreach($lots as $lot)
                            <label class="inline-flex items-center gap-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
                                <input type="checkbox" name="selected[]" value="{{ $lot->id }}" @checked(in_array((string) $lot->id, array_map('strval', (array) $selected), true)) class="rounded border-slate-300">
                                <span class="font-mono">{{ $lot->lot_number }}</span>
                                <span class="text-slate-500">({{ $lot->product?->sku }})</span>
                            </label>
                        @endforeach
                    @elseif($type === 'location')
                        @foreach($locations as $loc)
                            <label class="inline-flex items-center gap-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
                                <input type="checkbox" name="selected[]" value="{{ $loc->id }}" @checked(in_array((string) $loc->id, array_map('strval', (array) $selected), true)) class="rounded border-slate-300">
                                <span class="font-mono">{{ $loc->code }}</span>
                            </label>
                        @endforeach
                    @else
                        @foreach($products as $prod)
                            <label class="inline-flex items-center gap-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 cursor-pointer">
                                <input type="checkbox" name="selected[]" value="{{ $prod->id }}" @checked(in_array((string) $prod->id, array_map('strval', (array) $selected), true)) class="rounded border-slate-300">
                                <span class="font-mono">{{ $prod->sku }}</span>
                                <span class="text-slate-500">{{ \Illuminate\Support\Str::limit($prod->name, 24) }}</span>
                            </label>
                        @endforeach
                    @endif
                </div>
            </div>
        </form>

        <!-- Labels Preview / Print Grid -->
        <div class="print-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($labels as $idx => $label)
                <div class="label-card bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex items-center gap-4">
                    <div id="qr-{{ $idx }}" class="w-24 h-24 shrink-0 flex items-center justify-center bg-white" data-payload="{{ $label['payload'] }}"></div>
                    <div class="min-w-0 flex-1">
                        <span class="inline-block text-[10px] font-bold tracking-wider uppercase px-2 py-0.5 rounded bg-slate-900 text-white">
                            {{ $label['tag'] }}
                        </span>
                        <div class="font-mono text-base font-bold text-slate-900 mt-1 truncate">
                            {{ $label['code'] }}
                        </div>
                        <div class="text-xs font-medium text-slate-700 truncate">
                            {{ $label['title'] }}
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5 truncate">
                            {{ $label['subtitle'] }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500 text-sm">
                    ไม่พบรายการสำหรับสร้างป้ายฉลาก
                </div>
            @endforelse
        </div>
    </main>

    <script>
        document.querySelectorAll('[id^="qr-"]').forEach((el) => {
            const payload = el.getAttribute('data-payload') || '';
            new QRCode(el, {
                text: payload,
                width: 92,
                height: 92,
                correctLevel: QRCode.CorrectLevel.M
            });
        });
    </script>
</body>
</html>