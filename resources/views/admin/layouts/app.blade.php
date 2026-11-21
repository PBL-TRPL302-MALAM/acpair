<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'AcPair Admin') — Portal Manajemen Servis AC</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #F8FAFC;
            color: #0F172A;
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-900 antialiased min-h-screen flex">
    @php
        $adminNama = session('admin_nama', 'Administrator');
        $adminUsername = session('admin_username', 'admin');
        $initials = collect(explode(' ', trim($adminNama)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
            ->implode('') ?: 'AD';
        $sidebarTeknisiCount = \Illuminate\Support\Facades\DB::table('teknisi')->count();
        $sidebarPendingTeknisi = \Illuminate\Support\Facades\DB::table('teknisi')->where('status_verifikasi', 'menunggu')->count();
    @endphp

    <!-- Fixed Left Sidebar (w-64) -->
    <aside class="w-64 bg-white border-r border-[#E2E8F0] fixed inset-y-0 left-0 z-30 flex flex-col justify-between">
        <div>
            <!-- Logo Brand Header -->
            <div class="h-16 px-6 flex items-center gap-3 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-[#EBF4FF] border border-blue-200 flex items-center justify-center text-[#0B63B8] shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m9-9H3m15.364-6.364l-12.728 12.728m0-12.728l12.728 12.728"/>
                    </svg>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="text-[18px] font-extrabold tracking-tight text-[#0B63B8]">
                    AcPair Admin
                </a>
            </div>

            <!-- Navigation Menu -->
            <nav class="p-3.5 space-y-1">
                @php
                    $navItems = [
                        [
                            'label' => 'Dashboard',
                            'route' => 'admin.dashboard',
                            'active' => request()->routeIs('admin.dashboard'),
                            'badge' => null,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
                        ],
                        [
                            'label' => 'Teknisi',
                            'route' => 'admin.teknisi.index',
                            'active' => request()->routeIs('admin.teknisi.*'),
                            'badge' => $sidebarTeknisiCount,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
                        ],
                        [
                            'label' => 'Pelanggan',
                            'route' => 'admin.pelanggan.index',
                            'active' => request()->routeIs('admin.pelanggan.*'),
                            'badge' => null,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                        ],
                        [
                            'label' => 'Pesanan',
                            'route' => 'admin.pesanan.index',
                            'active' => request()->routeIs('admin.pesanan.*'),
                            'badge' => null,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>',
                        ],
                        [
                            'label' => 'Layanan & Harga',
                            'route' => 'admin.layanan.index',
                            'active' => request()->routeIs('admin.layanan.*'),
                            'badge' => null,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>',
                        ],
                        [
                            'label' => 'Transaksi',
                            'route' => 'admin.transaksi.index',
                            'active' => request()->routeIs('admin.transaksi.*'),
                            'badge' => null,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>',
                        ],
                        [
                            'label' => 'Laporan',
                            'route' => 'admin.laporan.index',
                            'active' => request()->routeIs('admin.laporan.*'),
                            'badge' => null,
                            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
                        ],
                    ];
                @endphp

                @foreach ($navItems as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="group flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[13.5px] font-semibold transition-all {{ $item['active'] ? 'bg-[#EBF4FF] text-[#0B63B8] border-l-4 border-[#0B63B8]' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ $item['active'] ? 'text-[#0B63B8]' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                {!! $item['icon'] !!}
                            </svg>
                            <span>{{ $item['label'] }}</span>
                        </div>
                        @if ($item['badge'] !== null)
                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ $item['active'] ? 'bg-[#0B63B8] text-white' : 'bg-slate-100 text-slate-600' }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        <!-- Bottom Admin Profile & Logout -->
        <div class="p-4 border-t border-[#E2E8F0] bg-white">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-[#EBF4FF] border border-blue-200 text-[#0B63B8] font-extrabold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ $adminNama }}</p>
                    <p class="text-[11px] font-medium text-slate-500 truncate">Operations Lead • {{ '@' . $adminUsername }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-red-600 hover:bg-red-50 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 ml-64 flex flex-col min-h-screen">
        <!-- Top White Header -->
        <header class="h-16 bg-white border-b border-[#E2E8F0] px-8 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-2">
                <h2 class="text-[15px] font-extrabold text-slate-900">
                    @yield('header_title', 'Dashboard')
                </h2>
            </div>

            <div class="flex items-center gap-4">
                <!-- Global / Page Search Form -->
                <form method="GET" action="@yield('search_action', url()->current())" class="relative w-80">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.85-5.15a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="@yield('search_placeholder', 'Cari tiket, pelanggan, teknisi...')"
                        class="w-full pl-10 pr-4 py-2 bg-[#F8FAFC] border border-[#E2E8F0] rounded-full text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-[#0B63B8] focus:bg-white transition"
                    >
                </form>

                <!-- Notification Bell -->
                <a
                    href="{{ route('admin.teknisi.index', ['filter' => 'menunggu']) }}"
                    title="{{ $sidebarPendingTeknisi }} Teknisi Menunggu Verifikasi"
                    class="relative w-9 h-9 rounded-full bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-center text-slate-600 hover:text-[#0B63B8] hover:border-blue-200 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($sidebarPendingTeknisi > 0)
                        <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                    @endif
                </a>
            </div>
        </header>

        <!-- Page Body -->
        <main class="flex-1 p-8">
            @if (session('success'))
                <div class="mb-6 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-6 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
