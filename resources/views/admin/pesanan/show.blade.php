@extends('admin.layouts.app')

@section('title', 'Detail Pesanan #ORD-' . $order->id)
@section('header_title', 'Pesanan')
@section('search_action', route('admin.pesanan.index'))
@section('search_placeholder', 'Cari tiket, pelanggan, teknisi...')

@section('content')
    @php
        $biayaUtama = (float) ($order->biaya_utama ?? $order->harga_layanan ?? 0);
        $biayaTambahanTotal = (float) ($order->biaya_tambahan_total ?? 0);
        $biayaFinal = (float) ($order->biaya_final ?? ($biayaUtama + $biayaTambahanTotal));

        $waPelanggan = preg_replace('/[^0-9]/', '', (string) $order->no_telepon_pelanggan);
        if (str_starts_with($waPelanggan, '0')) {
            $waPelanggan = '62' . substr($waPelanggan, 1);
        }

        $waTeknisi = preg_replace('/[^0-9]/', '', (string) ($order->no_telepon_teknisi ?? ''));
        if (str_starts_with($waTeknisi, '0')) {
            $waTeknisi = '62' . substr($waTeknisi, 1);
        }

        $pInitials = collect(explode(' ', trim($order->nama_pelanggan)))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
            ->implode('') ?: 'PL';

        $statusOrderRank = match ($order->status) {
            'menunggu_teknisi' => 1,
            'diterima' => 2,
            'menuju_lokasi' => 3,
            'dikerjakan' => 4,
            'selesai' => 6,
            'dibatalkan' => 0,
            default => 1,
        };
    @endphp

    <!-- Breadcrumb & Live Indicator (Matches Reference Image 2) -->
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('admin.pesanan.index') }}" class="hover:text-[#0B63B8] font-medium">Pesanan</a>
            <span>›</span>
            <span class="font-extrabold text-slate-900">Detail Pesanan #ORD-{{ $order->id }}</span>
        </div>
        <div class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0B63B8]">
            <span class="w-2 h-2 rounded-full bg-[#0B63B8]"></span>
            <span>Sinkronisasi Real-Time Aktif (Database Live)</span>
        </div>
    </div>

    <!-- Top Order Banner Card -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 mb-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-6">
            <div>
                <h1 class="text-2xl font-black text-slate-900 leading-tight">
                    Detail Pesanan<br>#ORD-{{ $order->id }}
                </h1>
            </div>
            <div class="space-y-1.5 text-xs text-slate-600 border-l border-[#E2E8F0] pl-6">
                <div>
                    Jadwal Kedatangan: <strong class="text-slate-900">{{ $order->jadwal }} WIB</strong>
                </div>
                <div>
                    Waktu Pemesanan: <strong class="text-slate-900">{{ $order->created_at }}</strong>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <span class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">
                Prioritas Reguler
            </span>
            <span class="px-3.5 py-1.5 rounded-lg bg-[#EBF4FF] text-[#0B63B8] border border-blue-200 text-xs font-extrabold">
                • {{ ucwords(str_replace('_', ' ', $order->status)) }}
            </span>
            <a
                href="https://wa.me/{{ $waPelanggan }}"
                target="_blank"
                rel="noopener"
                class="px-4 py-2.5 rounded-xl bg-[#0B63B8] hover:bg-[#095299] text-white text-xs font-bold transition inline-flex items-center gap-2"
            >
                <span>Hubungi Pelanggan</span>
            </a>
        </div>
    </div>

    <!-- Protocol Notice Banner -->
    <div class="mb-6 px-4 py-3 rounded-xl bg-[#EBF4FF] border border-blue-200 text-xs text-slate-700 flex items-center gap-3">
        <span class="w-5 h-5 rounded-full bg-[#0B63B8] text-white text-[11px] font-bold flex items-center justify-center shrink-0">i</span>
        <p>
            <strong class="text-[#0B63B8]">Perhatian Protokol:</strong>
            Admin memantau alur operasional, telemetri GPS teknisi, persetujuan temuan tambahan, serta status settlement pembayaran secara transparan.
        </p>
    </div>

    <!-- 2-Column Main Grid (Matches Reference Image 2) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left 7 Columns: Timeline Status Vertikal + Informasi Pelanggan & Unit + Teknisi -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Card 1: Timeline Status Vertikal Real-Time -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0B63B8]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <h2 class="text-sm font-extrabold text-slate-900">Timeline Status Vertikal Real-Time</h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#EBF4FF] text-[#0B63B8] text-[10.5px] font-bold">
                        Tahap Operasional
                    </span>
                </div>

                <div class="relative pl-7 space-y-6 before:content-[''] before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    <!-- Step 1: Pesanan Dibuat -->
                    <div class="relative">
                        <span class="absolute -left-7 top-0.5 w-5 h-5 rounded-full bg-[#0B63B8] text-white text-[10px] font-bold flex items-center justify-center ring-4 ring-white">✓</span>
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold text-slate-900">Pesanan Dibuat</h3>
                            <span class="text-[11px] text-slate-400 font-semibold">{{ $order->created_at }}</span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">
                            Diterima oleh sistem melalui aplikasi Pelanggan AcPair untuk layanan <strong>{{ $order->nama_layanan }}</strong>.
                        </p>
                    </div>

                    <!-- Step 2: Pesanan Diterima Teknisi -->
                    <div class="relative">
                        <span class="absolute -left-7 top-0.5 w-5 h-5 rounded-full {{ $statusOrderRank >= 2 ? 'bg-[#0B63B8] text-white' : 'bg-slate-200 text-slate-500' }} text-[10px] font-bold flex items-center justify-center ring-4 ring-white">
                            {{ $statusOrderRank >= 2 ? '✓' : '2' }}
                        </span>
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold text-slate-900">Pesanan Diterima Teknisi</h3>
                            <span class="text-[11px] text-slate-400 font-semibold">{{ $order->nama_teknisi ? 'Terkonfirmasi' : 'Menunggu' }}</span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">
                            @if ($order->nama_teknisi)
                                Teknisi <strong>{{ $order->nama_teknisi }}</strong> (#TEK-{{ $order->teknisi_id }}) menerima penugasan pengerjaan.
                            @else
                                Menunggu teknisi terdekat menerima tiket pesanan ini.
                            @endif
                        </p>
                    </div>

                    <!-- Step 3: Teknisi Menuju Lokasi -->
                    <div class="relative">
                        <span class="absolute -left-7 top-0.5 w-5 h-5 rounded-full {{ $statusOrderRank >= 3 ? 'bg-[#0B63B8] text-white' : 'bg-slate-200 text-slate-500' }} text-[10px] font-bold flex items-center justify-center ring-4 ring-white">
                            {{ $statusOrderRank >= 3 ? '✓' : '3' }}
                        </span>
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold text-slate-900">Teknisi Menuju Lokasi</h3>
                            <span class="text-[11px] text-slate-400 font-semibold">
                                {{ $trackingLogs->first()->waktu ?? ($statusOrderRank >= 3 ? 'Aktif' : '-') }}
                            </span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">
                            @if ($trackingLogs->isNotEmpty())
                                Telemetri GPS tercatat: <strong>{{ $trackingLogs->first()->latitude }}, {{ $trackingLogs->first()->longitude }}</strong> ({{ $trackingLogs->count() }} titik log).
                            @else
                                Perjalanan menuju lokasi pengerjaan pelanggan.
                            @endif
                        </p>
                    </div>

                    <!-- Step 4: Sampai di Lokasi & Sedang Dikerjakan -->
                    <div class="relative {{ $order->status === 'dikerjakan' ? 'p-3.5 rounded-xl bg-[#EBF4FF]/60 border border-blue-200' : '' }}">
                        <span class="absolute {{ $order->status === 'dikerjakan' ? '-left-7 top-3.5' : '-left-7 top-0.5' }} w-5 h-5 rounded-full {{ $statusOrderRank >= 4 ? 'bg-[#0B63B8] text-white' : 'bg-slate-200 text-slate-500' }} text-[10px] font-bold flex items-center justify-center ring-4 ring-white">
                            {{ $statusOrderRank >= 4 ? '●' : '4' }}
                        </span>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs font-extrabold text-[#0B63B8]">Sampai di Lokasi & Sedang Dikerjakan</h3>
                                @if ($order->status === 'dikerjakan')
                                    <span class="px-2 py-0.5 rounded bg-[#0B63B8] text-white text-[10px] font-bold">Tahap Aktif Saat Ini</span>
                                @endif
                            </div>
                        </div>
                        <p class="text-[11.5px] text-slate-600 mt-1">
                            Pemeriksaan dan pengerjaan layanan {{ $order->nama_layanan }} pada unit AC pelanggan.
                        </p>
                    </div>

                    <!-- Step 5: Pengajuan Temuan Tambahan (Jika ada) -->
                    @foreach ($temuanList as $temuan)
                        <div class="relative p-3.5 rounded-xl bg-amber-50/70 border border-amber-200">
                            <span class="absolute -left-7 top-3.5 w-5 h-5 rounded-full bg-amber-500 text-white text-[10px] font-bold flex items-center justify-center ring-4 ring-white">!</span>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-xs font-extrabold text-amber-900">Pengajuan Temuan Tambahan</h3>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                                        {{ ucfirst($temuan->status_approval) }}
                                    </span>
                                </div>
                                <span class="text-[11px] font-bold text-amber-800">{{ $temuan->created_at }}</span>
                            </div>
                            <p class="text-[11.5px] text-amber-900 mt-1">
                                {{ $temuan->deskripsi }} — <strong>Rp {{ number_format((float) $temuan->estimasi_biaya, 0, ',', '.') }}</strong>
                            </p>
                        </div>
                    @endforeach

                    <!-- Step 6: Pembayaran & Servis Selesai -->
                    <div class="relative">
                        <span class="absolute -left-7 top-0.5 w-5 h-5 rounded-full {{ $order->status === 'selesai' ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' }} text-[10px] font-bold flex items-center justify-center ring-4 ring-white">
                            {{ $order->status === 'selesai' ? '✓' : '6' }}
                        </span>
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold text-slate-900">Servis Selesai & Pembayaran</h3>
                            <span class="text-[11px] text-slate-400 font-semibold">
                                {{ $pembayaranUtama->paid_at ?? ($order->status === 'selesai' ? 'Selesai' : '-') }}
                            </span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-0.5">
                            @if ($pembayaranUtama && $pembayaranUtama->status === 'settlement')
                                Pembayaran lunas (<code class="text-emerald-700 font-bold">settlement</code>) via {{ strtoupper((string) $pembayaranUtama->metode) }} ({{ $pembayaranUtama->transaction_id }}).
                            @elseif ($order->status === 'selesai')
                                Pengerjaan selesai, menunggu pelunasan tagihan akhir oleh pelanggan.
                            @else
                                Penutupan tiket setelah seluruh SOP pengerjaan selesai.
                            @endif
                        </p>
                    </div>
                </div>
            </div>

            <!-- Card 2: Informasi Pelanggan & Lokasi Unit -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0B63B8]" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                        <h2 class="text-sm font-extrabold text-slate-900">Informasi Pelanggan & Lokasi Unit</h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-md bg-[#EBF4FF] text-[#0B63B8] text-[11px] font-bold">
                        ID Pelanggan: #CUS-{{ str_pad((string) $order->pelanggan_id, 4, '0', STR_PAD_LEFT) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <!-- Sub-card Data Pelanggan -->
                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">Data Pelanggan</div>
                        <div class="flex items-center gap-3 mb-3">
                            <div class="w-9 h-9 rounded-lg bg-[#EBF4FF] text-[#0B63B8] font-extrabold text-xs flex items-center justify-center">
                                {{ $pInitials }}
                            </div>
                            <div>
                                <div class="font-extrabold text-slate-900 text-[13px]">{{ $order->nama_pelanggan }}</div>
                                <div class="text-slate-500 font-medium">{{ $order->no_telepon_pelanggan }}</div>
                            </div>
                        </div>
                        <div class="text-[11px] text-slate-400">Alamat Pengerjaan:</div>
                        <p class="font-bold text-slate-800 mt-0.5 leading-relaxed">
                            {{ $order->alamat_detail ?: '-' }}
                        </p>
                        <div class="text-[10.5px] text-slate-400 mt-1">
                            Koordinat: {{ $order->lokasi_lat }}, {{ $order->lokasi_lng }}
                        </div>
                    </div>

                    <!-- Sub-card Spesifikasi Unit AC -->
                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">Spesifikasi Unit AC</div>
                        <div class="flex items-start gap-2.5 mb-3">
                            <div class="w-8 h-8 rounded-lg bg-[#EBF4FF] text-[#0B63B8] flex items-center justify-center shrink-0">
                                ❄
                            </div>
                            <div>
                                <div class="font-extrabold text-slate-900 text-[13px]">
                                    {{ $order->merek ? $order->merek . ' • ' . ($order->jenis_ac ?? 'Split') . ' ' . ($order->kapasitas_pk ?? '') : 'Unit AC Standar Pelanggan' }}
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Layanan: {{ $order->nama_layanan }}
                                </div>
                            </div>
                        </div>
                        <div class="text-[11px] text-slate-400">Catatan Unit / Ruangan:</div>
                        <p class="font-bold text-slate-800 mt-0.5">
                            {{ $order->catatan_unit ?: 'Akses standar hunian pelanggan' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Card 3: Informasi Teknisi Penanggung Jawab -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Informasi Teknisi Penanggung Jawab</h2>
                    @if ($order->nama_teknisi)
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold">
                            ★ {{ number_format((float) ($order->rating_teknisi ?? 0), 1) }} / 5.0 ({{ $teknisiServisCount }} Servis)
                        </span>
                    @endif
                </div>

                @if ($order->nama_teknisi)
                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-xl bg-[#EBF4FF] text-[#0B63B8] font-black text-sm flex items-center justify-center">
                                {{ strtoupper(substr($order->nama_teknisi, 0, 2)) }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.teknisi.show', $order->teknisi_id) }}" class="text-sm font-extrabold text-slate-900 hover:text-[#0B63B8]">
                                        {{ $order->nama_teknisi }}
                                    </a>
                                    <span class="px-2 py-0.5 rounded bg-[#EBF4FF] text-[#0B63B8] text-[10px] font-bold">
                                        Senior Tech
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $order->kompetensi_teknisi ?: 'Sertifikasi HVAC & Teknisi Resmi AcPair' }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a
                                href="https://wa.me/{{ $waTeknisi }}"
                                target="_blank"
                                rel="noopener"
                                class="px-3.5 py-2 rounded-xl bg-white border border-emerald-300 text-emerald-700 hover:bg-emerald-50 text-xs font-extrabold transition inline-flex items-center gap-1.5"
                            >
                                <span>Kontak WhatsApp</span>
                            </a>
                        </div>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-200 text-xs text-amber-800 font-semibold">
                        Tiket ini masih berstatus <strong>menunggu_teknisi</strong> dan belum diambil oleh teknisi lapangan.
                    </div>
                @endif
            </div>
        </div>

        <!-- Right 5 Columns: Rincian Biaya Transparan + Ulasan + Audit Log -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Card: Rincian Biaya Transparan -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-sm font-extrabold text-slate-900">Rincian Biaya Transparan</h2>
                    <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10.5px] font-bold uppercase">
                        {{ $order->metode_pembayaran ?? 'QRIS' }}
                    </span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex items-start justify-between py-2 border-b border-slate-100">
                        <div>
                            <div class="font-bold text-slate-800">Biaya Layanan Pokok</div>
                            <div class="text-[11px] text-slate-400">{{ $order->nama_layanan }}</div>
                        </div>
                        <span class="font-extrabold text-slate-900">
                            Rp {{ number_format($biayaUtama, 0, ',', '.') }}
                        </span>
                    </div>

                    @forelse ($temuanList as $temuan)
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-800">Temuan Tambahan</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $temuan->status_approval === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($temuan->status_approval === 'ditolak' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">
                                        {{ ucfirst($temuan->status_approval) }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $temuan->deskripsi }}</p>
                            </div>
                            <span class="font-extrabold text-slate-900 shrink-0">
                                Rp {{ number_format((float) $temuan->estimasi_biaya, 0, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <div class="flex items-center justify-between py-1 text-slate-500">
                            <span>Biaya Tambahan</span>
                            <span class="font-bold text-slate-700">Rp {{ number_format($biayaTambahanTotal, 0, ',', '.') }}</span>
                        </div>
                    @endforelse

                    <div class="pt-3 border-t border-[#E2E8F0] flex items-end justify-between">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-400">Total Tagihan Final</div>
                            <div class="text-2xl font-black text-[#0B63B8] mt-0.5">
                                Rp {{ number_format($biayaFinal, 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-[10.5px] text-slate-400">Metode Pembayaran</div>
                            <div class="text-xs font-extrabold text-slate-800 uppercase">
                                {{ $pembayaranUtama->metode ?? $order->metode_pembayaran ?? 'QRIS' }}
                            </div>
                        </div>
                    </div>

                    <!-- Status Transaksi Box -->
                    <div class="mt-4 p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] flex items-center justify-between">
                        <div>
                            <div class="text-[10.5px] text-slate-400 font-medium">Status Transaksi</div>
                            <div class="text-xs font-extrabold text-slate-900 mt-0.5">
                                @if ($pembayaranUtama && $pembayaranUtama->status === 'settlement')
                                    Lunas ({{ $pembayaranUtama->transaction_id }})
                                @else
                                    Menunggu Penyelesaian Pembayaran
                                @endif
                            </div>
                        </div>
                        @if ($pembayaranUtama && $pembayaranUtama->status === 'settlement')
                            <span class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-extrabold">
                                Settlement
                            </span>
                        @else
                            <span class="px-3 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-extrabold">
                                Belum Lunas
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Card: Rating & Ulasan Pelanggan -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <h2 class="text-sm font-extrabold text-slate-900 mb-3">Penilaian & Ulasan Pelanggan</h2>
                @if ($ratingUlasan)
                    <div class="p-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0]">
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="text-amber-500 font-black text-sm">
                                {{ str_repeat('★', (int) $ratingUlasan->skor) }}{{ str_repeat('☆', max(0, 5 - (int) $ratingUlasan->skor)) }}
                                <span class="text-slate-900 ml-1">{{ $ratingUlasan->skor }}/5</span>
                            </div>
                            <span class="text-[11px] text-slate-400">{{ $ratingUlasan->created_at }}</span>
                        </div>
                        <p class="text-xs text-slate-700 italic">
                            "{{ $ratingUlasan->ulasan ?: 'Pelanggan memberikan rating tanpa komentar tambahan.' }}"
                        </p>
                    </div>
                @else
                    <p class="text-xs text-slate-400">Belum ada rating & ulasan untuk pesanan ini.</p>
                @endif
            </div>

            <!-- Card: Audit Log Perubahan -->
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-extrabold text-slate-900">Audit Log Perubahan</h2>
                    <span class="text-[11px] font-bold text-[#0B63B8]">{{ $activityLogs->count() }} log tercatat</span>
                </div>
                <div class="space-y-2.5 max-h-60 overflow-y-auto">
                    @forelse ($activityLogs as $log)
                        <div class="p-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs">
                            <div class="flex items-center justify-between text-[10.5px] text-slate-400">
                                <span class="font-bold uppercase text-[#0B63B8]">{{ $log->aktor_tipe }} #{{ $log->aktor_id }}</span>
                                <span>{{ $log->created_at }}</span>
                            </div>
                            <div class="font-extrabold text-slate-800 mt-0.5">{{ $log->aksi }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">{{ $log->keterangan }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada audit log untuk pesanan ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
