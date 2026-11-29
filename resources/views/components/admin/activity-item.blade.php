@props(['log'])

@php
    $rawAksi = (string) ($log->aksi ?? 'aktivitas');
    $aksiMap = [
        'login_admin' => 'Admin masuk ke portal',
        'logout_admin' => 'Admin keluar dari portal',
        'verifikasi_teknisi_disetujui' => 'Teknisi disetujui',
        'verifikasi_teknisi_ditolak' => 'Verifikasi teknisi ditolak',
        'aktifkan_akun_teknisi' => 'Akun teknisi diaktifkan',
        'nonaktifkan_akun_teknisi' => 'Akun teknisi dinonaktifkan',
        'tambah_layanan' => 'Layanan baru ditambahkan',
        'update_layanan' => 'Layanan & harga diperbarui',
    ];
    $labelAksi = $aksiMap[$rawAksi] ?? ucwords(str_replace('_', ' ', $rawAksi));

    // Bersihkan format internal "objek=...; hasil=...; ket=..." agar ramah dibaca orang awam
    $rawKet = (string) ($log->keterangan ?? '');
    $cleanKet = $rawKet;
    if (preg_match('/ket=(.+)$/s', $rawKet, $m)) {
        $cleanKet = trim($m[1]);
        $cleanKet = preg_replace('/\s*\|\s*catatan=/', ' — Catatan: ', $cleanKet);
    }

    $aktorLabel = match (strtolower((string) ($log->aktor_tipe ?? ''))) {
        'admin' => 'Admin',
        'teknisi' => 'Teknisi',
        'pelanggan' => 'Pelanggan',
        default => ucfirst((string) ($log->aktor_tipe ?? 'Sistem')),
    };

    $dotColor = match (true) {
        str_contains($rawAksi, 'ditolak') || str_contains($rawAksi, 'nonaktif') => 'bg-[#E6B89C]',
        str_contains($rawAksi, 'disetujui') || str_contains($rawAksi, 'aktifkan') => 'bg-[#059669]',
        default => 'bg-[#38BDF8]',
    };

    $waktuFormatted = (string) ($log->created_at ?? '');
    try {
        if ($waktuFormatted !== '') {
            $waktuFormatted = \Illuminate\Support\Carbon::parse($waktuFormatted)->format('d M Y, H:i');
        }
    } catch (\Throwable $e) {
        // Biarkan format asli bila tidak dapat di-parse
    }
@endphp

<div class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
    <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $dotColor }}" aria-hidden="true"></span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-0.5">
            <span class="text-[13px] font-bold text-[#2B2D42]">{{ $labelAksi }}</span>
            <span class="text-[11.5px] text-[#6E7385] tabular-nums shrink-0">{{ $waktuFormatted }}</span>
        </div>
        @if ($cleanKet !== '')
            <p class="text-xs text-[#6E7385] mt-0.5 leading-relaxed line-clamp-2" title="{{ $cleanKet }}">
                {{ $cleanKet }}
            </p>
        @endif
        <div class="text-[11px] font-medium text-[#6E7385]/85 mt-1">
            Oleh {{ $aktorLabel }} #{{ $log->aktor_id }}
        </div>
    </div>
</div>
