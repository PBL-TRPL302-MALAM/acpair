@extends('admin.layouts.app')

@section('title', 'Detail Pesanan #ORD-' . $order->id)
@section('header_title', 'Detail Pesanan')
@section('search_action', route('admin.pesanan.index'))
@section('search_placeholder', 'Cari ID pesanan, pelanggan, atau teknisi...')

@section('content')
    @php
        $biayaUtama = (float) ($order->biaya_utama ?? $order->harga_layanan ?? 0);
        $biayaTambahanTotal = (float) ($order->biaya_tambahan_total ?? 0);
        $biayaFinal = (float) ($order->biaya_final ?? ($biayaUtama + $biayaTambahanTotal));

        $waPelanggan = preg_replace('/[^0-9]/', '', (string) $order->no_telepon_pelanggan);
        if (str_starts_with($waPelanggan, '0')) {
            $waPelanggan = '62' . substr($waPelanggan, 1);
        }

        $waTeknisi = preg_replace('/[^0-9]/', '', (string) ($order->no_telepon_teknisi ?? ''));
        if (str_starts_with($waTeknisi, '0')) {
            $waTeknisi = '62' . substr($waTeknisi, 1);
        }

        $pInitials = collect(explode(' ', trim($order->nama_pelanggan)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
            ->implode('') ?: 'PL';

        $tInitials = $order->nama_teknisi
            ? (collect(explode(' ', trim($order->nama_teknisi)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'TK')
            : 'TK';

        $statusOrderRank = match ($order->status) {
            'menunggu_teknisi' => 1,
            'diterima' => 2,
            'menuju_lokasi' => 3,
            'dikerjakan' => 4,
            'selesai' => 6,
            'dibatalkan' => 0,
            default => 1,
        };

        $statusMeta = match ($order->status) {
            'menunggu_teknisi' => ['label' => 'Menunggu Teknisi', 'tone' => 'sand', 'sub' => 'Belum diambil teknisi'],
            'diterima' => ['label' => 'Diterima', 'tone' => 'mist', 'sub' => 'Teknisi siap berangkat'],
            'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'tone' => 'mist', 'sub' => 'Dalam perjalanan'],
            'dikerjakan' => ['label' => 'Sedang Dikerjakan', 'tone' => 'mist', 'sub' => 'Unit AC sedang diservis'],
            'selesai' => ['label' => 'Selesai', 'tone' => 'success', 'sub' => 'Pekerjaan selesai'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'tone' => 'danger', 'sub' => 'Pesanan dibatalkan'],
            default => ['label' => ucwords(str_replace('_', ' ', (string) $order->status)), 'tone' => 'neutral', 'sub' => null],
        };

        $waktuPesan = (string) ($order->created_at ?? '-');
        try {
            if ($waktuPesan !== '' && $waktuPesan !== '-') {
                $waktuPesan = \Illuminate\Support\Carbon::parse($waktuPesan)->format('d M Y, H:i');
            }
        } catch (\Throwable $e) {
        }

        $isPaid = $pembayaranUtama && $pembayaranUtama->status === 'settlement';
    @endphp

    <!-- Breadcrumb Sederhana -->
    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2 text-xs text-[#6E7385] mb-4">
        <a href="{{ route('admin.pesanan.index') }}" class="font-semibold hover:text-[#0369A1] inline-flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
            </svg>
            <span>Daftar Pesanan</span>
        </a>
        <span aria-hidden="true">/</span>
        <span class="font-mono-data font-semibold text-[#2B2D42]">#ORD-{{ $order->id }}</span>
    </nav>

    <!-- Header Pesanan -->
    <section class="ac-card p-5 sm:p-6 mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                    Pesanan <span class="font-mono-data">#ORD-{{ $order->id }}</span>
                </h1>
                <button
                    type="button"
                    data-copy-text="#ORD-{{ $order->id }}"
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#F8F7F4] hover:bg-[#F2F0EB] border border-[#EAE7E1] text-[11.5px] font-semibold text-[#6E7385] hover:text-[#2B2D42] transition cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/>
                    </svg>
                    <span data-copy-label>Salin ID</span>
                </button>
            </div>

            <!-- Status Teks Aesthetic -->
            <div class="flex flex-wrap items-center gap-6 mt-3">
                <x-admin.status-badge :tone="$statusMeta['tone']" :sub="$statusMeta['sub']">
                    {{ $statusMeta['label'] }}
                </x-admin.status-badge>

                <x-admin.status-badge
                    :tone="$isPaid ? 'success' : 'sand'"
                    :sub="strtoupper((string) ($pembayaranUtama->metode ?? $order->metode_pembayaran ?? 'QRIS'))"
                >
                    {{ $isPaid ? 'Sudah Lunas' : 'Belum Lunas' }}
                </x-admin.status-badge>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#6E7385] mt-3 tabular-nums">
                <span>Jadwal: <strong class="text-[#2B2D42]">{{ $order->jadwal }} WIB</strong></span>
                <span>&middot;</span>
                <span>Dipesan: <strong class="text-[#2B2D42]">{{ $waktuPesan }}</strong></span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($order->nama_teknisi && $waTeknisi !== '')
                <a href="https://wa.me/{{ $waTeknisi }}" target="_blank" rel="noopener" class="ac-btn-mist">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
                    </svg>
                    <span>Chat Teknisi</span>
                </a>
            @endif

            <a href="https://wa.me/{{ $waPelanggan }}" target="_blank" rel="noopener" class="ac-btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
                </svg>
                <span>Hubungi Pelanggan</span>
            </a>
        </div>
    </section>

    <!-- Layout 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri (7/12): Perkembangan Pesanan, Pelanggan & Unit, Teknisi -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Kartu 1: Perkembangan Pesanan -->
            <section class="ac-card p-5 sm:p-6">
                <div class="mb-5">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Perkembangan Pesanan</h2>
                    <p class="text-xs text-[#6E7385] mt-0.5">Urutan tahapan pengerjaan servis AC dari awal hingga selesai</p>
                </div>

                @if ($order->status === 'dibatalkan')
                    <div class="ac-alert ac-alert-error mb-5">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-[#DC2626] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <div class="font-bold">Pesanan Dibatalkan</div>
                                <p class="text-xs font-medium mt-0.5">Pesanan ini sudah dibatalkan dan tidak dilanjutkan pengerjaannya.</p>
                            </div>
                        </div>
                    </div>
                @endif

                <ol class="relative pl-8 space-y-6 before:content-[''] before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-0.5 before:bg-[#EAE7E1]">
                    <!-- Tahap 1: Pesanan Dibuat -->
                    <li class="relative">
                        <span class="absolute -left-8 top-0.5 w-6 h-6 rounded-full bg-[#38BDF8] text-white flex items-center justify-center ring-4 ring-white" aria-hidden="true">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                            </svg>
                        </span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-bold text-[#2B2D42]">Pesanan Dibuat</h3>
                            <span class="text-xs text-[#6E7385] tabular-nums">{{ $waktuPesan }}</span>
                        </div>
                        <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                            Pelanggan memesan layanan <strong class="text-[#2B2D42]">{{ $order->nama_layanan }}</strong> melalui aplikasi AcPair.
                        </p>
                    </li>

                    <!-- Tahap 2: Diterima Teknisi -->
                    <li class="relative">
                        <span class="absolute -left-8 top-0.5 w-6 h-6 rounded-full {{ $statusOrderRank >= 2 ? 'bg-[#38BDF8] text-white' : 'bg-[#F2F0EB] text-[#6E7385] border border-[#EAE7E1]' }} flex items-center justify-center ring-4 ring-white text-[11px] font-bold" aria-hidden="true">
                            @if ($statusOrderRank >= 2)
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                </svg>
                            @else
                                2
                            @endif
                        </span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-bold text-[#2B2D42]">Diterima Teknisi</h3>
                            <span class="text-xs text-[#6E7385]">{{ $order->nama_teknisi ? 'Sudah ada teknisi' : 'Menunggu' }}</span>
                        </div>
                        <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                            @if ($order->nama_teknisi)
                                Ditangani oleh <strong class="text-[#2B2D42]">{{ $order->nama_teknisi }}</strong> (<span class="font-mono-data">#TEK-{{ $order->teknisi_id }}</span>).
                            @else
                                Menunggu teknisi terdekat menerima pesanan ini.
                            @endif
                        </p>
                    </li>

                    <!-- Tahap 3: Menuju Lokasi -->
                    <li class="relative">
                        <span class="absolute -left-8 top-0.5 w-6 h-6 rounded-full {{ $statusOrderRank >= 3 ? 'bg-[#38BDF8] text-white' : 'bg-[#F2F0EB] text-[#6E7385] border border-[#EAE7E1]' }} flex items-center justify-center ring-4 ring-white text-[11px] font-bold" aria-hidden="true">
                            @if ($statusOrderRank >= 3)
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                </svg>
                            @else
                                3
                            @endif
                        </span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-bold text-[#2B2D42]">Teknisi Menuju Lokasi</h3>
                            <span class="text-xs text-[#6E7385] tabular-nums">
                                {{ $trackingLogs->first()->waktu ?? ($statusOrderRank >= 3 ? 'Tercatat' : '-') }}
                            </span>
                        </div>
                        <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                            @if ($trackingLogs->isNotEmpty())
                                Posisi terakhir teknisi tercatat ({{ $trackingLogs->count() }} titik lokasi).
                                <a
                                    href="https://www.google.com/maps?q={{ $trackingLogs->first()->latitude }},{{ $trackingLogs->first()->longitude }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-semibold text-[#0369A1] hover:underline ml-1"
                                >
                                    Buka di Maps
                                </a>
                            @else
                                Perjalanan teknisi menuju alamat pelanggan.
                            @endif
                        </p>
                    </li>

                    <!-- Tahap 4: Sedang Dikerjakan -->
                    <li class="relative {{ $order->status === 'dikerjakan' ? 'p-4 rounded-2xl bg-[#E0F2FE]/55 border border-[#38BDF8]/40' : '' }}">
                        <span class="absolute {{ $order->status === 'dikerjakan' ? '-left-8 top-4' : '-left-8 top-0.5' }} w-6 h-6 rounded-full {{ $statusOrderRank >= 4 ? 'bg-[#38BDF8] text-white' : 'bg-[#F2F0EB] text-[#6E7385] border border-[#EAE7E1]' }} flex items-center justify-center ring-4 ring-white text-[11px] font-bold" aria-hidden="true">
                            @if ($statusOrderRank >= 6)
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                </svg>
                            @elseif ($statusOrderRank >= 4)
                                <span class="w-2 h-2 rounded-full bg-white"></span>
                            @else
                                4
                            @endif
                        </span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-bold {{ $order->status === 'dikerjakan' ? 'text-[#0369A1]' : 'text-[#2B2D42]' }}">
                                Sedang Dikerjakan
                            </h3>
                            @if ($order->status === 'dikerjakan')
                                <span class="text-xs font-bold text-[#0369A1]">Tahap saat ini</span>
                            @endif
                        </div>
                        <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                            Teknisi memeriksa dan mengerjakan layanan {{ $order->nama_layanan }} pada unit AC pelanggan.
                        </p>
                    </li>

                    <!-- Temuan / Biaya Tambahan (Jika Ada) -->
                    @foreach ($temuanList as $temuan)
                        @php
                            $temuanTone = match ($temuan->status_approval) {
                                'disetujui' => 'success',
                                'ditolak' => 'danger',
                                default => 'sand',
                            };
                            $temuanLabel = match ($temuan->status_approval) {
                                'disetujui' => 'Disetujui Pelanggan',
                                'ditolak' => 'Ditolak Pelanggan',
                                default => 'Menunggu Persetujuan',
                            };
                        @endphp
                        <li class="relative p-4 rounded-2xl bg-[#FBF3EE] border border-[#E6B89C]">
                            <span class="absolute -left-8 top-4 w-6 h-6 rounded-full bg-[#E6B89C] text-[#2B2D42] flex items-center justify-center ring-4 ring-white" aria-hidden="true">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008z"/>
                                </svg>
                            </span>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <h3 class="text-[13px] font-bold text-[#2B2D42]">Temuan Tambahan</h3>
                                        <x-admin.status-badge :tone="$temuanTone">{{ $temuanLabel }}</x-admin.status-badge>
                                    </div>
                                    <p class="text-xs text-[#2B2D42] mt-1.5 leading-relaxed">
                                        {{ $temuan->deskripsi }}
                                    </p>
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#6E7385] tabular-nums">
                                        <span>Estimasi: <strong class="text-[#2B2D42]">Rp {{ number_format((float) $temuan->estimasi_biaya, 0, ',', '.') }}</strong></span>
                                        @if (!empty($temuan->status_pembayaran))
                                            <span>&middot;</span>
                                            <span>Bayar: <strong class="text-[#2B2D42]">{{ ucfirst(str_replace('_', ' ', (string) $temuan->status_pembayaran)) }}</strong></span>
                                        @endif
                                        <span>&middot;</span>
                                        <span>{{ $temuan->created_at }}</span>
                                    </div>
                                </div>

                                @if (!empty($temuan->foto_path))
                                    @php
                                        $temuanFotoUrl = $temuan->foto_url ?? \App\Support\MediaStorage::publicUrl($temuan->foto_path) ?? asset($temuan->foto_path);
                                    @endphp
                                    <button
                                        type="button"
                                        data-lightbox-src="{{ $temuanFotoUrl }}"
                                        data-lightbox-caption="Bukti Temuan — {{ $temuan->deskripsi }}"
                                        class="group relative w-16 h-16 rounded-xl overflow-hidden border border-[#E6B89C] bg-white shrink-0 cursor-zoom-in"
                                        title="Klik untuk memperbesar foto bukti temuan"
                                    >
                                        <img
                                            src="{{ $temuanFotoUrl }}"
                                            alt="Foto bukti temuan"
                                            class="w-full h-full object-cover group-hover:scale-105 transition"
                                        >
                                    </button>
                                @endif
                            </div>
                        </li>
                    @endforeach

                    <!-- Tahap Akhir: Selesai & Pembayaran -->
                    <li class="relative">
                        <span class="absolute -left-8 top-0.5 w-6 h-6 rounded-full {{ $order->status === 'selesai' ? 'bg-[#059669] text-white' : 'bg-[#F2F0EB] text-[#6E7385] border border-[#EAE7E1]' }} flex items-center justify-center ring-4 ring-white text-[11px] font-bold" aria-hidden="true">
                            @if ($order->status === 'selesai')
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.6" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                </svg>
                            @else
                                5
                            @endif
                        </span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-[13.5px] font-bold text-[#2B2D42]">Selesai &amp; Pembayaran</h3>
                            <span class="text-xs text-[#6E7385] tabular-nums">
                                {{ $pembayaranUtama->paid_at ?? ($order->status === 'selesai' ? 'Selesai' : '-') }}
                            </span>
                        </div>
                        <p class="text-xs text-[#6E7385] mt-1 leading-relaxed">
                            @if ($isPaid)
                                Pembayaran sudah lunas via <strong class="text-[#2B2D42]">{{ strtoupper((string) $pembayaranUtama->metode) }}</strong>
                                @if ($pembayaranUtama->transaction_id)
                                    (<span class="font-mono-data">{{ $pembayaranUtama->transaction_id }}</span>).
                                @endif
                            @elseif ($order->status === 'selesai')
                                Servis telah selesai, menunggu pelunasan pembayaran oleh pelanggan.
                            @else
                                Pesanan ditutup setelah pekerjaan selesai dan pembayaran dikonfirmasi.
                            @endif
                        </p>
                    </li>
                </ol>
            </section>

            <!-- Kartu 2: Informasi Pelanggan & Unit AC -->
            <section class="ac-card p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Pelanggan &amp; Unit AC</h2>
                    <span class="font-mono-data text-xs font-semibold text-[#6E7385]">
                        #CUS-{{ str_pad((string) $order->pelanggan_id, 4, '0', STR_PAD_LEFT) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Sub-kartu Pelanggan -->
                    <div class="p-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E7385] mb-3">Pelanggan</div>
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-10 h-10 rounded-full bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] font-bold text-xs flex items-center justify-center shrink-0">
                                {{ $pInitials }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-[#2B2D42] text-[13.5px] truncate">{{ $order->nama_pelanggan }}</div>
                                <div class="text-xs text-[#6E7385] tabular-nums">{{ $order->no_telepon_pelanggan }}</div>
                            </div>
                        </div>

                        <div class="text-[11.5px] text-[#6E7385]">Alamat Pengerjaan:</div>
                        <p class="text-xs font-semibold text-[#2B2D42] mt-0.5 leading-relaxed">
                            {{ $order->alamat_detail ?: 'Alamat belum diisi' }}
                        </p>

                        @if ($order->lokasi_lat && $order->lokasi_lng)
                            <a
                                href="https://www.google.com/maps?q={{ $order->lokasi_lat }},{{ $order->lokasi_lng }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-[#0369A1] hover:underline mt-2"
                            >
                                <span>Buka Alamat di Google Maps</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                </svg>
                            </a>
                        @endif
                    </div>

                    <!-- Sub-kartu Unit AC -->
                    <div class="p-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#6E7385] mb-3">Unit AC &amp; Layanan</div>
                        <div class="flex items-start gap-3 mb-3">
                            <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5A2.25 2.25 0 016 5.25h12a2.25 2.25 0 012.25 2.25v3A2.25 2.25 0 0118 12.75H6a2.25 2.25 0 01-2.25-2.25v-3zM7.5 16.5c0 1.243-.5 2.25-1.5 3m6-3c0 1.243-.5 2.25-1.5 3m6-3c0 1.243-.5 2.25-1.5 3"/>
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-[#2B2D42] text-[13.5px]">
                                    {{ $order->merek ? $order->merek . ' · ' . ($order->jenis_ac ?? 'Split') . ' ' . ($order->kapasitas_pk ?? '') : 'Unit AC Standar' }}
                                </div>
                                <div class="text-xs text-[#6E7385] mt-0.5">
                                    Layanan: <strong class="text-[#2B2D42]">{{ $order->nama_layanan }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="text-[11.5px] text-[#6E7385]">Catatan Unit / Ruangan:</div>
                        <p class="text-xs font-semibold text-[#2B2D42] mt-0.5 leading-relaxed">
                            {{ $order->catatan_unit ?: 'Tidak ada catatan khusus dari pelanggan.' }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Kartu 3: Teknisi Penanggung Jawab -->
            <section class="ac-card p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Teknisi yang Menangani</h2>
                    @if ($order->nama_teknisi)
                        <div class="inline-flex items-center gap-1 text-xs font-bold text-[#2B2D42] tabular-nums">
                            <svg class="w-4 h-4 text-[#D98E62]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span>{{ number_format((float) ($order->rating_teknisi ?? 0), 1) }}</span>
                            <span class="font-medium text-[#6E7385]">({{ $teknisiServisCount }} servis selesai)</span>
                        </div>
                    @endif
                </div>

                @if ($order->nama_teknisi)
                    <div class="p-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-full bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] font-bold text-sm flex items-center justify-center shrink-0">
                                {{ $tInitials }}
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('admin.teknisi.show', $order->teknisi_id) }}" class="text-sm font-bold text-[#2B2D42] hover:text-[#0369A1] block truncate">
                                    {{ $order->nama_teknisi }}
                                </a>
                                <p class="text-xs text-[#6E7385] truncate mt-0.5">
                                    {{ $order->kompetensi_teknisi ?: 'Teknisi Resmi AcPair' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <a href="{{ route('admin.teknisi.show', $order->teknisi_id) }}" class="ac-btn-secondary min-h-[38px] px-3.5 text-xs">
                                Lihat Profil
                            </a>
                            @if ($waTeknisi !== '')
                                <a href="https://wa.me/{{ $waTeknisi }}" target="_blank" rel="noopener" class="ac-btn-mist min-h-[38px] px-3.5 text-xs">
                                    WhatsApp
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-2xl bg-[#FBF3EE] border border-[#E6B89C] text-xs font-medium text-[#8A4A28]">
                        Pesanan ini masih menunggu teknisi lapangan untuk menerima penugasan.
                    </div>
                @endif
            </section>
        </div>

        <!-- Kolom Kanan (5/12): Rincian Biaya, Ulasan, & Riwayat Aktivitas -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Kartu Rincian Biaya -->
            <section class="ac-card p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Rincian Biaya</h2>
                    <span class="text-xs font-semibold text-[#6E7385] uppercase">
                        {{ $pembayaranUtama->metode ?? $order->metode_pembayaran ?? 'QRIS' }}
                    </span>
                </div>

                <div class="space-y-3 text-[13px]">
                    <div class="flex items-start justify-between gap-3 py-2 border-b border-[#EAE7E1]">
                        <div>
                            <div class="font-semibold text-[#2B2D42]">Layanan Utama</div>
                            <div class="text-xs text-[#6E7385]">{{ $order->nama_layanan }}</div>
                        </div>
                        <span class="font-bold text-[#2B2D42] tabular-nums whitespace-nowrap">
                            Rp {{ number_format($biayaUtama, 0, ',', '.') }}
                        </span>
                    </div>

                    @forelse ($temuanList as $temuan)
                        @php
                            $tTone = match ($temuan->status_approval) {
                                'disetujui' => 'success',
                                'ditolak' => 'danger',
                                default => 'sand',
                            };
                        @endphp
                        <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-[#2B2D42]">Biaya Tambahan</div>
                                <p class="text-xs text-[#6E7385] mt-0.5 leading-relaxed">{{ $temuan->deskripsi }}</p>
                                <div class="mt-2">
                                    <x-admin.status-badge :tone="$tTone">
                                        {{ ucfirst((string) $temuan->status_approval) }}
                                    </x-admin.status-badge>
                                </div>
                            </div>
                            <span class="font-bold text-[#2B2D42] tabular-nums whitespace-nowrap shrink-0">
                                Rp {{ number_format((float) $temuan->estimasi_biaya, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <div class="flex items-center justify-between py-1 text-xs text-[#6E7385]">
                            <span>Biaya Tambahan</span>
                            <span class="font-semibold text-[#2B2D42] tabular-nums">
                                Rp {{ number_format($biayaTambahanTotal, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforelse

                    <!-- Total Tagihan -->
                    <div class="pt-4 border-t border-[#EAE7E1] flex items-end justify-between gap-3">
                        <div>
                            <div class="text-xs font-semibold text-[#6E7385]">Total Tagihan</div>
                            <div class="text-2xl font-extrabold text-[#2B2D42] tabular-nums mt-0.5">
                                Rp {{ number_format($biayaFinal, 0, ',', '.') }}
                            </div>
                        </div>
                        <x-admin.status-badge :tone="$isPaid ? 'success' : 'sand'" :sub="$isPaid ? 'Terverifikasi' : 'Menunggu bayar'">
                            {{ $isPaid ? 'Lunas' : 'Belum Lunas' }}
                        </x-admin.status-badge>
                    </div>

                    <!-- Daftar Riwayat Pembayaran (Memanfaatkan $pembayaranList penuh) -->
                    @if ($pembayaranList->isNotEmpty())
                        <div class="pt-4 mt-2 border-t border-[#EAE7E1]">
                            <div class="text-xs font-bold text-[#2B2D42] mb-2.5">Catatan Pembayaran</div>
                            <div class="space-y-2">
                                @foreach ($pembayaranList as $pay)
                                    @php
                                        $payTone = match ($pay->status) {
                                            'settlement' => 'success',
                                            'pending' => 'sand',
                                            default => 'danger',
                                        };
                                        $payLabel = match ($pay->status) {
                                            'settlement' => 'Lunas',
                                            'pending' => 'Menunggu',
                                            default => ucfirst((string) $pay->status),
                                        };
                                    @endphp
                                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] space-y-2">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-[#2B2D42] tabular-nums">
                                                    Rp {{ number_format((float) $pay->jumlah, 0, ',', '.') }}
                                                    <span class="font-medium text-[#6E7385] uppercase">&middot; {{ $pay->metode ?? 'QRIS' }}</span>
                                                </div>
                                                <div class="text-[11px] text-[#6E7385] font-mono-data truncate mt-0.5">
                                                    {{ $pay->transaction_id ?: 'TRX-' . $pay->id }}
                                                    @if (!empty($pay->jenis))
                                                        &middot; {{ ucfirst((string) $pay->jenis) }}
                                                    @endif
                                                </div>
                                            </div>
                                            <x-admin.status-badge :tone="$payTone">{{ $payLabel }}</x-admin.status-badge>
                                        </div>
                                        <div class="pt-2 border-t border-[#EAE7E1]/80 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <span class="text-[#6E7385]">
                                                @if (!empty($pay->dikonfirmasi_oleh))
                                                    Dikonfirmasi: <strong class="text-[#2B2D42]">{{ $pay->nama_konfirmator ?? ('Teknisi #' . $pay->dikonfirmasi_oleh) }}</strong>
                                                @else
                                                    Bukti: <strong class="text-[#2B2D42]">{{ !empty($pay->bukti_pembayaran) ? 'Tersedia' : 'Belum ada' }}</strong>
                                                @endif
                                            </span>
                                            <a
                                                href="{{ route('admin.transaksi.show', $pay->id) }}"
                                                class="font-bold text-[#0369A1] hover:underline"
                                            >
                                                Lihat Detail Transaksi &amp; Bukti &rarr;
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            <!-- Kartu Penilaian & Ulasan -->
            <section class="ac-card p-5 sm:p-6">
                <h2 class="text-[15px] font-bold text-[#2B2D42] mb-3">Ulasan Pelanggan</h2>
                @if ($ratingUlasan)
                    <div class="p-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="inline-flex items-center gap-1" aria-label="Rating {{ $ratingUlasan->skor }} dari 5">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg class="w-4 h-4 {{ $s <= (int) $ratingUlasan->skor ? 'text-[#D98E62]' : 'text-[#DDD8CE]' }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                @endfor
                                <span class="text-xs font-bold text-[#2B2D42] ml-1 tabular-nums">{{ $ratingUlasan->skor }}/5</span>
                            </div>
                            <span class="text-[11px] text-[#6E7385] tabular-nums">{{ $ratingUlasan->created_at }}</span>
                        </div>
                        <p class="text-xs text-[#2B2D42] leading-relaxed">
                            "{{ $ratingUlasan->ulasan ?: 'Pelanggan memberi rating tanpa komentar tambahan.' }}"
                        </p>
                    </div>
                @else
                    <p class="text-xs text-[#6E7385]">
                        Belum ada penilaian atau ulasan untuk pesanan ini.
                    </p>
                @endif
            </section>

            <!-- Kartu Riwayat Aktivitas Pesanan -->
            <section class="ac-card p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div>
                        <h2 class="text-[15px] font-bold text-[#2B2D42]">Riwayat Aktivitas</h2>
                        <p class="text-xs text-[#6E7385] mt-0.5">Catatan perubahan pada pesanan ini</p>
                    </div>
                    @if ($activityLogs->isNotEmpty())
                        <span class="text-xs font-semibold text-[#6E7385] tabular-nums">{{ $activityLogs->count() }} catatan</span>
                    @endif
                </div>

                @if ($activityLogs->isNotEmpty())
                    <div class="divide-y divide-[#EAE7E1] max-h-72 overflow-y-auto pr-1">
                        @foreach ($activityLogs as $log)
                            <x-admin.activity-item :log="$log" />
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#6E7385]">
                        Belum ada catatan aktivitas untuk pesanan ini.
                    </p>
                @endif
            </section>
        </div>
    </div>
@endsection
