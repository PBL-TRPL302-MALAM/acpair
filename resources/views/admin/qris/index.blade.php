@extends('admin.layouts.app')

@section('title', 'Pengaturan QRIS')
@section('header_title', 'Pengaturan QRIS')

@section('content')
    <div class="space-y-6 max-w-4xl">
        <!-- Header Ringkas -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                    Pengaturan QRIS Dinamis
                </h1>
                <p class="text-[13.5px] text-[#6E7385] mt-1">
                    Unggah atau perbarui gambar QRIS resmi AcPair yang akan ditampilkan pada aplikasi Pelanggan dan Teknisi.
                </p>
            </div>
            <a
                href="{{ route('admin.dashboard') }}"
                class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-white border border-[#EAE7E1] text-[13px] font-semibold text-[#2B2D42] hover:bg-[#F8F7F4] transition shrink-0"
            >
                <svg class="w-4 h-4 text-[#6E7385]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
                </svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Kartu Pratinjau QRIS Saat Ini -->
            <div class="lg:col-span-5">
                <div class="ac-card p-6 h-full flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-3 pb-4 border-b border-[#EAE7E1]">
                            <div>
                                <h2 class="text-base font-extrabold text-[#2B2D42]">Pratinjau QRIS Aktif</h2>
                                <p class="text-[12px] text-[#6E7385] mt-0.5">
                                    Tampilan yang diterima aplikasi mobile
                                </p>
                            </div>
                            @if ($hasQrisImage)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#ECFDF5] text-[#059669]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#059669]"></span>
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#F8F7F4] text-[#6E7385] border border-[#EAE7E1]">
                                    Belum Diunggah
                                </span>
                            @endif
                        </div>

                        <div class="mt-5 flex flex-col items-center justify-center">
                            @if ($hasQrisImage && $qrisPreviewUrl)
                                <div class="w-full max-w-[260px] rounded-2xl border border-[#EAE7E1] bg-white p-3 shadow-sm">
                                    <img
                                        id="currentQrisPreview"
                                        src="{{ $qrisPreviewUrl }}"
                                        alt="QRIS AcPair Aktif"
                                        class="w-full h-auto rounded-xl object-contain bg-[#F8F7F4]"
                                    >
                                </div>
                                @if ($merchantName !== '')
                                    <p class="mt-3 text-[13px] font-bold text-[#2B2D42] text-center">
                                        {{ $merchantName }}
                                    </p>
                                @endif
                                @if ($updatedAt)
                                    <p class="mt-1 text-[11.5px] text-[#6E7385] text-center">
                                        Diperbarui: {{ $updatedAt->translatedFormat('d M Y, H:i') }} WIB
                                    </p>
                                @endif
                            @else
                                <div class="w-full py-10 px-4 rounded-2xl border border-dashed border-[#D6D2C9] bg-[#F8F7F4] flex flex-col items-center justify-center text-center">
                                    <div class="w-12 h-12 rounded-2xl bg-white border border-[#EAE7E1] text-[#6E7385] flex items-center justify-center mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"/>
                                        </svg>
                                    </div>
                                    <p class="text-[13px] font-bold text-[#2B2D42]">Belum ada gambar QRIS</p>
                                    <p class="text-[12px] text-[#6E7385] mt-1">
                                        Unggah gambar QRIS melalui formulir di samping agar pelanggan dapat melakukan pembayaran QRIS.
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if ($hasQrisImage)
                        <div class="mt-6 pt-4 border-t border-[#EAE7E1]">
                            <form
                                action="{{ route('admin.qris.destroy') }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin menghapus gambar QRIS aktif saat ini? Aplikasi mobile tidak akan menampilkan QRIS sampai gambar baru diunggah.');"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="w-full h-10 px-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-[13px] font-bold hover:bg-[#FEE2E2] transition flex items-center justify-center gap-2 cursor-pointer"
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

            <!-- Kartu Form Upload / Ganti QRIS -->
            <div class="lg:col-span-7">
                <div class="ac-card p-6">
                    <div class="flex items-start gap-3 pb-5 border-b border-[#EAE7E1]">
                        <div class="w-10 h-10 rounded-xl bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] flex items-center justify-center shrink-0">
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
                        action="{{ route('admin.qris.update') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="mt-5 space-y-5"
                    >
                        @csrf

                        <div>
                            <label for="qris_merchant_name" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                Nama Merchant QRIS <span class="font-normal text-[#6E7385]">(Opsional)</span>
                            </label>
                            <input
                                type="text"
                                id="qris_merchant_name"
                                name="qris_merchant_name"
                                value="{{ old('qris_merchant_name', $merchantName) }}"
                                maxlength="100"
                                placeholder="Contoh: AcPair Official Service"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[13.5px] text-[#2B2D42] placeholder-[#6E7385]/70 focus:outline-none focus:bg-white focus:border-[#38BDF8] focus:ring-2 focus:ring-[#38BDF8]/25 transition"
                            >
                        </div>

                        <div>
                            <label for="qris_image" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                File Gambar QRIS {{ $hasQrisImage ? '(Pilih file baru untuk mengganti)' : '' }}
                            </label>
                            <input
                                type="file"
                                id="qris_image"
                                name="qris_image"
                                accept="image/jpeg,image/png,image/jpg,image/webp"
                                onchange="previewSelectedQris(this)"
                                class="block w-full text-[13px] text-[#6E7385] file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-[13px] file:font-bold file:bg-[#E0F2FE] file:text-[#0369A1] hover:file:bg-[#BAE6FD] cursor-pointer rounded-xl border border-[#EAE7E1] bg-[#F8F7F4] p-1.5"
                            >
                            <p class="text-[12px] text-[#6E7385] mt-1.5">
                                File lama akan otomatis dihapus dari server saat Anda mengunggah gambar QRIS baru.
                            </p>
                        </div>

                        <!-- Pratinjau File Baru Sebelum Upload -->
                        <div id="newQrisPreviewContainer" class="hidden p-4 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                            <p class="text-[12px] font-bold text-[#2B2D42] mb-2">Pratinjau Gambar Baru:</p>
                            <img id="newQrisPreviewImg" src="" alt="Pratinjau QRIS Baru" class="max-h-52 rounded-lg border border-[#EAE7E1] bg-white p-1.5 object-contain">
                        </div>

                        <div class="pt-2 flex flex-wrap items-center gap-3">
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

    <script>
        function previewSelectedQris(input) {
            const container = document.getElementById('newQrisPreviewContainer');
            const img = document.getElementById('newQrisPreviewImg');
            if (!input.files || !input.files[0]) {
                container.classList.add('hidden');
                img.src = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                container.classList.remove('hidden');
            };
            reader.readAsDataURL(input.files[0]);
        }
    </script>
@endsection
