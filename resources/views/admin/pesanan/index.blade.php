@extends('admin.layouts.app')

@section('title', 'Daftar Pesanan')
@section('header_title', 'Pesanan')
@section('search_action', route('admin.pesanan.index'))
@section('search_placeholder', 'Cari ID pesanan, pelanggan, atau teknisi...')

@section('content')
    @php
        $hasActiveFilters = ($statusFilter !== 'semua') || ($search !== '');
        $penyelesaianPct = min(100, max(0, (float) $kpi['tingkat_penyelesaian']));
    @endphp

    <!-- Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">Daftar Pesanan</h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Pantau semua permintaan servis AC pelanggan, jadwal kunjungan, dan perkembangan pengerjaan.
            </p>
        </div>

        @if (($statusCounts['menunggu_teknisi'] ?? 0) > 0 && $statusFilter !== 'menunggu_teknisi')
            <a
                href="{{ route('admin.pesanan.index', ['status' => 'menunggu_teknisi']) }}"
                class="ac-btn-sand self-start sm:self-auto"
            >
                <span>Menunggu Teknisi</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-white text-[#8A4A28] tabular-nums">
                    {{ $statusCounts['menunggu_teknisi'] }}
                </span>
            </a>
        @endif
    </div>

    <!-- 4 Kartu Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <!-- Total Pesanan -->
        <a
            href="{{ route('admin.pesanan.index') }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $statusFilter === 'semua' && $search === '' ? 'ring-2 ring-[#38BDF8]/40 border-[#38BDF8]/60' : '' }}"
        >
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
                    {{ number_format($kpi['total_tiket']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">pesanan</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Seluruh pesanan masuk dari pelanggan
            </p>
        </a>

        <!-- Sedang Dikerjakan -->
        <a
            href="{{ route('admin.pesanan.index', ['status' => 'dikerjakan']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $statusFilter === 'dikerjakan' ? 'ring-2 ring-[#38BDF8]/40 border-[#38BDF8]/60' : '' }}"
        >
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Sedang Berjalan</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#0369A1] tabular-nums leading-none">
                    {{ number_format($kpi['sedang_dikerjakan']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">pesanan</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Diterima, dalam perjalanan, atau dikerjakan
            </p>
        </a>

        <!-- Biaya Tambahan Menunggu Persetujuan -->
        <div class="ac-card p-5 flex flex-col justify-between {{ $kpi['temuan_menunggu'] > 0 ? 'border-l-4 border-l-[#E6B89C]' : '' }}">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Biaya Tambahan</span>
                <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold {{ $kpi['temuan_menunggu'] > 0 ? 'text-[#8A4A28]' : 'text-[#2B2D42]' }} tabular-nums leading-none">
                    {{ number_format($kpi['temuan_menunggu']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">temuan</span>
            </div>
            <p class="text-xs font-medium {{ $kpi['temuan_menunggu'] > 0 ? 'text-[#8A4A28]' : 'text-[#6E7385]' }}">
                {{ $kpi['temuan_menunggu'] > 0 ? 'Menunggu persetujuan pelanggan' : 'Tidak ada temuan tertunda' }}
            </p>
        </div>

        <!-- Tingkat Penyelesaian -->
        <a
            href="{{ route('admin.pesanan.index', ['status' => 'selesai']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $statusFilter === 'selesai' ? 'ring-2 ring-[#38BDF8]/40 border-[#38BDF8]/60' : '' }}"
        >
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Tingkat Selesai</span>
                <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#059669] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3">
                <span class="text-[28px] font-extrabold text-[#065F46] tabular-nums leading-none">
                    {{ number_format($kpi['tingkat_penyelesaian'], 1) }}%
                </span>
            </div>
            <div>
                <div class="ac-progress-track mb-2" aria-hidden="true">
                    <div class="ac-progress-fill" style="width: {{ $penyelesaianPct }}%"></div>
                </div>
                <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                    {{ $statusCounts['selesai'] ?? 0 }} pesanan berhasil diselesaikan
                </p>
            </div>
        </a>
    </div>

    <!-- Bar Filter Status Pesanan -->
    <div class="ac-card p-3.5 sm:p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 bg-[#F8F7F4] p-1 rounded-xl border border-[#EAE7E1]">
            @php
                $tabs = [
                    'semua' => 'Semua',
                    'menunggu_teknisi' => 'Menunggu Teknisi',
                    'diterima' => 'Diterima',
                    'menuju_lokasi' => 'Menuju Lokasi',
                    'dikerjakan' => 'Dikerjakan',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                ];
            @endphp

            @foreach ($tabs as $key => $label)
                @php
                    $isActive = $statusFilter === $key;
                    $cnt = $statusCounts[$key] ?? 0;
                @endphp
                <a
                    href="{{ route('admin.pesanan.index', array_filter(['status' => $key, 'q' => $search])) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-bold transition {{ $isActive ? 'bg-white text-[#2B2D42] shadow-sm border border-[#EAE7E1]' : 'text-[#6E7385] hover:text-[#2B2D42]' }}"
                >
                    <span>{{ $label }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $key === 'menunggu_teknisi' && $cnt > 0 ? 'bg-[#FBF3EE] text-[#8A4A28]' : ($isActive ? 'bg-[#E0F2FE] text-[#0369A1]' : 'bg-[#EAE7E1]/70 text-[#6E7385]') }}">
                        {{ $cnt }}
                    </span>
                </a>
            @endforeach
        </div>

        @if ($hasActiveFilters)
            <a
                href="{{ route('admin.pesanan.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] border border-transparent hover:border-[#EAE7E1] transition"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>Reset Filter</span>
            </a>
        @endif
    </div>

    <!-- Tabel Pesanan (7 Kolom Lega & Mudah Dipindai) -->
    <section class="ac-card overflow-hidden">
        @if ($orders->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="ac-table">
                    <thead>
                        <tr>
                            <th>Pesanan &amp; Pelanggan</th>
                            <th>Layanan &amp; Unit AC</th>
                            <th>Teknisi</th>
                            <th>Jadwal &amp; Lokasi</th>
                            <th class="text-right">Total Biaya</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $statusMeta = match ($order->status) {
                                    'menunggu_teknisi' => ['label' => 'Menunggu Teknisi', 'tone' => 'sand', 'sub' => 'Belum diambil'],
                                    'diterima' => ['label' => 'Diterima', 'tone' => 'mist', 'sub' => 'Siap berangkat'],
                                    'menuju_lokasi' => ['label' => 'Menuju Lokasi', 'tone' => 'mist', 'sub' => 'Dalam perjalanan'],
                                    'dikerjakan' => ['label' => 'Dikerjakan', 'tone' => 'mist', 'sub' => 'Sedang diservis'],
                                    'selesai' => ['label' => 'Selesai', 'tone' => 'success', 'sub' => 'Pekerjaan selesai'],
                                    'dibatalkan' => ['label' => 'Dibatalkan', 'tone' => 'danger', 'sub' => 'Pesanan batal'],
                                    default => ['label' => ucwords(str_replace('_', ' ', (string) $order->status)), 'tone' => 'neutral', 'sub' => null],
                                };

                                $tekInit = $order->nama_teknisi
                                    ? (collect(explode(' ', trim($order->nama_teknisi)))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'TK')
                                    : null;
                            @endphp
                            <tr class="{{ $order->temuan_menunggu > 0 ? 'bg-[#FBF3EE]/40' : '' }}">
                                <!-- Pesanan & Pelanggan -->
                                <td>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.pesanan.show', $order->id) }}" class="font-mono-data text-xs font-semibold text-[#0369A1] hover:underline">
                                            #ORD-{{ $order->id }}
                                        </a>
                                        @if ($order->temuan_menunggu > 0)
                                            <span class="text-[11px] font-bold text-[#8A4A28]">
                                                &middot; Ada biaya tambahan
                                            </span>
                                        @endif
                                    </div>
                                    <div class="font-bold text-[#2B2D42] text-[13.5px] mt-0.5">
                                        {{ $order->nama_pelanggan }}
                                    </div>
                                    <div class="text-xs text-[#6E7385] tabular-nums">
                                        {{ $order->no_telepon_pelanggan }}
                                    </div>
                                </td>

                                <!-- Layanan & Unit AC -->
                                <td class="max-w-[220px]">
                                    <div class="font-semibold text-[#2B2D42] text-[13.5px]">
                                        {{ $order->nama_layanan }}
                                    </div>
                                    <div class="text-xs text-[#6E7385] mt-0.5 truncate">
                                        @if ($order->jenis_ac || $order->merek)
                                            {{ $order->jenis_ac ?? 'AC' }} &middot; {{ $order->merek ?? '-' }} {{ $order->kapasitas_pk ?? '' }}
                                        @else
                                            1 Unit AC Standar
                                        @endif
                                    </div>
                                </td>

                                <!-- Teknisi -->
                                <td class="whitespace-nowrap">
                                    @if ($order->nama_teknisi)
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-8 h-8 rounded-full bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] font-bold text-[11px] flex items-center justify-center shrink-0">
                                                {{ $tekInit }}
                                            </div>
                                            <div>
                                                <a href="{{ route('admin.teknisi.show', $order->teknisi_id) }}" class="font-semibold text-[#2B2D42] hover:text-[#0369A1] text-[13px] block">
                                                    {{ $order->nama_teknisi }}
                                                </a>
                                                <span class="text-[11px] text-[#6E7385] font-mono-data">#TEK-{{ $order->teknisi_id }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <div class="text-xs font-semibold text-[#8A4A28]">Belum ditugaskan</div>
                                        <div class="text-[11px] text-[#6E7385]">Menunggu teknisi</div>
                                    @endif
                                </td>

                                <!-- Jadwal & Lokasi -->
                                <td class="max-w-[230px]">
                                    <div class="text-[13px] font-semibold text-[#2B2D42] tabular-nums whitespace-nowrap">
                                        {{ $order->jadwal }} <span class="text-[11px] font-medium text-[#6E7385]">WIB</span>
                                    </div>
                                    <div class="text-xs text-[#6E7385] mt-0.5 truncate" title="{{ $order->alamat_detail ?: '-' }}">
                                        {{ $order->alamat_detail ?: 'Alamat belum diisi' }}
                                    </div>
                                </td>

                                <!-- Total Biaya & Status Bayar -->
                                <td class="text-right whitespace-nowrap">
                                    <div class="font-bold text-[#2B2D42] tabular-nums">
                                        Rp {{ number_format($order->total_tagihan, 0, ',', '.') }}
                                    </div>
                                    @if ($order->payment_status === 'settlement')
                                        <div class="text-[11.5px] font-semibold text-[#065F46] mt-0.5">
                                            Lunas &middot; {{ strtoupper((string) ($order->payment_metode ?? 'QRIS')) }}
                                        </div>
                                    @else
                                        <div class="text-[11.5px] text-[#6E7385] mt-0.5">
                                            Belum lunas &middot; {{ strtoupper((string) ($order->metode_pembayaran ?? 'QRIS')) }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Status Pekerjaan (Gaya Teks Aesthetic) -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge
                                        variant="text"
                                        :tone="$statusMeta['tone']"
                                        :sub="$statusMeta['sub']"
                                    >
                                        {{ $statusMeta['label'] }}
                                    </x-admin.status-badge>
                                </td>

                                <!-- Aksi -->
                                <td class="text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('admin.pesanan.show', $order->id) }}"
                                        class="ac-btn-secondary min-h-[36px] px-3.5 text-xs"
                                    >
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E7385]">
                <span class="tabular-nums">
                    Menampilkan <strong class="text-[#2B2D42]">{{ $orders->count() }}</strong> dari <strong class="text-[#2B2D42]">{{ $kpi['total_tiket'] }}</strong> pesanan
                </span>
                @if ($search !== '')
                    <span>Kata kunci: <strong class="text-[#2B2D42]">"{{ $search }}"</strong></span>
                @endif
            </div>
        @else
            <x-admin.empty-state
                title="Pesanan tidak ditemukan"
                :description="$hasActiveFilters ? 'Tidak ada pesanan yang sesuai dengan status atau pencarian yang dipilih.' : 'Belum ada pesanan servis AC dari pelanggan.'"
                :reset-url="$hasActiveFilters ? route('admin.pesanan.index') : null"
                reset-label="Tampilkan Semua Pesanan"
            />
        @endif
    </section>
@endsection
