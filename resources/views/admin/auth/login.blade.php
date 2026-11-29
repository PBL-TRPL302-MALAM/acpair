<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin — AcPair</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('logo_acpair.png') }}?v={{ @filemtime(public_path('logo_acpair.png')) ?: time() }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('logo_acpair.png') }}?v={{ @filemtime(public_path('logo_acpair.png')) ?: time() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/acpair-admin.css') }}?v={{ @filemtime(public_path('css/acpair-admin.css')) ?: time() }}">
</head>
<body class="ac-auth-canvas min-h-screen flex flex-col justify-center items-center px-4 py-8 text-[#2B2D42] antialiased">
    <a href="#form-login" class="ac-skip-link">Langsung ke formulir masuk</a>

    <main id="form-login" class="w-full max-w-[420px] ac-animate-in">
        <!-- Logo & Nama Aplikasi (Simple & Langsung Jelas) -->
        <div class="flex flex-col items-center text-center mb-6">
            <div class="w-14 h-14 rounded-2xl bg-[#E0F2FE] border border-[#38BDF8]/35 flex items-center justify-center p-2.5 mb-3 shadow-sm">
                <img src="{{ asset('logo_acpair.png') }}" alt="Logo AcPair" class="w-full h-full object-contain">
            </div>
            <h1 class="text-[22px] font-extrabold text-[#2B2D42] tracking-tight">
                AcPair Admin
            </h1>
            <p class="text-[13.5px] text-[#6E7385] mt-1">
                Masuk untuk mengelola layanan servis AC
            </p>
        </div>

        <!-- Kartu Formulir Masuk (Soft Cream White #FFFFFF) -->
        <div class="ac-card overflow-hidden">
            <!-- Aksen Garis Atas Halus (Glacial Sky Blue + Soft Terracotta) -->
            <div class="h-1 w-full flex" aria-hidden="true">
                <div class="flex-1 bg-[#38BDF8]"></div>
                <div class="w-20 bg-[#E6B89C]"></div>
            </div>

            <div class="p-6 sm:p-8">
                <!-- Pesan Sukses (mis. setelah keluar) -->
                @if (session('success'))
                    <div data-alert-box data-auto-dismiss="5000" role="status" aria-live="polite" class="ac-alert ac-alert-success mb-5">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-[#059669] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" data-dismiss-alert aria-label="Tutup pesan" class="text-[#065F46]/70 hover:text-[#065F46] p-1 -m-1 rounded-lg transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                @endif

                <!-- Pesan Peringatan Akses (mis. belum login / sesi habis) -->
                @if (session('error'))
                    <div data-alert-box role="alert" aria-live="assertive" class="ac-alert ac-alert-sand mb-5">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-[#8A4A28] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" data-dismiss-alert aria-label="Tutup pesan" class="text-[#8A4A28]/70 hover:text-[#8A4A28] p-1 -m-1 rounded-lg transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                @endif

                <!-- Pesan Error Umum (hanya jika tidak tertempel di field username/password) -->
                @if ($errors->any() && !$errors->has('username') && !$errors->has('password'))
                    <div data-alert-box role="alert" aria-live="assertive" class="ac-alert ac-alert-error mb-5">
                        <div class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-[#DC2626] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                            </svg>
                            <div class="space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Formulir Masuk -->
                <form method="POST" action="{{ route('admin.login.submit') }}" data-submit-loading class="space-y-5" novalidate>
                    @csrf

                    <!-- Input Username -->
                    <div>
                        <label for="username" class="block text-[13.5px] font-semibold text-[#2B2D42] mb-1.5">
                            Username
                        </label>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            value="{{ old('username') }}"
                            required
                            maxlength="50"
                            autocomplete="username"
                            autofocus
                            aria-invalid="{{ $errors->has('username') ? 'true' : 'false' }}"
                            @error('username') aria-describedby="username-error" @enderror
                            placeholder="Ketik username Anda"
                            class="ac-input px-4 {{ $errors->has('username') ? 'ac-input-error' : '' }}"
                        >
                        @error('username')
                            <p id="username-error" role="alert" class="mt-2 text-[12.5px] font-medium text-[#DC2626] flex items-start gap-1.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                                </svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Input Kata Sandi + Tombol Lihat yang Jelas untuk Orang Awam -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-[13.5px] font-semibold text-[#2B2D42]">
                                Kata Sandi
                            </label>
                            <button
                                type="button"
                                data-toggle-password="password"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="inline-flex items-center gap-1.5 px-2 py-1 -mr-2 rounded-lg text-xs font-semibold text-[#0369A1] hover:bg-[#E0F2FE] transition cursor-pointer"
                            >
                                <svg data-icon-show class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg data-icon-hide class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                                <span data-password-label>Lihat</span>
                            </button>
                        </div>

                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            @error('password') aria-describedby="password-error" @enderror
                            placeholder="Ketik kata sandi Anda"
                            class="ac-input px-4 {{ $errors->has('password') ? 'ac-input-error' : '' }}"
                        >
                        @error('password')
                            <p id="password-error" role="alert" class="mt-2 text-[12.5px] font-medium text-[#DC2626] flex items-start gap-1.5">
                                <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                                </svg>
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <!-- Tombol Masuk Utama -->
                    <div class="pt-1">
                        <button type="submit" class="ac-btn-primary w-full min-h-[48px] text-[14.5px]">
                            <span data-btn-default class="inline-flex items-center gap-2">
                                <span>Masuk</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                </svg>
                            </span>
                            <span data-btn-loading class="hidden items-center gap-2">
                                <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span>Sedang masuk...</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <p class="text-center text-xs text-[#6E7385] mt-6">
            Khusus akun admin AcPair
        </p>
    </main>

    <script src="{{ asset('js/acpair-admin.js') }}?v={{ @filemtime(public_path('js/acpair-admin.js')) ?: time() }}" defer></script>
</body>
</html>
