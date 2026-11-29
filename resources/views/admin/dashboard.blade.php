@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('header_title', 'Dashboard')
@section('search_action', route('admin.pesanan.index'))
@section('search_placeholder', 'Cari pesanan, pelanggan, atau teknisi...')

@section('content')
    @php
        $namaDepan = explode(' ', trim(session('admin_nama', 'Admin')))[0] ?: 'Admin';
        $persenSelesai = $kpi['total_pesanan'] > 0
            ? min(100, round(($kpi['pesanan_selesai'] / $kpi['total_pesanan']) * 100))
            : 0;
        $persenOnline = $kpi['total_teknisi'] > 0
            ? min(100, round(($kpi['teknisi_online'] / $kpi['total_teknisi']) * 100))
            : 0;
    @endphp

    <!-- Sapaan & Aksi Cepat -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                Halo, {{ $namaDepan }}
            </h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Ringkasan pesanan servis AC, teknisi yang siap bertugas, dan pembayaran masuk hari ini.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.pesanan.index') }}" class="ac-btn-secondary">
                <span>Lihat Pesanan</span>
            </a>

            @if ($kpi['teknisi_menunggu'] > 0)
                <a href="{{ route('admin.teknisi.index', ['filter' => 'menunggu']) }}" class="ac-btn-primary">
                    <span>Verifikasi Teknisi</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-[#E6B89C] text-[#2B2D42] tabular-nums">
                        {{ $kpi['teknisi_menunggu'] }}
                    </span>
                </a>
            @else
                <a href="{{ route('admin.teknisi.index') }}" class="ac-btn-primary">
                    <span>Daftar Teknisi</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 4 Kartu Ringkasan Utama (Dapat Diklik Langsung ke Halaman Terkait) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-7">
        <!-- Kartu 1: Total Pesanan -->
        <a href="{{ route('admin.pesanan.index') }}" class="ac-card-interactive p-5 flex flex-col justify-between group">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Total Pesanan</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>
                    </svg>
                </div>
            </div>

            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($kpi['total_pesanan']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">pesanan</span>
            </div>

            <div>
                <div class="ac-progress-track mb-2" aria-hidden="true">
                    <div class="ac-progress-fill" style="width: {{ $persenSelesai }}%"></div>
                </div>
                <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                    <span class="font-semibold text-[#065F46]">{{ $kpi['pesanan_selesai'] }} selesai</span>
                    &middot; {{ $kpi['pesanan_proses'] }} sedang berjalan
                </p>
            </div>
        </a>

        <!-- Kartu 2: Teknisi Siap Bertugas -->
        <a href="{{ route('admin.teknisi.index') }}" class="ac-card-interactive p-5 flex flex-col justify-between group">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Teknisi Online</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12.53 18.22l-.53.53-.53-.53a.75.75 0 011.06 0z"/>
                    </svg>
                </div>
            </div>

            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#0369A1] tabular-nums leading-none">
                    {{ number_format($kpi['teknisi_online']) }}
                </span>
                <span class="text-sm font-semibold text-[#6E7385] tabular-nums">
                    / {{ number_format($kpi['total_teknisi']) }} teknisi
                </span>
            </div>

            <div>
                <div class="ac-progress-track mb-2" aria-hidden="true">
                    <div class="ac-progress-fill" style="width: {{ $persenOnline }}%"></div>
                </div>
                @if ($kpi['teknisi_menunggu'] > 0)
                    <p class="text-xs font-semibold text-[#8A4A28] tabular-nums">
                        {{ $kpi['teknisi_menunggu'] }} teknisi menunggu verifikasi
                    </p>
                @else
                    <p class="text-xs font-medium text-[#6E7385]">
                        Semua teknisi sudah diverifikasi
                    </p>
                @endif
            </div>
        </a>

        <!-- Kartu 3: Total Pelanggan -->
        <a href="{{ route('admin.pelanggan.index') }}" class="ac-card-interactive p-5 flex flex-col justify-between group">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Total Pelanggan</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                    </svg>
                </div>
            </div>

            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($kpi['total_pelanggan']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">akun</span>
            </div>

            <p class="text-xs font-medium text-[#6E7385]">
                Pelanggan terdaftar di aplikasi AcPair
            </p>
        </a>

        <!-- Kartu 4: Pembayaran Masuk -->
        <a href="{{ route('admin.transaksi.index') }}" class="ac-card-interactive p-5 flex flex-col justify-between group">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Pembayaran Masuk</span>
                <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#059669] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>

            <div class="my-3">
                <span class="text-[24px] font-extrabold text-[#065F46] tabular-nums leading-none">
                    Rp {{ number_format($kpi['total_pendapatan'], 0, ',', '.') }}
                </span>
            </div>

            <p class="text-xs font-medium text-[#6E7385]">
                Total pembayaran yang sudah lunas
            </p>
        </a>
    </div>

    <!-- Konten Utama: Pesanan Terbaru (Kiri) + Antrian & Aktivitas (Kanan) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri (8/12): Pesanan Terbaru -->
        <section class="xl:col-span-8 ac-card overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-[#EAE7E1] flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Pesanan Terbaru</h2>
                    <p class="text-xs text-[#6E7385] mt-0.5">Daftar permintaan servis AC terbaru dari pelanggan</p>
                </div>
                <a href="{{ route('admin.pesanan.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#0369A1] hover:underline">
                    <span>Lihat Semua</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                    </svg>
                </a>
            </div>

            @if ($pesananTerbaru->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="ac-table">
                        <thead>
                            <tr>
                                <th>Pesanan &amp; Pelanggan</th>
                                <th>Layanan &amp; Teknisi</th>
                                <th class="text-right">Total Biaya</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesananTerbaru as $order)
                                @php
                                    $totalBiaya = (float) ($order->biaya_final ?? $order->biaya_utama ?? $order->harga_layanan ?? 0);
                                    $statusInfo = match ($order->status) {
                                        'selesai' => ['label' => 'Selesai', 'tone' => 'success', 'sub' => 'Pekerjaan selesai'],
                                        'dikerjakan' => ['label' => 'Dikerjakan', 'tone' => 'mist', 'sub' => 'Sedang diservis'],
                                        'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'tone' => 'mist', 'sub' => 'Dalam perjalanan'],
                                        'diterima' => ['label' => 'Diterima', 'tone' => 'mist', 'sub' => 'Siap berangkat'],
                                        'dibatalkan' => ['label' => 'Dibatalkan', 'tone' => 'danger', 'sub' => 'Pesanan batal'],
                                        default => ['label' => 'Menunggu Teknisi', 'tone' => 'sand', 'sub' => 'Belum diambil'],
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.pesanan.show', $order->id) }}" class="font-mono-data text-xs font-semibold text-[#0369A1] hover:underline">
                                            #ORD-{{ $order->id }}
                                        </a>
                                        <div class="font-bold text-[#2B2D42] text-[13.5px] mt-0.5">
                                            {{ $order->nama_pelanggan }}
                                        </div>
                                        <div class="text-xs text-[#6E7385] tabular-nums">
                                            {{ $order->no_telepon_pelanggan }}
                                        </div>
                                    </td>

                                    <td>
                                        <div class="font-semibold text-[#2B2D42] text-[13.5px]">
                                            {{ $order->nama_layanan }}
                                        </div>
                                        <div class="text-xs text-[#6E7385] mt-0.5">
                                            Teknisi:
                                            <span class="font-semibold {{ $order->nama_teknisi ? 'text-[#2B2D42]' : 'text-[#8A4A28]' }}">
                                                {{ $order->nama_teknisi ?? 'Belum ada' }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="text-right whitespace-nowrap">
                                        <span class="font-bold text-[#2B2D42] tabular-nums">
                                            Rp {{ number_format($totalBiaya, 0, ',', '.') }}
                                        </span>
                                    </td>

                                    <td class="whitespace-nowrap">
                                        <x-admin.status-badge :tone="$statusInfo['tone']" :sub="$statusInfo['sub']">
                                            {{ $statusInfo['label'] }}
                                        </x-admin.status-badge>
                                    </td>

                                    <td class="text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.pesanan.show', $order->id) }}"
                                            class="ac-btn-secondary min-h-[36px] px-3 text-xs"
                                        >
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <x-admin.empty-state
                    title="Belum ada pesanan masuk"
                    description="Pesanan servis AC dari pelanggan akan tampil otomatis di sini."
                />
            @endif
        </section>

        <!-- Kolom Kanan (4/12): Antrian Verifikasi & Aktivitas Terbaru -->
        <div class="xl:col-span-4 space-y-6">
            <!-- Kartu Antrian Verifikasi Teknisi -->
            <section class="ac-card p-5 {{ $kpi['teknisi_menunggu'] > 0 ? 'border-l-4 border-l-[#E6B89C]' : '' }}">
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-[15px] font-bold text-[#2B2D42]">Verifikasi Teknisi</h2>
                        <p class="text-xs text-[#6E7385] mt-0.5">Pendaftar baru yang perlu diperiksa</p>
                    </div>
                    @if ($kpi['teknisi_menunggu'] > 0)
                        <x-admin.status-badge tone="sand" :dot="false">
                            {{ $kpi['teknisi_menunggu'] }} menunggu
                        </x-admin.status-badge>
                    @endif
                </div>

                @if ($antrianVerifikasiTeknisi->isNotEmpty())
                    <div class="space-y-2.5">
                        @foreach ($antrianVerifikasiTeknisi as $tek)
                            @php
                                $tInit = collect(explode(' ', trim($tek->nama)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                                    ->implode('') ?: 'TK';
                            @endphp
                            <div class="p-3 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-full bg-[#FBF3EE] border border-[#E6B89C] text-[#8A4A28] font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $tInit }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[13px] font-bold text-[#2B2D42] truncate">{{ $tek->nama }}</p>
                                        <p class="text-xs text-[#6E7385] truncate">
                                            {{ $tek->domisili_kota ?: 'Belum diisi' }} &middot; {{ $tek->kompetensi ?: 'Servis AC' }}
                                        </p>
                                    </div>
                                </div>
                                <a
                                    href="{{ route('admin.teknisi.show', $tek->id) }}"
                                    class="ac-btn-sand min-h-[36px] px-3 text-xs shrink-0"
                                >
                                    Periksa
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-6 px-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] text-center">
                        <div class="w-10 h-10 rounded-full bg-[#ECFDF5] text-[#059669] flex items-center justify-center mx-auto mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                            </svg>
                        </div>
                        <p class="text-xs font-semibold text-[#2B2D42]">Semua teknisi sudah diverifikasi</p>
                        <p class="text-[11.5px] text-[#6E7385] mt-0.5">Belum ada pendaftaran teknisi baru saat ini.</p>
                    </div>
                @endif
            </section>

            <!-- Kartu Aktivitas Terbaru (Bahasa Manusiawi) -->
            <section class="ac-card p-5">
                <div class="mb-3">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Aktivitas Terbaru</h2>
                    <p class="text-xs text-[#6E7385] mt-0.5">Catatan perubahan terakhir di sistem</p>
                </div>

                @if ($aktivitasTerbaru->isNotEmpty())
                    <div class="divide-y divide-[#EAE7E1]">
                        @foreach ($aktivitasTerbaru as $log)
                            <x-admin.activity-item :log="$log" />
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#6E7385] py-4 text-center">
                        Belum ada catatan aktivitas.
                    </p>
                @endif
            </section>
        </div>
    </div>
@endsection
