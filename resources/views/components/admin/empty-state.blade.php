@props([
    'title' => 'Belum ada data',
    'description' => 'Data akan muncul di sini setelah tersedia.',
    'resetUrl' => null,
    'resetLabel' => 'Tampilkan Semua Data',
])

<div {{ $attributes->merge(['class' => 'py-10 px-6 flex flex-col items-center justify-center text-center']) }}>
    <div class="w-12 h-12 rounded-2xl bg-[#F8F7F4] border border-[#EAE7E1] text-[#6E7385] flex items-center justify-center mb-3">
        @if (isset($icon))
            {{ $icon }}
        @else
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
            </svg>
        @endif
    </div>
    <p class="text-sm font-bold text-[#2B2D42]">{{ $title }}</p>
    <p class="text-xs text-[#6E7385] mt-1 max-w-sm leading-relaxed">{{ $description }}</p>

    @if ($resetUrl)
        <a href="{{ $resetUrl }}" class="ac-btn-secondary mt-4 text-xs min-h-[38px]">
            {{ $resetLabel }}
        </a>
    @endif
</div>
