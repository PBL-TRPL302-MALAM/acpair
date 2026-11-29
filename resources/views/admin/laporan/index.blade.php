@extends('admin.layouts.app')

@section('title', 'Laporan Kinerja Teknisi')
@section('header_title', 'Laporan')
@section('search_action', route('admin.laporan.index'))
@section('search_placeholder', 'Cari nama teknisi, wilayah, atau keahlian...')

@section('content')
    <!-- Judul Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">Laporan Kinerja Teknisi</h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Ringkasan performa teknisi berdasarkan pesanan selesai, pendapatan servis, dan rating pelanggan.
            </p>
        </div>

        @if ($search !== '')
            <a
                href="{{ route('admin.laporan.index') }}"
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
        <!-- Total Pesanan Selesai -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Total Pesanan Selesai</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($kpi['total_order_selesai']) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">pesanan</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Diselesaikan seluruh teknisi AcPair
            </p>
        </div>

        <!-- Total Pendapatan Servis -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Pendapatan Servis</span>
                <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#059669] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3">
                <span class="text-[24px] font-extrabold text-[#065F46] tabular-nums leading-none">
                    Rp {{ number_format($kpi['total_pendapatan'], 0, ',', '.') }}
                </span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Akumulasi nilai pesanan yang selesai
            </p>
        </div>

        <!-- Rata-rata Rating -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Rata-rata Rating</span>
                <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($kpi['avg_rating'], 2) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">/ 5.0</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Kepuasan pelanggan secara keseluruhan
            </p>
        </div>

        <!-- Teknisi Berkinerja Terbaik -->
        @if ($kpi['top_teknisi'])
            <a
                href="{{ route('admin.teknisi.show', $kpi['top_teknisi']->id) }}"
                class="ac-card-interactive p-5 flex flex-col justify-between border-l-4 border-l-[#E6B89C]"
            >
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[13px] font-semibold text-[#6E7385]">Teknisi Terbaik</span>
                    <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 01-.982-3.172M9.497 14.25a7.454 7.454 0 00.981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 007.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M18.75 4.236c.982.143 1.954.317 2.916.52A6.003 6.003 0 0116.27 9.728M18.75 4.236V4.5c0 2.108-.966 3.99-2.48 5.228m0 0a6.023 6.023 0 01-2.54 1.172m0 0a6.023 6.023 0 01-2.54-1.172"/>
                        </svg>
                    </div>
                </div>
                <div class="my-3">
                    <span class="text-lg font-extrabold text-[#2B2D42] truncate block">
                        {{ $kpi['top_teknisi']->nama }}
                    </span>
                </div>
                <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                    <span class="font-semibold text-[#8A4A28]">{{ $kpi['top_teknisi']->order_selesai }} selesai</span>
                    &middot; Rating {{ number_format((float) $kpi['top_teknisi']->rating_rata, 1) }}
                </p>
            </a>
        @else
            <div class="ac-card p-5 flex flex-col justify-between">
                <div class="flex items-start justify-between gap-3">
                    <span class="text-[13px] font-semibold text-[#6E7385]">Teknisi Terbaik</span>
                    <div class="w-10 h-10 rounded-xl bg-[#F2F0EB] text-[#6E7385] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3"/>
                        </svg>
                    </div>
                </div>
                <div class="my-3">
                    <span class="text-lg font-bold text-[#6E7385]">Belum ada data</span>
                </div>
                <p class="text-xs text-[#6E7385]">Menunggu pesanan selesai</p>
            </div>
        @endif
    </div>

    <!-- Tabel Rekapitulasi Kinerja Teknisi -->
    <section class="ac-card overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-[#EAE7E1] flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-[15px] font-bold text-[#2B2D42]">Peringkat Kinerja Teknisi</h2>
                <p class="text-xs text-[#6E7385] mt-0.5">Diurutkan dari jumlah pesanan selesai terbanyak</p>
            </div>
            <span class="text-xs font-semibold text-[#6E7385] tabular-nums">
                {{ $laporanTeknisi->count() }} teknisi
            </span>
        </div>

        @if ($laporanTeknisi->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="ac-table">
                    <thead>
                        <tr>
                            <th>Peringkat &amp; Teknisi</th>
                            <th>Verifikasi</th>
                            <th>Tingkat Penyelesaian</th>
                            <th class="text-right">Pendapatan</th>
                            <th>Rating</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($laporanTeknisi as $idx => $t)
                            @php
                                $rankClass = match ($idx) {
                                    0 => 'bg-[#2B2D42] text-white',
                                    1 => 'bg-[#E0F2FE] text-[#0369A1] border border-[#38BDF8]/40',
                                    2 => 'bg-[#FBF3EE] text-[#8A4A28] border border-[#E6B89C]',
                                    default => 'bg-[#F2F0EB] text-[#6E7385]',
                                };

                                $verifMeta = match ($t->status_verifikasi) {
                                    'disetujui' => ['label' => 'Disetujui', 'tone' => 'success', 'sub' => 'Terverifikasi'],
                                    'ditolak' => ['label' => 'Ditolak', 'tone' => 'danger', 'sub' => 'Tidak aktif'],
                                    default => ['label' => 'Menunggu', 'tone' => 'sand', 'sub' => 'Perlu diperiksa'],
                                };

                                $ratePct = min(100, max(0, (float) $t->completion_rate));
                            @endphp
                            <tr>
                                <!-- Peringkat & Profil Teknisi -->
                                <td>
                                    <div class="flex items-center gap-3.5">
                                        <span class="w-8 h-8 rounded-xl font-extrabold text-xs tabular-nums flex items-center justify-center shrink-0 {{ $rankClass }}">
                                            #{{ $idx + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <a
                                                href="{{ route('admin.teknisi.show', $t->id) }}"
                                                class="font-bold text-[#2B2D42] text-[13.5px] hover:text-[#0369A1] block truncate max-w-[220px]"
                                            >
                                                {{ $t->nama }}
                                            </a>
                                            <div class="text-xs text-[#6E7385] truncate max-w-[250px]">
                                                {{ $t->domisili_kota ?: 'Batam' }} &middot; {{ $t->kompetensi ?: 'Servis & Cuci AC' }}
                                            </div>
                                            <div class="text-[11px] text-[#6E7385]/85 font-mono-data mt-0.5">
                                                #TEK-{{ $t->id }} &middot; {{ $t->no_telepon }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Status Verifikasi (Gaya Teks Aesthetic) -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge :tone="$verifMeta['tone']" :sub="$verifMeta['sub']">
                                        {{ $verifMeta['label'] }}
                                    </x-admin.status-badge>
                                </td>

                                <!-- Penyelesaian + Progress Bar ($t->completion_rate) -->
                                <td class="min-w-[190px]">
                                    <div class="flex items-center justify-between gap-2 text-xs mb-1.5 tabular-nums">
                                        <span class="font-bold text-[#2B2D42]">
                                            {{ $t->order_selesai }}
                                            <span class="font-medium text-[#6E7385]">/ {{ $t->total_assigned }} pesanan</span>
                                        </span>
                                        <span class="font-bold text-[#0369A1]">{{ number_format($ratePct, 0) }}%</span>
                                    </div>
                                    <div class="ac-progress-track" aria-hidden="true">
                                        <div class="ac-progress-fill" style="width: {{ $ratePct }}%"></div>
                                    </div>
                                </td>

                                <!-- Total Pendapatan -->
                                <td class="text-right whitespace-nowrap">
                                    <span class="font-extrabold text-[#2B2D42] text-[14px] tabular-nums">
                                        Rp {{ number_format($t->total_pendapatan, 0, ',', '.') }}
                                    </span>
                                </td>

                                <!-- Rating Rata-rata -->
                                <td class="whitespace-nowrap">
                                    @if ((float) $t->rating_rata > 0)
                                        <div class="inline-flex items-center gap-1 text-[13px] font-bold text-[#2B2D42] tabular-nums">
                                            <svg class="w-4 h-4 text-[#D98E62] shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                            <span>{{ number_format((float) $t->rating_rata, 2) }}</span>
                                        </div>
                                        <div class="text-[11px] text-[#6E7385] tabular-nums">
                                            {{ $t->jumlah_ulasan }} ulasan
                                        </div>
                                    @else
                                        <span class="text-xs text-[#6E7385]">Belum ada rating</span>
                                    @endif
                                </td>

                                <!-- Aksi -->
                                <td class="text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('admin.teknisi.show', $t->id) }}"
                                        class="ac-btn-secondary min-h-[36px] px-3.5 text-xs"
                                    >
                                        Lihat Profil
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E7385]">
                <span class="tabular-nums">
                    Menampilkan <strong class="text-[#2B2D42]">{{ $laporanTeknisi->count() }}</strong> teknisi terdaftar
                </span>
                @if ($search !== '')
                    <span>Kata kunci: <strong class="text-[#2B2D42]">"{{ $search }}"</strong></span>
                @endif
            </div>
        @else
            <x-admin.empty-state
                title="Data kinerja tidak ditemukan"
                :description="$search !== '' ? 'Tidak ada teknisi yang sesuai dengan kata kunci pencarian Anda.' : 'Belum ada data kinerja teknisi yang tercatat.'"
                :reset-url="$search !== '' ? route('admin.laporan.index') : null"
                reset-label="Tampilkan Semua Teknisi"
            />
        @endif
    </section>
@endsection
