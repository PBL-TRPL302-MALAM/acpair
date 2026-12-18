@extends('admin.layouts.app')

@section('title', 'Detail Transaksi #' . ($trx->transaction_id ?: 'TRX-' . $trx->id))
@section('header_title', 'Detail Transaksi')

@section('content')
    @php
        $trxCode = $trx->transaction_id ?: 'TRX-' . $trx->id;
        $trxStatusMeta = match ($trx->status) {
            'settlement' => ['label' => 'Lunas', 'tone' => 'success', 'sub' => 'Sudah terverifikasi'],
            'pending' => ['label' => 'Menunggu', 'tone' => 'sand', 'sub' => 'Belum dibayar'],
            default => ['label' => ucfirst((string) $trx->status), 'tone' => 'danger', 'sub' => 'Tidak berhasil'],
        };
        $metodeLabel = strtoupper((string) ($trx->metode ?? 'QRIS'));
        $jenisLabel = ($trx->jenis ?? 'utama') === 'tambahan' ? 'Biaya tambahan' : 'Tagihan utama';
        $waktuBayar = '-';
        if (!empty($trx->paid_at)) {
            $waktuBayar = (string) $trx->paid_at;
            try {
                $waktuBayar = \Illuminate\Support\Carbon::parse($waktuBayar)->format('d M Y, H:i') . ' WIB';
            } catch (\Throwable $e) {
            }
        }
        $konfirmatorLabel = !empty($trx->dikonfirmasi_oleh)
            ? ($trx->nama_konfirmator ? "{$trx->nama_konfirmator} (#{$trx->dikonfirmasi_oleh})" : "Teknisi #{$trx->dikonfirmasi_oleh}")
            : 'Belum ada / Pelanggan';
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('admin.transaksi.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-white border border-[#EAE7E1] text-xs font-bold text-[#2B2D42] hover:bg-[#F8F7F4] transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
                </svg>
                <span>Kembali ke Transaksi</span>
            </a>
            <a
                href="{{ route('admin.pesanan.show', $trx->order_id) }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-[#E0F2FE] text-xs font-bold text-[#0369A1] hover:bg-[#BAE6FD] transition"
            >
                <span>Lihat Pesanan #ORD-{{ $trx->order_id }}</span>
            </a>
        </div>

        <x-admin.status-badge :tone="$trxStatusMeta['tone']" :sub="$trxStatusMeta['sub']">
            {{ $trxStatusMeta['label'] }}
        </x-admin.status-badge>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Ringkasan Detail Transaksi -->
        <section class="lg:col-span-7 ac-card p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4 pb-4 border-b border-[#EAE7E1]">
                <div>
                    <div class="text-xs font-semibold text-[#6E7385] uppercase tracking-wider">Kode Transaksi</div>
                    <h1 class="text-xl font-extrabold text-[#2B2D42] font-mono-data mt-1">{{ $trxCode }}</h1>
                    <p class="text-xs text-[#6E7385] mt-1">
                        Pesanan
                        <a href="{{ route('admin.pesanan.show', $trx->order_id) }}" class="font-mono-data font-bold text-[#0369A1] hover:underline">
                            #ORD-{{ $trx->order_id }}
                        </a>
                        &middot; {{ $trx->nama_layanan }}
                    </p>
                </div>
                <div class="text-right">
                    <div class="text-xs font-semibold text-[#6E7385]">Nominal Pembayaran</div>
                    <div class="text-2xl font-extrabold text-[#065F46] tabular-nums mt-1">
                        Rp {{ number_format((float) $trx->jumlah, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-5 text-sm">
                <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                    <dt class="text-xs font-semibold text-[#6E7385]">Pelanggan</dt>
                    <dd class="font-bold text-[#2B2D42] mt-1">{{ $trx->nama_pelanggan }}</dd>
                    <dd class="text-xs text-[#6E7385] tabular-nums mt-0.5">{{ $trx->no_telepon_pelanggan }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                    <dt class="text-xs font-semibold text-[#6E7385]">Teknisi Bertugas</dt>
                    <dd class="font-bold text-[#2B2D42] mt-1">{{ $trx->nama_teknisi ?? 'Belum ada' }}</dd>
                    <dd class="text-xs text-[#6E7385] mt-0.5">Status Order: {{ ucfirst(str_replace('_', ' ', (string) $trx->status_pesanan)) }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                    <dt class="text-xs font-semibold text-[#6E7385]">Metode &amp; Jenis</dt>
                    <dd class="font-bold text-[#2B2D42] mt-1">{{ $metodeLabel }}</dd>
                    <dd class="text-xs text-[#6E7385] mt-0.5">{{ $jenisLabel }}</dd>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                    <dt class="text-xs font-semibold text-[#6E7385]">Waktu Bayar</dt>
                    <dd class="font-bold text-[#2B2D42] tabular-nums mt-1">{{ $waktuBayar }}</dd>
                    <dd class="text-xs text-[#6E7385] mt-0.5">Status: {{ $trxStatusMeta['label'] }}</dd>
                </div>

                <div class="sm:col-span-2 p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1]">
                    <dt class="text-xs font-semibold text-[#6E7385]">Dikonfirmasi Oleh</dt>
                    <dd class="font-bold text-[#2B2D42] mt-1">{{ $konfirmatorLabel }}</dd>
                </div>
            </dl>
        </section>

        <!-- Preview Bukti Pembayaran Privat -->
        <section class="lg:col-span-5 ac-card p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h2 class="text-[15px] font-bold text-[#2B2D42]">Bukti Pembayaran</h2>
                    @if ($hasBuktiFile)
                        <a
                            href="{{ route('admin.transaksi.bukti', ['id' => $trx->id, 'download' => 1]) }}"
                            class="text-xs font-bold text-[#0369A1] hover:underline"
                        >
                            Unduh File
                        </a>
                    @endif
                </div>

                @if ($hasBuktiFile)
                    <div class="rounded-2xl border border-[#EAE7E1] bg-[#F8F7F4] overflow-hidden">
                        <a href="{{ route('admin.transaksi.bukti', $trx->id) }}" target="_blank" rel="noopener noreferrer" class="block">
                            <img
                                src="{{ route('admin.transaksi.bukti', $trx->id) }}"
                                alt="Bukti pembayaran {{ $trxCode }}"
                                class="w-full max-h-[420px] object-contain mx-auto bg-white"
                            >
                        </a>
                    </div>
                    <p class="text-xs text-[#6E7385] mt-2.5">
                        Disajikan aman dari penyimpanan privat. Klik gambar untuk membuka ukuran penuh di tab baru.
                    </p>
                @else
                    <div class="rounded-2xl border border-dashed border-[#D6D2C9] bg-[#F8F7F4] p-8 text-center">
                        <p class="text-sm font-semibold text-[#2B2D42]">Belum ada foto bukti pembayaran</p>
                        <p class="text-xs text-[#6E7385] mt-1">
                            Teknisi mengonfirmasi pembayaran tanpa melampirkan gambar bukti.
                        </p>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
