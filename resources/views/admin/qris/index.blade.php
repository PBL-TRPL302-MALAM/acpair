@extends('admin.layouts.app')

@section('title', 'Pengaturan QRIS')
@section('header_title', 'Pengaturan QRIS')

@section('content')
    <div class="space-y-6">
        <!-- Header Halaman (Lebar Penuh Workspace Admin) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                    Pengaturan QRIS Dinamis
                </h1>
                <p class="text-[13.5px] text-[#6E7385] mt-1">
                    Kelola gambar QRIS resmi AcPair yang ditampilkan langsung pada aplikasi Pelanggan dan Teknisi.
                </p>
            </div>
            <a
                href="{{ route('admin.dashboard') }}"
                class="ac-btn-secondary self-start sm:self-auto"
            >
                <svg class="w-4 h-4 text-[#6E7385]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        <!-- 3 Kartu Ringkasan Status QRIS (Konsisten dengan Layanan & Harga) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <!-- Status QRIS -->
            <div class="ac-card p-5 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="text-[12.5px] font-semibold text-[#6E7385] block">Status QRIS Mobile</span>
                    <div class="mt-1.5 flex items-center gap-2">
                        @if ($hasQrisImage)
                            <span class="w-2.5 h-2.5 rounded-full bg-[#059669] shrink-0"></span>
                            <span class="text-lg font-extrabold text-[#2B2D42]">Aktif Tampil</span>
                        @else
                            <span class="w-2.5 h-2.5 rounded-full bg-[#9CA3AF] shrink-0"></span>
                            <span class="text-lg font-extrabold text-[#2B2D42]">Belum Diunggah</span>
                        @endif
                    </div>
                    <p class="text-xs text-[#6E7385] mt-1">
                        {{ $hasQrisImage ? 'Siap dipindai pelanggan saat bayar' : 'Menunggu unggahan gambar QRIS' }}
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl {{ $hasQrisImage ? 'bg-[#ECFDF5] text-[#059669]' : 'bg-[#F8F7F4] border border-[#EAE7E1] text-[#6E7385]' }} flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 13.5h.75v.75h-.75v-.75zM13.5 19.5h.75v.75h-.75v-.75zM19.5 13.5h.75v.75h-.75v-.75zM19.5 19.5h.75v.75h-.75v-.75zM16.5 16.5h.75v.75h-.75v-.75z"/>
                    </svg>
                </div>
            </div>

            <!-- Nama Merchant -->
            <div class="ac-card p-5 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="text-[12.5px] font-semibold text-[#6E7385] block">Nama Merchant Tampil</span>
                    <div class="mt-1.5 text-lg font-extrabold text-[#2B2D42] truncate" title="{{ $merchantName !== '' ? $merchantName : 'Belum diatur' }}">
                        {{ $merchantName !== '' ? $merchantName : 'Belum diatur' }}
                    </div>
                    <p class="text-xs text-[#6E7385] mt-1">
                        Ditampilkan di bawah kode QRIS
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-[#E0F2FE] text-[#0369A1] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z"/>
                    </svg>
                </div>
            </div>

            <!-- Pembaruan Terakhir -->
            <div class="ac-card p-5 flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="text-[12.5px] font-semibold text-[#6E7385] block">Pembaruan Terakhir</span>
                    <div class="mt-1.5 text-lg font-extrabold text-[#2B2D42] tabular-nums truncate">
                        {{ $updatedAt ? $updatedAt->translatedFormat('d M Y') : 'Belum ada' }}
                    </div>
                    <p class="text-xs text-[#6E7385] mt-1 tabular-nums">
                        {{ $updatedAt ? 'Pukul ' . $updatedAt->translatedFormat('H:i') . ' WIB' : 'Belum pernah diperbarui' }}
                    </p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Grid Utama 2 Kolom Seimbang (Memenuhi Lebar Halaman) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-stretch">
            <!-- Kiri: Kartu Pratinjau Stand QRIS Aktif -->
            <div class="xl:col-span-5 flex flex-col">
                <div class="ac-card p-6 h-full flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-3 pb-4 border-b border-[#EAE7E1]">
                            <div>
                                <h2 class="text-base font-extrabold text-[#2B2D42]">Pratinjau QRIS Aktif</h2>
                                <p class="text-[12.5px] text-[#6E7385] mt-0.5">
                                    Tampilan kode QR yang diterima aplikasi mobile
                                </p>
                            </div>
                            @if ($hasQrisImage)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#ECFDF5] text-[#059669] border border-[#A7F3D0]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#F8F7F4] text-[#6E7385] border border-[#EAE7E1]">
                                    Kosong
                                </span>
                            @endif
                        </div>

                        <div class="mt-6 flex flex-col items-center justify-center">
                            @if ($hasQrisImage && $qrisPreviewUrl)
                                <!-- Bingkai Stand QRIS Resmi -->
                                <div class="w-full max-w-[300px] rounded-2xl border border-[#EAE7E1] bg-gradient-to-b from-[#E0F2FE]/55 via-[#F8F7F4] to-[#F8F7F4] p-4 shadow-sm">
                                    <div class="flex items-center justify-between gap-2 mb-3 px-1">
                                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0369A1]">QRIS AcPair</span>
                                        <span class="text-[10.5px] font-semibold text-[#6E7385]">Pembayaran Resmi</span>
                                    </div>
                                    <div class="rounded-xl bg-white border border-[#EAE7E1] p-3">
                                        <img
                                            id="currentQrisPreview"
                                            src="{{ $qrisPreviewUrl }}"
                                            alt="QRIS AcPair Aktif"
                                            class="w-full h-auto max-h-[260px] rounded-lg object-contain bg-[#F8F7F4] mx-auto"
                                        >
                                    </div>
                                    <div class="mt-3 text-center">
                                        <p class="text-[13.5px] font-extrabold text-[#2B2D42]">
                                            {{ $merchantName !== '' ? $merchantName : 'AcPair Official' }}
                                        </p>
                                        @if ($updatedAt)
                                            <p class="text-[11.5px] text-[#6E7385] mt-0.5 tabular-nums">
                                                Diperbarui {{ $updatedAt->translatedFormat('d M Y, H:i') }} WIB
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="w-full py-12 px-6 rounded-2xl border border-dashed border-[#D6D2C9] bg-[#F8F7F4] flex flex-col items-center justify-center text-center">
                                    <div class="w-14 h-14 rounded-2xl bg-white border border-[#EAE7E1] text-[#6E7385] flex items-center justify-center mb-3.5 shadow-sm">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                                        </svg>
                                    </div>
                                    <p class="text-sm font-bold text-[#2B2D42]">Belum ada gambar QRIS</p>
                                    <p class="text-[12.5px] text-[#6E7385] mt-1 max-w-xs leading-relaxed">
                                        Unggah gambar QRIS melalui formulir di samping agar pelanggan dapat melakukan pembayaran QRIS.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($hasQrisImage)
                        <div class="mt-6 pt-5 border-t border-[#EAE7E1]">
                            <form
                                action="{{ route('admin.qris.destroy') }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus gambar QRIS aktif saat ini? Aplikasi mobile tidak akan menampilkan QRIS sampai gambar baru diunggah.');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full h-11 px-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-[13px] font-bold hover:bg-[#FEE2E2] transition flex items-center justify-center gap-2 cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                    </svg>
                                    <span>Hapus Gambar QRIS</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kanan: Kartu Form Upload / Ganti QRIS -->
            <div class="xl:col-span-7 flex flex-col">
                <div class="ac-card p-6 h-full flex flex-col justify-between">
                    <div>
                        <div class="flex items-start gap-3.5 pb-5 border-b border-[#EAE7E1]">
                            <div class="w-11 h-11 rounded-xl bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-extrabold text-[#2B2D42]">
                                    {{ $hasQrisImage ? 'Ganti Gambar & Info QRIS' : 'Unggah Gambar QRIS Baru' }}
                                </h2>
                                <p class="text-[12.5px] text-[#6E7385] mt-0.5">
                                    Format yang didukung: JPEG, PNG, JPG, atau WEBP dengan ukuran maksimal 2 MB.
                                </p>
                            </div>
                        </div>

                        <form
                            id="qrisUploadForm"
                            action="{{ route('admin.qris.update') }}"
                            method="POST"
                            enctype="multipart/form-data"
                            class="mt-6 space-y-5"
                        >
                            @csrf

                            <div>
                                <label for="qris_merchant_name" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                                    Nama Merchant QRIS <span class="font-normal text-[#6E7385]">(Opsional)</span>
                                </label>
                                <input
                                    type="text"
                                    id="qris_merchant_name"
                                    name="qris_merchant_name"
                                    value="{{ old('qris_merchant_name', $merchantName) }}"
                                    maxlength="100"
                                    placeholder="Contoh: AcPair Official Service"
                                    class="ac-input px-3.5"
                                >
                            </div>

                            <div>
                                <label for="qris_image" class="block text-[13px] font-semibold text-[#2B2D42] mb-1.5">
                                    File Gambar QRIS {{ $hasQrisImage ? '(Pilih file baru untuk mengganti)' : '' }}
                                </label>

                                <!-- Interactive Drag & Drop Zone -->
                                <label
                                    id="qrisDropzone"
                                    for="qris_image"
                                    class="group relative flex flex-col items-center justify-center w-full rounded-2xl border-2 border-dashed border-[#DDD8CE] bg-[#F8F7F4] hover:bg-[#F0F9FF]/60 hover:border-[#38BDF8] px-6 py-7 text-center transition cursor-pointer"
                                >
                                    <div class="w-12 h-12 rounded-2xl bg-white border border-[#EAE7E1] text-[#0369A1] group-hover:border-[#38BDF8]/50 flex items-center justify-center mb-3 shadow-sm transition">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                                        </svg>
                                    </div>
                                    <p class="text-[13.5px] font-bold text-[#2B2D42]">
                                        Klik untuk memilih file atau seret gambar ke area ini
                                    </p>
                                    <p class="text-xs text-[#6E7385] mt-1">
                                        JPEG, PNG, JPG, WEBP &middot; Maksimal 2 MB
                                    </p>
                                    <input
                                        type="file"
                                        id="qris_image"
                                        name="qris_image"
                                        accept="image/jpeg,image/png,image/jpg,image/webp"
                                        onchange="previewSelectedQris(this)"
                                        class="sr-only"
                                    >
                                </label>

                                <p class="text-[12px] text-[#6E7385] mt-2">
                                    File lama akan otomatis dihapus saat Anda mengunggah gambar QRIS baru.
                                </p>
                            </div>

                            <!-- Pratinjau File Baru Sebelum Upload -->
                            <div id="newQrisPreviewContainer" class="hidden p-4 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1]">
                                <div class="flex items-center justify-between gap-3 mb-3">
                                    <div class="min-w-0">
                                        <p class="text-[12.5px] font-bold text-[#2B2D42]">Pratinjau Gambar Baru</p>
                                        <p id="newQrisFileMeta" class="text-[11.5px] text-[#6E7385] truncate"></p>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="clearSelectedQris()"
                                        class="px-3 py-1.5 rounded-lg bg-white border border-[#EAE7E1] text-xs font-semibold text-[#6E7385] hover:text-[#2B2D42] hover:bg-[#F2F0EB] transition cursor-pointer shrink-0"
                                    >
                                        Batalkan
                                    </button>
                                </div>
                                <div class="rounded-xl bg-white border border-[#EAE7E1] p-2.5 inline-block">
                                    <img id="newQrisPreviewImg" src="" alt="Pratinjau QRIS Baru" class="max-h-52 rounded-lg object-contain">
                                </div>
                            </div>

                            <!-- Panduan Singkat -->
                            <div class="p-4 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-white/80 text-[#8A4A28] flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
                                    </svg>
                                </div>
                                <p class="text-[12.5px] text-[#8A4A28] leading-relaxed">
                                    Pastikan gambar QRIS beresolusi jelas dan tidak terpotong agar kamera ponsel pelanggan dapat memindai dengan cepat.
                                </p>
                            </div>

                            <div class="pt-2 flex flex-wrap items-center justify-end gap-3 border-t border-[#EAE7E1]">
                                <button
                                    type="submit"
                                    class="ac-btn-primary"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                    </svg>
                                    <span>{{ $hasQrisImage ? 'Simpan & Ganti QRIS' : 'Unggah & Simpan QRIS' }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewSelectedQris(input) {
            const container = document.getElementById('newQrisPreviewContainer');
            const img = document.getElementById('newQrisPreviewImg');
            const meta = document.getElementById('newQrisFileMeta');

            if (!input.files || !input.files[0]) {
                container.classList.add('hidden');
                img.src = '';
                if (meta) meta.textContent = '';
                return;
            }

            const file = input.files[0];
            if (meta) {
                const sizeKb = Math.max(1, Math.round(file.size / 1024));
                meta.textContent = file.name + ' (' + (sizeKb >= 1024 ? (sizeKb / 1024).toFixed(2) + ' MB' : sizeKb + ' KB') + ')';
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                container.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }

        function clearSelectedQris() {
            const input = document.getElementById('qris_image');
            if (!input) return;
            input.value = '';
            previewSelectedQris(input);
        }

        (function () {
            const dropzone = document.getElementById('qrisDropzone');
            const input = document.getElementById('qris_image');
            if (!dropzone || !input) return;

            ['dragenter', 'dragover'].forEach(function (evtName) {
                dropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.add('border-[#38BDF8]', 'bg-[#E0F2FE]/50');
                });
            });

            ['dragleave', 'drop'].forEach(function (evtName) {
                dropzone.addEventListener(evtName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.remove('border-[#38BDF8]', 'bg-[#E0F2FE]/50');
                });
            });

            dropzone.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                    input.files = e.dataTransfer.files;
                    previewSelectedQris(input);
                }
            });
        })();
    </script>
@endsection
