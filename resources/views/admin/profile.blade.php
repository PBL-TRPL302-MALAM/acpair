@extends('admin.layouts.app')

@section('title', 'Profil & Keamanan Admin')
@section('header_title', 'Profil & Keamanan Admin')

@section('content')
    @php
        $initials = collect(explode(' ', trim($admin->nama ?? 'Admin')))
            ->filter()
            ->take(2)
            ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
            ->implode('') ?: 'AD';
    @endphp

    <div class="space-y-6 max-w-4xl">
        <!-- Header Ringkas -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                    Profil &amp; Keamanan Akun
                </h1>
                <p class="text-[13.5px] text-[#6E7385] mt-1">
                    Kelola informasi akun Administrator AcPair dan perbarui password login secara berkala.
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
            <!-- Kartu Informasi Profil Admin -->
            <div class="lg:col-span-5">
                <div class="ac-card p-6 h-full flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-4 pb-5 border-b border-[#EAE7E1]">
                            <div class="w-14 h-14 rounded-2xl bg-[#E0F2FE] border border-[#38BDF8]/40 text-[#0369A1] font-extrabold text-lg flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </div>
                            <div class="min-w-0">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E0F2FE] text-[#0369A1] mb-1">
                                    Administrator AcPair
                                </span>
                                <h2 class="text-base font-extrabold text-[#2B2D42] truncate">
                                    {{ $admin->nama }}
                                </h2>
                                <p class="text-[13px] text-[#6E7385] font-mono truncate">
                                    {{ '@' . $admin->username }}
                                </p>
                            </div>
                        </div>

                        <dl class="mt-5 space-y-3.5 text-[13px]">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-[#6E7385] font-medium">Nama Lengkap</dt>
                                <dd class="font-bold text-[#2B2D42] text-right">{{ $admin->nama }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-[#6E7385] font-medium">Username</dt>
                                <dd class="font-mono font-semibold text-[#2B2D42] text-right">{{ $admin->username }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-[#6E7385] font-medium">Status Sesi</dt>
                                <dd class="inline-flex items-center gap-1.5 font-semibold text-[#059669]">
                                    <span class="w-2 h-2 rounded-full bg-[#059669]"></span>
                                    Aktif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-6 p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[12px] text-[#6E7385] leading-relaxed">
                        Gunakan password minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka untuk menjaga keamanan portal admin.
                    </div>
                </div>
            </div>

            <!-- Kartu Form Ganti Password -->
            <div class="lg:col-span-7">
                <div class="ac-card p-6">
                    <div class="flex items-start gap-3 pb-5 border-b border-[#EAE7E1]">
                        <div class="w-10 h-10 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold text-[#2B2D42]">Ganti Password</h2>
                            <p class="text-[12.5px] text-[#6E7385] mt-0.5">
                                Masukkan password saat ini untuk verifikasi sebelum menyimpan password baru.
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.profile.password') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                Password Saat Ini
                            </label>
                            <input
                                type="password"
                                id="current_password"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password saat ini"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F8F7F4] border {{ $errors->has('current_password') ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20' : 'border-[#EAE7E1] focus:border-[#38BDF8] focus:ring-[#38BDF8]/25' }} text-[13.5px] text-[#2B2D42] focus:outline-none focus:bg-white focus:ring-2 transition"
                            >
                            @error('current_password')
                                <p class="mt-1.5 text-xs font-semibold text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                Password Baru
                            </label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F8F7F4] border {{ $errors->has('password') ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20' : 'border-[#EAE7E1] focus:border-[#38BDF8] focus:ring-[#38BDF8]/25' }} text-[13.5px] text-[#2B2D42] focus:outline-none focus:bg-white focus:ring-2 transition"
                            >
                            @error('password')
                                <p class="mt-1.5 text-xs font-semibold text-[#DC2626]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                Konfirmasi Password Baru
                            </label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Ulangi password baru"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] text-[13.5px] text-[#2B2D42] focus:outline-none focus:bg-white focus:border-[#38BDF8] focus:ring-2 focus:ring-[#38BDF8]/25 transition"
                            >
                        </div>

                        <div class="pt-2 flex items-center justify-end">
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-xl bg-[#0369A1] hover:bg-[#075985] text-white text-[13.5px] font-bold shadow-sm transition cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                </svg>
                                <span>Simpan Password Baru</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
