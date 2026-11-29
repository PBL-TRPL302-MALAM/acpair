@props([
    'tone' => 'neutral', // mist | sand | success | danger | neutral
    'variant' => 'text', // text (default, editorial hairline) | pill
    'dot' => true,
    'sub' => null,
])

@php
    $styles = match ($tone) {
        'mist', 'sky', 'active' => [
            'wrap' => 'bg-[#E0F2FE] text-[#0369A1] border-[#38BDF8]/40',
            'dot' => 'bg-[#38BDF8]',
            'bar' => 'border-[#38BDF8]',
            'text' => 'text-[#0369A1]',
        ],
        'sand', 'warning', 'pending' => [
            'wrap' => 'bg-[#FBF3EE] text-[#8A4A28] border-[#E6B89C]',
            'dot' => 'bg-[#D98E62]',
            'bar' => 'border-[#E6B89C]',
            'text' => 'text-[#8A4A28]',
        ],
        'success' => [
            'wrap' => 'bg-[#ECFDF5] text-[#065F46] border-[#A7F3D0]',
            'dot' => 'bg-[#059669]',
            'bar' => 'border-[#059669]',
            'text' => 'text-[#065F46]',
        ],
        'danger', 'error' => [
            'wrap' => 'bg-[#FEF2F2] text-[#991B1B] border-[#FECACA]',
            'dot' => 'bg-[#DC2626]',
            'bar' => 'border-[#DC2626]',
            'text' => 'text-[#991B1B]',
        ],
        default => [
            'wrap' => 'bg-[#F2F0EB] text-[#6E7385] border-[#EAE7E1]',
            'dot' => 'bg-[#6E7385]',
            'bar' => 'border-[#DDD8CE]',
            'text' => 'text-[#6E7385]',
        ],
    };
@endphp

@if ($variant === 'pill')
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border whitespace-nowrap ' . $styles['wrap']]) }}>
        @if ($dot)
            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $styles['dot'] }}" aria-hidden="true"></span>
        @endif
        <span>{{ $slot }}</span>
    </span>
@else
    <div {{ $attributes->merge(['class' => 'inline-flex flex-col pl-2.5 border-l-2 leading-tight whitespace-nowrap ' . $styles['bar']]) }}>
        <span class="text-[13px] font-bold tracking-[-0.01em] {{ $styles['text'] }}">{{ $slot }}</span>
        @if ($sub)
            <span class="text-[11px] font-medium text-[#6E7385] mt-0.5">{{ $sub }}</span>
        @endif
    </div>
@endif
