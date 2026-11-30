@extends('admin.layouts.app')

@section('title', 'Daftar Teknisi')
@section('header_title', 'Teknisi')
@section('search_action', route('admin.teknisi.index'))
@section('search_placeholder', 'Cari nama teknisi, nomor HP, atau kota...')

@section('content')
    @php
        $onlinePct = $ringkasan['total'] > 0
            ? min(100, round(($ringkasan['online'] / $ringkasan['total']) * 100))
            : 0;
        $hasActiveFilters = ($filter !== 'semua') || ($statusVerif !== '') || ($kota !== '') || ($search !== '');
    @endphp

    <!-- Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">Daftar Teknisi</h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Pantau teknisi yang siap bertugas, periksa pendaftar baru, dan atur status aktif akun.
            </p>
        </div>

        @if ($ringkasan['menunggu'] > 0 && $filter !== 'menunggu')
            <a
                href="{{ route('admin.teknisi.index', ['filter' => 'menunggu']) }}"
                class="ac-btn-sand self-start sm:self-auto"
            >
                <span>Periksa Pendaftar Baru</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-white text-[#8A4A28] tabular-nums">
                    {{ $ringkasan['menunggu'] }}
                </span>
            </a>
        @endif
    </div>

    <!-- 4 Kartu Ringkasan (Klik Kartu untuk Filter Cepat) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <!-- Total Teknisi -->
        <a
            href="{{ route('admin.teknisi.index') }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $filter === 'semua' && !$statusVerif && !$kota ? 'ring-2 ring-[#38BDF8]/40 border-[#38BDF8]/60' : '' }}"
        >
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Total Teknisi</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($ringkasan['total']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">orang</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                <span class="font-semibold text-[#0369A1]">{{ $ringkasan['disetujui'] }} disetujui</span> aktif di sistem
            </p>
        </a>

        <!-- Teknisi Online -->
        <a
            href="{{ route('admin.teknisi.index', ['filter' => 'online']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $filter === 'online' ? 'ring-2 ring-[#38BDF8]/40 border-[#38BDF8]/60' : '' }}"
        >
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
                    {{ number_format($ringkasan['online']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">siap bertugas</span>
            </div>
            <div>
                <div class="ac-progress-track mb-2" aria-hidden="true">
                    <div class="ac-progress-fill" style="width: {{ $onlinePct }}%"></div>
                </div>
                <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                    {{ $onlinePct }}% dari seluruh teknisi
                </p>
            </div>
        </a>

        <!-- Menunggu Verifikasi -->
        <a
            href="{{ route('admin.teknisi.index', ['filter' => 'menunggu']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $ringkasan['menunggu'] > 0 ? 'border-l-4 border-l-[#E6B89C]' : '' }} {{ $filter === 'menunggu' ? 'ring-2 ring-[#E6B89C] border-[#E6B89C]' : '' }}"
        >
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Menunggu Verifikasi</span>
                <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-center justify-between gap-2">
                <span class="text-[28px] font-extrabold {{ $ringkasan['menunggu'] > 0 ? 'text-[#8A4A28]' : 'text-[#2B2D42]' }} tabular-nums leading-none">
                    {{ number_format($ringkasan['menunggu']) }}
                </span>
                @if ($ringkasan['menunggu'] > 0)
                    <x-admin.status-badge tone="sand" :dot="false">Perlu diperiksa</x-admin.status-badge>
                @endif
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                {{ $ringkasan['menunggu'] > 0 ? 'Klik untuk memeriksa dokumen pendaftar' : 'Semua pendaftar sudah diperiksa' }}
            </p>
        </a>

        <!-- Rating Rata-rata -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Rating Rata-rata</span>
                <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($ringkasan['rating_rata'], 2) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">/ 5.0</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                Dari <span class="font-semibold text-[#2B2D42]">{{ number_format($ringkasan['total_ulasan']) }} ulasan</span> pelanggan
            </p>
        </div>
    </div>

    <!-- Bar Filter Sederhana -->
    <div class="ac-card p-3.5 sm:p-4 mb-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Tab Pilihan Cepat -->
        <div class="flex flex-wrap items-center gap-1.5 bg-[#F8F7F4] p-1 rounded-xl border border-[#EAE7E1]">
            @php
                $pills = [
                    'semua' => ['label' => 'Semua', 'count' => $ringkasan['total']],
                    'online' => ['label' => 'Online', 'count' => $ringkasan['online']],
                    'offline' => ['label' => 'Offline', 'count' => $ringkasan['offline']],
                    'menunggu' => ['label' => 'Menunggu Verifikasi', 'count' => $ringkasan['menunggu']],
                ];
            @endphp

            @foreach ($pills as $key => $pill)
                @php $isActiveTab = $filter === $key; @endphp
                <a
                    href="{{ route('admin.teknisi.index', array_filter(['filter' => $key, 'q' => $search, 'kota' => $kota, 'status_verifikasi' => $statusVerif])) }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $isActiveTab ? 'bg-white text-[#2B2D42] shadow-sm border border-[#EAE7E1]' : 'text-[#6E7385] hover:text-[#2B2D42]' }}"
                >
                    <span>{{ $pill['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $key === 'menunggu' && $pill['count'] > 0 ? 'bg-[#FBF3EE] text-[#8A4A28]' : ($isActiveTab ? 'bg-[#E0F2FE] text-[#0369A1]' : 'bg-[#EAE7E1]/70 text-[#6E7385]') }}">
                        {{ $pill['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Dropdown Filter & Tombol Reset -->
        <form method="GET" action="{{ route('admin.teknisi.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="hidden" name="q" value="{{ $search }}">

            <select
                name="status_verifikasi"
                aria-label="Filter status verifikasi"
                onchange="this.form.submit()"
                class="h-10 px-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-xs font-semibold text-[#2B2D42] focus:outline-none focus:bg-white focus:border-[#38BDF8] focus:ring-2 focus:ring-[#38BDF8]/25 cursor-pointer"
            >
                <option value="">Semua Verifikasi</option>
                <option value="disetujui" @selected($statusVerif === 'disetujui')>Sudah Disetujui</option>
                <option value="menunggu" @selected($statusVerif === 'menunggu')>Menunggu Verifikasi</option>
                <option value="ditolak" @selected($statusVerif === 'ditolak')>Ditolak</option>
            </select>

            <select
                name="kota"
                aria-label="Filter wilayah kota"
                onchange="this.form.submit()"
                class="h-10 px-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-xs font-semibold text-[#2B2D42] focus:outline-none focus:bg-white focus:border-[#38BDF8] focus:ring-2 focus:ring-[#38BDF8]/25 cursor-pointer"
            >
                <option value="">Semua Wilayah</option>
                @foreach ($kotaOptions as $k)
                    <option value="{{ $k }}" @selected($kota === $k)>{{ $k }}</option>
                @endforeach
            </select>

            @if ($hasActiveFilters)
                <a
                    href="{{ route('admin.teknisi.index') }}"
                    class="inline-flex items-center gap-1.5 h-10 px-3 rounded-xl text-xs font-semibold text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] border border-transparent hover:border-[#EAE7E1] transition"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span>Reset Filter</span>
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Daftar Teknisi -->
    <section class="ac-card overflow-hidden">
        @if ($teknisiList->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="ac-table">
                    <thead>
                        <tr>
                            <th>Teknisi</th>
                            <th>WhatsApp</th>
                            <th>Status Kerja</th>
                            <th>Verifikasi</th>
                            <th>Rating &amp; Selesai</th>
                            <th>Status Akun</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($teknisiList as $teknisi)
                            @php
                                $tInitials = collect(explode(' ', trim($teknisi->nama)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
                                    ->implode('') ?: 'TK';
                                $waNumber = preg_replace('/[^0-9]/', '', (string) $teknisi->no_telepon);
                                if (str_starts_with($waNumber, '0')) {
                                    $waNumber = '62' . substr($waNumber, 1);
                                }
                                $isPending = $teknisi->status_verifikasi === 'menunggu';
                                $isApproved = $teknisi->status_verifikasi === 'disetujui';
                                $isRejected = $teknisi->status_verifikasi === 'ditolak';
                                $isNonaktif = $teknisi->status_ketersediaan === 'nonaktif';
                                $isAccountActive = $isApproved && ! $isNonaktif;
                            @endphp
                            <tr class="{{ $isPending ? 'bg-[#FBF3EE]/45' : '' }}">
                                <!-- Profil Teknisi -->
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-full {{ $isPending ? 'bg-[#FBF3EE] border-[#E6B89C] text-[#8A4A28]' : 'bg-[#E0F2FE] border-[#38BDF8]/40 text-[#0369A1]' }} border font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ $tInitials }}
                                        </div>
                                        <div class="min-w-0">
                                            <a
                                                href="{{ route('admin.teknisi.show', $teknisi->id) }}"
                                                class="font-bold text-[#2B2D42] text-[13.5px] hover:text-[#0369A1] block truncate max-w-[220px]"
                                            >
                                                {{ $teknisi->nama }}
                                            </a>
                                            <div class="text-xs text-[#6E7385] truncate max-w-[240px]" title="{{ $teknisi->kompetensi ?: 'Servis & Cuci AC' }}">
                                                {{ $teknisi->kompetensi ?: 'Servis & Cuci AC' }}
                                            </div>
                                            <div class="text-[11px] text-[#6E7385]/85 mt-0.5 flex items-center gap-1.5 whitespace-nowrap">
                                                <span class="font-mono-data">TK-{{ str_pad((string) $teknisi->id, 4, '0', STR_PAD_LEFT) }}</span>
                                                <span>&middot;</span>
                                                <span>{{ $teknisi->domisili_kota ?: 'Batam' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kontak WhatsApp -->
                                <td class="whitespace-nowrap">
                                    <a
                                        href="https://wa.me/{{ $waNumber }}"
                                        target="_blank"
                                        rel="noopener"
                                        title="Chat WhatsApp {{ $teknisi->nama }}"
                                        class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-[#2B2D42] hover:text-[#0369A1] tabular-nums"
                                    >
                                        <svg class="w-4 h-4 text-[#0369A1] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
                                        </svg>
                                        <span>{{ $teknisi->no_telepon }}</span>
                                    </a>
                                </td>

                                <!-- Status Kerja (Text-only editorial dengan aksen garis tipis) -->
                                <td class="whitespace-nowrap">
                                    @if ($isNonaktif)
                                        <x-admin.status-badge variant="text" tone="danger" sub="Dinonaktifkan admin">
                                            Nonaktif
                                        </x-admin.status-badge>
                                    @elseif ($teknisi->pesanan_aktif > 0)
                                        <x-admin.status-badge
                                            variant="text"
                                            tone="mist"
                                            :sub="$teknisi->pesanan_aktif . ' pesanan aktif'"
                                        >
                                            Sedang Bekerja
                                        </x-admin.status-badge>
                                    @elseif ($teknisi->status_ketersediaan === 'online')
                                        <x-admin.status-badge variant="text" tone="mist" sub="Siap bertugas">
                                            Online
                                        </x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="text" tone="neutral" sub="Tidak aktif">
                                            Offline
                                        </x-admin.status-badge>
                                    @endif
                                </td>

                                <!-- Status Verifikasi (Text-only editorial dengan aksen garis tipis) -->
                                <td class="whitespace-nowrap">
                                    @if ($isApproved)
                                        <x-admin.status-badge variant="text" tone="success" sub="Terverifikasi">
                                            Disetujui
                                        </x-admin.status-badge>
                                    @elseif ($isRejected)
                                        <x-admin.status-badge variant="text" tone="danger" sub="Tidak disetujui">
                                            Ditolak
                                        </x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="text" tone="sand" sub="Perlu diperiksa">
                                            Menunggu
                                        </x-admin.status-badge>
                                    @endif
                                </td>

                                <!-- Rating & Total Selesai -->
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-1.5 text-[13px] font-bold text-[#2B2D42] tabular-nums">
                                        @if ((float) $teknisi->rating_rata > 0)
                                            <svg class="w-4 h-4 text-[#D98E62] shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                            <span>{{ number_format((float) $teknisi->rating_rata, 1) }}</span>
                                            <span class="text-xs font-medium text-[#6E7385]">({{ $teknisi->jumlah_ulasan }})</span>
                                        @else
                                            <span class="text-xs font-medium text-[#6E7385]">Belum ada rating</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-[#6E7385] mt-0.5 tabular-nums">
                                        {{ $teknisi->pesanan_selesai }} pesanan selesai
                                    </div>
                                </td>

                                <!-- Toggle Status Akun (Dengan Konfirmasi Wajib!) -->
                                <td class="whitespace-nowrap">
                                    @if ($isApproved)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.teknisi.toggleAkun', $teknisi->id) }}"
                                            class="inline"
                                            data-confirm-title="{{ $isAccountActive ? 'Nonaktifkan akun ' . $teknisi->nama . '?' : 'Aktifkan kembali akun ' . $teknisi->nama . '?' }}"
                                            data-confirm-message="{{ $isAccountActive ? 'Teknisi ini tidak akan bisa mengubah status menjadi Online atau menerima pesanan baru sampai diaktifkan kembali.' : 'Status ketersediaan teknisi akan dikembalikan menjadi Offline dan teknisi dapat kembali Online untuk menerima pesanan.' }}"
                                            data-confirm-note="{{ $isAccountActive ? 'Status ketersediaan diubah menjadi Nonaktif tanpa mengubah status verifikasi teknisi.' : 'Status verifikasi teknisi tetap dipertahankan dan perubahan dicatat di riwayat sistem.' }}"
                                            data-confirm-button="{{ $isAccountActive ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan' }}"
                                            data-confirm-tone="{{ $isAccountActive ? 'danger' : 'primary' }}"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                role="switch"
                                                aria-checked="{{ $isAccountActive ? 'true' : 'false' }}"
                                                title="{{ $isAccountActive ? 'Klik untuk menonaktifkan akun teknisi' : 'Klik untuk mengaktifkan kembali akun teknisi' }}"
                                                class="inline-flex items-center gap-2 py-1 px-1.5 -ml-1.5 rounded-lg hover:bg-[#F2F0EB] transition cursor-pointer"
                                            >
                                                <span class="w-10 h-5 rounded-full flex items-center px-0.5 transition-colors {{ $isAccountActive ? 'bg-[#38BDF8] justify-end' : 'bg-[#CBD5E1] justify-start' }}">
                                                    <span class="w-4 h-4 rounded-full bg-white shadow-sm"></span>
                                                </span>
                                                <span class="text-xs font-semibold {{ $isAccountActive ? 'text-[#2B2D42]' : 'text-[#6E7385]' }}">
                                                    {{ $isAccountActive ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </button>
                                        </form>
                                    @else
                                        <button
                                            type="button"
                                            role="switch"
                                            disabled
                                            aria-checked="false"
                                            aria-disabled="true"
                                            title="{{ $isPending ? 'Akun belum diverifikasi — setujui verifikasi terlebih dahulu untuk mengaktifkan akun' : 'Verifikasi akun ditolak — setujui verifikasi terlebih dahulu untuk mengaktifkan akun' }}"
                                            class="inline-flex items-center gap-2 py-1 px-1.5 -ml-1.5 rounded-lg opacity-60 cursor-not-allowed select-none"
                                        >
                                            <span class="w-10 h-5 rounded-full flex items-center px-0.5 bg-[#CBD5E1] justify-start">
                                                <span class="w-4 h-4 rounded-full bg-white shadow-sm"></span>
                                            </span>
                                            <span class="text-xs font-semibold text-[#6E7385]">
                                                Nonaktif
                                            </span>
                                        </button>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="text-right whitespace-nowrap">
                                    @if ($isPending)
                                        <a
                                            href="{{ route('admin.teknisi.show', $teknisi->id) }}"
                                            class="ac-btn-sand min-h-[36px] px-3.5 text-xs"
                                        >
                                            Verifikasi
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('admin.teknisi.show', $teknisi->id) }}"
                                            class="ac-btn-secondary min-h-[36px] px-3.5 text-xs"
                                        >
                                            Lihat Detail
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E7385]">
                <span class="tabular-nums">
                    Menampilkan <strong class="text-[#2B2D42]">{{ $teknisiList->count() }}</strong> dari <strong class="text-[#2B2D42]">{{ $ringkasan['total'] }}</strong> teknisi terdaftar
                </span>
                @if ($search !== '')
                    <span>Kata kunci: <strong class="text-[#2B2D42]">"{{ $search }}"</strong></span>
                @endif
            </div>
        @else
            <x-admin.empty-state
                title="Data teknisi tidak ditemukan"
                :description="$hasActiveFilters ? 'Tidak ada teknisi yang cocok dengan filter atau kata kunci pencarian saat ini.' : 'Belum ada teknisi yang mendaftar di aplikasi AcPair.'"
                :reset-url="$hasActiveFilters ? route('admin.teknisi.index') : null"
                reset-label="Tampilkan Semua Teknisi"
            />
        @endif
    </section>
@endsection
