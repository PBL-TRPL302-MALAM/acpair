@extends('admin.layouts.app')

@section('title', 'Daftar Pelanggan')
@section('header_title', 'Pelanggan')
@section('search_action', route('admin.pelanggan.index'))
@section('search_placeholder', 'Cari nama pelanggan, nomor HP, atau alamat...')

@section('content')
    @php
        $persenAktif = $kpi['total_pelanggan'] > 0
            ? min(100, round(($kpi['pelanggan_aktif'] / $kpi['total_pelanggan']) * 100))
            : 0;
    @endphp

    <!-- Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">Daftar Pelanggan</h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Lihat akun pelanggan terdaftar, alamat lokasi, jumlah unit AC, dan riwayat pemesanan servis.
            </p>
        </div>

        @if ($search !== '')
            <a
                href="{{ route('admin.pelanggan.index') }}"
                class="ac-btn-secondary self-start sm:self-auto min-h-[38px] text-xs"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>Hapus Pencarian "{{ $search }}"</span>
            </a>
        @endif
    </div>

    <!-- 4 Kartu Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <!-- Total Pelanggan -->
        <div class="ac-card p-5 flex flex-col justify-between">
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
                Terdaftar di aplikasi pelanggan AcPair
            </p>
        </div>

        <!-- Pelanggan Pernah Memesan -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Pernah Memesan</span>
                <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#059669] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#065F46] tabular-nums leading-none">
                    {{ number_format($kpi['pelanggan_aktif']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">pelanggan</span>
            </div>
            <div>
                <div class="ac-progress-track mb-2" aria-hidden="true">
                    <div class="ac-progress-fill" style="width: {{ $persenAktif }}%"></div>
                </div>
                <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                    {{ $persenAktif }}% sudah pernah memesan servis
                </p>
            </div>
        </div>

        <!-- Unit AC Terdaftar -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Unit AC Terdaftar</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5A2.25 2.25 0 016 5.25h12a2.25 2.25 0 012.25 2.25v3A2.25 2.25 0 0118 12.75H6a2.25 2.25 0 01-2.25-2.25v-3zM7.5 16.5c0 1.243-.5 2.25-1.5 3m6-3c0 1.243-.5 2.25-1.5 3m6-3c0 1.243-.5 2.25-1.5 3"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($kpi['total_unit_ac']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">unit</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Total unit AC yang dicatat pelanggan
            </p>
        </div>

        <!-- Total Pesanan -->
        <a href="{{ route('admin.pesanan.index') }}" class="ac-card-interactive p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Total Pesanan</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#0369A1] tabular-nums leading-none">
                    {{ number_format($kpi['total_pesanan']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">pesanan</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Seluruh permintaan servis AC
            </p>
        </a>
    </div>

    <!-- Tabel Pelanggan -->
    <section class="ac-card overflow-hidden">
        @if ($pelangganList->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="ac-table">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>WhatsApp</th>
                            <th>Alamat</th>
                            <th>Unit AC</th>
                            <th>Riwayat Pesanan</th>
                            <th class="text-right">Total Belanja</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pelangganList as $p)
                            @php
                                $pInitials = collect(explode(' ', trim($p->nama)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                                    ->implode('') ?: 'PL';

                                $wa = preg_replace('/[^0-9]/', '', (string) $p->no_telepon);
                                if (str_starts_with($wa, '0')) {
                                    $wa = '62' . substr($wa, 1);
                                }

                                $tglDaftar = (string) ($p->created_at ?? '-');
                                try {
                                    if ($tglDaftar !== '' && $tglDaftar !== '-') {
                                        $tglDaftar = \Illuminate\Support\Carbon::parse($tglDaftar)->format('d M Y');
                                    }
                                } catch (\Throwable $e) {
                                }
                            @endphp
                            <tr>
                                <!-- Profil Pelanggan -->
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ $pInitials }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[#2B2D42] text-[13.5px] truncate max-w-[220px]">
                                                {{ $p->nama }}
                                            </div>
                                            <div class="text-[11.5px] text-[#6E7385] mt-0.5 flex items-center gap-1.5 whitespace-nowrap">
                                                <span class="font-mono-data">#CUS-{{ str_pad((string) $p->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                <span>&middot;</span>
                                                <span class="tabular-nums">Daftar {{ $tglDaftar }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kontak WhatsApp -->
                                <td class="whitespace-nowrap">
                                    <a
                                        href="https://wa.me/{{ $wa }}"
                                        target="_blank"
                                        rel="noopener"
                                        title="Chat WhatsApp {{ $p->nama }}"
                                        class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#2B2D42] hover:text-[#0369A1] tabular-nums"
                                    >
                                        <svg class="w-4 h-4 text-[#0369A1] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
                                        </svg>
                                        <span>{{ $p->no_telepon }}</span>
                                    </a>
                                </td>

                                <!-- Alamat & Tautan Maps -->
                                <td class="max-w-[260px]">
                                    <div class="text-[13px] font-medium text-[#2B2D42] truncate" title="{{ $p->alamat_detail ?: 'Belum mengisi alamat' }}">
                                        {{ $p->alamat_detail ?: 'Belum mengisi alamat' }}
                                    </div>
                                    @if ($p->lokasi_lat && $p->lokasi_lng)
                                        <a
                                            href="https://www.google.com/maps?q={{ $p->lokasi_lat }},{{ $p->lokasi_lng }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="inline-flex items-center gap-1 text-[11.5px] font-semibold text-[#0369A1] hover:underline mt-0.5"
                                        >
                                            <span>Buka di Google Maps</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                            </svg>
                                        </a>
                                    @endif
                                </td>

                                <!-- Jumlah Unit AC (Gaya Teks Aesthetic) -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge
                                        :tone="$p->total_unit_ac > 0 ? 'mist' : 'neutral'"
                                        :sub="$p->total_unit_ac > 0 ? 'Tercatat' : 'Belum diisi'"
                                    >
                                        {{ $p->total_unit_ac }} Unit AC
                                    </x-admin.status-badge>
                                </td>

                                <!-- Riwayat Pesanan (Gaya Teks Aesthetic) -->
                                <td class="whitespace-nowrap">
                                    @if ($p->total_pesanan > 0)
                                        <x-admin.status-badge
                                            :tone="$p->pesanan_selesai > 0 ? 'success' : 'sand'"
                                            :sub="$p->pesanan_selesai . ' selesai'"
                                        >
                                            {{ $p->total_pesanan }} Pesanan
                                        </x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge tone="neutral" sub="Belum memesan">
                                            0 Pesanan
                                        </x-admin.status-badge>
                                    @endif
                                </td>

                                <!-- Total Belanja -->
                                <td class="text-right whitespace-nowrap">
                                    <span class="font-bold text-[#2B2D42] tabular-nums">
                                        Rp {{ number_format($p->total_belanja, 0, ',', '.') }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E7385]">
                <span class="tabular-nums">
                    Menampilkan <strong class="text-[#2B2D42]">{{ $pelangganList->count() }}</strong> dari <strong class="text-[#2B2D42]">{{ $kpi['total_pelanggan'] }}</strong> pelanggan terdaftar
                </span>
                @if ($search !== '')
                    <span>Kata kunci: <strong class="text-[#2B2D42]">"{{ $search }}"</strong></span>
                @endif
            </div>
        @else
            <x-admin.empty-state
                title="Data pelanggan tidak ditemukan"
                :description="$search !== '' ? 'Tidak ada pelanggan yang cocok dengan kata kunci pencarian Anda.' : 'Belum ada pelanggan yang terdaftar di aplikasi AcPair.'"
                :reset-url="$search !== '' ? route('admin.pelanggan.index') : null"
                reset-label="Tampilkan Semua Pelanggan"
            />
        @endif
    </section>
@endsection
