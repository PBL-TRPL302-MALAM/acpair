@extends('admin.layouts.app')

@section('title', 'Detail Teknisi — ' . $teknisi->nama)
@section('header_title', 'Detail Teknisi')
@section('search_action', route('admin.teknisi.index'))
@section('search_placeholder', 'Cari nama teknisi, nomor HP, atau kota...')

@section('content')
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

        $statusVerifInfo = match ($teknisi->status_verifikasi) {
            'disetujui' => ['label' => 'Disetujui', 'tone' => 'success'],
            'ditolak' => ['label' => 'Ditolak', 'tone' => 'danger'],
            default => ['label' => 'Menunggu Verifikasi', 'tone' => 'sand'],
        };

        $daftarDokumen = isset($dokumenList) && is_array($dokumenList)
            ? array_values(array_filter($dokumenList))
            : array_values(array_filter([$teknisi->dokumen_verifikasi ?? null]));

        $tanggalDaftar = (string) ($teknisi->created_at ?? '-');
        try {
            if ($tanggalDaftar !== '' && $tanggalDaftar !== '-') {
                $tanggalDaftar = \Illuminate\Support\Carbon::parse($tanggalDaftar)->format('d M Y, H:i');
            }
        } catch (\Throwable $e) {
            // Gunakan format asli bila gagal parse
        }

        $waktuVerifTerakhir = (string) ($verifikasiTerakhir?->created_at ?? '');
        try {
            if ($waktuVerifTerakhir !== '') {
                $waktuVerifTerakhir = \Illuminate\Support\Carbon::parse($waktuVerifTerakhir)->format('d M Y, H:i');
            }
        } catch (\Throwable $e) {
        }
    @endphp

    <!-- Breadcrumb Sederhana -->
    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2 text-xs text-[#6E7385] mb-4">
        <a href="{{ route('admin.teknisi.index') }}" class="font-semibold hover:text-[#0369A1] inline-flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
            </svg>
            <span>Daftar Teknisi</span>
        </a>
        <span aria-hidden="true">/</span>
        <span class="font-semibold text-[#2B2D42]">{{ $teknisi->nama }}</span>
    </nav>

    <!-- Kartu Header Profil Teknisi -->
    <section class="ac-card p-5 sm:p-6 mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="flex items-start sm:items-center gap-4">
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl {{ $teknisi->status_verifikasi === 'menunggu' ? 'bg-[#FBF3EE] border-[#E6B89C] text-[#8A4A28]' : 'bg-[#E0F2FE] border-[#38BDF8]/40 text-[#0369A1]' }} border font-extrabold text-lg flex items-center justify-center shrink-0">
                {{ $tInitials }}
            </div>

            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                    {{ $teknisi->nama }}
                </h1>

                <div class="flex flex-wrap items-center gap-5 mt-2.5">
                    <x-admin.status-badge :tone="$statusVerifInfo['tone']" sub="Status verifikasi">
                        {{ $statusVerifInfo['label'] }}
                    </x-admin.status-badge>
                    @if ($teknisi->status_ketersediaan === 'nonaktif')
                        <x-admin.status-badge tone="danger" sub="Dinonaktifkan admin">
                            Nonaktif
                        </x-admin.status-badge>
                    @else
                        <x-admin.status-badge
                            :tone="$teknisi->status_ketersediaan === 'online' ? 'mist' : 'neutral'"
                            :sub="$teknisi->status_ketersediaan === 'online' ? 'Siap bertugas' : 'Tidak aktif'"
                        >
                            {{ $teknisi->status_ketersediaan === 'online' ? 'Online' : 'Offline' }}
                        </x-admin.status-badge>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#6E7385] mt-3">
                    <span class="font-mono-data font-semibold text-[#2B2D42]">#TEK-{{ $teknisi->id }}</span>
                    <span>&middot;</span>
                    <span>Wilayah: <strong class="text-[#2B2D42]">{{ $teknisi->domisili_kota ?: 'Batam' }}</strong></span>
                    <span>&middot;</span>
                    <span class="tabular-nums">Daftar: {{ $tanggalDaftar }}</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="https://wa.me/{{ $waNumber }}"
                target="_blank"
                rel="noopener"
                class="ac-btn-mist"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
                </svg>
                <span>Hubungi WhatsApp</span>
            </a>

            @if ($teknisi->status_verifikasi === 'menunggu')
                <a href="#panelVerifikasi" class="ac-btn-primary">
                    <span>Putuskan Verifikasi</span>
                </a>
            @endif
        </div>
    </section>

    <!-- Layout 2 Kolom -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Kolom Kiri (5/12): Ringkasan Info, Keputusan Verifikasi, & Ulasan Pelanggan -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Kartu Informasi Teknisi -->
            <section class="ac-card p-5 sm:p-6">
                <h2 class="text-[15px] font-bold text-[#2B2D42] mb-4">Informasi Teknisi</h2>

                <!-- 3 Ringkasan Angka Cepat -->
                <div class="grid grid-cols-3 gap-2.5 mb-5">
                    <div class="p-3 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] text-center">
                        <div class="text-[11px] font-semibold text-[#6E7385]">Rating</div>
                        <div class="mt-1 inline-flex items-center justify-center gap-1 text-base font-extrabold text-[#2B2D42] tabular-nums">
                            <svg class="w-4 h-4 text-[#D98E62]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span>{{ number_format((float) $teknisi->rating_rata, 1) }}</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] text-center">
                        <div class="text-[11px] font-semibold text-[#6E7385]">Selesai</div>
                        <div class="mt-1 text-base font-extrabold text-[#0369A1] tabular-nums">
                            {{ $pesananSelesai }}
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] text-center">
                        <div class="text-[11px] font-semibold text-[#6E7385]">Berjalan</div>
                        <div class="mt-1 text-base font-extrabold text-[#2B2D42] tabular-nums">
                            {{ $pesananAktif }}
                        </div>
                    </div>
                </div>

                <!-- Detail Profil -->
                <dl class="space-y-4 text-[13.5px]">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[#0369A1] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-[#6E7385]">Nomor Telepon / WhatsApp</dt>
                            <dd class="font-bold text-[#2B2D42] tabular-nums mt-0.5">{{ $teknisi->no_telepon }}</dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[#0369A1] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-[#6E7385]">Keahlian Servis AC</dt>
                            <dd class="font-semibold text-[#2B2D42] mt-0.5 leading-relaxed">
                                {{ $teknisi->kompetensi ?: 'Servis, cuci, dan perawatan unit AC' }}
                            </dd>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[#0369A1] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-[#6E7385]">Wilayah Domisili</dt>
                            <dd class="font-semibold text-[#2B2D42] mt-0.5">
                                {{ $teknisi->domisili_kota ?: 'Batam, Kepulauan Riau' }}
                            </dd>
                            @if ($teknisi->latitude && $teknisi->longitude)
                                <a
                                    href="https://www.google.com/maps?q={{ $teknisi->latitude }},{{ $teknisi->longitude }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-[#0369A1] hover:underline mt-1"
                                >
                                    <span>Lihat Lokasi di Google Maps</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </dl>
            </section>

            <!-- Kartu Keputusan Verifikasi -->
            <section id="panelVerifikasi" class="ac-card p-5 sm:p-6 {{ $teknisi->status_verifikasi === 'menunggu' ? 'border-l-4 border-l-[#E6B89C]' : '' }}">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Keputusan Verifikasi</h2>
                    <x-admin.status-badge :tone="$statusVerifInfo['tone']">
                        {{ $statusVerifInfo['label'] }}
                    </x-admin.status-badge>
                </div>

                @if ($teknisi->status_verifikasi !== 'menunggu')
                    <!-- Ringkasan Keputusan Sebelumnya -->
                    <div class="p-4 rounded-2xl border mb-4 {{ $teknisi->status_verifikasi === 'disetujui' ? 'bg-[#ECFDF5] border-[#A7F3D0]' : 'bg-[#FEF2F2] border-[#FECACA]' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold {{ $teknisi->status_verifikasi === 'disetujui' ? 'text-[#065F46]' : 'text-[#991B1B]' }}">
                                {{ $teknisi->status_verifikasi === 'disetujui' ? 'Akun teknisi sudah disetujui' : 'Pendaftaran teknisi ditolak' }}
                            </span>
                            @if ($waktuVerifTerakhir !== '')
                                <span class="text-[11px] text-[#6E7385] tabular-nums">{{ $waktuVerifTerakhir }}</span>
                            @endif
                        </div>

                        @if (!empty($catatanVerifikasiTerakhir))
                            <div class="mt-2.5 p-3 rounded-xl bg-white/90 border border-[#EAE7E1] text-xs text-[#2B2D42]">
                                <span class="text-[11px] font-semibold text-[#6E7385] block mb-0.5">Catatan Admin:</span>
                                <p class="font-semibold leading-relaxed">{{ $catatanVerifikasiTerakhir }}</p>
                            </div>
                        @else
                            <p class="text-xs text-[#6E7385] mt-1">Status sudah diputuskan oleh admin.</p>
                        @endif
                    </div>

                    <details class="group" @if($errors->has('catatan')) open @endif>
                        <summary class="cursor-pointer select-none inline-flex items-center gap-1.5 text-xs font-bold text-[#0369A1] hover:underline">
                            <span>Ubah Keputusan Verifikasi</span>
                            <svg class="w-3.5 h-3.5 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                            </svg>
                        </summary>
                        <div class="mt-4 pt-4 border-t border-[#EAE7E1]">
                @endif

                <p class="text-xs text-[#6E7385] leading-relaxed mb-3">
                    Pastikan foto dokumen di sebelah kanan sudah jelas. Jika ingin menolak, <strong class="text-[#2B2D42]">wajib tuliskan alasannya</strong> di bawah ini:
                </p>

                <!-- Pilihan Cepat Alasan Penolakan -->
                <div class="flex flex-wrap gap-1.5 mb-3">
                    <button
                        type="button"
                        onclick="setCatatanTemplate('Foto dokumen KTP/Sertifikat buram atau silau, mohon unggah ulang.')"
                        class="px-2.5 py-1.5 rounded-xl bg-[#F8F7F4] hover:bg-[#E0F2FE] border border-[#EAE7E1] hover:border-[#38BDF8]/50 text-xs font-semibold text-[#2B2D42] transition cursor-pointer"
                    >
                        Foto buram / silau
                    </button>
                    <button
                        type="button"
                        onclick="setCatatanTemplate('Masa berlaku sertifikat kompetensi telah kedaluwarsa.')"
                        class="px-2.5 py-1.5 rounded-xl bg-[#F8F7F4] hover:bg-[#E0F2FE] border border-[#EAE7E1] hover:border-[#38BDF8]/50 text-xs font-semibold text-[#2B2D42] transition cursor-pointer"
                    >
                        Sertifikat kedaluwarsa
                    </button>
                    <button
                        type="button"
                        onclick="setCatatanTemplate('Dokumen tidak sesuai dengan identitas nama pendaftar.')"
                        class="px-2.5 py-1.5 rounded-xl bg-[#F8F7F4] hover:bg-[#E0F2FE] border border-[#EAE7E1] hover:border-[#38BDF8]/50 text-xs font-semibold text-[#2B2D42] transition cursor-pointer"
                    >
                        Identitas tidak sesuai
                    </button>
                </div>

                <!-- Form Verifikasi (Route, method, field name tetap 100% sama) -->
                <form
                    id="formVerifikasiTeknisi"
                    method="POST"
                    action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}"
                    class="space-y-4"
                >
                    @csrf
                    <input type="hidden" name="redirect_to" value="show">
                    <input type="hidden" id="statusVerifikasiInput" name="status_verifikasi" value="">

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="catatanVerifikasi" class="text-xs font-bold text-[#2B2D42]">
                                Catatan / Alasan Penolakan
                            </label>
                            <span id="catatanCharCount" class="text-[11px] text-[#6E7385] tabular-nums">0 / 500</span>
                        </div>
                        <textarea
                            id="catatanVerifikasi"
                            name="catatan"
                            rows="3"
                            maxlength="500"
                            oninput="onCatatanInput()"
                            placeholder="Tulis catatan di sini (wajib diisi jika menolak pendaftaran)..."
                            class="ac-input p-3 min-h-[96px] text-[13px] {{ $errors->has('catatan') ? 'ac-input-error' : '' }}"
                        >{{ old('catatan') }}</textarea>

                        <p id="catatanClientError" role="alert" class="hidden mt-1.5 text-xs font-semibold text-[#DC2626]">
                            Mohon isi alasan penolakan terlebih dahulu sebelum menolak teknisi.
                        </p>
                        @error('catatan')
                            <p role="alert" class="mt-1.5 text-xs font-semibold text-[#DC2626]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            type="button"
                            onclick="confirmVerifikasi('disetujui')"
                            class="ac-btn-primary flex-1 sm:flex-none"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                            </svg>
                            <span>Setujui Teknisi</span>
                        </button>

                        <button
                            type="button"
                            onclick="confirmVerifikasi('ditolak')"
                            class="ac-btn-danger flex-1 sm:flex-none"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            <span>Tolak Verifikasi</span>
                        </button>
                    </div>
                </form>

                @if ($teknisi->status_verifikasi !== 'menunggu')
                        </div>
                    </details>
                @endif
            </section>

            <!-- Kartu Ulasan Pelanggan (Memanfaatkan $ulasanList dari Controller) -->
            <section class="ac-card p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="text-[15px] font-bold text-[#2B2D42]">Ulasan Pelanggan</h2>
                        <p class="text-xs text-[#6E7385] mt-0.5">Penilaian terbaru untuk teknisi ini</p>
                    </div>
                    @if ($ulasanList->isNotEmpty())
                        <span class="text-xs font-semibold text-[#6E7385] tabular-nums">
                            {{ $ulasanList->count() }} terbaru
                        </span>
                    @endif
                </div>

                @if ($ulasanList->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($ulasanList as $ulasan)
                            <div class="p-3.5 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1]">
                                <div class="flex items-center justify-between gap-2 mb-1.5">
                                    <span class="text-xs font-bold text-[#2B2D42]">{{ $ulasan->nama_pelanggan }}</span>
                                    <div class="inline-flex items-center gap-1 text-xs font-bold text-[#2B2D42] tabular-nums">
                                        <svg class="w-3.5 h-3.5 text-[#D98E62]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                        <span>{{ $ulasan->skor }}/5</span>
                                    </div>
                                </div>
                                <p class="text-xs text-[#6E7385] leading-relaxed">
                                    "{{ $ulasan->ulasan ?: 'Pelanggan memberi rating tanpa komentar tambahan.' }}"
                                </p>
                                <div class="mt-2 flex items-center justify-between text-[11px] text-[#6E7385]">
                                    <a href="{{ route('admin.pesanan.show', $ulasan->order_id) }}" class="font-mono-data font-semibold text-[#0369A1] hover:underline">
                                        #ORD-{{ $ulasan->order_id }}
                                    </a>
                                    <span class="tabular-nums">{{ $ulasan->created_at }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#6E7385] py-3">
                        Belum ada ulasan dari pelanggan untuk teknisi ini.
                    </p>
                @endif
            </section>
        </div>

        <!-- Kolom Kanan (7/12): Pemeriksaan Dokumen & Riwayat Aktivitas -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Kartu Dokumen Verifikasi -->
            <section class="ac-card p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                    <div>
                        <h2 class="text-[15px] font-bold text-[#2B2D42]">Dokumen Identitas &amp; Sertifikat</h2>
                        <p class="text-xs text-[#6E7385] mt-0.5">
                            Klik foto dokumen untuk memperbesar dan memastikan data terbaca dengan jelas.
                        </p>
                    </div>
                    <x-admin.status-badge tone="mist" :dot="false">
                        {{ count($daftarDokumen) }} Dokumen
                    </x-admin.status-badge>
                </div>

                @forelse ($daftarDokumen as $index => $docPath)
                    @php
                        $nomor = $index + 1;
                        $judulDokumen = $index === 0
                            ? 'Foto Identitas Utama (KTP)'
                            : ($index === 1 ? 'Dokumen Pendukung / Sertifikat' : 'Dokumen Lampiran #' . $nomor);
                        $labelCek = $index === 0
                            ? 'Nama dan foto pada KTP terbaca jelas'
                            : 'Dokumen pendukung sesuai dengan keahlian teknisi';
                        $alreadyApproved = $teknisi->status_verifikasi === 'disetujui';
                        $docUrl = $index === 0
                            ? route('admin.teknisi.dokumen', ['id' => $teknisi->id])
                            : route('admin.teknisi.dokumen', ['id' => $teknisi->id, 'index' => $index]);
                        $docDownloadUrl = $index === 0
                            ? route('admin.teknisi.dokumen', ['id' => $teknisi->id, 'download' => 1])
                            : route('admin.teknisi.dokumen', ['id' => $teknisi->id, 'index' => $index, 'download' => 1]);
                    @endphp
                    <div class="rounded-2xl border border-[#EAE7E1] bg-white p-4 mb-4 last:mb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-6 h-6 rounded-lg bg-[#E0F2FE] text-[#0369A1] text-xs font-bold flex items-center justify-center shrink-0 tabular-nums">
                                    {{ $nomor }}
                                </span>
                                <div class="min-w-0">
                                    <div class="text-[13px] font-bold text-[#2B2D42] truncate">{{ $judulDokumen }}</div>
                                    <div class="text-[11px] text-[#6E7385] truncate font-mono-data">{{ basename($docPath) }}</div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    data-lightbox-src="{{ $docUrl }}"
                                    data-lightbox-caption="{{ $judulDokumen }} — {{ $teknisi->nama }}"
                                    class="ac-btn-mist min-h-[34px] px-3 text-xs"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m3-3h-6"/>
                                    </svg>
                                    <span>Perbesar</span>
                                </button>
                                <a
                                    href="{{ $docUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="ac-btn-mist min-h-[34px] px-3 text-xs"
                                >
                                    <span>Lihat Full</span>
                                </a>
                                <a
                                    href="{{ $docDownloadUrl }}"
                                    download="{{ basename($docPath) }}"
                                    class="ac-btn-secondary min-h-[34px] px-3 text-xs"
                                >
                                    Download
                                </a>
                            </div>
                        </div>

                        <!-- Bingkai Foto Dokumen (Klik untuk Perbesar) -->
                        <div class="relative rounded-xl overflow-hidden bg-[#F8F7F4] border border-[#EAE7E1] min-h-[13rem] flex items-center justify-center p-3">
                            <img
                                src="{{ $docUrl }}"
                                alt="{{ $judulDokumen }} — {{ $teknisi->nama }}"
                                data-lightbox-src="{{ $docUrl }}"
                                data-lightbox-caption="{{ $judulDokumen }} — {{ $teknisi->nama }}"
                                class="w-auto max-w-full max-h-72 object-contain rounded-lg cursor-zoom-in transition hover:opacity-95"
                                onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex');"
                            >
                            <div class="hidden flex-col items-center justify-center text-center p-6">
                                <div class="w-11 h-11 rounded-xl bg-white border border-[#EAE7E1] flex items-center justify-center text-[#6E7385] mb-2">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v13.5A1.5 1.5 0 003.75 21z"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-[#2B2D42]">Gambar dokumen tidak dapat ditampilkan</p>
                                <p class="text-[11px] text-[#6E7385] mt-1 font-mono-data break-all">{{ $docPath }}</p>
                            </div>
                        </div>

                        <!-- Checklist Pemeriksaan Interaktif -->
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-3 border-t border-[#EAE7E1]">
                            <label class="inline-flex items-center gap-2.5 text-xs font-semibold text-[#2B2D42] cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    @checked($alreadyApproved)
                                    onchange="updateDocCheckBadge(this, 'docCheckBadge{{ $nomor }}')"
                                    class="w-4 h-4 rounded border-[#DDD8CE] text-[#0369A1] focus:ring-[#38BDF8] cursor-pointer"
                                >
                                <span>{{ $labelCek }}</span>
                            </label>

                            <span
                                id="docCheckBadge{{ $nomor }}"
                                class="inline-flex items-center pl-2 border-l-2 text-xs font-bold {{ $alreadyApproved ? 'border-[#059669] text-[#065F46]' : 'border-[#DDD8CE] text-[#6E7385]' }}"
                            >
                                {{ $alreadyApproved ? 'Sudah dicek' : 'Belum dicek' }}
                            </span>
                        </div>
                    </div>
                @empty
                    <x-admin.empty-state
                        title="Belum ada dokumen diunggah"
                        description="Teknisi ini belum melampirkan foto KTP atau sertifikat di sistem."
                    />
                @endforelse
            </section>

            <!-- Kartu Riwayat Aktivitas Teknisi -->
            <section class="ac-card p-5 sm:p-6">
                <div class="mb-3">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Riwayat Aktivitas Teknisi</h2>
                    <p class="text-xs text-[#6E7385] mt-0.5">Catatan perubahan status dan aktivitas terakhir</p>
                </div>

                @if ($riwayatLog->isNotEmpty())
                    <div class="divide-y divide-[#EAE7E1]">
                        @foreach ($riwayatLog as $log)
                            <x-admin.activity-item :log="$log" />
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#6E7385] py-3">
                        Belum ada riwayat aktivitas untuk teknisi ini.
                    </p>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function updateCatatanCounter() {
        var textarea = document.getElementById('catatanVerifikasi');
        var counter = document.getElementById('catatanCharCount');
        if (textarea && counter) {
            counter.textContent = textarea.value.length + ' / 500';
        }
    }

    function setCatatanTemplate(text) {
        var textarea = document.getElementById('catatanVerifikasi');
        if (!textarea) return;
        textarea.value = text;
        onCatatanInput();
        textarea.focus();
    }

    function onCatatanInput() {
        var textarea = document.getElementById('catatanVerifikasi');
        var errEl = document.getElementById('catatanClientError');
        if (errEl) errEl.classList.add('hidden');
        if (textarea) textarea.classList.remove('ac-input-error');
        updateCatatanCounter();
    }

    function updateDocCheckBadge(checkbox, badgeId) {
        var badge = document.getElementById(badgeId);
        if (!badge) return;
        if (checkbox.checked) {
            badge.textContent = 'Sudah dicek';
            badge.className = 'inline-flex items-center pl-2 border-l-2 text-xs font-bold border-[#059669] text-[#065F46]';
        } else {
            badge.textContent = 'Belum dicek';
            badge.className = 'inline-flex items-center pl-2 border-l-2 text-xs font-bold border-[#DDD8CE] text-[#6E7385]';
        }
    }

    function confirmVerifikasi(statusValue) {
        var form = document.getElementById('formVerifikasiTeknisi');
        var statusInput = document.getElementById('statusVerifikasiInput');
        var textarea = document.getElementById('catatanVerifikasi');
        var errEl = document.getElementById('catatanClientError');
        if (!form || !statusInput) return;

        var catatan = textarea ? textarea.value.trim() : '';

        if (statusValue === 'ditolak' && catatan === '') {
            if (errEl) errEl.classList.remove('hidden');
            if (textarea) {
                textarea.classList.add('ac-input-error');
                textarea.focus();
            }
            return;
        }

        statusInput.value = statusValue;

        var namaTeknisi = @js($teknisi->nama);
        var isReject = statusValue === 'ditolak';
        var options = {
            title: isReject ? 'Tolak Verifikasi Teknisi?' : 'Setujui Verifikasi Teknisi?',
            message: isReject
                ? 'Pendaftaran ' + namaTeknisi + ' akan ditolak dan teknisi tidak dapat menerima pesanan.'
                : 'Akun ' + namaTeknisi + ' akan disetujui dan langsung dapat menerima pesanan servis AC.',
            note: isReject
                ? 'Alasan penolakan yang Anda tulis akan disimpan di riwayat verifikasi.'
                : 'Pastikan seluruh dokumen identitas dan keahlian teknisi sudah sesuai.',
            confirmText: isReject ? 'Ya, Tolak' : 'Ya, Setujui',
            tone: isReject ? 'danger' : 'primary',
            onConfirm: function () {
                form.submit();
            }
        };

        if (window.AcPairUI && typeof window.AcPairUI.confirm === 'function') {
            window.AcPairUI.confirm(options);
        } else {
            form.submit();
        }
    }

    document.addEventListener('DOMContentLoaded', updateCatatanCounter);
</script>
@endpush
