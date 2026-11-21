@extends('admin.layouts.app')

@section('title', 'Transaksi Pembayaran')
@section('header_title', 'Transaksi')
@section('search_action', route('admin.transaksi.index'))
@section('search_placeholder', 'Cari ID transaksi, pelanggan, metode pembayaran...')

@section('content')
    <!-- Page Heading -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Transaksi Pembayaran</h1>
            <p class="text-xs text-slate-500 mt-1">
                Rekapitulasi riwayat pembayaran pesanan pelanggan melalui QRIS maupun Tunai beserta status settlement.
            </p>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Nilai Settlement</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-2xl font-black text-emerald-600">Rp {{ number_format($kpi['total_nominal'], 0, ',', '.') }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Dana terverifikasi masuk (<code class="text-emerald-700 font-bold">settlement</code>)
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Transaksi Lunas (Settlement)</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['count_settlement']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-emerald-600">
                Dari {{ $kpi['total_transaksi'] }} total catatan pembayaran
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Menunggu Pembayaran (Pending)</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-amber-700">{{ number_format($kpi['count_pending']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Menunggu konfirmasi pelunasan
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Pembayaran via QRIS</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-[#0B63B8]">{{ number_format($kpi['count_qris']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Transaksi non-tunai bebas biaya admin
            </div>
        </div>
    </div>

    <!-- Filter Pill Bar -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-3.5 mb-5 flex flex-wrap items-center gap-2">
        @php
            $statusTabs = [
                'semua' => 'Semua Status',
                'settlement' => 'Settlement (Lunas)',
                'pending' => 'Pending',
                'gagal' => 'Gagal',
            ];
        @endphp
        @foreach ($statusTabs as $key => $label)
            <a
                href="{{ route('admin.transaksi.index', array_filter(['status' => $key, 'q' => $search])) }}"
                class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $statusFilter === $key ? 'bg-[#0B63B8] text-white' : 'text-slate-600 hover:bg-slate-100' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Transaksi Table -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Transaction ID</th>
                        <th class="py-3.5 px-4">Tiket Pesanan</th>
                        <th class="py-3.5 px-4">Pelanggan</th>
                        <th class="py-3.5 px-4">Layanan & Teknisi</th>
                        <th class="py-3.5 px-4">Jenis & Metode</th>
                        <th class="py-3.5 px-4 text-right">Jumlah</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-5">Waktu Bayar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($transaksiList as $trx)
                        @php
                            $badge = match ($trx->status) {
                                'settlement' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                default => 'bg-red-50 text-red-700 border-red-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-5 font-extrabold text-slate-900">
                                {{ $trx->transaction_id ?: 'TRX-' . $trx->id }}
                            </td>
                            <td class="py-4 px-4">
                                <a href="{{ route('admin.pesanan.show', $trx->order_id) }}" class="font-extrabold text-[#0B63B8] hover:underline">
                                    #ORD-{{ $trx->order_id }}
                                </a>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-900">{{ $trx->nama_pelanggan }}</div>
                                <div class="text-[11px] text-slate-500">{{ $trx->no_telepon_pelanggan }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-800">{{ $trx->nama_layanan }}</div>
                                <div class="text-[11px] text-slate-500">Teknisi: {{ $trx->nama_teknisi ?? '-' }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-800 font-bold text-[11px] uppercase">
                                    {{ $trx->metode ?? 'QRIS' }}
                                </span>
                                <span class="text-[11px] text-slate-400 ml-1">({{ $trx->jenis ?? 'utama' }})</span>
                            </td>
                            <td class="py-4 px-4 text-right font-black text-slate-900">
                                Rp {{ number_format((float) $trx->jumlah, 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold border {{ $badge }}">
                                    • {{ $trx->status }}
                                </span>
                            </td>
                            <td class="py-4 px-5 text-slate-500">
                                {{ $trx->paid_at ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 text-xs">
                                Belum ada riwayat transaksi pembayaran yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
