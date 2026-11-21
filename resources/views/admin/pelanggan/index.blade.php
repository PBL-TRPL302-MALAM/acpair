@extends('admin.layouts.app')

@section('title', 'Manajemen Pelanggan')
@section('header_title', 'Pelanggan')
@section('search_action', route('admin.pelanggan.index'))
@section('search_placeholder', 'Cari nama pelanggan, nomor telepon, atau alamat...')

@section('content')
    <!-- Page Heading -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Pelanggan</h1>
            <p class="text-xs text-slate-500 mt-1">
                Daftar akun pelanggan terdaftar, domisili GPS, kepemilikan unit AC, dan histori pemesanan servis.
            </p>
        </div>
    </div>

    <!-- 4 KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Pelanggan Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['total_pelanggan']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-[#0B63B8]">
                Akun pelanggan terverifikasi OTP
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Pelanggan Aktif Memesan</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-emerald-600">{{ number_format($kpi['pelanggan_aktif']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Pernah membuat tiket servis AC
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Unit AC Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m9-9H3"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($kpi['total_unit_ac']) }}</span>
                <span class="text-sm font-bold text-slate-500 ml-1">Unit</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Tercatat pada paspor unit AC pelanggan
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Tiket Pesanan</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-[#0B63B8]">{{ number_format($kpi['total_pesanan']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Akumulasi seluruh permintaan servis
            </div>
        </div>
    </div>

    <!-- Pelanggan Table -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="px-6 py-4 border-b border-[#E2E8F0] flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="px-3 py-1.5 rounded-lg bg-[#0B63B8] text-white text-xs font-bold">
                    Semua Pelanggan ({{ $pelangganList->count() }})
                </span>
                @if ($search !== '')
                    <a href="{{ route('admin.pelanggan.index') }}" class="text-xs font-bold text-slate-500 hover:text-red-600 ml-2">
                        Reset Pencarian "{{ $search }}" ✕
                    </a>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">ID & Nama Pelanggan</th>
                        <th class="py-3.5 px-4">No. Telepon / WhatsApp</th>
                        <th class="py-3.5 px-4">Alamat Domisili & Koordinat</th>
                        <th class="py-3.5 px-4">Unit AC</th>
                        <th class="py-3.5 px-4">Total Pesanan</th>
                        <th class="py-3.5 px-4">Total Transaksi</th>
                        <th class="py-3.5 px-5">Tanggal Daftar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($pelangganList as $p)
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
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-[#EBF4FF] border border-blue-200 text-[#0B63B8] font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $pInitials }}
                                    </div>
                                    <div>
                                        <div class="font-extrabold text-slate-900">{{ $p->nama }}</div>
                                        <div class="text-[11px] font-bold text-[#0B63B8]">#CUS-{{ str_pad((string) $p->id, 4, '0', STR_PAD_LEFT) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-slate-800 hover:text-[#0B63B8] inline-flex items-center gap-1">
                                    <span>{{ $p->no_telepon }}</span>
                                    <span class="text-[#0B63B8]">↗</span>
                                </a>
                            </td>
                            <td class="py-4 px-4 max-w-xs">
                                <div class="font-semibold text-slate-800 truncate">{{ $p->alamat_detail ?: 'Belum mengisi detail alamat' }}</div>
                                @if ($p->lokasi_lat && $p->lokasi_lng)
                                    <div class="text-[10.5px] text-slate-400">
                                        GPS: {{ number_format((float) $p->lokasi_lat, 4) }}, {{ number_format((float) $p->lokasi_lng, 4) }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2.5 py-1 rounded-full bg-sky-50 text-[#0B63B8] border border-sky-200 font-bold text-[11px]">
                                    {{ $p->total_unit_ac }} Unit AC
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <span class="font-extrabold text-slate-900">{{ $p->total_pesanan }}</span>
                                <span class="text-slate-500">pesanan ({{ $p->pesanan_selesai }} selesai)</span>
                            </td>
                            <td class="py-4 px-4 font-extrabold text-slate-900">
                                Rp {{ number_format($p->total_belanja, 0, ',', '.') }}
                            </td>
                            <td class="py-4 px-5 text-slate-500">
                                {{ $p->created_at }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400 text-xs">
                                Tidak ada data pelanggan ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
