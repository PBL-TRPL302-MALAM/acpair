@extends('admin.layouts.app')

@section('title', 'Layanan & Harga')
@section('header_title', 'Layanan & Harga')
@section('search_action', route('admin.layanan.index'))
@section('search_placeholder', 'Cari nama layanan, kode, atau harga...')

@section('content')
    @php
        $hasActiveFilters = ($kategoriFilter !== 'semua') || ($search !== '');
        $updateUrlTemplate = route('admin.layanan.update', 0);
    @endphp

    <!-- Judul Halaman & Tombol Tambah -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">Layanan &amp; Harga</h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Atur daftar jenis servis AC, keterangan pekerjaan, dan tarif dasar yang tampil di aplikasi pelanggan.
            </p>
        </div>

        <button
            type="button"
            onclick="openCreateLayananModal()"
            class="ac-btn-primary self-start sm:self-auto"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            <span>Tambah Layanan</span>
        </button>
    </div>

    <!-- 4 Kartu Ringkasan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <!-- Total Jenis Layanan -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Total Layanan</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    {{ number_format($allCount) }}
                </span>
                <span class="text-xs font-semibold text-[#6E7385]">jenis</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Aktif tersedia di katalog AcPair
            </p>
        </div>

        <!-- Layanan Paling Sering Dipesan -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Layanan Terpopuler</span>
                <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>
                    </svg>
                </div>
            </div>
            <div class="my-3">
                <span class="text-lg font-extrabold text-[#2B2D42] truncate block" title="{{ $popularLayanan->nama_layanan ?? '-' }}">
                    {{ $popularLayanan->nama_layanan ?? 'Belum ada data' }}
                </span>
            </div>
            <p class="text-xs font-medium text-[#6E7385] tabular-nums">
                @if ($popularLayanan)
                    <span class="font-semibold text-[#0369A1]">Rp {{ number_format((float) $popularLayanan->harga, 0, ',', '.') }}</span>
                    &middot; {{ $popularLayanan->total_orders ?? 0 }}x dipesan
                @else
                    Belum ada transaksi layanan
                @endif
            </p>
        </div>

        <!-- Rata-rata Tarif Dasar -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Rata-rata Harga</span>
                <div class="w-10 h-10 rounded-xl bg-[#ECFDF5] text-[#059669] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3">
                <span class="text-[24px] font-extrabold text-[#2B2D42] tabular-nums leading-none">
                    Rp {{ number_format($avgHarga, 0, ',', '.') }}
                </span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Estimasi tarif dasar per layanan
            </p>
        </div>

        <!-- Cakupan Kategori -->
        <div class="ac-card p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-3">
                <span class="text-[13px] font-semibold text-[#6E7385]">Kategori Layanan</span>
                <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                    </svg>
                </div>
            </div>
            <div class="my-3 flex items-baseline gap-1.5">
                <span class="text-[28px] font-extrabold text-[#2B2D42] tabular-nums leading-none">4</span>
                <span class="text-xs font-semibold text-[#6E7385]">kelompok</span>
            </div>
            <p class="text-xs font-medium text-[#6E7385]">
                Cuci, Perbaikan, Freon, &amp; Instalasi
            </p>
        </div>
    </div>

    <!-- Bar Filter Kategori -->
    <div class="ac-card p-3.5 sm:p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 bg-[#F8F7F4] p-1 rounded-xl border border-[#EAE7E1]">
            @php
                $kategories = [
                    'semua' => 'Semua Kategori',
                    'pembersihan' => 'Pembersihan',
                    'perbaikan' => 'Perbaikan & Servis',
                    'freon' => 'Pengisian Freon',
                    'instalasi' => 'Instalasi / Bongkar Pasang',
                ];
            @endphp

            @foreach ($kategories as $slug => $label)
                @php $isActiveKat = $kategoriFilter === $slug; @endphp
                <a
                    href="{{ route('admin.layanan.index', array_filter(['kategori' => $slug, 'q' => $search])) }}"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold transition {{ $isActiveKat ? 'bg-white text-[#2B2D42] shadow-sm border border-[#EAE7E1]' : 'text-[#6E7385] hover:text-[#2B2D42]' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($hasActiveFilters)
            <a
                href="{{ route('admin.layanan.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] border border-transparent hover:border-[#EAE7E1] transition"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                <span>Reset Filter</span>
            </a>
        @endif
    </div>

    <!-- Tabel Layanan & Harga (6 Kolom Lega, Tanpa Pseudo-Toggle & Tanpa Tombol Hapus) -->
    <section class="ac-card overflow-hidden">
        @if ($layananList->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="ac-table">
                    <thead>
                        <tr>
                            <th>Nama Layanan</th>
                            <th>Kategori</th>
                            <th>Keterangan Pekerjaan</th>
                            <th class="text-right">Harga Dasar</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($layananList as $item)
                            @php
                                $katSlug = $item->kategori['slug'] ?? 'perbaikan';
                                $katIcon = $item->kategori['icon'] ?? 'tool';
                                $katTone = match ($katSlug) {
                                    'pembersihan', 'freon' => 'mist',
                                    'instalasi' => 'neutral',
                                    default => 'sand',
                                };
                                $iconBoxClass = $katSlug === 'perbaikan'
                                    ? 'bg-[#FBF3EE] border-[#E6B89C]/70 text-[#8A4A28]'
                                    : 'bg-[#E0F2FE] border-[#38BDF8]/40 text-[#0369A1]';
                            @endphp
                            <tr>
                                <!-- Nama Layanan & Ikon SVG Kategori -->
                                <td>
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-10 h-10 rounded-xl border flex items-center justify-center shrink-0 {{ $iconBoxClass }}">
                                            @if ($katIcon === 'droplet')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.75c-2.8 4.2-6 7.5-6 11.25a6 6 0 1012 0c0-3.75-3.2-7.05-6-11.25z"/>
                                                </svg>
                                            @elseif ($katIcon === 'gauge')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                                                </svg>
                                            @elseif ($katIcon === 'wrench')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75a4.5 4.5 0 01-4.884 4.484c-1.076-.091-2.264.071-2.95.904l-7.152 8.684a2.548 2.548 0 11-3.586-3.586l8.684-7.152c.833-.686.995-1.874.904-2.95a4.5 4.5 0 016.336-4.486l-3.276 3.276a3.004 3.004 0 002.25 2.25l3.276-3.276c.256.565.398 1.192.398 1.852z"/>
                                                </svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63"/>
                                                </svg>
                                            @endif
                                        </div>

                                        <div class="min-w-0">
                                            <div class="font-bold text-[#2B2D42] text-[13.5px]">
                                                {{ $item->nama_layanan }}
                                            </div>
                                            <div class="text-[11.5px] text-[#6E7385] mt-0.5 flex items-center gap-1.5 whitespace-nowrap">
                                                <span class="font-mono-data">SRV-{{ str_pad((string) $item->id, 2, '0', STR_PAD_LEFT) }}</span>
                                                <span>&middot;</span>
                                                <span class="tabular-nums">{{ $item->total_orders }}x dipesan</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Kategori (Gaya Teks Aesthetic) -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge :tone="$katTone">
                                        {{ $item->kategori['label'] }}
                                    </x-admin.status-badge>
                                </td>

                                <!-- Deskripsi -->
                                <td class="max-w-md">
                                    <p class="text-[13px] text-[#6E7385] leading-relaxed">
                                        {{ $item->deskripsi ?: 'Standar layanan perawatan dan perbaikan unit AC AcPair.' }}
                                    </p>
                                </td>

                                <!-- Harga Dasar -->
                                <td class="text-right whitespace-nowrap">
                                    <span class="font-extrabold text-[#2B2D42] text-[14px] tabular-nums">
                                        Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                                    </span>
                                </td>

                                <!-- Status Read-Only (Jujur, Tanpa Pseudo-Toggle) -->
                                <td class="whitespace-nowrap">
                                    <x-admin.status-badge tone="success" sub="Tampil di aplikasi">
                                        Aktif
                                    </x-admin.status-badge>
                                </td>

                                <!-- Aksi: Hanya Ubah (Tanpa Hapus) -->
                                <td class="text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        data-id="{{ $item->id }}"
                                        data-nama="{{ $item->nama_layanan }}"
                                        data-harga="{{ (float) $item->harga }}"
                                        data-deskripsi="{{ $item->deskripsi ?? '' }}"
                                        onclick="openEditLayananModal(this)"
                                        class="ac-btn-secondary min-h-[36px] px-3.5 text-xs"
                                    >
                                        <svg class="w-3.5 h-3.5 text-[#0369A1]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                                        </svg>
                                        <span>Ubah</span>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 sm:px-6 py-3.5 border-t border-[#EAE7E1] bg-[#F8F7F4] flex flex-wrap items-center justify-between gap-2 text-xs text-[#6E7385]">
                <span class="tabular-nums">
                    Menampilkan <strong class="text-[#2B2D42]">{{ $layananList->count() }}</strong> dari <strong class="text-[#2B2D42]">{{ $allCount }}</strong> layanan terdaftar
                </span>
                @if ($search !== '')
                    <span>Kata kunci: <strong class="text-[#2B2D42]">"{{ $search }}"</strong></span>
                @endif
            </div>
        @else
            <x-admin.empty-state
                title="Layanan tidak ditemukan"
                :description="$hasActiveFilters ? 'Tidak ada layanan yang cocok dengan kategori atau kata kunci pencarian.' : 'Belum ada layanan yang ditambahkan ke katalog.'"
                :reset-url="$hasActiveFilters ? route('admin.layanan.index') : null"
                reset-label="Tampilkan Semua Layanan"
            />
        @endif
    </section>

    <!-- Modal: Tambah Layanan Baru -->
    <div
        id="createLayananModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="createLayananTitle"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#2B2D42]/45 backdrop-blur-sm"
    >
        <div class="ac-card-elevated w-full max-w-lg p-6 ac-animate-in">
            <div class="flex items-start justify-between gap-3 mb-5">
                <div>
                    <h3 id="createLayananTitle" class="text-base font-bold text-[#2B2D42]">Tambah Layanan Baru</h3>
                    <p class="text-xs text-[#6E7385] mt-0.5">Layanan baru akan langsung tampil di aplikasi pelanggan.</p>
                </div>
                <button
                    type="button"
                    onclick="closeCreateLayananModal()"
                    aria-label="Tutup formulir tambah layanan"
                    class="w-9 h-9 rounded-xl text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] flex items-center justify-center cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.layanan.store') }}" data-submit-loading class="space-y-4">
                @csrf
                <div>
                    <label for="createNamaLayanan" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                        Nama Layanan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="createNamaLayanan"
                        type="text"
                        name="nama_layanan"
                        value="{{ old('nama_layanan') }}"
                        required
                        maxlength="100"
                        placeholder="Contoh: Cuci AC Split 0.5 - 1 PK"
                        class="ac-input px-3.5"
                    >
                </div>

                <div>
                    <label for="createHargaLayanan" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                        Harga Dasar (Rp) <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="createHargaLayanan"
                        type="number"
                        name="harga"
                        value="{{ old('harga') }}"
                        required
                        min="0"
                        step="500"
                        oninput="updateRupiahPreview(this.value, 'createHargaPreview')"
                        placeholder="Contoh: 90000"
                        class="ac-input px-3.5 tabular-nums"
                    >
                    <p id="createHargaPreview" class="mt-1.5 text-xs font-semibold text-[#0369A1] tabular-nums">
                        Ketik angka tanpa titik, misal 90000 untuk Rp 90.000
                    </p>
                </div>

                <div>
                    <label for="createDeskripsiLayanan" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                        Keterangan Pekerjaan
                    </label>
                    <textarea
                        id="createDeskripsiLayanan"
                        name="deskripsi"
                        rows="3"
                        placeholder="Jelaskan secara singkat apa saja yang dikerjakan teknisi..."
                        class="ac-input p-3.5 min-h-[96px]"
                    >{{ old('deskripsi') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeCreateLayananModal()" class="ac-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="ac-btn-primary">
                        <span data-btn-default>Simpan Layanan</span>
                        <span data-btn-loading class="hidden items-center gap-2">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>Menyimpan...</span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Ubah Layanan & Tarif -->
    <div
        id="editLayananModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="editLayananTitle"
        class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#2B2D42]/45 backdrop-blur-sm"
    >
        <div class="ac-card-elevated w-full max-w-lg p-6 ac-animate-in">
            <div class="flex items-start justify-between gap-3 mb-5">
                <div>
                    <h3 id="editLayananTitle" class="text-base font-bold text-[#2B2D42]">Ubah Layanan &amp; Harga</h3>
                    <p class="text-xs text-[#6E7385] mt-0.5">Perubahan harga berlaku untuk pesanan baru berikutnya.</p>
                </div>
                <button
                    type="button"
                    onclick="closeEditLayananModal()"
                    aria-label="Tutup formulir ubah layanan"
                    class="w-9 h-9 rounded-xl text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F8F7F4] flex items-center justify-center cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form id="editLayananForm" method="POST" action="" data-submit-loading class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label for="editNamaLayanan" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                        Nama Layanan <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="editNamaLayanan"
                        type="text"
                        name="nama_layanan"
                        required
                        maxlength="100"
                        class="ac-input px-3.5"
                    >
                </div>

                <div>
                    <label for="editHargaLayanan" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                        Harga Dasar (Rp) <span class="text-[#DC2626]" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="editHargaLayanan"
                        type="number"
                        name="harga"
                        required
                        min="0"
                        step="500"
                        oninput="updateRupiahPreview(this.value, 'editHargaPreview')"
                        class="ac-input px-3.5 tabular-nums"
                    >
                    <p id="editHargaPreview" class="mt-1.5 text-xs font-semibold text-[#0369A1] tabular-nums"></p>
                </div>

                <div>
                    <label for="editDeskripsiLayanan" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                        Keterangan Pekerjaan
                    </label>
                    <textarea
                        id="editDeskripsiLayanan"
                        name="deskripsi"
                        rows="3"
                        class="ac-input p-3.5 min-h-[96px]"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeEditLayananModal()" class="ac-btn-secondary">
                        Batal
                    </button>
                    <button type="submit" class="ac-btn-primary">
                        <span data-btn-default>Simpan Perubahan</span>
                        <span data-btn-loading class="hidden items-center gap-2">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>Menyimpan...</span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    var layananUpdateUrlBase = @js($updateUrlTemplate);

    function formatRupiah(val) {
        var num = Number(val);
        if (val === '' || isNaN(num) || num < 0) return '';
        return 'Rp ' + Math.round(num).toLocaleString('id-ID');
    }

    function updateRupiahPreview(val, targetId) {
        var el = document.getElementById(targetId);
        if (!el) return;
        var formatted = formatRupiah(val);
        if (formatted) {
            el.textContent = 'Tampil sebagai: ' + formatted;
        } else {
            el.textContent = 'Ketik angka tanpa titik, misal 90000 untuk Rp 90.000';
        }
    }

    function openCreateLayananModal() {
        var modal = document.getElementById('createLayananModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        var namaInput = document.getElementById('createNamaLayanan');
        var hargaInput = document.getElementById('createHargaLayanan');
        if (hargaInput) updateRupiahPreview(hargaInput.value, 'createHargaPreview');
        if (namaInput) namaInput.focus();
    }

    function closeCreateLayananModal() {
        var modal = document.getElementById('createLayananModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openEditLayananModal(btn) {
        var id = btn.getAttribute('data-id');
        var nama = btn.getAttribute('data-nama') || '';
        var harga = btn.getAttribute('data-harga') || '';
        var deskripsi = btn.getAttribute('data-deskripsi') || '';

        var form = document.getElementById('editLayananForm');
        if (form) {
            form.action = layananUpdateUrlBase.replace(/\/0$/, '/' + id);
        }

        var namaInput = document.getElementById('editNamaLayanan');
        var hargaInput = document.getElementById('editHargaLayanan');
        var deskInput = document.getElementById('editDeskripsiLayanan');

        if (namaInput) namaInput.value = nama;
        if (hargaInput) hargaInput.value = harga;
        if (deskInput) deskInput.value = deskripsi;
        updateRupiahPreview(harga, 'editHargaPreview');

        var modal = document.getElementById('editLayananModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        if (namaInput) namaInput.focus();
    }

    function closeEditLayananModal() {
        var modal = document.getElementById('editLayananModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.addEventListener('DOMContentLoaded', function () {
        var createModal = document.getElementById('createLayananModal');
        var editModal = document.getElementById('editLayananModal');

        if (createModal) {
            createModal.addEventListener('click', function (e) {
                if (e.target === createModal) closeCreateLayananModal();
            });
        }
        if (editModal) {
            editModal.addEventListener('click', function (e) {
                if (e.target === editModal) closeEditLayananModal();
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeCreateLayananModal();
                closeEditLayananModal();
            }
        });
    });
</script>
@endpush
