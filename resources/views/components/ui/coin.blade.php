{{--
    A coin: amber on its darker rim, with a cream glint. Drawn in code, so it
    is sharp at any size.
    <x-ui.coin key="price-coin" :size="18" />
--}}
@props(['key', 'size' => 28])
@php
    $edge = max(2, (int) round($size / 9));
@endphp
<column native:key="{{ $key }}" class="w-[{{ $size }}] h-[{{ $size }}] rounded-full bg-gradient-to-b from-theme-amber-hi to-theme-amber border-[{{ $edge }}] border-theme-amber-lip items-center justify-center">
    <column native:key="{{ $key }}-shine" class="w-[{{ max(3, (int) round($size * 0.28)) }}] h-[{{ max(5, (int) round($size * 0.42)) }}] rounded-full bg-theme-cream/70" />
</column>
