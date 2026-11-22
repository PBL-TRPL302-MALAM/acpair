@extends('admin.layouts.app')

@section('title', 'Detail & Verifikasi Teknisi — ' . $teknisi->nama)
@section('header_title', 'Teknisi')
@section('search_action', route('admin.teknisi.index'))
@section('search_placeholder', 'Cari teknisi, sertifikasi, ID...')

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
        $statusBadge = match ($teknisi->status_verifikasi) {
            'disetujui' => ['label' => 'Terverifikasi Resmi', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'ditolak' => ['label' => 'Verifikasi Ditolak', 'class' => 'bg-red-50 text-red-700 border-red-200'],
            default => ['label' => 'Menunggu Verifikasi Dokumen', 'class' => 'bg-amber-50 text-amber-700 border-amber-200'],
        };
    @endphp

    <!-- Breadcrumb -->
    <div class="flex items-center gap-2 text-xs text-slate-500 mb-4">
        <a href="{{ route('admin.teknisi.index') }}" class="hover:text-[#0B63B8] font-medium">Teknisi</a>
        <span>›</span>
        <span>Detail & Verifikasi Teknisi</span>
        <span>›</span>
        <span class="font-bold text-slate-900">{{ $teknisi->nama }} (#TEK-{{ $teknisi->id }})</span>
    </div>

    <!-- Top Teknisi Header Banner Card (Matches Reference Image 5) -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="relative">
                <div class="w-16 h-16 rounded-2xl bg-[#EBF4FF] border border-blue-200 text-[#0B63B8] font-black text-lg flex items-center justify-center">
                    {{ $tInitials }}
                </div>
                <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-[#0B63B8] text-white flex items-center justify-center text-[10px] ring-2 ring-white">
                    ✓
                </span>
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-xl font-black text-slate-900">{{ $teknisi->nama }}</h1>
                    <span class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-[11px] font-bold border {{ $statusBadge['class'] }}">
                        • {{ $statusBadge['label'] }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mt-1.5">
                    <span>ID: <strong class="text-slate-800">#TEK-{{ $teknisi->id }}</strong></span>
                    <span>•</span>
                    <span>Diajukan: <strong class="text-slate-800">{{ $teknisi->created_at }}</strong></span>
                </div>
                <div class="text-xs text-slate-500 mt-1">
                    Wilayah Operasional: <strong class="text-slate-800">{{ $teknisi->domisili_kota ?: 'Batam' }}</strong>
                </div>
            </div>
        </div>

        <!-- Action Buttons: Tolak Verifikasi & Setujui Teknisi -->
        <div class="flex flex-wrap items-center gap-3">
            <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}" onsubmit="this.querySelector('[name=catatan]').value = document.getElementById('catatanVerifikasi')?.value || '';">
                @csrf
                <input type="hidden" name="status_verifikasi" value="ditolak">
                <input type="hidden" name="redirect_to" value="show">
                <input type="hidden" name="catatan" value="">
                <button
                    type="submit"
                    class="px-4 py-2.5 rounded-xl border border-red-300 bg-white hover:bg-red-50 text-red-600 font-bold text-xs transition inline-flex items-center gap-1.5"
                >
                    <span>✕</span>
                    <span>Tolak Verifikasi</span>
                </button>
            </form>

            <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}" onsubmit="this.querySelector('[name=catatan]').value = document.getElementById('catatanVerifikasi')?.value || '';">
                @csrf
                <input type="hidden" name="status_verifikasi" value="disetujui">
                <input type="hidden" name="redirect_to" value="show">
                <input type="hidden" name="catatan" value="">
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl bg-[#0B63B8] hover:bg-[#095299] text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5"
                >
                    <span>✓</span>
                    <span>Setujui Teknisi</span>
                </button>
            </form>
        </div>
    </div>

    <!-- 2-Column Layout: Left (Informasi Personal & Catatan) / Right (Pemeriksaan Legalitas & Dokumen) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column (5 cols) -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Card: Informasi Personal -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0B63B8]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <h2 class="text-sm font-extrabold text-slate-900">Informasi Personal</h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-md bg-[#EBF4FF] text-[#0B63B8] text-[10.5px] font-bold">
                        Data Wajib
                    </span>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-lg bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-center text-[#0B63B8] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-400 font-medium">Kontak WhatsApp</div>
                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="font-extrabold text-slate-900 hover:text-[#0B63B8] inline-flex items-center gap-1">
                                <span>{{ $teknisi->no_telepon }}</span>
                                <span class="text-[#0B63B8]">↗</span>
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-1">
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <div class="text-[10.5px] text-slate-400 font-medium">Rating Rata-rata</div>
                            <div class="text-sm font-black text-slate-900 mt-0.5">
                                ★ {{ number_format((float) $teknisi->rating_rata, 1) }} <span class="text-xs font-semibold text-slate-400">/ 5.0</span>
                            </div>
                        </div>
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                            <div class="text-[10.5px] text-slate-400 font-medium">Total Servis Selesai</div>
                            <div class="text-sm font-black text-[#0B63B8] mt-0.5">
                                {{ $pesananSelesai }} Order
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                        <div class="text-[10.5px] text-slate-400 font-medium mb-1">Spesialisasi & Kompetensi Unit AC</div>
                        <div class="font-extrabold text-slate-900 leading-relaxed">
                            {{ $teknisi->kompetensi ?: 'AC Split Wall, Inverter System, Cassette & Standing Floor' }}
                        </div>
                    </div>

                    <div class="flex items-start gap-2.5 pt-1">
                        <svg class="w-4 h-4 text-[#0B63B8] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <div>
                            <div class="text-[11px] text-slate-400 font-medium">Domisili Operasional & Koordinat GPS</div>
                            <div class="font-bold text-slate-800 mt-0.5">
                                {{ $teknisi->domisili_kota ?: 'Batam, Kepulauan Riau' }}
                            </div>
                            @if ($teknisi->latitude && $teknisi->longitude)
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    GPS: {{ $teknisi->latitude }}, {{ $teknisi->longitude }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card: Catatan Internal & Alasan Penolakan -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center gap-2 mb-2">
                    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <h2 class="text-sm font-extrabold text-slate-900">Catatan Internal & Alasan Penolakan</h2>
                </div>
                <p class="text-[11.5px] text-slate-500 leading-relaxed mb-3">
                    Jika dokumen buram, terpotong, atau sertifikasi kedaluwarsa, pilih template alasan di bawah atau tulis catatan verifikator:
                </p>

                <div class="flex flex-wrap gap-1.5 mb-3">
                    <button
                        type="button"
                        onclick="document.getElementById('catatanVerifikasi').value = 'Foto dokumen KTP/Sertifikat buram atau silau, mohon unggah ulang.'"
                        class="px-2.5 py-1 rounded-lg bg-[#F8FAFC] hover:bg-slate-100 border border-[#E2E8F0] text-[10.5px] font-bold text-slate-700"
                    >
                        + Foto KTP Buram / Silau
                    </button>
                    <button
                        type="button"
                        onclick="document.getElementById('catatanVerifikasi').value = 'Masa berlaku sertifikat kompetensi telah kedaluwarsa.'"
                        class="px-2.5 py-1 rounded-lg bg-[#F8FAFC] hover:bg-slate-100 border border-[#E2E8F0] text-[10.5px] font-bold text-slate-700"
                    >
                        + Masa Berlaku Kadaluwarsa
                    </button>
                    <button
                        type="button"
                        onclick="document.getElementById('catatanVerifikasi').value = 'Dokumen tidak sesuai dengan identitas nama pendaftar.'"
                        class="px-2.5 py-1 rounded-lg bg-[#F8FAFC] hover:bg-slate-100 border border-[#E2E8F0] text-[10.5px] font-bold text-slate-700"
                    >
                        + Dokumen Tidak Sesuai Identitas
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="redirect_to" value="show">
                    <textarea
                        id="catatanVerifikasi"
                        name="catatan"
                        rows="3"
                        placeholder="Ketik rincian alasan penolakan atau catatan internal verifikator di sini..."
                        class="w-full p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs text-slate-800 focus:outline-none focus:bg-white focus:border-[#0B63B8]"
                    ></textarea>

                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            name="status_verifikasi"
                            value="disetujui"
                            class="px-4 py-2 rounded-xl bg-[#EBF4FF] hover:bg-blue-100 text-[#0B63B8] text-xs font-extrabold transition"
                        >
                            Simpan & Setujui
                        </button>
                        <button
                            type="submit"
                            name="status_verifikasi"
                            value="ditolak"
                            class="px-4 py-2 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 text-xs font-extrabold transition"
                        >
                            Simpan & Tolak
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right Column (7 cols): Pemeriksaan Legalitas & Dokumen -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#0B63B8]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <h2 class="text-sm font-extrabold text-slate-900">Pemeriksaan Legalitas & Dokumen</h2>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Pastikan kejelasan fisik dokumen sebelum memberikan persetujuan verifikasi akun teknisi
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-[#EBF4FF] text-[#0B63B8] text-[11px] font-bold">
                        {{ $teknisi->dokumen_verifikasi ? 'Dokumen Terlampir' : 'Pemeriksaan Berkas' }}
                    </span>
                </div>

                <!-- Dokumen 1: Berkas Dokumen Verifikasi Utama / KTP -->
                <div class="rounded-2xl border border-[#E2E8F0] p-4 mb-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-md bg-[#EBF4FF] text-[#0B63B8] text-xs font-extrabold flex items-center justify-center">1</span>
                            <span class="text-xs font-extrabold text-slate-900">
                                Dokumen Identitas & Sertifikasi Teknisi ({{ $teknisi->dokumen_verifikasi ?: 'KTP & Kompetensi' }})
                            </span>
                        </div>
                        @if ($teknisi->dokumen_verifikasi)
                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ asset('storage/' . ltrim($teknisi->dokumen_verifikasi, '/')) }}"
                                    target="_blank"
                                    class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] text-[11px] font-bold text-slate-700 hover:bg-slate-50"
                                >
                                    Lihat Full
                                </a>
                                <a
                                    href="{{ asset('storage/' . ltrim($teknisi->dokumen_verifikasi, '/')) }}"
                                    download
                                    class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] text-[11px] font-bold text-slate-700 hover:bg-slate-50"
                                >
                                    Download
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="relative rounded-xl overflow-hidden bg-slate-100 border border-slate-200 h-52 flex items-center justify-center">
                        @if ($teknisi->dokumen_verifikasi)
                            <img
                                src="{{ asset('storage/' . ltrim($teknisi->dokumen_verifikasi, '/')) }}"
                                alt="Dokumen Verifikasi {{ $teknisi->nama }}"
                                class="w-full h-full object-cover"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            >
                        @endif
                        <div class="{{ $teknisi->dokumen_verifikasi ? 'hidden' : 'flex' }} flex-col items-center justify-center text-center p-6">
                            <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-[#0B63B8] mb-2 shadow-2xs">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/>
                                </svg>
                            </div>
                            <p class="text-xs font-extrabold text-slate-800">Kartu Identitas & Sertifikasi — {{ $teknisi->nama }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Path Berkas: <code class="text-[#0B63B8] font-semibold">{{ $teknisi->dokumen_verifikasi ?: 'Belum mengunggah file gambar' }}</code>
                            </p>
                        </div>

                        <div class="absolute bottom-3 left-3 px-3 py-1 rounded-md bg-slate-900/80 text-white text-[10.5px] font-bold">
                            ✓ Identitas & Domisili ({{ $teknisi->domisili_kota ?: 'Batam' }})
                        </div>
                    </div>

                    <div class="flex items-center justify-between mt-3 text-xs">
                        <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                            <input type="checkbox" checked class="rounded text-[#0B63B8]">
                            <span>Foto & identitas terbaca jelas sesuai formulir pendaftaran</span>
                        </label>
                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10.5px] font-bold border border-emerald-200">
                            Valid
                        </span>
                    </div>
                </div>

                <!-- Dokumen 2: Sertifikat Kompetensi HVAC -->
                <div class="rounded-2xl border border-[#E2E8F0] p-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-md bg-[#EBF4FF] text-[#0B63B8] text-xs font-extrabold flex items-center justify-center">2</span>
                            <span class="text-xs font-extrabold text-slate-900">
                                Kompetensi Teknis Pendingin & Tata Udara
                            </span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10.5px] font-bold border border-emerald-200">
                            Terdaftar Resmi
                        </span>
                    </div>

                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between">
                        <div>
                            <div class="text-xs font-extrabold text-slate-900">{{ $teknisi->kompetensi ?: 'Teknisi Servis & Maintenance AC' }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Standar SOP AcPair • Pemeriksaan Tekanan Freon, Cuci Unit & Perbaikan
                            </div>
                        </div>
                        <span class="text-xs font-extrabold text-[#0B63B8]">#TEK-{{ $teknisi->id }}</span>
                    </div>
                </div>
            </div>

            <!-- Riwayat Audit Verifikasi -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <h3 class="text-sm font-extrabold text-slate-900 mb-3">Riwayat Log & Aktivitas Teknisi</h3>
                <div class="space-y-2.5">
                    @forelse ($riwayatLog as $log)
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between text-xs">
                            <div>
                                <span class="font-extrabold text-[#0B63B8]">{{ $log->aksi }}</span>
                                <p class="text-[11px] text-slate-600 mt-0.5">{{ $log->keterangan }}</p>
                            </div>
                            <span class="text-[11px] text-slate-400 shrink-0 ml-3">{{ $log->created_at }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada riwayat aktivitas tercatat.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
