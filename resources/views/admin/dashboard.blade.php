@extends('admin.layouts.app')

@section('title', 'Dashboard Ringkasan')
@section('header_title', 'Dashboard')
@section('search_action', route('admin.pesanan.index'))
@section('search_placeholder', 'Cari nomor ID pesanan, pelanggan, atau teknisi...')

@section('content')
    <!-- Page Heading -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Dashboard Operasional AcPair</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EBF4FF] text-[#0B63B8]">
                    Real-Time Monitoring
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Ringkasan eksekutif performa pemesanan servis AC, ketersediaan teknisi, dan pendapatan terverifikasi.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a
                href="{{ route('admin.pesanan.index') }}"
                class="px-4 py-2 rounded-xl bg-white border border-[#E2E8F0] text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
            >
                Monitoring Pesanan
            </a>
            <a
                href="{{ route('admin.teknisi.index', ['filter' => 'menunggu']) }}"
                class="px-4 py-2 rounded-xl bg-[#0B63B8] hover:bg-[#095299] text-white text-xs font-bold transition"
            >
                Verifikasi Teknisi ({{ $kpi['teknisi_menunggu'] }})
            </a>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- KPI 1: Total Pesanan -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Pesanan</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['total_pesanan']) }}</span>
                <span class="text-sm font-bold text-slate-500 ml-1">Tiket</span>
            </div>
            <div class="text-[11px] font-semibold text-emerald-600">
                {{ $kpi['pesanan_selesai'] }} selesai • {{ $kpi['pesanan_proses'] }} aktif berjalan
            </div>
        </div>

        <!-- KPI 2: Teknisi Online / Terdaftar -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Teknisi Online / Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728m-9.9-2.829a5 5 0 010-7.07m7.072 0a5 5 0 010 7.07M13 12a1 1 0 11-2 0 1 1 0 012 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-[#0B63B8]">{{ number_format($kpi['teknisi_online']) }}</span>
                <span class="text-sm font-bold text-slate-400">/ {{ number_format($kpi['total_teknisi']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                <span class="text-amber-600 font-bold">{{ $kpi['teknisi_menunggu'] }} menunggu verifikasi</span> dokumen
            </div>
        </div>

        <!-- KPI 3: Pelanggan Terdaftar -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Pelanggan Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['total_pelanggan']) }}</span>
                <span class="text-sm font-bold text-slate-500 ml-1">Akun</span>
            </div>
            <div class="text-[11px] font-semibold text-[#0B63B8]">
                Terdaftar di aplikasi pelanggan AcPair
            </div>
        </div>

        <!-- KPI 4: Total Pendapatan Settlement -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Pendapatan (Settlement)</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-2xl font-black text-emerald-600">
                    Rp {{ number_format($kpi['total_pendapatan'], 0, ',', '.') }}
                </span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Akumulasi pembayaran lunas (<code class="text-emerald-700 font-bold">settlement</code>)
            </div>
        </div>
    </div>

    <!-- Main 2-Column Section: Pesanan Terbaru & Antrian Verifikasi Teknisi -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Pesanan Terbaru -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
            <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900">Tiket Pesanan Terbaru</h2>
                    <p class="text-[11px] text-slate-500">Monitoring antrian pemesanan servis AC pelanggan secara langsung</p>
                </div>
                <a href="{{ route('admin.pesanan.index') }}" class="text-xs font-bold text-[#0B63B8] hover:underline">
                    Lihat Semua Pesanan →
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">ID Pesanan</th>
                            <th class="py-3 px-4">Pelanggan</th>
                            <th class="py-3 px-4">Layanan & Teknisi</th>
                            <th class="py-3 px-4">Total Biaya</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($pesananTerbaru as $order)
                            @php
                                $totalBiaya = (float) ($order->biaya_final ?? $order->biaya_utama ?? $order->harga_layanan ?? 0);
                                $badgeClass = match ($order->status) {
                                    'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'dikerjakan', 'menuju_lokasi', 'diterima' => 'bg-blue-50 text-[#0B63B8] border-blue-200',
                                    'dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-4 font-extrabold text-[#0B63B8]">
                                    <a href="{{ route('admin.pesanan.show', $order->id) }}" class="hover:underline">
                                        #ORD-{{ $order->id }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">{{ $order->nama_pelanggan }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $order->no_telepon_pelanggan }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800">{{ $order->nama_layanan }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        Teknisi: <span class="font-semibold">{{ $order->nama_teknisi ?? 'Belum Ditugaskan' }}</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-slate-900">
                                    Rp {{ number_format($totalBiaya, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
                                        • {{ ucwords(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a
                                        href="{{ route('admin.pesanan.show', $order->id) }}"
                                        class="px-3 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700"
                                    >
                                        Buka Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400 text-xs">
                                    Belum ada tiket pesanan di database.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Col: Antrian Verifikasi Teknisi & Audit Log -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">Menunggu Verifikasi Teknisi</h3>
                        <p class="text-[11px] text-slate-500">Pendaftar teknisi baru yang butuh persetujuan</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                        {{ $kpi['teknisi_menunggu'] }} Antrian
                    </span>
                </div>

                <div class="space-y-3">
                    @forelse ($antrianVerifikasiTeknisi as $tek)
                        <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 truncate">
                                    {{ $tek->nama }}
                                    <span class="text-[10.5px] font-semibold text-slate-400">#TEK-{{ $tek->id }}</span>
                                </p>
                                <p class="text-[11px] text-slate-500 truncate">
                                    {{ $tek->kompetensi ?? 'Teknisi AC' }} • {{ $tek->domisili_kota ?? '-' }}
                                </p>
                            </div>
                            <a
                                href="{{ route('admin.teknisi.show', $tek->id) }}"
                                class="px-3 py-1.5 rounded-lg bg-amber-700 hover:bg-amber-800 text-white text-[11px] font-bold shrink-0"
                            >
                                Verifikasi
                            </a>
                        </div>
                    @empty
                        <div class="py-6 text-center text-xs text-slate-400">
                            Semua pendaftaran teknisi telah diverifikasi.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Recent Activity Log -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5">
                <h3 class="text-sm font-extrabold text-slate-900 mb-3">Log Aktivitas Sistem Terbaru</h3>
                <div class="space-y-3">
                    @forelse ($aktivitasTerbaru as $log)
                        <div class="text-xs border-l-2 border-[#0B63B8] pl-3 py-0.5">
                            <div class="flex items-center justify-between text-[11px] text-slate-400">
                                <span class="font-bold uppercase text-[#0B63B8]">{{ $log->aktor_tipe }} #{{ $log->aktor_id }}</span>
                                <span>{{ $log->created_at }}</span>
                            </div>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $log->aksi }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $log->keterangan }}</p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada catatan log aktivitas.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
