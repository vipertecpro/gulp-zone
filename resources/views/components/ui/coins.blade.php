{{--
    The player's coins in a capsule: a dark pill with the amount in Baloo 2,
    and the coin standing proud of its left end. The coin is absolute, so it
    draws over the pill's outline (an outline draws over what is inside it).
    <x-ui.coins key="home-coins" :amount="$coins" />
--}}
@use('App\Ui\Theme')
@props(['key', 'amount', 'size' => 34, 'height' => 40, 'type' => 20, 'plus' => false])
@php
    $reach = (int) round($size * 0.4);
@endphp
<row native:key="{{ $key }}" a11y-label="{{ $plus ? '+' : '' }}{{ number_format($amount) }} coins" class="h-[{{ $height }}] items-center">
    <row native:key="{{ $key }}-pill" class="ml-[{{ $reach }}] h-[{{ $height }}] pl-[{{ $size - $reach + Theme::SpaceSmall }}] pr-[14] items-center rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi">
        <text native:key="{{ $key }}-amount" font="{{ Theme::FontNumber }}" class="text-[{{ $type }}] {{ $plus ? 'text-theme-amber' : 'text-theme-cream' }}">{{ $plus ? '+' : '' }}{{ number_format($amount) }}</text>
    </row>
    <column native:key="{{ $key }}-coin-at" class="absolute left-0 top-[{{ (int) (($height - $size) / 2) }}]">
        <x-ui.coin :key="$key.'-coin'" :size="$size" />
    </column>
</row>
