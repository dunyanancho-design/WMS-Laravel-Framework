@php
    $navItems = [
        [
            'label'   => 'Dashboard',
            'route'   => 'dashboard',
            'pattern' => 'dashboard',
        ],
        [
            'label'   => 'รับเข้าสินค้า',
            'route'   => 'inbound.create',
            'pattern' => 'inbound.*',
        ],
        [
            'label'   => 'เบิกสินค้าออก',
            'route'   => 'outbound.create',
            'pattern' => 'outbound.*',
        ],
        [
            'label'   => 'ย้ายพิกัด / ปรับยอด',
            'route'   => 'stock.transfer-adjust',
            'pattern' => 'stock.*',
        ],
        [
            'label'   => 'ข้อมูลหลัก',
            'route'   => 'master.index',
            'pattern' => 'master.*',
        ],
        [
            'label'   => 'ยอดคงเหลือ & Lot',
            'route'   => 'inventory.index',
            'pattern' => 'inventory.*',
        ],
        [
            'label'   => 'ประวัติสต็อก',
            'route'   => 'movements.index',
            'pattern' => 'movements.*',
        ],
        [
            'label'   => 'พิมพ์ป้าย QR',
            'route'   => 'labels.index',
            'pattern' => 'labels.*',
        ],
    ];

    if (\Illuminate\Support\Facades\Gate::allows('manage-users')) {
        $navItems[] = [
            'label'   => 'จัดการผู้ใช้',
            'route'   => 'admin.users.index',
            'pattern' => 'admin.users.*',
        ];
    }
@endphp

<header class="bg-slate-900 text-white shadow sticky top-0 z-30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="h-16 flex items-center justify-between gap-4">
            <!-- Brand -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 shrink-0">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-emerald-500 text-slate-950 font-bold">
                    WM
                </span>
                <div>
                    <div class="text-base font-semibold leading-tight">Laravel WMS</div>
                    <div class="text-[11px] text-slate-400 hidden sm:block">FEFO • Lot Tracking • Bin Location</div>
                </div>
            </a>

            <!-- Desktop Navigation -->
            <nav class="hidden lg:flex items-center gap-1 overflow-x-auto">
                @foreach($navItems as $item)
                    @php
                        $isActive = request()->routeIs($item['pattern']);
                        $hasRoute = \Illuminate\Support\Facades\Route::has($item['route']);
                        $url = $hasRoute ? route($item['route']) : '#';
                    @endphp
                    <a href="{{ $url }}"
                        @unless($hasRoute)
                            onclick="event.preventDefault(); alert('เมนู «{{ $item['label'] }}» กำลังจะสร้างในลำดับถัดไปครับ');"
                        @endunless
                        class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition {{ $isActive ? 'bg-emerald-500 text-slate-950 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }} {{ ! $hasRoute ? 'opacity-70' : '' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <!-- Right Slot -->
            <div class="flex items-center gap-2 shrink-0">
                @isset($rightSlot)
                    {{ $rightSlot }}
                @endisset

                @auth
                    <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-2">
                        @csrf
                        <span class="hidden xl:inline text-[11px] text-slate-400 max-w-[10rem] truncate">{{ auth()->user()->name }}</span>
                        <button type="submit"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium text-slate-300 border border-slate-700 hover:bg-slate-800 hover:text-white">
                            ออกจากระบบ
                        </button>
                    </form>
                @endauth

                <button type="button" onclick="document.getElementById('mobile-nav').classList.toggle('hidden')"
                    class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white"
                    aria-label="เปิดปิดเมนู">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Navigation -->
        <div id="mobile-nav" class="hidden lg:hidden pb-4 pt-2 border-t border-slate-800">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                @foreach($navItems as $item)
                    @php
                        $isActive = request()->routeIs($item['pattern']);
                        $hasRoute = \Illuminate\Support\Facades\Route::has($item['route']);
                        $url = $hasRoute ? route($item['route']) : '#';
                    @endphp
                    <a href="{{ $url }}"
                        @unless($hasRoute)
                            onclick="event.preventDefault(); alert('เมนู «{{ $item['label'] }}» กำลังจะสร้างในลำดับถัดไปครับ');"
                        @endunless
                        class="px-3 py-2 rounded-lg text-xs font-medium text-center {{ $isActive ? 'bg-emerald-500 text-slate-950 font-semibold' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</header>

@if (session('status'))
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4">
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-3 text-sm font-medium flex items-center justify-between">
            <span>{{ session('status') }}</span>
            <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs font-bold">✕</button>
        </div>
    </div>
@endif