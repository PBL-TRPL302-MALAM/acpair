@extends('admin.layouts.app')

@section('title', 'Manajemen Teknisi')
@section('header_title', 'Teknisi')
@section('search_action', route('admin.teknisi.index'))
@section('search_placeholder', 'Cari nama teknisi, nomor HP, keahlian...')

@section('content')
    <!-- Top Title & Status Pill -->
    <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Teknisi</h1>
            <p class="text-xs text-slate-500 mt-1">
                Kelola data, penugasan armada, status kerja, dan status verifikasi teknisi AcPair secara real-time.
            </p>
        </div>
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-[#E2E8F0] text-xs font-bold text-slate-700 shadow-2xs">
            <span class="w-2 h-2 rounded-full bg-teal-600"></span>
            <span>Sistem Dispatch Aktif • Wilayah Operasional AcPair</span>
        </div>
    </div>

    <!-- 4 KPI Cards (Matches Reference Image 3) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Card 1 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Teknisi Terdaftar</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($ringkasan['total']) }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                <span class="text-[#0B63B8] font-bold">{{ $ringkasan['disetujui'] }} terverifikasi</span> aktif di sistem
            </div>
        </div>

        <!-- Card 2 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Teknisi Online & Siap Tugas</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-[#0B63B8]">{{ number_format($ringkasan['online']) }}</span>
            </div>
            @php
                $onlinePct = $ringkasan['total'] > 0
                    ? round(($ringkasan['online'] / $ringkasan['total']) * 100, 1)
                    : 0;
            @endphp
            <div class="text-[11px] font-semibold text-slate-600 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#0B63B8]"></span>
                <span>{{ $onlinePct }}% armada siap bergerak</span>
            </div>
        </div>

        <!-- Card 3 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Menunggu Verifikasi</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2 flex items-center justify-between">
                <span class="text-3xl font-black text-amber-700">{{ number_format($ringkasan['menunggu']) }}</span>
                @if ($ringkasan['menunggu'] > 0)
                    <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-extrabold bg-amber-50 text-amber-700 border border-amber-200">
                        Butuh Tindakan
                    </span>
                @endif
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                SLA verifikasi <span class="font-bold text-slate-700">1×24 jam</span>
            </div>
        </div>

        <!-- Card 4 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Rating Rata-rata Teknisi</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($ringkasan['rating_rata'], 2) }}</span>
                <span class="text-xs font-bold text-slate-400">/ 5.0</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Dari <span class="font-bold text-[#0B63B8]">{{ number_format($ringkasan['total_ulasan']) }} ulasan</span> pelanggan
            </div>
        </div>
    </div>

    <!-- Filter Pill Bar -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-3.5 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 bg-[#F8FAFC] p-1 rounded-xl border border-[#E2E8F0]">
            @php
                $pills = [
                    'semua' => ['label' => 'Semua Teknisi', 'count' => $ringkasan['total']],
                    'online' => ['label' => 'Online / Bertugas', 'count' => $ringkasan['online']],
                    'offline' => ['label' => 'Offline', 'count' => $ringkasan['offline']],
                    'menunggu' => ['label' => 'Menunggu Verifikasi', 'count' => $ringkasan['menunggu']],
                ];
            @endphp

            @foreach ($pills as $key => $pill)
                <a
                    href="{{ route('admin.teknisi.index', array_filter(['filter' => $key, 'q' => $search])) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ $filter === $key ? 'bg-white text-[#0B63B8] shadow-2xs border border-slate-200/80' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    <span>{{ $pill['label'] }}</span>
                    @if ($key === 'menunggu' && $pill['count'] > 0)
                        <span class="inline-flex items-center gap-1 text-amber-700 font-extrabold">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                            {{ $pill['count'] }}
                        </span>
                    @else
                        <span class="text-[11px] font-extrabold {{ $filter === $key ? 'text-[#0B63B8]' : 'text-slate-400' }}">
                            {{ $pill['count'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.teknisi.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="hidden" name="q" value="{{ $search }}">
            <select
                name="status_verifikasi"
                onchange="this.form.submit()"
                class="px-3 py-1.5 rounded-xl bg-white border border-[#E2E8F0] text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#0B63B8]"
            >
                <option value="">Status Verifikasi: Semua</option>
                <option value="disetujui" @selected($statusVerif === 'disetujui')>Terverifikasi (Disetujui)</option>
                <option value="menunggu" @selected($statusVerif === 'menunggu')>Menunggu Verifikasi</option>
                <option value="ditolak" @selected($statusVerif === 'ditolak')>Ditolak</option>
            </select>

            <select
                name="kota"
                onchange="this.form.submit()"
                class="px-3 py-1.5 rounded-xl bg-white border border-[#E2E8F0] text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#0B63B8]"
            >
                <option value="">Wilayah: Semua Area</option>
                @foreach ($kotaOptions as $k)
                    <option value="{{ $k }}" @selected($kota === $k)>{{ $k }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- Teknisi Table -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Foto & Nama Teknisi</th>
                        <th class="py-3.5 px-4">No. Telepon / WhatsApp</th>
                        <th class="py-3.5 px-4">Status Kerja</th>
                        <th class="py-3.5 px-4">Status Verifikasi</th>
                        <th class="py-3.5 px-4">Rating & Ulasan</th>
                        <th class="py-3.5 px-4">Pesanan Selesai</th>
                        <th class="py-3.5 px-4">Status Akun</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($teknisiList as $teknisi)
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
                        @endphp
                        <tr class="{{ $isPending ? 'bg-amber-50/35' : 'hover:bg-slate-50/70' }} transition">
                            <!-- Foto & Nama Teknisi -->
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-full bg-[#EBF4FF] border border-blue-200 text-[#0B63B8] font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $tInitials }}
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.teknisi.show', $teknisi->id) }}" class="font-extrabold text-slate-900 text-[13px] hover:text-[#0B63B8]">
                                            {{ $teknisi->nama }}
                                        </a>
                                        <div class="text-[11.5px] font-semibold text-[#0B63B8]">
                                            {{ $teknisi->kompetensi ?: 'Spesialis Servis & Cuci AC' }}
                                        </div>
                                        <div class="text-[10.5px] text-slate-400">
                                            ID: TK-{{ str_pad((string) $teknisi->id, 4, '0', STR_PAD_LEFT) }} • {{ $teknisi->domisili_kota ?: 'Batam' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- No Telepon / WhatsApp -->
                            <td class="py-4 px-4">
                                <a
                                    href="https://wa.me/{{ $waNumber }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1.5 font-semibold text-slate-800 hover:text-[#0B63B8]"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#0B63B8]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                    </svg>
                                    <span>{{ $teknisi->no_telepon }}</span>
                                </a>
                            </td>

                            <!-- Status Kerja -->
                            <td class="py-4 px-4">
                                @if ($teknisi->pesanan_aktif > 0)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-[#EBF4FF] text-[#0B63B8] border border-blue-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0B63B8]"></span>
                                        Sedang Pengerjaan
                                    </span>
                                @elseif ($teknisi->status_ketersediaan === 'online')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-sky-50 text-[#0B63B8] border border-sky-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0B63B8]"></span>
                                        Online
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Offline
                                    </span>
                                @endif
                            </td>

                            <!-- Status Verifikasi -->
                            <td class="py-4 px-4">
                                @if ($teknisi->status_verifikasi === 'disetujui')
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-bold bg-[#EBF4FF] text-[#0B63B8] border border-blue-200">
                                        ✓ Terverifikasi
                                    </span>
                                @elseif ($teknisi->status_verifikasi === 'ditolak')
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">
                                        ✕ Ditolak
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        ⏳ Menunggu Verifikasi
                                    </span>
                                @endif
                            </td>

                            <!-- Rating & Ulasan -->
                            <td class="py-4 px-4">
                                @if ((float) $teknisi->rating_rata > 0)
                                    <div class="flex items-center gap-1 font-extrabold text-slate-900">
                                        <span class="text-amber-500">★</span>
                                        <span>{{ number_format((float) $teknisi->rating_rata, 2) }}</span>
                                        <span class="text-slate-400 font-medium">({{ $teknisi->jumlah_ulasan }})</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 font-semibold">☆ Baru (0)</span>
                                @endif
                            </td>

                            <!-- Pesanan Selesai -->
                            <td class="py-4 px-4">
                                <span class="font-extrabold text-slate-900">{{ $teknisi->pesanan_selesai }}</span>
                                <span class="text-slate-500">order</span>
                            </td>

                            <!-- Status Akun Toggle Aktif/Nonaktif -->
                            <td class="py-4 px-4">
                                <form method="POST" action="{{ route('admin.teknisi.toggleAkun', $teknisi->id) }}" class="inline">
                                    @csrf
                                    <button
                                        type="submit"
                                        title="{{ $isApproved ? 'Klik untuk menonaktifkan akun teknisi' : 'Klik untuk mengaktifkan akun teknisi' }}"
                                        class="inline-flex items-center gap-2 group cursor-pointer"
                                    >
                                        <span class="w-9 h-5 rounded-full flex items-center px-0.5 transition-colors {{ $isApproved ? 'bg-[#0B63B8] group-hover:bg-[#095299] justify-end' : 'bg-slate-300 group-hover:bg-slate-400 justify-start' }}">
                                            <span class="w-4 h-4 rounded-full bg-white shadow-2xs"></span>
                                        </span>
                                        <span class="text-[11px] font-bold {{ $isApproved ? 'text-[#0B63B8]' : 'text-slate-500' }}">
                                            {{ $isApproved ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </button>
                                </form>
                            </td>

                            <!-- Aksi -->
                            <td class="py-4 px-5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5 flex-wrap">
                                    @if ($teknisi->status_verifikasi !== 'disetujui')
                                        <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status_verifikasi" value="disetujui">
                                            <button
                                                type="submit"
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition"
                                            >
                                                Setujui
                                            </button>
                                        </form>
                                    @endif
                                    @if ($teknisi->status_verifikasi !== 'ditolak')
                                        <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}" class="inline">
                                            @csrf
                                            <input type="hidden" name="status_verifikasi" value="ditolak">
                                            <button
                                                type="submit"
                                                class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-700 text-[11px] font-bold transition"
                                            >
                                                Tolak
                                            </button>
                                        </form>
                                    @endif
                                    <a
                                        href="{{ route('admin.teknisi.show', $teknisi->id) }}"
                                        class="px-2.5 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-[#0B63B8] text-[11px] font-extrabold transition"
                                    >
                                        Detail & Verifikasi
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 text-xs">
                                Tidak ada data teknisi yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between text-xs text-slate-500">
            <span>Menampilkan <strong class="text-slate-800">{{ $teknisiList->count() }}</strong> dari <strong class="text-slate-800">{{ $ringkasan['total'] }}</strong> teknisi terdaftar</span>
        </div>
    </div>
@endsection
