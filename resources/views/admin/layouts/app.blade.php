<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — AcPair Admin</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo_acpair.png') }}?v={{ @filemtime(public_path('logo_acpair.png')) ?: time() }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('logo_acpair.png') }}?v={{ @filemtime(public_path('logo_acpair.png')) ?: time() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/acpair-admin.css') }}?v={{ @filemtime(public_path('css/acpair-admin.css')) ?: time() }}">
</head>
<body class="bg-[#F8F7F4] text-[#2B2D42] antialiased min-h-screen">
    <a href="#main-content" class="ac-skip-link">Lewati ke konten utama</a>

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

        $navGroups = [
            [
                'heading' => 'Menu Utama',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'route' => 'admin.dashboard',
                        'active' => request()->routeIs('admin.dashboard'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>',
                    ],
                    [
                        'label' => 'Pesanan',
                        'route' => 'admin.pesanan.index',
                        'active' => request()->routeIs('admin.pesanan.*'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>',
                    ],
                    [
                        'label' => 'Teknisi',
                        'route' => 'admin.teknisi.index',
                        'active' => request()->routeIs('admin.teknisi.*'),
                        'badge' => $sidebarPendingTeknisi > 0 ? $sidebarPendingTeknisi . ' baru' : $sidebarTeknisiCount,
                        'badge_tone' => $sidebarPendingTeknisi > 0 ? 'sand' : 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/>',
                    ],
                    [
                        'label' => 'Pelanggan',
                        'route' => 'admin.pelanggan.index',
                        'active' => request()->routeIs('admin.pelanggan.*'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>',
                    ],
                ],
            ],
            [
                'heading' => 'Layanan & Keuangan',
                'items' => [
                    [
                        'label' => 'Layanan & Harga',
                        'route' => 'admin.layanan.index',
                        'active' => request()->routeIs('admin.layanan.*'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>',
                    ],
                    [
                        'label' => 'Transaksi',
                        'route' => 'admin.transaksi.index',
                        'active' => request()->routeIs('admin.transaksi.*'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/>',
                    ],
                    [
                        'label' => 'Laporan',
                        'route' => 'admin.laporan.index',
                        'active' => request()->routeIs('admin.laporan.*'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>',
                    ],
                    [
                        'label' => 'Pengaturan QRIS',
                        'route' => 'admin.qris.index',
                        'active' => request()->routeIs('admin.qris.*'),
                        'badge' => null,
                        'badge_tone' => 'neutral',
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75zM6.75 16.5h.75v.75h-.75v-.75zM16.5 6.75h.75v.75h-.75v-.75zM13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z"/>',
                    ],
                ],
            ],
        ];
    @endphp

    <!-- Mobile Backdrop Overlay -->
    <div id="acSidebarBackdrop" class="fixed inset-0 z-30 hidden bg-[#2B2D42]/35 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

    <!-- Responsive Left Sidebar (Soft Cream White #FFFFFF) -->
    <aside
        id="acSidebar"
        aria-label="Menu navigasi admin"
        class="fixed inset-y-0 left-0 z-40 w-[260px] bg-white border-r border-[#EAE7E1] flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out"
    >
        <!-- Top Brand & Navigation -->
        <div class="flex flex-col min-h-0 flex-1 overflow-y-auto">
            <!-- Brand Header -->
            <div class="h-16 px-5 flex items-center justify-between border-b border-[#EAE7E1] shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-[#E0F2FE] border border-[#38BDF8]/30 flex items-center justify-center p-1.5 shrink-0">
                        <img src="{{ asset('logo_acpair.png') }}" alt="Logo AcPair" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0">
                        <div class="text-[16px] font-extrabold tracking-tight text-[#2B2D42] leading-tight truncate">
                            AcPair
                        </div>
                        <div class="text-[11px] font-medium text-[#6E7385] leading-tight">
                            Panel Admin
                        </div>
                    </div>
                </a>

                <button
                    type="button"
                    data-drawer-close
                    aria-label="Tutup menu"
                    class="lg:hidden w-9 h-9 rounded-xl border border-[#EAE7E1] text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] flex items-center justify-center cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Groups -->
            <nav class="p-3.5 space-y-5">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-[#6E7385]">
                            {{ $group['heading'] }}
                        </p>
                        <div class="space-y-1">
                            @foreach ($group['items'] as $item)
                                <a
                                    href="{{ route($item['route']) }}"
                                    class="ac-nav-link {{ $item['active'] ? 'is-active' : '' }}"
                                    @if ($item['active']) aria-current="page" @endif
                                >
                                    <span class="flex items-center gap-3 min-w-0">
                                        <svg class="w-[18px] h-[18px] shrink-0 {{ $item['active'] ? 'text-[#0369A1]' : 'text-[#6E7385]' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24" aria-hidden="true">
                                            {!! $item['icon'] !!}
                                        </svg>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>

                                    @if ($item['badge'] !== null)
                                        @if ($item['badge_tone'] === 'sand')
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#FBF3EE] text-[#8A4A28] border border-[#E6B89C] shrink-0">
                                                {{ $item['badge'] }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $item['active'] ? 'bg-white text-[#0369A1]' : 'bg-[#F2F0EB] text-[#6E7385]' }} shrink-0">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
        </div>

        <!-- Bottom Admin Profile & Logout -->
        <div class="p-4 border-t border-[#EAE7E1] bg-white shrink-0">
            <a
                href="{{ route('admin.profile') }}"
                title="Buka Profil & Keamanan Admin"
                class="flex items-center justify-between gap-2.5 mb-3 p-2 rounded-xl border transition {{ request()->routeIs('admin.profile*') ? 'bg-[#E0F2FE]/60 border-[#38BDF8]/50' : 'border-transparent hover:bg-[#F8F7F4] hover:border-[#EAE7E1]' }}"
                @if (request()->routeIs('admin.profile*')) aria-current="page" @endif
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] font-bold text-xs flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-[13px] font-bold text-[#2B2D42] truncate">{{ $adminNama }}</p>
                        <p class="text-[11.5px] text-[#6E7385] truncate">Admin &middot; {{ '@' . $adminUsername }}</p>
                    </div>
                </div>
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('admin.profile*') ? 'text-[#0369A1]' : 'text-[#6E7385]' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </a>

            <form
                method="POST"
                action="{{ route('admin.logout') }}"
                data-confirm-title="Keluar dari AcPair Admin?"
                data-confirm-message="Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk membuka halaman admin."
                data-confirm-button="Ya, Keluar"
                data-confirm-tone="danger"
            >
                @csrf
                <button
                    type="submit"
                    class="w-full min-h-[40px] flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-[13px] font-semibold text-[#DC2626] bg-[#FEF2F2]/70 hover:bg-[#FEF2F2] border border-[#FECACA]/70 transition cursor-pointer"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area (Responsive: full width mobile, offset 260px on desktop) -->
    <div class="lg:pl-[260px] flex flex-col min-h-screen">
        <!-- Sticky Top Header -->
        <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur-sm border-b border-[#EAE7E1] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <!-- Mobile Menu Button -->
                <button
                    type="button"
                    data-drawer-open
                    aria-label="Buka menu navigasi"
                    class="lg:hidden inline-flex items-center gap-1.5 h-10 px-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-xs font-bold text-[#2B2D42] hover:bg-[#F2F0EB] transition cursor-pointer shrink-0"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                    <span>Menu</span>
                </button>

                <div class="text-[15px] font-bold text-[#2B2D42] truncate">
                    @yield('header_title', 'Dashboard')
                </div>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 flex-1 justify-end max-w-md">
                <!-- Simple Search Box -->
                <form method="GET" action="@yield('search_action', url()->current())" class="relative flex-1 max-w-xs">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-[#6E7385] pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                        </svg>
                    </span>
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="@yield('search_placeholder', 'Cari data...')"
                        aria-label="Pencarian"
                        class="w-full h-10 pl-10 {{ request('q') ? 'pr-9' : 'pr-4' }} rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[13px] text-[#2B2D42] placeholder-[#6E7385]/80 focus:outline-none focus:bg-white focus:border-[#38BDF8] focus:ring-2 focus:ring-[#38BDF8]/25 transition"
                    >
                    @if (request('q'))
                        <a
                            href="{{ url()->current() }}"
                            title="Hapus pencarian"
                            aria-label="Hapus pencarian"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#6E7385] hover:text-[#2B2D42]"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    @endif
                </form>

                <!-- Shortcut Verifikasi Teknisi -->
                <a
                    href="{{ route('admin.teknisi.index', ['filter' => 'menunggu']) }}"
                    title="{{ $sidebarPendingTeknisi > 0 ? $sidebarPendingTeknisi . ' teknisi menunggu verifikasi' : 'Tidak ada antrian verifikasi teknisi' }}"
                    aria-label="{{ $sidebarPendingTeknisi }} teknisi menunggu verifikasi"
                    class="relative inline-flex items-center justify-center gap-2 h-10 {{ $sidebarPendingTeknisi > 0 ? 'px-3 bg-[#FBF3EE] border-[#E6B89C] text-[#8A4A28] hover:bg-[#F5E5DA]' : 'w-10 bg-[#F8F7F4] border-[#EAE7E1] text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F2F0EB]' }} rounded-xl border transition shrink-0"
                >
                    <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                    </svg>
                    @if ($sidebarPendingTeknisi > 0)
                        <span class="text-xs font-bold tabular-nums">{{ $sidebarPendingTeknisi }}</span>
                    @endif
                </a>
            </div>
        </header>

        <!-- Main Workspace Body -->
        <main id="main-content" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto">
            <!-- Global Flash Messages -->
            @if (session('success'))
                <div data-alert-box data-auto-dismiss="5000" role="status" aria-live="polite" class="ac-alert ac-alert-success mb-6">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-[#059669] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert aria-label="Tutup pesan" class="text-[#065F46]/70 hover:text-[#065F46] p-1 -m-1 rounded-lg transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div data-alert-box role="alert" aria-live="assertive" class="ac-alert ac-alert-error mb-6">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-[#DC2626] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" data-dismiss-alert aria-label="Tutup pesan" class="text-[#991B1B]/70 hover:text-[#991B1B] p-1 -m-1 rounded-lg transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div data-alert-box role="alert" aria-live="assertive" class="ac-alert ac-alert-error mb-6">
                    <div class="flex items-start gap-2.5">
                        <svg class="w-5 h-5 text-[#DC2626] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                        </svg>
                        <div>
                            <div class="font-bold">Periksa kembali data yang Anda masukkan:</div>
                            <ul class="list-disc list-inside mt-1 space-y-0.5 font-medium">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" data-dismiss-alert aria-label="Tutup pesan" class="text-[#991B1B]/70 hover:text-[#991B1B] p-1 -m-1 rounded-lg transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Global Confirmation Modal (Untuk Aksi Sensitif / Destruktif) -->
    <div id="acConfirmModal" role="dialog" aria-modal="true" aria-labelledby="acConfirmTitle" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#2B2D42]/45 backdrop-blur-sm">
        <div class="ac-card-elevated w-full max-w-md p-6 ac-animate-in">
            <div class="flex items-start justify-between gap-3 mb-3">
                <h3 id="acConfirmTitle" class="text-base font-bold text-[#2B2D42]">Konfirmasi</h3>
                <button type="button" data-confirm-cancel aria-label="Tutup dialog" class="w-8 h-8 rounded-lg text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <p id="acConfirmMessage" class="text-sm text-[#6E7385] leading-relaxed"></p>
            <p id="acConfirmNote" class="hidden mt-3 p-3 rounded-xl bg-[#FBF3EE] border border-[#E6B89C] text-xs font-medium text-[#8A4A28]"></p>
            <div class="flex items-center justify-end gap-2.5 mt-6">
                <button type="button" data-confirm-cancel class="ac-btn-secondary">
                    Batal
                </button>
                <button type="button" id="acConfirmOk" class="ac-btn-primary">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <!-- Global Image Lightbox Modal (Untuk Perbesar Foto Dokumen / Bukti) -->
    <div id="acLightboxModal" role="dialog" aria-modal="true" aria-labelledby="acLightboxCaption" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#2B2D42]/75 backdrop-blur-sm">
        <div class="bg-white rounded-2xl border border-[#EAE7E1] max-w-4xl w-full overflow-hidden shadow-xl">
            <div class="px-5 py-3.5 border-b border-[#EAE7E1] flex items-center justify-between gap-3">
                <span id="acLightboxCaption" class="text-sm font-bold text-[#2B2D42] truncate">Pratinjau Dokumen</span>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="acLightboxNewTab" href="#" target="_blank" rel="noopener" class="ac-btn-secondary min-h-[36px] text-xs px-3">
                        Buka Tab Baru
                    </a>
                    <button type="button" data-lightbox-close aria-label="Tutup pratinjau" class="w-9 h-9 rounded-xl border border-[#EAE7E1] text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] flex items-center justify-center cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            <div class="p-4 bg-[#F8F7F4] flex items-center justify-center max-h-[78vh] overflow-auto">
                <img id="acLightboxImage" src="" alt="Pratinjau gambar" class="max-w-full max-h-[70vh] object-contain rounded-xl">
            </div>
        </div>
    </div>

    <script src="{{ asset('js/acpair-admin.js') }}?v={{ @filemtime(public_path('js/acpair-admin.js')) ?: time() }}" defer></script>
    @stack('scripts')
</body>
</html>
