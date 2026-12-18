@extends('admin.layouts.app')

@section('title', 'Transaksi Pembayaran')
@section('header_title', 'Transaksi')
@section('search_action', route('admin.transaksi.index'))
@section('search_placeholder', 'Cari ID transaksi, pelanggan, atau metode...')

@section('content')
    @php
        $hasActiveFilters = ($statusFilter !== 'semua') || ($search !== '');
        $persenLunas = $kpi['total_transaksi'] > 0
            ? min(100, round(($kpi['count_settlement'] / $kpi['total_transaksi']) * 100))
            : 0;
        $persenQris = $kpi['total_transaksi'] > 0
            ? min(100, round(($kpi['count_qris'] / $kpi['total_transaksi']) * 100))
            : 0;
    @endphp

    <!-- Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">Transaksi Pembayaran</h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Rekap riwayat pembayaran servis AC pelanggan melalui QRIS maupun Tunai beserta status pelunasan.
            </p>
        </div>

        @if ($kpi['count_pending'] > 0 && $statusFilter !== 'pending')
            <a
                href="{{ route('admin.transaksi.index', ['status' => 'pending']) }}"
                class="ac-btn-sand self-start sm:self-auto"
            >
                <span>Menunggu Bayar</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-white text-[#8A4A28] tabular-nums">
                    {{ $kpi['count_pending'] }}
                </span>
            </a>
        @endif
    </div>

    <!-- 4 Kartu Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <!-- Total Pembayaran Masuk -->
        <a
            href="{{ route('admin.transaksi.index', ['status' => 'settlement']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $statusFilter === 'settlement' ? 'ring-2 ring-[#38BDF8]/40 border-[#38BDF8]/60' : '' }}"
        >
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
                    Rp {{ number_format($kpi['total_nominal'], 0, ',', '.') }}
                </span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Total dana yang sudah berstatus lunas
            </p>
        </a>

        <!-- Transaksi Lunas -->
        <a
            href="{{ route('admin.transaksi.index', ['status' => 'settlement']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between"
        >
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Transaksi Lunas</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($kpi['count_settlement']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385] tabular-nums">
                    / {{ $kpi['total_transaksi'] }} catatan
                </span>
            </div>
            <div>
                <div class="ac-progress-track mb-2" aria-hidden="true">
                    <div class="ac-progress-fill" style="width: {{ $persenLunas }}%"></div>
                </div>
                <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                    {{ $persenLunas }}% pembayaran selesai dilunasi
                </p>
            </div>
        </a>

        <!-- Menunggu Pembayaran -->
        <a
            href="{{ route('admin.transaksi.index', ['status' => 'pending']) }}"
            class="ac-card-interactive p-5 flex flex-col justify-between {{ $kpi['count_pending'] > 0 ? 'border-l-4 border-l-[#E6B89C]' : '' }} {{ $statusFilter === 'pending' ? 'ring-2 ring-[#E6B89C] border-[#E6B89C]' : '' }}"
        >
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Menunggu Bayar</span>
                <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold {{ $kpi['count_pending'] > 0 ? 'text-[#8A4A28]' : 'text-[#2B2D42]' }} tabular-nums leading-none">
                    {{ number_format($kpi['count_pending']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">transaksi</span>
            </div>
            <p class="text-xs font-medium {{ $kpi['count_pending'] > 0 ? 'text-[#8A4A28]' : 'text-[#6E7385]' }}">
                {{ $kpi['count_pending'] > 0 ? 'Belum dilunasi oleh pelanggan' : 'Tidak ada tagihan tertunda' }}
            </p>
        </a>

        <!-- Pembayaran via QRIS -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Pembayaran QRIS</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 14.625h2.25v2.25H13.5v-2.25zm4.5 0h2.25v2.25H18v-2.25zm-4.5 4.5h2.25v2.25H13.5v-2.25zm4.5 0h2.25v2.25H18v-2.25z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#0369A1] tabular-nums leading-none">
                    {{ number_format($kpi['count_qris']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">transaksi</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                {{ $persenQris }}% menggunakan pembayaran non-tunai
            </p>
        </div>
    </div>

    <!-- Bar Filter Status -->
    <div class="ac-card p-3.5 sm:p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 bg-[#F8F7F4] p-1 rounded-xl border border-[#EAE7E1]">
            @php
                $statusTabs = [
                    'semua' => 'Semua Status',
                    'settlement' => 'Lunas',
                    'pending' => 'Menunggu Bayar',
                    'gagal' => 'Gagal',
                ];
            @endphp

            @foreach ($statusTabs as $key => $label)
                @php $isActiveTab = $statusFilter === $key; @endphp
                <a
                    href="{{ route('admin.transaksi.index', array_filter(['status' => $key, 'q' => $search])) }}"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $isActiveTab ? 'bg-white text-[#2B2D42] shadow-sm border border-[#EAE7E1]' : 'text-[#6E7385] hover:text-[#2B2D42]' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($hasActiveFilters)
            <a
                href="{{ route('admin.transaksi.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] border border-transparent hover:border-[#EAE7E1] transition"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>Reset Filter</span>
            </a>
        @endif
    </div>

    <!-- Tabel Transaksi Pembayaran -->
    <section class="ac-card overflow-hidden">
        @if ($transaksiList->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="ac-table">
                    <thead>
                        <tr>
                            <th>Transaksi &amp; Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Layanan &amp; Teknisi</th>
                            <th>Metode</th>
                            <th class="text-right">Nominal</th>
                            <th>Status</th>
                            <th>Waktu Bayar</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksiList as $trx)
                            @php
                                $trxCode = $trx->transaction_id ?: 'TRX-' . $trx->id;
                                $trxStatusMeta = match ($trx->status) {
                                    'settlement' => ['label' => 'Lunas', 'tone' => 'success', 'sub' => 'Sudah terverifikasi'],
                                    'pending' => ['label' => 'Menunggu', 'tone' => 'sand', 'sub' => 'Belum dibayar'],
                                    default => ['label' => ucfirst((string) $trx->status), 'tone' => 'danger', 'sub' => 'Tidak berhasil'],
                                };

                                $metodeLabel = strtoupper((string) ($trx->metode ?? 'QRIS'));
                                $jenisLabel = ($trx->jenis ?? 'utama') === 'tambahan' ? 'Biaya tambahan' : 'Tagihan utama';

                                $waktuBayar = '-';
                                if (!empty($trx->paid_at)) {
                                    $waktuBayar = (string) $trx->paid_at;
                                    try {
                                        $waktuBayar = \Illuminate\Support\Carbon::parse($waktuBayar)->format('d M Y, H:i');
                                    } catch (\Throwable $e) {
                                    }
                                }

                                $hasBukti = !empty($trx->bukti_pembayaran);
                                $konfirmatorText = !empty($trx->dikonfirmasi_oleh)
                                    ? ($trx->nama_konfirmator ? "{$trx->nama_konfirmator} (#{$trx->dikonfirmasi_oleh})" : "Teknisi #{$trx->dikonfirmasi_oleh}")
                                    : 'Belum ada / Pelanggan';
                                $detailPayload = [
                                    'id' => (int) $trx->id,
                                    'trx_code' => $trxCode,
                                    'order_code' => '#ORD-' . $trx->order_id,
                                    'order_url' => route('admin.pesanan.show', $trx->order_id),
                                    'detail_url' => route('admin.transaksi.show', $trx->id),
                                    'pelanggan' => $trx->nama_pelanggan . ' (' . $trx->no_telepon_pelanggan . ')',
                                    'teknisi' => $trx->nama_teknisi ?? 'Belum ada',
                                    'metode' => $metodeLabel . ' · ' . $jenisLabel,
                                    'nominal' => 'Rp ' . number_format((float) $trx->jumlah, 0, ',', '.'),
                                    'status' => $trxStatusMeta['label'],
                                    'waktu_bayar' => $waktuBayar,
                                    'konfirmator' => $konfirmatorText,
                                    'has_bukti' => $hasBukti,
                                    'bukti_url' => $hasBukti ? route('admin.transaksi.bukti', $trx->id) : null,
                                    'download_url' => $hasBukti ? route('admin.transaksi.bukti', ['id' => $trx->id, 'download' => 1]) : null,
                                ];
                            @endphp
                            <tr class="{{ $trx->status === 'pending' ? 'bg-[#FBF3EE]/40' : '' }}">
                                <!-- ID Transaksi & Pesanan -->
                                <td>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono-data text-xs font-bold text-[#2B2D42]">
                                            {{ $trxCode }}
                                        </span>
                                        <button
                                            type="button"
                                            data-copy-text="{{ $trxCode }}"
                                            title="Salin ID transaksi"
                                            class="text-[11px] font-semibold text-[#6E7385] hover:text-[#0369A1] transition cursor-pointer"
                                        >
                                            <span data-copy-label>Salin</span>
                                        </button>
                                    </div>
                                    <div class="mt-0.5">
                                        <a href="{{ route('admin.pesanan.show', $trx->order_id) }}" class="font-mono-data text-xs font-semibold text-[#0369A1] hover:underline">
                                            Pesanan #ORD-{{ $trx->order_id }}
                                        </a>
                                    </div>
                                </td>

                                <!-- Pelanggan -->
                                <td>
                                    <div class="font-bold text-[#2B2D42] text-[13.5px]">{{ $trx->nama_pelanggan }}</div>
                                    <div class="text-xs text-[#6E7385] tabular-nums">{{ $trx->no_telepon_pelanggan }}</div>
                                </td>

                                <!-- Layanan & Teknisi -->
                                <td>
                                    <div class="font-semibold text-[#2B2D42] text-[13.5px]">{{ $trx->nama_layanan }}</div>
                                    <div class="text-xs text-[#6E7385] mt-0.5">
                                        Teknisi: <span class="font-medium text-[#2B2D42]">{{ $trx->nama_teknisi ?? 'Belum ada' }}</span>
                                    </div>
                                </td>

                                <!-- Metode & Jenis -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge
                                        :tone="strtolower((string) ($trx->metode ?? '')) === 'qris' ? 'mist' : 'neutral'"
                                        :sub="$jenisLabel"
                                    >
                                        {{ $metodeLabel }}
                                    </x-admin.status-badge>
                                </td>

                                <!-- Nominal -->
                                <td class="text-right whitespace-nowrap">
                                    <span class="font-extrabold text-[#2B2D42] text-[14px] tabular-nums">
                                        Rp {{ number_format((float) $trx->jumlah, 0, ',', '.') }}
                                    </span>
                                </td>

                                <!-- Status (Gaya Teks Aesthetic) -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge
                                        :tone="$trxStatusMeta['tone']"
                                        :sub="$trxStatusMeta['sub']"
                                    >
                                        {{ $trxStatusMeta['label'] }}
                                    </x-admin.status-badge>
                                </td>

                                <!-- Waktu Bayar -->
                                <td class="whitespace-nowrap text-xs text-[#6E7385] tabular-nums">
                                    {{ $waktuBayar }}
                                </td>

                                <!-- Aksi Detail -->
                                <td class="whitespace-nowrap text-right">
                                    <button
                                        type="button"
                                        data-trx-detail='@json($detailPayload)'
                                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-[#F8F7F4] hover:bg-[#E0F2FE] border border-[#EAE7E1] hover:border-[#BAE6FD] text-xs font-bold text-[#2B2D42] hover:text-[#0369A1] transition cursor-pointer"
                                    >
                                        <span>Detail</span>
                                        @if ($hasBukti)
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#059669]" title="Memiliki bukti pembayaran"></span>
                                        @endif
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E7385]">
                <span class="tabular-nums">
                    Menampilkan <strong class="text-[#2B2D42]">{{ $transaksiList->count() }}</strong> dari <strong class="text-[#2B2D42]">{{ $kpi['total_transaksi'] }}</strong> catatan pembayaran
                </span>
                @if ($search !== '')
                    <span>Kata kunci: <strong class="text-[#2B2D42]">"{{ $search }}"</strong></span>
                @endif
            </div>
        @else
            <x-admin.empty-state
                title="Transaksi tidak ditemukan"
                :description="$hasActiveFilters ? 'Tidak ada catatan pembayaran yang sesuai dengan status atau pencarian Anda.' : 'Belum ada riwayat transaksi pembayaran yang tercatat.'"
                :reset-url="$hasActiveFilters ? route('admin.transaksi.index') : null"
                reset-label="Tampilkan Semua Transaksi"
            />
        @endif
    </section>

    <!-- Modal Detail Transaksi & Preview Bukti -->
    <div
        id="trx-detail-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-[#1E2030]/55 backdrop-blur-[2px] p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="trx-modal-title"
    >
        <div class="w-full max-w-2xl bg-white rounded-2xl border border-[#EAE7E1] shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-5 py-4 border-b border-[#EAE7E1] flex items-center justify-between gap-3">
                <div>
                    <h2 id="trx-modal-title" class="text-base font-extrabold text-[#2B2D42]">Detail Transaksi</h2>
                    <p id="trx-modal-subtitle" class="text-xs font-mono-data text-[#6E7385] mt-0.5">-</p>
                </div>
                <button
                    type="button"
                    id="trx-modal-close"
                    class="w-8 h-8 rounded-lg bg-[#F8F7F4] hover:bg-[#EAE7E1] text-[#2B2D42] flex items-center justify-center cursor-pointer"
                    aria-label="Tutup modal"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Kode Pesanan</div>
                        <a id="trx-m-order" href="#" class="font-mono-data font-bold text-[#0369A1] hover:underline mt-0.5 inline-block">-</a>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Nominal &amp; Status</div>
                        <div id="trx-m-nominal" class="font-extrabold text-[#065F46] text-sm tabular-nums mt-0.5">-</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Pelanggan</div>
                        <div id="trx-m-pelanggan" class="font-bold text-[#2B2D42] mt-0.5">-</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Teknisi Bertugas</div>
                        <div id="trx-m-teknisi" class="font-bold text-[#2B2D42] mt-0.5">-</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Metode Pembayaran</div>
                        <div id="trx-m-metode" class="font-bold text-[#2B2D42] mt-0.5">-</div>
                    </div>
                    <div class="p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Waktu Bayar</div>
                        <div id="trx-m-waktu" class="font-bold text-[#2B2D42] tabular-nums mt-0.5">-</div>
                    </div>
                    <div class="sm:col-span-2 p-3 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                        <div class="text-[#6E7385] font-semibold">Dikonfirmasi Oleh</div>
                        <div id="trx-m-konfirmator" class="font-bold text-[#2B2D42] mt-0.5">-</div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-[#2B2D42]">Preview Bukti Pembayaran</span>
                        <a id="trx-m-download" href="#" class="hidden text-xs font-bold text-[#0369A1] hover:underline">Unduh Bukti</a>
                    </div>
                    <div id="trx-m-bukti-wrap" class="hidden rounded-xl border border-[#EAE7E1] bg-[#F8F7F4] overflow-hidden">
                        <a id="trx-m-bukti-link" href="#" target="_blank" rel="noopener noreferrer">
                            <img id="trx-m-bukti-img" src="" alt="Bukti Pembayaran" class="w-full max-h-72 object-contain mx-auto bg-white">
                        </a>
                    </div>
                    <div id="trx-m-bukti-empty" class="rounded-xl border border-dashed border-[#D6D2C9] bg-[#F8F7F4] p-5 text-center text-xs text-[#6E7385]">
                        Tidak ada file gambar bukti pembayaran pada transaksi ini.
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex items-center justify-between gap-3">
                <a id="trx-m-page-link" href="#" class="text-xs font-bold text-[#0369A1] hover:underline">Buka Halaman Detail Lengkap</a>
                <button type="button" id="trx-modal-close-footer" class="h-8 px-4 rounded-lg bg-[#2B2D42] text-white text-xs font-bold cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('trx-detail-modal');
            if (!modal) return;

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            };

            document.getElementById('trx-modal-close')?.addEventListener('click', closeModal);
            document.getElementById('trx-modal-close-footer')?.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });

            document.querySelectorAll('[data-trx-detail]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const data = JSON.parse(btn.getAttribute('data-trx-detail') || '{}');
                    document.getElementById('trx-modal-subtitle').textContent = `${data.trx_code || '-'} · ${data.status || '-'}`;
                    const orderEl = document.getElementById('trx-m-order');
                    orderEl.textContent = data.order_code || '-';
                    orderEl.href = data.order_url || '#';
                    document.getElementById('trx-m-nominal').textContent = `${data.nominal || '-'} (${data.status || '-'})`;
                    document.getElementById('trx-m-pelanggan').textContent = data.pelanggan || '-';
                    document.getElementById('trx-m-teknisi').textContent = data.teknisi || '-';
                    document.getElementById('trx-m-metode').textContent = data.metode || '-';
                    document.getElementById('trx-m-waktu').textContent = data.waktu_bayar || '-';
                    document.getElementById('trx-m-konfirmator').textContent = data.konfirmator || '-';
                    document.getElementById('trx-m-page-link').href = data.detail_url || '#';

                    const wrap = document.getElementById('trx-m-bukti-wrap');
                    const empty = document.getElementById('trx-m-bukti-empty');
                    const img = document.getElementById('trx-m-bukti-img');
                    const link = document.getElementById('trx-m-bukti-link');
                    const dl = document.getElementById('trx-m-download');

                    if (data.has_bukti && data.bukti_url) {
                        img.src = data.bukti_url;
                        link.href = data.bukti_url;
                        dl.href = data.download_url || data.bukti_url;
                        wrap.classList.remove('hidden');
                        dl.classList.remove('hidden');
                        empty.classList.add('hidden');
                    } else {
                        img.removeAttribute('src');
                        wrap.classList.add('hidden');
                        dl.classList.add('hidden');
                        empty.classList.remove('hidden');
                    }

                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                });
            });
        })();
    </script>
@endsection
