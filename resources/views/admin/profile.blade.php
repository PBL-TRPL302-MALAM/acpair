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

    <div class="space-y-6">
        <!-- Header Halaman (Lebar Penuh Workspace Admin) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#2B2D42] tracking-tight">
                    Profil &amp; Keamanan Akun
                </h1>
                <p class="text-[13.5px] text-[#6E7385] mt-1">
                    Kelola informasi akun Administrator AcPair dan perbarui password login secara berkala.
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

        <!-- Grid Utama 2 Kolom Seimbang (Memenuhi Lebar Halaman) -->
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-stretch">
            <!-- Kiri: Kartu Identitas & Ringkasan Sesi Admin -->
            <div class="xl:col-span-5 flex flex-col">
                <div class="ac-card overflow-hidden h-full flex flex-col justify-between">
                    <div>
                        <!-- Header Identitas dengan Aksen Lembut Frosted Mist -->
                        <div class="p-6 bg-gradient-to-br from-[#E0F2FE]/65 via-[#F8F7F4] to-white border-b border-[#EAE7E1]">
                            <div class="flex items-center gap-4">
                                <div class="w-16 h-16 rounded-2xl bg-white border border-[#38BDF8]/40 text-[#0369A1] font-extrabold text-xl flex items-center justify-center shrink-0 shadow-sm">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E0F2FE] text-[#0369A1] mb-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0369A1]"></span>
                                        Administrator AcPair
                                    </span>
                                    <h2 class="text-lg font-extrabold text-[#2B2D42] truncate">
                                        {{ $admin->nama }}
                                    </h2>
                                    <p class="text-[13px] text-[#6E7385] font-mono-data truncate">
                                        {{ '@' . $admin->username }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Akun Terstruktur -->
                        <div class="p-6 space-y-3">
                            <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-center justify-between gap-3">
                                <span class="text-[12.5px] font-medium text-[#6E7385]">Nama Lengkap</span>
                                <span class="text-[13.5px] font-bold text-[#2B2D42] text-right">{{ $admin->nama }}</span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-center justify-between gap-3">
                                <span class="text-[12.5px] font-medium text-[#6E7385]">Username Login</span>
                                <span class="text-[13.5px] font-mono-data font-semibold text-[#2B2D42] text-right">{{ $admin->username }}</span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-center justify-between gap-3">
                                <span class="text-[12.5px] font-medium text-[#6E7385]">Status Sesi</span>
                                <span class="inline-flex items-center gap-1.5 text-[13px] font-bold text-[#059669]">
                                    <span class="w-2 h-2 rounded-full bg-[#059669]"></span>
                                    Aktif
                                </span>
                            </div>

                            <div class="p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] flex items-center justify-between gap-3">
                                <span class="text-[12.5px] font-medium text-[#6E7385]">Hak Akses Portal</span>
                                <span class="text-[13px] font-bold text-[#2B2D42]">Akses Penuh Admin</span>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Keamanan -->
                    <div class="px-6 pb-6">
                        <div class="p-4 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-white/85 text-[#8A4A28] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                                </svg>
                            </div>
                            <p class="text-[12px] text-[#8A4A28] leading-relaxed">
                                Gunakan password minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka untuk menjaga keamanan portal admin.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kanan: Kartu Form Ganti Password -->
            <div class="xl:col-span-7 flex flex-col">
                <div class="ac-card p-6 h-full flex flex-col justify-between">
                    <div>
                        <div class="flex items-start gap-3.5 pb-5 border-b border-[#EAE7E1]">
                            <div class="w-11 h-11 rounded-xl bg-[#FBF3EE] border border-[#E6B89C]/70 text-[#8A4A28] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-extrabold text-[#2B2D42]">Pengaturan Keamanan &amp; Ganti Password</h2>
                                <p class="text-[12.5px] text-[#6E7385] mt-0.5">
                                    Masukkan password saat ini untuk verifikasi sebelum menyimpan password baru.
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('admin.profile.password') }}" class="mt-6 space-y-5">
                            @csrf
                            @method('PUT')

                            <!-- Password Saat Ini -->
                            <div>
                                <label for="current_password" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                    Password Saat Ini
                                </label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="current_password"
                                        name="current_password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Masukkan password saat ini"
                                        class="ac-input pr-11 {{ $errors->has('current_password') ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20' : '' }}"
                                    >
                                    <button
                                        type="button"
                                        onclick="togglePasswordField('current_password', this)"
                                        aria-label="Tampilkan atau sembunyikan password saat ini"
                                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-[#6E7385] hover:text-[#2B2D42] cursor-pointer"
                                    >
                                        <svg data-eye-open class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <svg data-eye-closed class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('current_password')
                                    <p class="mt-1.5 text-xs font-semibold text-[#DC2626]">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Password Baru + Indikator Kekuatan -->
                            <div>
                                <label for="password" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                    Password Baru
                                </label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        oninput="evaluatePasswordStrength()"
                                        class="ac-input pr-11 {{ $errors->has('password') ? 'border-[#DC2626] focus:border-[#DC2626] focus:ring-[#DC2626]/20' : '' }}"
                                    >
                                    <button
                                        type="button"
                                        onclick="togglePasswordField('password', this)"
                                        aria-label="Tampilkan atau sembunyikan password baru"
                                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-[#6E7385] hover:text-[#2B2D42] cursor-pointer"
                                    >
                                        <svg data-eye-open class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <svg data-eye-closed class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1.5 text-xs font-semibold text-[#DC2626]">{{ $message }}</p>
                                @enderror

                                <!-- Bar Kekuatan Password & Checklist -->
                                <div class="mt-3 p-3.5 rounded-xl bg-[#F8F7F4] border border-[#EAE7E1] space-y-2.5">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-[#6E7385]">Kekuatan Password</span>
                                        <span id="pwStrengthLabel" class="font-bold text-[#6E7385]">Belum diisi</span>
                                    </div>
                                    <div class="grid grid-cols-4 gap-1.5">
                                        <span data-pw-bar="1" class="h-1.5 rounded-full bg-[#EAE7E1] transition-colors"></span>
                                        <span data-pw-bar="2" class="h-1.5 rounded-full bg-[#EAE7E1] transition-colors"></span>
                                        <span data-pw-bar="3" class="h-1.5 rounded-full bg-[#EAE7E1] transition-colors"></span>
                                        <span data-pw-bar="4" class="h-1.5 rounded-full bg-[#EAE7E1] transition-colors"></span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-0.5 text-[11.5px] text-[#6E7385]">
                                        <span id="chkLen" class="inline-flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#D6D2C9]"></span>
                                            Min. 8 karakter
                                        </span>
                                        <span id="chkCase" class="inline-flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#D6D2C9]"></span>
                                            Huruf besar &amp; kecil
                                        </span>
                                        <span id="chkNum" class="inline-flex items-center gap-1.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#D6D2C9]"></span>
                                            Mengandung angka
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Konfirmasi Password Baru -->
                            <div>
                                <label for="password_confirmation" class="block text-[13px] font-bold text-[#2B2D42] mb-1.5">
                                    Konfirmasi Password Baru
                                </label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Ulangi password baru"
                                        oninput="evaluatePasswordMatch()"
                                        class="ac-input pr-11"
                                    >
                                    <button
                                        type="button"
                                        onclick="togglePasswordField('password_confirmation', this)"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi password baru"
                                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-[#6E7385] hover:text-[#2B2D42] cursor-pointer"
                                    >
                                        <svg data-eye-open class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <svg data-eye-closed class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                        </svg>
                                    </button>
                                </div>
                                <p id="pwMatchHint" class="mt-1.5 text-xs font-semibold hidden"></p>
                            </div>

                            <div class="pt-3 flex items-center justify-end border-t border-[#EAE7E1]">
                                <button
                                    type="submit"
                                    class="ac-btn-primary"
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
    </div>

    <script>
        function togglePasswordField(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';

            const openIcon = btn.querySelector('[data-eye-open]');
            const closedIcon = btn.querySelector('[data-eye-closed]');
            if (openIcon && closedIcon) {
                openIcon.classList.toggle('hidden', isHidden);
                closedIcon.classList.toggle('hidden', !isHidden);
            }
        }

        function setChecklistState(elId, passed) {
            const el = document.getElementById(elId);
            if (!el) return;
            const dot = el.querySelector('span');
            el.classList.toggle('text-[#059669]', passed);
            el.classList.toggle('font-semibold', passed);
            el.classList.toggle('text-[#6E7385]', !passed);
            if (dot) {
                dot.classList.toggle('bg-[#059669]', passed);
                dot.classList.toggle('bg-[#D6D2C9]', !passed);
            }
        }

        function evaluatePasswordStrength() {
            const val = (document.getElementById('password') || {}).value || '';
            const hasLen = val.length >= 8;
            const hasCase = /[a-z]/.test(val) && /[A-Z]/.test(val);
            const hasNum = /\d/.test(val);

            setChecklistState('chkLen', hasLen);
            setChecklistState('chkCase', hasCase);
            setChecklistState('chkNum', hasNum);

            let score = 0;
            if (val.length > 0) score = 1;
            if (hasLen) score += 1;
            if (hasCase) score += 1;
            if (hasNum && val.length >= 10) score += 1;
            else if (hasNum && hasLen && hasCase) score = 4;

            const bars = document.querySelectorAll('[data-pw-bar]');
            const label = document.getElementById('pwStrengthLabel');
            const colorClass = score <= 1 ? 'bg-[#DC2626]' : score === 2 ? 'bg-[#D97706]' : score === 3 ? 'bg-[#0EA5E9]' : 'bg-[#059669]';

            bars.forEach(function (bar, idx) {
                bar.classList.remove('bg-[#DC2626]', 'bg-[#D97706]', 'bg-[#0EA5E9]', 'bg-[#059669]', 'bg-[#EAE7E1]');
                bar.classList.add(idx < score ? colorClass : 'bg-[#EAE7E1]');
            });

            if (label) {
                if (val.length === 0) {
                    label.textContent = 'Belum diisi';
                    label.className = 'font-bold text-[#6E7385]';
                } else if (score <= 1) {
                    label.textContent = 'Lemah';
                    label.className = 'font-bold text-[#DC2626]';
                } else if (score <= 3) {
                    label.textContent = 'Cukup';
                    label.className = 'font-bold text-[#0369A1]';
                } else {
                    label.textContent = 'Kuat';
                    label.className = 'font-bold text-[#059669]';
                }
            }

            evaluatePasswordMatch();
        }

        function evaluatePasswordMatch() {
            const pw = (document.getElementById('password') || {}).value || '';
            const conf = (document.getElementById('password_confirmation') || {}).value || '';
            const hint = document.getElementById('pwMatchHint');
            if (!hint) return;

            if (conf.length === 0) {
                hint.classList.add('hidden');
                hint.textContent = '';
                return;
            }

            hint.classList.remove('hidden');
            if (pw === conf) {
                hint.textContent = 'Password baru cocok.';
                hint.className = 'mt-1.5 text-xs font-semibold text-[#059669]';
            } else {
                hint.textContent = 'Konfirmasi password belum sama.';
                hint.className = 'mt-1.5 text-xs font-semibold text-[#DC2626]';
            }
        }
    </script>
@endsection
