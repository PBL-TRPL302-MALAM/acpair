@extends('admin.layouts.app')

@section('title', 'Manajemen Layanan & Harga')
@section('header_title', 'Layanan & Harga')
@section('search_action', route('admin.layanan.index'))
@section('search_placeholder', 'Cari jenis layanan, kode SKU, atau harga...')

@section('content')
    <!-- Page Heading & Tambah Layanan Button (Matches Reference Image 1) -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Manajemen Layanan & Harga</h1>
            <p class="text-xs text-slate-500 mt-1">
                Kelola katalog jenis pekerjaan, deskripsi, dan tarif dasar estimasi biaya servis AC untuk aplikasi pelanggan & teknisi.
            </p>
        </div>

        <button
            type="button"
            onclick="openCreateLayananModal()"
            class="px-4 py-2.5 rounded-xl bg-[#0B63B8] hover:bg-[#095299] text-white text-xs font-extrabold shadow-xs transition inline-flex items-center gap-2"
        >
            <span class="w-4 h-4 rounded-full border border-white/60 flex items-center justify-center text-xs">+</span>
            <span>Tambah Layanan Baru</span>
        </button>
    </div>

    <!-- 4 KPI Cards (Matches Reference Image 1) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- KPI 1 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Jenis Layanan</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-3xl font-black text-slate-900">{{ number_format($allCount) }}</span>
            </div>
            <div class="text-[11px] font-bold text-[#0B63B8] flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-[#0B63B8]"></span>
                <span>{{ $allCount }} Layanan Aktif di Katalog</span>
            </div>
        </div>

        <!-- KPI 2 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Kategori Terlaris</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-xl font-black text-slate-900">Cuci & Maintenance</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                <strong class="text-slate-800">Dominan</strong> volume transaksi bulanan
            </div>
        </div>

        <!-- KPI 3 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Layanan Populer</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-xl font-black text-slate-900 truncate block">
                    {{ $popularLayanan->nama_layanan ?? 'Cuci AC Standar' }}
                </span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                <span class="text-[#0B63B8] font-bold">Rp {{ number_format((float) ($popularLayanan->harga ?? 0), 0, ',', '.') }}</span> / tarif dasar
            </div>
        </div>

        <!-- KPI 4 -->
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <span class="text-xs font-semibold text-slate-500">Rata-rata Tarif Dasar</span>
                <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                    </svg>
                </div>
            </div>
            <div class="my-2">
                <span class="text-2xl font-black text-slate-900">Rp {{ number_format($avgHarga, 0, ',', '.') }}</span>
            </div>
            <div class="text-[11px] font-semibold text-slate-500">
                Standar harga transparan tanpa biaya tersembunyi
            </div>
        </div>
    </div>

    <!-- Category Filter Pills Bar -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-3.5 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $kategories = [
                    'semua' => 'Semua Kategori',
                    'pembersihan' => 'Pembersihan (Cleaning)',
                    'perbaikan' => 'Perbaikan & Servis',
                    'freon' => 'Pengisian Freon',
                    'instalasi' => 'Instalasi Baru / Bongkar Pasang',
                ];
            @endphp

            @foreach ($kategories as $slug => $label)
                <a
                    href="{{ route('admin.layanan.index', array_filter(['kategori' => $slug, 'q' => $search])) }}"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $kategoriFilter === $slug ? 'bg-[#0B63B8] text-white' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Layanan Table (Matches Reference Image 1 — NO DELETE button) -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-5">Nama Layanan & Icon</th>
                        <th class="py-3.5 px-4">Kategori</th>
                        <th class="py-3.5 px-4">Deskripsi Singkat</th>
                        <th class="py-3.5 px-4">Estimasi Waktu</th>
                        <th class="py-3.5 px-4 text-right">Harga Dasar Pelanggan</th>
                        <th class="py-3.5 px-4 text-center">Status Layanan</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($layananList as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <!-- Nama Layanan & Icon -->
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-9 h-9 rounded-xl bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center shrink-0 font-bold">
                                        ❄
                                    </div>
                                    <div>
                                        <div class="font-extrabold text-slate-900 text-[13px]">{{ $item->nama_layanan }}</div>
                                        <div class="text-[10.5px] text-slate-400 font-semibold">
                                            SKU: SRV-{{ str_pad((string) $item->id, 2, '0', STR_PAD_LEFT) }} • {{ $item->total_orders }}x dipesan
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kategori -->
                            <td class="py-4 px-4">
                                <span class="inline-block px-3 py-1 rounded-full text-[11px] font-bold border {{ $item->kategori['badge_bg'] }}">
                                    {{ $item->kategori['label'] }}
                                </span>
                            </td>

                            <!-- Deskripsi Singkat -->
                            <td class="py-4 px-4 max-w-md">
                                <p class="text-slate-600 leading-relaxed">
                                    {{ $item->deskripsi ?: 'Standar layanan perawatan & perbaikan unit pendingin ruangan AcPair.' }}
                                </p>
                            </td>

                            <!-- Estimasi Waktu -->
                            <td class="py-4 px-4 text-slate-600 font-medium">
                                ⏱ 45 - 60 Menit
                            </td>

                            <!-- Harga Dasar -->
                            <td class="py-4 px-4 text-right font-black text-slate-900 text-[13px]">
                                Rp {{ number_format((float) $item->harga, 0, ',', '.') }}
                            </td>

                            <!-- Status Layanan -->
                            <td class="py-4 px-4 text-center">
                                <div class="inline-flex items-center gap-2">
                                    <span class="w-9 h-5 rounded-full bg-[#0B63B8] flex items-center justify-end px-0.5">
                                        <span class="w-4 h-4 rounded-full bg-white"></span>
                                    </span>
                                    <span class="text-[11px] font-bold text-[#0B63B8]">Aktif</span>
                                </div>
                            </td>

                            <!-- Aksi (Hanya Edit — tanpa tombol hapus/DELETE) -->
                            <td class="py-4 px-5 text-right">
                                <button
                                    type="button"
                                    data-id="{{ $item->id }}"
                                    data-nama="{{ $item->nama_layanan }}"
                                    data-harga="{{ (float) $item->harga }}"
                                    data-deskripsi="{{ $item->deskripsi ?? '' }}"
                                    onclick="openEditLayananModal(this)"
                                    class="px-3 py-1.5 rounded-lg border border-[#E2E8F0] bg-white hover:bg-slate-50 text-xs font-extrabold text-[#0B63B8] inline-flex items-center gap-1.5 transition"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                    <span>Edit</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400 text-xs">
                                Tidak ada data layanan yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 border-t border-[#E2E8F0] bg-[#F8FAFC] flex items-center justify-between text-xs text-slate-500">
            <span>Menampilkan <strong class="text-slate-800">{{ $layananList->count() }}</strong> dari <strong class="text-slate-800">{{ $allCount }}</strong> layanan terdaftar</span>
        </div>
    </div>

    <!-- Modal: Tambah Layanan Baru -->
    <div id="createLayananModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-2xs items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-slate-900">Tambah Layanan Baru</h3>
                <button type="button" onclick="closeCreateLayananModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.layanan.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Layanan *</label>
                    <input
                        type="text"
                        name="nama_layanan"
                        required
                        maxlength="100"
                        placeholder="Contoh: Cuci AC Split 0.5 - 1 PK"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-slate-900 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Harga Dasar Pelanggan (Rp) *</label>
                    <input
                        type="number"
                        name="harga"
                        required
                        min="0"
                        step="1000"
                        placeholder="Contoh: 90000"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-slate-900 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <textarea
                        name="deskripsi"
                        rows="3"
                        placeholder="Rincian pekerjaan SOP layanan..."
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs text-slate-800 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        onclick="closeCreateLayananModal()"
                        class="px-4 py-2 rounded-xl border border-[#E2E8F0] text-xs font-bold text-slate-600 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 rounded-xl bg-[#0B63B8] hover:bg-[#095299] text-white text-xs font-extrabold"
                    >
                        Simpan Layanan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Edit Layanan -->
    <div id="editLayananModal" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-2xs items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xl w-full max-w-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-extrabold text-slate-900">Edit Layanan & Tarif Dasar</h3>
                <button type="button" onclick="closeEditLayananModal()" class="text-slate-400 hover:text-slate-600 text-lg font-bold">✕</button>
            </div>

            <form id="editLayananForm" method="POST" action="" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Layanan *</label>
                    <input
                        id="editNamaLayanan"
                        type="text"
                        name="nama_layanan"
                        required
                        maxlength="100"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-slate-900 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Harga Dasar Pelanggan (Rp) *</label>
                    <input
                        id="editHargaLayanan"
                        type="number"
                        name="harga"
                        required
                        min="0"
                        step="500"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-slate-900 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat</label>
                    <textarea
                        id="editDeskripsiLayanan"
                        name="deskripsi"
                        rows="3"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs text-slate-800 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        onclick="closeEditLayananModal()"
                        class="px-4 py-2 rounded-xl border border-[#E2E8F0] text-xs font-bold text-slate-600 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="px-5 py-2 rounded-xl bg-[#0B63B8] hover:bg-[#095299] text-white text-xs font-extrabold"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openCreateLayananModal() {
        const modal = document.getElementById('createLayananModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeCreateLayananModal() {
        const modal = document.getElementById('createLayananModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function openEditLayananModal(btn) {
        const id = btn.getAttribute('data-id');
        const nama = btn.getAttribute('data-nama');
        const harga = btn.getAttribute('data-harga');
        const deskripsi = btn.getAttribute('data-deskripsi');

        document.getElementById('editLayananForm').action = '/admin/layanan/' + id;
        document.getElementById('editNamaLayanan').value = nama;
        document.getElementById('editHargaLayanan').value = harga;
        document.getElementById('editDeskripsiLayanan').value = deskripsi;

        const modal = document.getElementById('editLayananModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeEditLayananModal() {
        const modal = document.getElementById('editLayananModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush
