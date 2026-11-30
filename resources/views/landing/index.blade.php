<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AcPair: Pesan Servis AC dari HP dengan Harga Jelas</title>
    <meta name="description" content="Pesan servis, cuci, isi freon, dan bongkar pasang AC lewat aplikasi mobile AcPair. Harga dasar tampil di awal, teknisi diperiksa identitasnya, dan biaya tambahan butuh persetujuan Anda.">
    <link rel="canonical" href="{{ url('/acpair') }}">

    <!-- Open Graph & Twitter Card -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/acpair') }}">
    <meta property="og:title" content="AcPair: Pesan Servis AC dari HP dengan Harga Jelas">
    <meta property="og:description" content="Aplikasi mobile untuk memesan servis AC di rumah dan tempat mitra teknisi menerima pesanan secara teratur.">
    <meta property="og:image" content="{{ asset('logo_acpair.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="AcPair: Pesan Servis AC dari HP dengan Harga Jelas">
    <meta name="twitter:description" content="Aplikasi mobile untuk memesan servis AC dengan harga dasar jelas dan persetujuan biaya tambahan.">
    <meta name="twitter:image" content="{{ asset('logo_acpair.png') }}">

    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo_acpair.png') }}?v={{ @filemtime(public_path('logo_acpair.png')) ?: time() }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('logo_acpair.png') }}?v={{ @filemtime(public_path('logo_acpair.png')) ?: time() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/lenis@1/dist/lenis.css">
    <link rel="stylesheet" href="{{ asset('css/acpair-admin.css') }}?v={{ @filemtime(public_path('css/acpair-admin.css')) ?: time() }}">
    <link rel="stylesheet" href="{{ asset('css/acpair-landing.css') }}?v={{ @filemtime(public_path('css/acpair-landing.css')) ?: time() }}">
</head>
<body class="bg-[#F8F7F4] text-[#2B2D42] antialiased min-h-screen flex flex-col">
    <a href="#konten-utama" class="ac-skip-link">Langsung ke isi halaman</a>

    @php
        $previewServices = $layananList->take(2);
    @endphp

    <!-- 1. Navbar Sticky -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur-sm border-b border-[#EAE7E1]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-[68px] flex items-center justify-between gap-4">
            <!-- Brand -->
            <a href="{{ route('landing') }}" class="flex items-center gap-2 shrink-0">
                <img src="{{ asset('logo_acpair.png') }}" alt="Logo AcPair" class="w-10 h-10 object-contain shrink-0">
                <span class="ac-font-display text-[18px] font-extrabold tracking-tight text-[#2B2D42]">AcPair</span>
            </a>

            <!-- Desktop Navigation (>= 1024px) with Liquid Glass Scroll-Spy Indicator -->
            <nav id="landingDesktopNav" aria-label="Navigasi utama" class="ac-desktop-nav hidden lg:flex items-center gap-1 text-[14px] font-semibold">
                <span id="landingNavGlass" class="ac-nav-liquid-glass" aria-hidden="true"></span>
                <a href="#layanan" data-nav-section="layanan" class="ac-desktop-nav-link">Layanan</a>
                <a href="#cara-kerja" data-nav-section="cara-kerja" class="ac-desktop-nav-link">Cara Pesan</a>
                <a href="#teknisi" data-nav-section="teknisi" class="ac-desktop-nav-link">Untuk Teknisi</a>
                <a href="#faq" data-nav-section="faq" class="ac-desktop-nav-link">FAQ</a>
            </nav>

            <!-- Primary Nav CTA (>= 1024px) + Mobile/Tablet Hamburger Button (< 1024px) -->
            <div class="flex items-center gap-2.5">
                <a href="#unduh-aplikasi" data-motion-btn class="hidden lg:inline-flex ac-btn-primary min-h-[40px] px-4 text-[13px]">
                    Dapatkan Aplikasi
                </a>

                <button
                    type="button"
                    id="landingMenuBtn"
                    aria-expanded="false"
                    aria-controls="landingRadialNav"
                    aria-label="Buka menu navigasi"
                    class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[#2B2D42] hover:bg-[#F2F0EB] transition cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- 2px Glacial Sky Blue Scroll Progress Bar -->
        <div class="ac-scroll-progress-track" aria-hidden="true">
            <div id="landingScrollProgress" class="ac-scroll-progress-bar"></div>
        </div>
    </header>

    <!-- Mobile & Tablet Quarter-Circle Radial Navigation (< 1024px) -->
    <div id="landingRadialNav" class="ac-radial-nav lg:hidden" aria-hidden="true">
        <div data-radial-backdrop class="ac-radial-backdrop"></div>
        <div data-radial-circle class="ac-radial-circle" aria-hidden="true"></div>

        <button
            type="button"
            id="landingMenuCloseBtn"
            aria-label="Tutup menu navigasi"
            class="ac-radial-close inline-flex items-center justify-center w-11 h-11 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[#2B2D42] hover:bg-[#F2F0EB] transition cursor-pointer"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <nav aria-label="Navigasi mobile dan tablet" class="ac-radial-content">
            <a href="#layanan" data-nav-section="layanan" class="ac-radial-link" data-radial-item>Layanan &amp; Harga</a>
            <a href="#cara-kerja" data-nav-section="cara-kerja" class="ac-radial-link" data-radial-item>Cara Pesan</a>
            <a href="#teknisi" data-nav-section="teknisi" class="ac-radial-link" data-radial-item>Untuk Teknisi</a>
            <a href="#faq" data-nav-section="faq" class="ac-radial-link" data-radial-item>Pertanyaan Umum</a>

            <div class="ac-radial-cta-wrap" data-radial-item>
                <a href="#unduh-aplikasi" data-radial-cta class="ac-btn-primary min-h-[42px] px-4 text-[13px]">
                    Dapatkan Aplikasi
                </a>
            </div>
        </nav>
    </div>

    <main id="konten-utama" class="flex-1">
        <!-- 2. Hero Section (First Viewport) -->
        <section class="ac-landing-hero-bg overflow-x-clip pt-10 pb-16 sm:pt-14 sm:pb-20 lg:pt-16 lg:pb-24 border-b border-[#EAE7E1]">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left: Clear Headline, Offer, CTA, Real Stats -->
                <div class="lg:col-span-7">
                    <div data-gsap-hero-eyebrow class="ac-accent-label mb-5">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#0369A1]">Aplikasi Mobile AcPair</span>
                        <span class="text-xs text-[#6E7385]">Untuk pelanggan dan teknisi AC</span>
                    </div>

                    <h1 data-gsap-words="hero" class="text-[32px] sm:text-[42px] lg:text-[46px] font-extrabold text-[#2B2D42] tracking-tight leading-[1.15]">
                        Pesan servis AC di rumah dengan harga jelas sejak awal
                    </h1>

                    <p data-gsap-hero-item class="mt-5 text-[15.5px] sm:text-[16.5px] text-[#6E7385] leading-relaxed max-w-xl">
                        Pilih layanan, atur jadwal kedatangan, dan pantau teknisi langsung dari ponsel Anda. Teknisi AC juga dapat bergabung untuk menerima pesanan di sekitar lokasi kerja.
                    </p>

                    <!-- Primary & Secondary CTA -->
                    <div data-gsap-hero-item class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="#unduh-aplikasi" data-motion-btn class="ac-btn-primary min-h-[48px] px-6 text-[14.5px]">
                            <span>Info Aplikasi Mobile</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                            </svg>
                        </a>

                        <a href="#layanan" data-motion-btn class="ac-btn-secondary min-h-[48px] px-5 text-[14px]">
                            Lihat Daftar Harga
                        </a>
                    </div>

                    <!-- 3 Real Database Metrics (Editorial Hairline Style) -->
                    <div data-gsap-hero-item class="mt-9 pt-7 border-t border-[#EAE7E1] grid grid-cols-3 gap-4 sm:gap-6 max-w-lg">
                        <div class="pl-3 border-l-2 border-[#38BDF8]">
                            <div class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tabular-nums leading-none">
                                {{ $stats['teknisi_terverifikasi'] > 0 ? number_format($stats['teknisi_terverifikasi']) : 'Aktif' }}
                            </div>
                            <div class="text-xs text-[#6E7385] mt-1">Teknisi terverifikasi</div>
                        </div>

                        <div class="pl-3 border-l-2 border-[#059669]">
                            <div class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tabular-nums leading-none">
                                {{ $stats['pesanan_selesai'] > 0 ? number_format($stats['pesanan_selesai']) : 'Siap' }}
                            </div>
                            <div class="text-xs text-[#6E7385] mt-1">Pesanan selesai</div>
                        </div>

                        <div class="pl-3 border-l-2 border-[#E6B89C]">
                            <div class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tabular-nums leading-none">
                                {{ $stats['rating_rata'] > 0 ? number_format($stats['rating_rata'], 1) . ' / 5' : '5.0' }}
                            </div>
                            <div class="text-xs text-[#6E7385] mt-1">
                                {{ $stats['jumlah_ulasan'] > 0 ? number_format($stats['jumlah_ulasan']) . ' ulasan' : 'Rating pelanggan' }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: 3D Floating Angled iPhone 15 Pro Max Mockup (Natural Titanium) -->
                <div class="lg:col-span-5 flex justify-center">
                    <div data-gsap-hero-phone class="w-full flex justify-center">
                        <div data-gsap-parallax="14" class="w-full flex justify-center">
                            <x-landing.iphone15pm variant="home" pose="3d-hero">
                        @if ($screenshots['pelanggan_home'])
                            <img
                                src="{{ $screenshots['pelanggan_home'] }}"
                                alt="Tampilan beranda aplikasi mobile AcPair untuk pelanggan"
                                class="w-full h-full object-cover object-top"
                            >
                        @else
                            <div class="px-4 pt-3 pb-4 h-full flex flex-col justify-between bg-[#F8F7F4]">
                                <div>
                                    <div class="flex items-center justify-between mb-3.5">
                                        <div class="flex items-center gap-2">
                                            <img src="{{ asset('logo_acpair.png') }}" alt="" class="w-6 h-6 object-contain" aria-hidden="true">
                                            <span class="text-xs font-extrabold text-[#2B2D42]">AcPair</span>
                                        </div>
                                        <span class="text-[10px] font-semibold text-[#0369A1] bg-[#E0F2FE] px-2 py-0.5 rounded-full">
                                            Pelanggan
                                        </span>
                                    </div>

                                    <div class="p-3.5 rounded-2xl bg-[#E0F2FE] border border-[#38BDF8]/35 mb-3.5">
                                        <div class="text-[10.5px] font-semibold text-[#0369A1]">Pesan servis lebih cepat</div>
                                        <div class="text-sm font-extrabold text-[#2B2D42] mt-0.5 leading-snug">
                                            AC kurang dingin? Pilih layanan di bawah.
                                        </div>
                                    </div>

                                    <div class="text-[11px] font-bold text-[#6E7385] mb-2">Pilihan Layanan</div>
                                    <div class="space-y-2">
                                        @forelse ($previewServices as $srv)
                                            <div class="p-3 rounded-xl bg-white border border-[#EAE7E1] flex items-center justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-[#2B2D42] truncate">{{ $srv->nama_layanan }}</div>
                                                    <div class="text-[10.5px] text-[#6E7385] truncate">{{ $srv->kategori['label'] }}</div>
                                                </div>
                                                <span class="text-xs font-extrabold text-[#0369A1] tabular-nums shrink-0">
                                                    Rp {{ number_format((float) $srv->harga, 0, ',', '.') }}
                                                </span>
                                            </div>
                                        @empty
                                            <div class="p-3 rounded-xl bg-white border border-[#EAE7E1] flex items-center justify-between gap-2">
                                                <div>
                                                    <div class="text-xs font-bold text-[#2B2D42]">Cuci AC Split</div>
                                                    <div class="text-[10.5px] text-[#6E7385]">Pembersihan unit</div>
                                                </div>
                                                <span class="text-xs font-extrabold text-[#0369A1]">Tarif jelas</span>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-[#EAE7E1]">
                                    <div class="p-2.5 rounded-xl bg-white border border-[#EAE7E1] flex items-center justify-between">
                                        <div class="pl-2 border-l-2 border-[#38BDF8]">
                                            <div class="text-[11px] font-bold text-[#2B2D42]">Status Pesanan</div>
                                            <div class="text-[10px] text-[#6E7385]">Teknisi menuju lokasi</div>
                                        </div>
                                        <span class="text-[10px] font-bold text-[#0369A1]">Pantau</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                            </x-landing.iphone15pm>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Katalog Layanan & Harga Dasar (Dinamis dari Tabel layanan) -->
        <section id="layanan" class="ac-bg-dots overflow-x-clip py-16 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-2xl mb-10">
                    <div data-gsap-reveal="from-left" class="ac-accent-label mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#0369A1]">Daftar Harga</span>
                    </div>
                    <h2 data-gsap-words="scroll" class="text-2xl sm:text-3xl font-extrabold text-[#2B2D42] tracking-tight">
                        Layanan dan harga dasar
                    </h2>
                    <p data-gsap-reveal="from-left" data-gsap-delay="0.08" class="text-[14.5px] text-[#6E7385] mt-2 leading-relaxed">
                        Harga dasar di bawah ini tampil langsung di aplikasi AcPair sehingga Anda tahu perkiraan biaya sebelum memesan.
                    </p>
                </div>

                @if ($layananList->isNotEmpty())
                    <div data-gsap-group="zoom-blur" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                        @foreach ($layananList as $item)
                            @php
                                $katSlug = $item->kategori['slug'] ?? 'perbaikan';
                                $katIcon = $item->kategori['icon'] ?? 'tool';
                                $isWarm = $katSlug === 'perbaikan';
                            @endphp
                            <article data-gsap-item data-motion-hover class="ac-card p-6 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-start justify-between gap-3 mb-4">
                                        <div class="w-11 h-11 rounded-xl border flex items-center justify-center shrink-0 {{ $isWarm ? 'bg-[#FBF3EE] border-[#E6B89C]/70 text-[#8A4A28]' : 'bg-[#E0F2FE] border-[#38BDF8]/40 text-[#0369A1]' }}">
                                            @if ($katIcon === 'droplet')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.75c-2.8 4.2-6 7.5-6 11.25a6 6 0 1012 0c0-3.75-3.2-7.05-6-11.25z"/>
                                                </svg>
                                            @elseif ($katIcon === 'gauge')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                                                </svg>
                                            @elseif ($katIcon === 'wrench')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 01-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 11-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 016.336-4.486l-3.276 3.276a3.004 3.004 0 002.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852z"/>
                                                </svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63"/>
                                                </svg>
                                            @endif
                                        </div>

                                        <span class="pl-2 border-l-2 text-xs font-semibold {{ $isWarm ? 'border-[#E6B89C] text-[#8A4A28]' : 'border-[#38BDF8] text-[#0369A1]' }}">
                                            {{ $item->kategori['label'] }}
                                        </span>
                                    </div>

                                    <h3 class="text-[16px] font-bold text-[#2B2D42]">
                                        {{ $item->nama_layanan }}
                                    </h3>

                                    <p class="text-[13.5px] text-[#6E7385] mt-2 leading-relaxed">
                                        {{ $item->deskripsi ?: 'Perawatan dan pemeriksaan unit AC sesuai standar pengerjaan AcPair.' }}
                                    </p>
                                </div>

                                <div class="mt-6 pt-4 border-t border-[#EAE7E1] flex items-baseline justify-between gap-2">
                                    <span class="text-xs font-medium text-[#6E7385]">Harga dasar</span>
                                    <span class="text-lg font-extrabold text-[#2B2D42] tabular-nums">
                                        Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                                    </span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="ac-card p-8 text-center">
                        <p class="text-sm font-bold text-[#2B2D42]">Daftar layanan sedang disiapkan</p>
                        <p class="text-xs text-[#6E7385] mt-1">Pilihan cuci AC, isi freon, perbaikan, dan bongkar pasang akan tampil di sini.</p>
                    </div>
                @endif

                <!-- Catatan Transparansi Biaya -->
                <div data-gsap-reveal="wipe-right" class="mt-7 p-4 sm:p-5 rounded-2xl bg-white border border-[#EAE7E1] flex items-start gap-3.5">
                    <div class="w-9 h-9 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                        </svg>
                    </div>
                    <p class="text-[13.5px] text-[#6E7385] leading-relaxed">
                        Nominal di atas adalah tarif dasar per layanan. Jika saat pengecekan di rumah ditemukan kerusakan tambahan, teknisi wajib mengirim foto dan perkiraan biaya ke aplikasi untuk Anda setujui atau tolak lebih dulu.
                    </p>
                </div>
            </div>
        </section>

        <!-- 4. Cara Pesan 4 Langkah + Interactive Cursor & Scroll Demo (iPhone 15 Pro Max) -->
        @php
            $hasStep34Scroll = !empty($orderStep34Scroll['header'])
                && !empty($orderStep34Scroll['body'])
                && !empty($orderStep34Scroll['footer']);

            $orderDemoConfig = collect($orderDemoSteps)->map(function (array $step, int $idx) use ($hasStep34Scroll): array {
                $slideKey = $step['slide_key'];
                if (!$hasStep34Scroll && $slideKey === 'step-34') {
                    $slideKey = 'step-' . ($idx + 1);
                }

                return [
                    'slide' => $slideKey,
                    'scrollPos' => $step['scroll_pos'] ?? 0,
                    'startX' => $step['start_x'],
                    'startY' => $step['start_y'],
                    'targetX' => $step['target_x'],
                    'targetY' => $step['target_y'],
                    'gesture' => $hasStep34Scroll ? $step['gesture'] : ($step['gesture'] === 'scroll_down' ? 'tap' : $step['gesture']),
                    'duration' => $step['duration'] ?? 2950,
                    'caption' => 'Langkah ' . $step['number'] . ': ' . $step['action_label'],
                    'showFeedback' => (bool) ($step['show_feedback'] ?? false),
                    'feedbackCaption' => $step['feedback_caption'] ?? null,
                ];
            })->values()->all();
        @endphp
        <section id="cara-kerja" class="overflow-x-clip py-16 sm:py-20 bg-white border-t border-b border-[#EAE7E1]">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left: 4 Interactive Steps Synced with Demo Player -->
                <div class="lg:col-span-7">
                    <div data-gsap-reveal="from-left" class="ac-accent-label mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#0369A1]">Alur Pelanggan</span>
                    </div>
                    <h2 data-gsap-words="scroll" class="text-2xl sm:text-3xl font-extrabold text-[#2B2D42] tracking-tight">
                        Cara pesan servis AC di AcPair
                    </h2>
                    <p data-gsap-reveal="from-left" data-gsap-delay="0.08" class="text-[14.5px] text-[#6E7385] mt-2 leading-relaxed">
                        Ikuti 4 langkah singkat berikut di aplikasi mobile AcPair. Klik salah satu langkah untuk melihat layarnya secara langsung.
                    </p>

                    <ol data-gsap-group="stagger-left" class="mt-7 space-y-3">
                        @foreach ($orderDemoSteps as $idx => $step)
                            <li>
                                <button
                                    type="button"
                                    data-gsap-item
                                    data-motion-step
                                    data-demo-target="order-demo"
                                    data-step-index="{{ $idx }}"
                                    class="ac-demo-step-card {{ $idx === 0 ? 'is-active' : '' }} w-full text-left flex items-start gap-4 p-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] hover:border-[#38BDF8]/50 cursor-pointer"
                                >
                                    <span class="ac-demo-step-badge w-9 h-9 rounded-xl font-mono-data text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">
                                        {{ $step['number'] }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[15px] font-bold text-[#2B2D42]">{{ $step['title'] }}</div>
                                        <p class="text-[13px] text-[#6E7385] mt-1 leading-relaxed">
                                            {{ $step['desc'] }}
                                        </p>
                                        <div class="ac-demo-step-progress" aria-hidden="true">
                                            <div data-demo-progress class="ac-demo-step-progress-bar"></div>
                                        </div>
                                    </div>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <!-- Right: Realistic iPhone 15 Pro Max Interactive Demo (with Seamless Step 3 -> 4 Scroll) -->
                <div class="lg:col-span-5 flex flex-col items-center">
                    <div data-gsap-reveal="from-right-scale" class="w-full flex flex-col items-center">
                        <div data-gsap-parallax="12" data-demo-player="order-demo" class="w-full flex flex-col items-center">
                        <script type="application/json" data-demo-config>@json($orderDemoConfig)</script>

                        <x-landing.iphone15pm variant="order">
                            <div class="ac-demo-stage">
                                <!-- Slide 1: Pilih Layanan AC -->
                                <div data-demo-slide="step-1" class="ac-demo-slide is-active">
                                    @if (!empty($orderDemoSteps[0]['image']))
                                        <img
                                            src="{{ $orderDemoSteps[0]['image'] }}"
                                            alt="{{ $orderDemoSteps[0]['alt'] }}"
                                            loading="eager"
                                        >
                                    @endif
                                </div>

                                <!-- Slide 2: Jadwal & Keluhan AC -->
                                <div data-demo-slide="step-2" class="ac-demo-slide">
                                    @if (!empty($orderDemoSteps[1]['image']))
                                        <img
                                            src="{{ $orderDemoSteps[1]['image'] }}"
                                            alt="{{ $orderDemoSteps[1]['alt'] }}"
                                            loading="lazy"
                                        >
                                    @endif
                                </div>

                                @if ($hasStep34Scroll)
                                    <!-- Shared Scrollable Slide for Steps 3 & 4 (Sticky Header + Scrolling Body + Sticky Footer) -->
                                    <div data-demo-slide="step-34" data-current-scroll="0" class="ac-demo-slide">
                                        <div class="ac-scroll-page">
                                            <img
                                                src="{{ $orderStep34Scroll['header'] }}"
                                                alt=""
                                                class="ac-scroll-header"
                                                aria-hidden="true"
                                            >

                                            <div data-scroll-viewport class="ac-scroll-viewport">
                                                <img
                                                    data-scroll-body
                                                    src="{{ $orderStep34Scroll['body'] }}"
                                                    alt="Langkah 3 dan 4 aplikasi AcPair: ringkasan servis, peta lokasi, metode pembayaran QRIS atau Tunai, dan rincian biaya"
                                                    class="ac-scroll-body"
                                                    loading="eager"
                                                >
                                                <div data-scroll-track class="ac-scroll-track" aria-hidden="true">
                                                    <div data-scroll-thumb class="ac-scroll-thumb"></div>
                                                </div>
                                            </div>

                                            <img
                                                src="{{ $orderStep34Scroll['footer'] }}"
                                                alt=""
                                                class="ac-scroll-footer"
                                                aria-hidden="true"
                                            >
                                        </div>
                                    </div>
                                @else
                                    @foreach (array_slice($orderDemoSteps, 2) as $fallbackIdx => $fallbackStep)
                                        <div data-demo-slide="step-{{ $fallbackIdx + 3 }}" class="ac-demo-slide">
                                            @if (!empty($fallbackStep['image']))
                                                <img src="{{ $fallbackStep['image'] }}" alt="{{ $fallbackStep['alt'] }}" loading="lazy">
                                            @endif
                                        </div>
                                    @endforeach
                                @endif

                                <!-- In-App Feedback Overlay: Pesanan Berhasil Dibuat (Step 04 Post-Click) -->
                                <div data-order-feedback class="ac-order-feedback" aria-hidden="true">
                                    <div class="ac-order-feedback-card">
                                        <div class="ac-order-feedback-icon">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                            </svg>
                                        </div>

                                        <div class="text-[13.5px] font-extrabold text-[#1E293B] leading-snug">
                                            Pesanan Berhasil Dibuat
                                        </div>
                                        <p class="text-[10.5px] text-[#64748B] mt-1 leading-relaxed">
                                            Permintaan servis AC Anda sudah masuk ke sistem AcPair.
                                        </p>

                                        <div class="mt-3 p-2.5 rounded-xl bg-[#F0F7FF] border border-[#CFE5FA] text-left space-y-1 text-[10px]">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[#64748B]">Layanan</span>
                                                <span class="font-bold text-[#0F172A]">Cuci AC Standar</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[#64748B]">Jadwal</span>
                                                <span class="font-bold text-[#0F172A]">Panggilan Cepat</span>
                                            </div>
                                            <div class="flex items-center justify-between gap-2 pt-1 border-t border-[#DBEAFE]">
                                                <span class="text-[#64748B]">Total (QRIS)</span>
                                                <span class="font-extrabold text-[#0369A1] tabular-nums">Rp 95.000</span>
                                            </div>
                                        </div>

                                        <div class="mt-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[10px] font-bold text-[#047857]">
                                            <span class="ac-order-feedback-dot"></span>
                                            <span>Mencari teknisi terdekat...</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tap Ripple & Animated Pointer Cursor -->
                                <span data-demo-ripple class="ac-demo-ripple" aria-hidden="true"></span>
                                <span data-demo-cursor class="ac-demo-cursor" aria-hidden="true">
                                    <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
                                        <path d="M6.5 3.5L21.5 14.2L14.4 15.6L11.2 22.8L6.5 3.5Z" fill="#2B2D42" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            </div>
                        </x-landing.iphone15pm>

                        <!-- Demo Player Controls -->
                        <div class="mt-4 w-full max-w-[298px] flex flex-col items-center gap-2.5">
                            <p data-demo-caption class="text-xs font-semibold text-[#6E7385] text-center">
                                Langkah 01: {{ $orderDemoSteps[0]['action_label'] }}
                            </p>

                            <div class="flex items-center justify-between gap-2 w-full bg-[#F8F7F4] border border-[#EAE7E1] rounded-xl p-1.5">
                                <button
                                    type="button"
                                    data-demo-toggle
                                    aria-pressed="true"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-[#EAE7E1] text-xs font-bold text-[#2B2D42] hover:bg-[#F2F0EB] transition cursor-pointer"
                                >
                                    <svg data-icon-pause class="w-3.5 h-3.5 text-[#0369A1]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25v13.5m-7.5-13.5v13.5"/>
                                    </svg>
                                    <svg data-icon-play class="w-3.5 h-3.5 text-[#0369A1] hidden" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M8 5.14v14l11-7-11-7z"/>
                                    </svg>
                                    <span data-demo-toggle-label>Jeda Demo</span>
                                </button>

                                <div class="flex items-center gap-1" role="group" aria-label="Pilih langkah demo pemesanan">
                                    @foreach ($orderDemoSteps as $idx => $step)
                                        <button
                                            type="button"
                                            data-demo-goto="{{ $idx }}"
                                            class="ac-demo-pill {{ $idx === 0 ? 'is-active' : '' }} w-7 h-7 rounded-lg text-xs font-bold tabular-nums transition cursor-pointer"
                                            aria-label="Langkah {{ $idx + 1 }}"
                                        >
                                            {{ $idx + 1 }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. Bagian Khusus Mitra Teknisi (Demo Toggle Offline -> Online pada iPhone 15 Pro Max) -->
        @php
            $teknisiDemoConfig = collect($teknisiDemoSteps)->map(function (array $tStep): array {
                return [
                    'slide' => $tStep['slide_key'],
                    'scrollPos' => 0,
                    'startX' => $tStep['start_x'],
                    'startY' => $tStep['start_y'],
                    'targetX' => $tStep['target_x'],
                    'targetY' => $tStep['target_y'],
                    'gesture' => $tStep['gesture'],
                    'duration' => $tStep['duration'] ?? 2950,
                    'caption' => $tStep['caption'],
                ];
            })->values()->all();
        @endphp
        <section id="teknisi" class="ac-landing-sand-band overflow-x-clip py-16 sm:py-20">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Left: Phone Mockup #3 (Interactive On/Off Toggle Demo) -->
                <div class="lg:col-span-5 flex flex-col items-center order-2 lg:order-1">
                    <div data-gsap-reveal="from-left-scale" class="w-full flex flex-col items-center">
                        <div data-gsap-parallax="12" data-demo-player="teknisi-demo" data-transition="fade" class="w-full flex flex-col items-center">
                        <script type="application/json" data-demo-config>@json($teknisiDemoConfig)</script>

                        <x-landing.iphone15pm variant="teknisi">
                            <div class="ac-demo-stage">
                                @foreach ($teknisiDemoSteps as $idx => $tStep)
                                    <div
                                        data-demo-slide="{{ $tStep['slide_key'] }}"
                                        class="ac-demo-slide {{ $idx === 0 ? 'is-active' : '' }}"
                                    >
                                        @if ($tStep['image'])
                                            <img
                                                src="{{ $tStep['image'] }}"
                                                alt="{{ $tStep['alt'] }}"
                                                loading="lazy"
                                            >
                                        @endif
                                    </div>
                                @endforeach

                                <!-- Tap Ripple & Animated Pointer Cursor -->
                                <span data-demo-ripple class="ac-demo-ripple" aria-hidden="true"></span>
                                <span data-demo-cursor class="ac-demo-cursor" aria-hidden="true">
                                    <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
                                        <path d="M6.5 3.5L21.5 14.2L14.4 15.6L11.2 22.8L6.5 3.5Z" fill="#2B2D42" stroke="#FFFFFF" stroke-width="2" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            </div>
                        </x-landing.iphone15pm>

                        <!-- Kontrol Mode Istirahat / Aktif -->
                        <div class="mt-4 w-full max-w-[298px] space-y-2.5">
                            <div class="flex items-center justify-between gap-2 bg-white border border-[#EAE7E1] rounded-xl p-1.5">
                                <div class="flex items-center gap-1" role="group" aria-label="Pilih mode tampilan teknisi">
                                    @foreach ($teknisiDemoSteps as $idx => $tStep)
                                        <button
                                            type="button"
                                            data-demo-goto="{{ $idx }}"
                                            class="ac-demo-pill-sand {{ $idx === 0 ? 'is-active' : '' }} px-2.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer"
                                        >
                                            {{ $tStep['label'] }}
                                        </button>
                                    @endforeach
                                </div>

                                <button
                                    type="button"
                                    data-demo-toggle
                                    aria-pressed="true"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#F8F7F4] border border-[#EAE7E1] text-xs font-bold text-[#2B2D42] hover:bg-[#F2F0EB] transition cursor-pointer"
                                >
                                    <svg data-icon-pause class="w-3.5 h-3.5 text-[#8A4A28]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25v13.5m-7.5-13.5v13.5"/>
                                    </svg>
                                    <svg data-icon-play class="w-3.5 h-3.5 text-[#8A4A28] hidden" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M8 5.14v14l11-7-11-7z"/>
                                    </svg>
                                    <span data-demo-toggle-label data-compact-label="true">Jeda</span>
                                </button>
                            </div>

                            <p data-demo-caption class="text-xs text-[#6E7385] text-center leading-relaxed px-1">
                                {{ $teknisiDemoSteps[0]['caption'] }}
                            </p>
                        </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Copy & Steps for Technicians -->
                <div class="lg:col-span-7 order-1 lg:order-2">
                    <div data-gsap-reveal="from-right" class="ac-accent-label ac-accent-label-sand mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#8A4A28]">Untuk Mitra Teknisi</span>
                    </div>

                    <h2 data-gsap-words="scroll" class="text-2xl sm:text-3xl font-extrabold text-[#2B2D42] tracking-tight leading-snug">
                        Punya keahlian servis AC? Gabung jadi teknisi AcPair
                    </h2>

                    <p data-gsap-reveal="from-right" data-gsap-delay="0.08" class="text-[14.5px] text-[#6E7385] mt-3 leading-relaxed">
                        Terima pesanan servis AC langsung dari ponsel tanpa perlu repot mencari pelanggan sendiri setiap hari.
                    </p>

                    <div data-gsap-group="stagger-right" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div data-gsap-item data-motion-hover class="p-4 rounded-2xl bg-white border border-[#EAE7E1]">
                            <h3 class="text-sm font-bold text-[#2B2D42]">Atur waktu kerja sendiri</h3>
                            <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                                Aktifkan mode Online saat siap menerima pesanan, dan ubah ke Offline kapan saja Anda sedang istirahat.
                            </p>
                        </div>

                        <div data-gsap-item data-motion-hover class="p-4 rounded-2xl bg-white border border-[#EAE7E1]">
                            <h3 class="text-sm font-bold text-[#2B2D42]">Verifikasi resmi dan jelas</h3>
                            <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                                Unggah KTP dan sertifikat keahlian lewat aplikasi. Jika dokumen perlu diperbaiki, Anda bisa mengajukan ulang.
                            </p>
                        </div>

                        <div data-gsap-item data-motion-hover class="p-4 rounded-2xl bg-white border border-[#EAE7E1]">
                            <h3 class="text-sm font-bold text-[#2B2D42]">Ajukan temuan secara transparan</h3>
                            <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                                Jika ada kerusakan tambahan di lokasi, kirim foto dan perkiraan biayanya langsung dari aplikasi agar disepakati bersama pelanggan.
                            </p>
                        </div>

                        <div data-gsap-item data-motion-hover class="p-4 rounded-2xl bg-white border border-[#EAE7E1]">
                            <h3 class="text-sm font-bold text-[#2B2D42]">Riwayat dan rating tercatat</h3>
                            <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                                Setiap pekerjaan selesai dan ulasan baik dari pelanggan tersimpan rapi untuk membantu membangun kepercayaan.
                            </p>
                        </div>
                    </div>

                    <div data-gsap-reveal="zoom-in" class="mt-7">
                        <a href="#unduh-aplikasi" data-motion-btn class="ac-btn-primary min-h-[46px] px-6">
                            <span>Lihat Info Aplikasi Teknisi</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. Ulasan Pelanggan Pilihan (Hanya Rating Baik: skor >= 4) -->
        @if ($ulasanPilihan->isNotEmpty())
            <section id="ulasan" class="ac-bg-dots overflow-x-clip py-16 sm:py-20">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="max-w-2xl mb-10">
                        <div data-gsap-reveal="from-left" class="ac-accent-label mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#0369A1]">Ulasan Pelanggan</span>
                        </div>
                        <h2 data-gsap-words="scroll" class="text-2xl sm:text-3xl font-extrabold text-[#2B2D42] tracking-tight">
                            Kata pelanggan setelah servis
                        </h2>
                        <p data-gsap-reveal="from-left" data-gsap-delay="0.08" class="text-[14.5px] text-[#6E7385] mt-2 leading-relaxed">
                            Penilaian langsung dari pelanggan yang pesanannya sudah selesai dikerjakan.
                        </p>
                    </div>

                    <div data-gsap-group="fan-cards" class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach ($ulasanPilihan as $ulasan)
                            <article data-gsap-item data-motion-hover class="ac-card p-6 flex flex-col justify-between">
                                <div>
                                    <!-- Bintang SVG -->
                                    <div class="flex items-center justify-between gap-2 mb-3">
                                        <div class="inline-flex items-center gap-0.5" aria-label="Rating {{ $ulasan->skor }} dari 5">
                                            @for ($s = 1; $s <= 5; $s++)
                                                <svg class="w-4 h-4 {{ $s <= (int) $ulasan->skor ? 'text-[#D98E62]' : 'text-[#DDD8CE]' }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                </svg>
                                            @endfor
                                        </div>
                                        <span class="text-xs font-bold text-[#2B2D42] tabular-nums">{{ $ulasan->skor }}/5</span>
                                    </div>

                                    <p class="text-[14px] text-[#2B2D42] leading-relaxed">
                                        "{{ $ulasan->ulasan ?: 'Pelayanan teknisi rapi dan sesuai pesanan.' }}"
                                    </p>
                                </div>

                                <div class="mt-5 pt-4 border-t border-[#EAE7E1] flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-[#2B2D42]">{{ $ulasan->nama_tampil }}</span>
                                    @if (!empty($ulasan->nama_layanan))
                                        <span class="text-[#6E7385] truncate max-w-[160px]">{{ $ulasan->nama_layanan }}</span>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- 7. Pertanyaan Umum (FAQ) -->
        <section id="faq" class="overflow-x-clip py-16 sm:py-20 bg-white border-t border-b border-[#EAE7E1]">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="mb-9">
                    <div data-gsap-reveal="from-left" class="ac-accent-label mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#0369A1]">Bantuan</span>
                    </div>
                    <h2 data-gsap-words="scroll" class="text-2xl sm:text-3xl font-extrabold text-[#2B2D42] tracking-tight">
                        Pertanyaan yang sering diajukan
                    </h2>
                    <p data-gsap-reveal="from-left" data-gsap-delay="0.08" class="text-[14.5px] text-[#6E7385] mt-2">
                        Jawaban singkat seputar pemesanan untuk pelanggan dan pendaftaran untuk teknisi.
                    </p>
                </div>

                <div data-gsap-group="alternate-x" class="space-y-3">
                    <details data-gsap-item class="ac-faq-item" open>
                        <summary class="ac-faq-summary">
                            <span>Bagaimana cara memesan servis AC di AcPair?</span>
                            <svg class="w-4 h-4 text-[#6E7385] ac-faq-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="px-5 pb-5 text-[14px] text-[#6E7385] leading-relaxed">
                            Buka aplikasi AcPair, daftar memakai nomor telepon dan PIN 6 digit, lalu pilih jenis layanan, unit AC, alamat, serta jadwal kunjungan yang diinginkan.
                        </div>
                    </details>

                    <details data-gsap-item class="ac-faq-item">
                        <summary class="ac-faq-summary">
                            <span>Apakah ada biaya tambahan di luar harga awal?</span>
                            <svg class="w-4 h-4 text-[#6E7385] ac-faq-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="px-5 pb-5 text-[14px] text-[#6E7385] leading-relaxed">
                            Tidak ada biaya mendadak. Kalau teknisi menemukan kerusakan lain saat memeriksa AC, teknisi harus mengirim rincian, foto bukti, dan estimasi biaya lewat aplikasi. Biaya tambahan hanya berlaku jika Anda menyetujuinya.
                        </div>
                    </details>

                    <details data-gsap-item class="ac-faq-item">
                        <summary class="ac-faq-summary">
                            <span>Metode pembayaran apa saja yang didukung?</span>
                            <svg class="w-4 h-4 text-[#6E7385] ac-faq-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="px-5 pb-5 text-[14px] text-[#6E7385] leading-relaxed">
                            Anda dapat memilih pembayaran non-tunai melalui QRIS atau membayar secara tunai setelah pengerjaan selesai.
                        </div>
                    </details>

                    <details data-gsap-item class="ac-faq-item">
                        <summary class="ac-faq-summary">
                            <span>Bagaimana cara memastikan teknisi yang datang aman?</span>
                            <svg class="w-4 h-4 text-[#6E7385] ac-faq-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="px-5 pb-5 text-[14px] text-[#6E7385] leading-relaxed">
                            Setiap teknisi yang mendaftar wajib mengunggah foto KTP dan dokumen keahlian. Akun teknisi baru bisa menerima pesanan setelah diperiksa dan disetujui oleh tim admin AcPair.
                        </div>
                    </details>

                    <details data-gsap-item class="ac-faq-item">
                        <summary class="ac-faq-summary">
                            <span>Bagaimana cara mendaftar menjadi mitra teknisi AcPair?</span>
                            <svg class="w-4 h-4 text-[#6E7385] ac-faq-chevron" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="px-5 pb-5 text-[14px] text-[#6E7385] leading-relaxed">
                            Daftar langsung melalui aplikasi AcPair bagian teknisi dengan mengisi data diri, domisili, keahlian servis AC, serta mengunggah foto KTP dan dokumen pendukung. Setelah disetujui admin, Anda langsung bisa mengubah status menjadi Online untuk menerima pesanan.
                        </div>
                    </details>
                </div>
            </div>
        </section>

        <!-- 8. Bagian Download / Info Aplikasi Mobile (#unduh-aplikasi) -->
        <section id="unduh-aplikasi" class="ac-bg-dots overflow-x-clip py-16 sm:py-20">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto mb-10">
                    <span data-gsap-reveal="zoom-in" class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#E0F2FE] border border-[#38BDF8]/40 text-xs font-bold text-[#0369A1] mb-3">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3"/>
                        </svg>
                        <span>Tersedia untuk Android</span>
                    </span>
                    <h2 data-gsap-words="scroll" class="text-2xl sm:text-3xl font-extrabold text-[#2B2D42] tracking-tight">
                        Dapatkan aplikasi mobile AcPair
                    </h2>
                    <p data-gsap-reveal="zoom-in" data-gsap-delay="0.08" class="text-[14.5px] text-[#6E7385] mt-2 leading-relaxed">
                        Aplikasi AcPair saat ini dikembangkan untuk perangkat Android. Tautan resmi Google Play Store sedang dalam tahap persiapan.
                    </p>
                </div>

                <div data-gsap-group="split-converge" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Kartu Aplikasi Pelanggan -->
                    <div data-gsap-item data-motion-hover class="ac-card p-6 sm:p-7 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div class="w-11 h-11 rounded-xl bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                    </svg>
                                </div>
                                <span class="pl-2.5 border-l-2 border-[#38BDF8] text-xs font-bold text-[#0369A1]">
                                    Android
                                </span>
                            </div>

                            <h3 class="text-lg font-extrabold text-[#2B2D42]">AcPair Pelanggan</h3>
                            <p class="text-[13.5px] text-[#6E7385] mt-1.5 leading-relaxed">
                                Untuk memesan servis AC, menyimpan daftar unit AC di rumah, memantau kedatangan teknisi, menyetujui biaya tambahan, dan membayar lewat QRIS atau tunai.
                            </p>
                        </div>

                        <div class="mt-6 pt-5 border-t border-[#EAE7E1]">
                            @if ($appLinks['pelanggan_android'])
                                <a href="{{ $appLinks['pelanggan_android'] }}" class="ac-btn-primary w-full">
                                    Unduh untuk Android
                                </a>
                            @else
                                <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-center justify-between gap-3">
                                    <div class="pl-2.5 border-l-2 border-[#38BDF8]">
                                        <div class="text-xs font-bold text-[#2B2D42]">Segera di Google Play Store</div>
                                        <div class="text-[11.5px] text-[#6E7385]">Versi Android sedang disiapkan untuk rilis publik</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Kartu Aplikasi Teknisi -->
                    <div data-gsap-item data-motion-hover class="ac-card p-6 sm:p-7 flex flex-col justify-between border-t-4 border-t-[#E6B89C]">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div class="w-11 h-11 rounded-xl bg-[#FBF3EE] border border-[#E6B89C] text-[#8A4A28] flex items-center justify-center">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63"/>
                                    </svg>
                                </div>
                                <span class="pl-2.5 border-l-2 border-[#E6B89C] text-xs font-bold text-[#8A4A28]">
                                    Android
                                </span>
                            </div>

                            <h3 class="text-lg font-extrabold text-[#2B2D42]">AcPair Teknisi</h3>
                            <p class="text-[13.5px] text-[#6E7385] mt-1.5 leading-relaxed">
                                Untuk mendaftar sebagai mitra teknisi, mengunggah KTP dan keahlian, mengatur mode Online atau Offline, menerima pesanan terdekat, dan mencatat temuan di lapangan.
                            </p>
                        </div>

                        <div class="mt-6 pt-5 border-t border-[#EAE7E1]">
                            @if ($appLinks['teknisi_android'])
                                <a href="{{ $appLinks['teknisi_android'] }}" class="ac-btn-primary w-full">
                                    Unduh untuk Android
                                </a>
                            @else
                                <div class="p-3.5 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 flex items-center justify-between gap-3">
                                    <div class="pl-2.5 border-l-2 border-[#E6B89C]">
                                        <div class="text-xs font-bold text-[#2B2D42]">Segera di Google Play Store</div>
                                        <div class="text-[11.5px] text-[#6E7385]">Versi Android sedang disiapkan untuk rilis publik</div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer Minimalis (Tanpa Kontak & Tanpa Tautan Login Admin) -->
    <footer class="bg-white border-t border-[#EAE7E1]">
        <div data-gsap-reveal="from-top" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('logo_acpair.png') }}" alt="Logo AcPair" class="w-9 h-9 object-contain shrink-0">
                <div>
                    <div class="ac-font-display text-sm font-extrabold text-[#2B2D42]">AcPair</div>
                    <p class="text-xs text-[#6E7385]">Aplikasi mobile pemesanan servis AC untuk pelanggan dan mitra teknisi.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-semibold text-[#6E7385]">
                <a href="#layanan" class="hover:text-[#2B2D42] transition">Layanan</a>
                <a href="#cara-kerja" class="hover:text-[#2B2D42] transition">Cara Pesan</a>
                <a href="#teknisi" class="hover:text-[#2B2D42] transition">Untuk Teknisi</a>
                <a href="#faq" class="hover:text-[#2B2D42] transition">FAQ</a>
            </div>
        </div>

        <div class="border-t border-[#EAE7E1] bg-[#F8F7F4]">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 text-xs text-[#6E7385] flex flex-wrap items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} AcPair</span>
                <span>Proyek PBL TRPL 302 Malam</span>
            </div>
        </div>
    </footer>

    <!-- GSAP + ScrollTrigger (gsap.com) & Lenis Smooth Scroll (lenis.dev) -->
    <script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/ScrollTrigger.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/lenis@1/dist/lenis.min.js" defer></script>

    <!-- AcPair Interactive Phone Demo & Motion Architecture (motion.dev ESM) -->
    <script src="{{ asset('js/acpair-landing-demo.js') }}?v={{ @filemtime(public_path('js/acpair-landing-demo.js')) ?: time() }}" defer></script>
    <script type="module" src="{{ asset('js/acpair-landing-motion.js') }}?v={{ @filemtime(public_path('js/acpair-landing-motion.js')) ?: time() }}"></script>
</body>
</html>
