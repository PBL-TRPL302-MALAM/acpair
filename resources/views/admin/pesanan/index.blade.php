@extends('admin.layouts.app')

@section('title', 'Manajemen Pesanan')
@section('header_title', 'Pesanan')
@section('search_action', route('admin.pesanan.index'))
@section('search_placeholder', 'Cari nomor ID pesanan, nama pelanggan, atau teknisi...')

@section('content')
    <!-- Page Heading (Matches Reference Image 4) -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Pesanan</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#EBF4FF] text-[#0B63B8]">
                    Live Dispatch Mode
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Monitoring real-time tiket order penugasan servis AC dan status dispatch lapangan.
            </p>
        </div>
    </div>

    <!-- 4 KPI Cards (Matches Reference Image 4) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- KPI 1 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Pesanan</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['total_tiket']) }} Tiket</span>
            </div>
            <div class="text-[11px] font-semibold text-emerald-600">
                ↗ Terintegrasi langsung dengan aplikasi pelanggan
            </div>
        </div>

        <!-- KPI 2 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Sedang Dikerjakan</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-[#0B63B8]">{{ number_format($kpi['sedang_dikerjakan']) }} Unit</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Teknisi on-site aktif menangani pesanan
            </div>
        </div>

        <!-- KPI 3 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Menunggu Persetujuan</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-amber-700">{{ number_format($kpi['temuan_menunggu']) }} Temuan</span>
            </div>
            <div class="text-[11px] font-semibold text-amber-700">
                Perlu konfirmasi biaya tambahan pelanggan
            </div>
        </div>

        <!-- KPI 4 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Tingkat Penyelesaian</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-emerald-600">{{ number_format($kpi['tingkat_penyelesaian'], 1) }}%</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Target SLA harian 95%
            </div>
        </div>
    </div>

    <!-- Status Filter Pills Bar -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 mb-5">
        <div class="flex flex-wrap items-center gap-2">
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
                @endphp
                <a
                    href="{{ route('admin.pesanan.index', array_filter(['status' => $key, 'q' => $search])) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition inline-flex items-center gap-1.5 {{ $isActive ? 'bg-[#0B63B8] text-white shadow-2xs' : 'bg-[#F8FAFC] text-slate-600 hover:bg-slate-100 border border-[#E2E8F0]' }}"
                >
                    <span>{{ $label }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10.5px] font-extrabold {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-200/70 text-slate-700' }}">
                        {{ $statusCounts[$key] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Orders Table (Matches Reference Image 4) -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">ID Pesanan</th>
                        <th class="py-3.5 px-4">Pelanggan</th>
                        <th class="py-3.5 px-4">Teknisi Bertugas</th>
                        <th class="py-3.5 px-4">Jenis Layanan & Unit AC</th>
                        <th class="py-3.5 px-4">Lokasi Pelanggan</th>
                        <th class="py-3.5 px-4">Jadwal Kedatangan</th>
                        <th class="py-3.5 px-4">Total Biaya</th>
                        <th class="py-3.5 px-4">Status Pekerjaan</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($orders as $order)
                        @php
                            $statusPill = match ($order->status) {
                                'menunggu_teknisi' => ['label' => '⏳ Menunggu Teknisi', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
                                'diterima' => ['label' => '✓ Diterima', 'class' => 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                                'menuju_lokasi' => ['label' => '↗ Menuju Lokasi', 'class' => 'bg-sky-50 text-sky-700 border-sky-200'],
                                'dikerjakan' => ['label' => '• Sedang Dikerjakan', 'class' => 'bg-[#EBF4FF] text-[#0B63B8] border-blue-200'],
                                'selesai' => ['label' => '✓ Selesai', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'dibatalkan' => ['label' => '✕ Dibatalkan', 'class' => 'bg-red-50 text-red-700 border-red-200'],
                                default => ['label' => $order->status, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <!-- ID Pesanan -->
                            <td class="py-4 px-5">
                                <a href="{{ route('admin.pesanan.show', $order->id) }}" class="font-extrabold text-[#0B63B8] text-[13px] hover:underline block">
                                    #ORD-{{ $order->id }}
                                </a>
                                @if ($order->temuan_menunggu > 0)
                                    <span class="text-[10px] font-bold text-amber-600">Extra Part Needed</span>
                                @elseif ($order->status === 'selesai')
                                    <span class="text-[10px] font-bold text-emerald-600">Verified Closed</span>
                                @else
                                    <span class="text-[10px] text-slate-400">Regular Service</span>
                                @endif
                            </td>

                            <!-- Pelanggan -->
                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-900">{{ $order->nama_pelanggan }}</div>
                                <div class="text-[11px] text-slate-500">{{ $order->no_telepon_pelanggan }}</div>
                            </td>

                            <!-- Teknisi Bertugas -->
                            <td class="py-4 px-4">
                                @if ($order->nama_teknisi)
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-[#EBF4FF] text-[#0B63B8] font-extrabold text-[11px] flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($order->nama_teknisi, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900">{{ $order->nama_teknisi }}</div>
                                            <div class="text-[10.5px] text-slate-400">Teknisi #TEK-{{ $order->teknisi_id }}</div>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-center gap-2 text-slate-400">
                                        <span class="w-7 h-7 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-xs">+</span>
                                        <div>
                                            <div class="font-semibold text-slate-500">Belum Ditugaskan</div>
                                            <div class="text-[10px] text-[#0B63B8] font-bold">Auto Dispatch</div>
                                        </div>
                                    </div>
                                @endif
                            </td>

                            <!-- Jenis Layanan & Unit AC -->
                            <td class="py-4 px-4 max-w-[200px]">
                                <div class="font-extrabold text-slate-900">{{ $order->nama_layanan }}</div>
                                <div class="text-[11px] text-slate-500">
                                    @if ($order->jenis_ac || $order->merek)
                                        {{ $order->jenis_ac ?? 'AC' }} ({{ $order->merek ?? '-' }} {{ $order->kapasitas_pk ?? '' }})
                                    @else
                                        1 Unit AC Standar
                                    @endif
                                </div>
                            </td>

                            <!-- Lokasi Pelanggan -->
                            <td class="py-4 px-4 max-w-[220px]">
                                <div class="flex items-start gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    </svg>
                                    <span class="text-slate-700 font-medium line-clamp-2">{{ $order->alamat_detail ?: '-' }}</span>
                                </div>
                            </td>

                            <!-- Jadwal Kedatangan -->
                            <td class="py-4 px-4">
                                <div class="font-extrabold text-slate-900">{{ $order->jadwal }}</div>
                                <div class="text-[10.5px] text-slate-400">WIB</div>
                            </td>

                            <!-- Total Biaya -->
                            <td class="py-4 px-4">
                                <div class="font-extrabold text-slate-900">
                                    Rp {{ number_format($order->total_tagihan, 0, ',', '.') }}
                                </div>
                                @if ($order->payment_status === 'settlement')
                                    <div class="text-[10.5px] font-bold text-emerald-600">
                                        Lunas ({{ strtoupper((string) ($order->payment_metode ?? 'QRIS')) }})
                                    </div>
                                @else
                                    <div class="text-[10.5px] text-slate-400">
                                        {{ strtoupper((string) ($order->metode_pembayaran ?? 'QRIS')) }}
                                    </div>
                                @endif
                            </td>

                            <!-- Status Pekerjaan -->
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold border {{ $statusPill['class'] }}">
                                    {{ $statusPill['label'] }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="py-4 px-5 text-right">
                                <a
                                    href="{{ route('admin.pesanan.show', $order->id) }}"
                                    class="inline-block px-3.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[11px] font-extrabold text-slate-800 shadow-2xs transition"
                                >
                                    Buka Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-10 text-center text-slate-400 text-xs">
                                Tidak ada tiket pesanan yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between text-xs text-slate-500">
            <span>Menampilkan <strong class="text-slate-800">{{ $orders->count() }}</strong> dari <strong class="text-slate-800">{{ $kpi['total_tiket'] }}</strong> total pesanan</span>
        </div>
    </div>
@endsection
