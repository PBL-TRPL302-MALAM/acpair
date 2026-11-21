@extends('admin.layouts.app')

@section('title', 'Laporan Kinerja Teknisi')
@section('header_title', 'Laporan')
@section('search_action', route('admin.laporan.index'))
@section('search_placeholder', 'Cari nama teknisi, wilayah domisili, kompetensi...')

@section('content')
    <!-- Page Heading -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Laporan Kinerja Teknisi</h1>
            <p class="text-xs text-slate-500 mt-1">
                Evaluasi produktivitas teknisi berdasarkan jumlah order selesai, total pendapatan servis, dan rating kepuasan pelanggan.
            </p>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Order Selesai</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['total_order_selesai']) }}</span>
                <span class="text-sm font-bold text-slate-500 ml-1">Order</span>
            </div>
            <div class="text-[11px] font-semibold text-emerald-600">
                Diselesaikan oleh armada teknisi AcPair
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Pendapatan Servis</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 1v8m0 0v1"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-2xl font-black text-emerald-600">
                    Rp {{ number_format($kpi['total_pendapatan'], 0, ',', '.') }}
                </span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Akumulasi nilai order berstatus selesai
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Rata-rata Rating Teknisi</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    ★
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['avg_rating'], 2) }}</span>
                <span class="text-xs font-bold text-slate-400">/ 5.0</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Indeks kepuasan layanan pelanggan
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Teknisi Berkinerja Terbaik</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    🏆
                </div>
            </div>
            <div class="my-2">
                <span class="text-lg font-black text-[#0B63B8] truncate block">
                    {{ $kpi['top_teknisi']->nama ?? '-' }}
                </span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                {{ $kpi['top_teknisi']->order_selesai ?? 0 }} order selesai • ★ {{ number_format((float) ($kpi['top_teknisi']->rating_rata ?? 0), 1) }}
            </div>
        </div>
    </div>

    <!-- Laporan Kinerja Table -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Tabel Rekapitulasi Kinerja Teknisi</h2>
                <p class="text-[11px] text-slate-500">Diurutkan berdasarkan jumlah penyelesaian pekerjaan tertinggi</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Peringkat & Teknisi</th>
                        <th class="py-3.5 px-4">Domisili & Kompetensi</th>
                        <th class="py-3.5 px-4">Status Verifikasi</th>
                        <th class="py-3.5 px-4 text-center">Order Ditugaskan</th>
                        <th class="py-3.5 px-4 text-center">Order Selesai</th>
                        <th class="py-3.5 px-4 text-right">Total Pendapatan</th>
                        <th class="py-3.5 px-4 text-center">Rating Rata-rata</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($laporanTeknisi as $idx => $t)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <span class="w-7 h-7 rounded-lg {{ $idx === 0 ? 'bg-[#0B63B8] text-white' : 'bg-slate-100 text-slate-700' }} font-black text-xs flex items-center justify-center">
                                        #{{ $idx + 1 }}
                                    </span>
                                    <div>
                                        <div class="font-extrabold text-slate-900 text-[13px]">{{ $t->nama }}</div>
                                        <div class="text-[11px] text-slate-400">ID: #TEK-{{ $t->id }} • {{ $t->no_telepon }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-800">{{ $t->domisili_kota ?: 'Batam' }}</div>
                                <div class="text-[11px] text-[#0B63B8] font-semibold">{{ $t->kompetensi ?: 'Servis & Cuci AC' }}</div>
                            </td>
                            <td class="py-4 px-4">
                                @if ($t->status_verifikasi === 'disetujui')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                        ✓ Disetujui
                                    </span>
                                @elseif ($t->status_verifikasi === 'ditolak')
                                    <span class="px-2.5 py-1 rounded-full bg-red-50 text-red-700 border border-red-200 text-[11px] font-bold">
                                        ✕ Ditolak
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] font-bold">
                                        ⏳ Menunggu
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-center font-bold text-slate-700">
                                {{ $t->total_assigned }}
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="px-3 py-1 rounded-full bg-[#EBF4FF] text-[#0B63B8] font-extrabold">
                                    {{ $t->order_selesai }} Selesai
                                </span>
                            </td>
                            <td class="py-4 px-4 text-right font-black text-slate-900">
                                Rp {{ number_format($t->total_pendapatan, 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="inline-flex items-center gap-1 font-extrabold text-slate-900">
                                    <span class="text-amber-500">★</span>
                                    <span>{{ number_format((float) $t->rating_rata, 2) }}</span>
                                    <span class="text-[11px] text-slate-400">({{ $t->jumlah_ulasan }})</span>
                                </span>
                            </td>
                            <td class="py-4 px-5 text-right">
                                <a
                                    href="{{ route('admin.teknisi.show', $t->id) }}"
                                    class="px-3 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700"
                                >
                                    Profil Teknisi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 text-xs">
                                Belum ada data kinerja teknisi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
