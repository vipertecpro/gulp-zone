{{--
    A word that pops over the round (GO!, TIME'S UP!): Baloo 2 in amber on a
    violet outline, growing in from 40% and fading up as its Motion bar runs.
    Hidden before the bar starts, so it can sit in the HUD from the first frame.
    <x-ui.banner key="go" :bar="$pop['go']">GO!</x-ui.banner>
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@props(['key', 'bar', 'size' => 88])
<column native:key="{{ $key }}" class="items-center" rotate="-4" :scale="$bar->interpolate([0.0, 1.0], [0.4, 1.0])" :opacity="Motion::fadeIn($bar, 0.2)" a11y-label="{{ trim(strip_tags((string) $slot)) }}">
    <text native:key="{{ $key }}-size" font="{{ Theme::FontTitle }}" opacity="0" class="text-[{{ $size }}] text-theme-night">{{ $slot }}</text>
    <column native:key="{{ $key }}-rim" class="absolute inset-0 items-center justify-center">
        <text native:key="{{ $key }}-rim-text" font="{{ Theme::FontTitle }}" text-outline="9" class="text-[{{ $size }}] text-theme-rim">{{ $slot }}</text>
    </column>
    <column native:key="{{ $key }}-face" class="absolute inset-0 items-center justify-center">
        <text native:key="{{ $key }}-face-text" font="{{ Theme::FontTitle }}" class="text-[{{ $size }}] text-theme-amber">{{ $slot }}</text>
    </column>
</column>
