{{--
    A word that pops over the round (GO!, TIME'S UP!): Lilita One in cream on
    a violet outline and glow, on a strip that fades out to both sides
    (alert red for a warning), growing in from 40% and fading up as its
    Motion bar runs. Hidden before the bar starts, so it can sit in the HUD
    from the first frame.
    <x-ui.banner key="go" :bar="$pop['go']">GO!</x-ui.banner>
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@props(['key', 'bar', 'size' => 64, 'tone' => 'rim'])
@php
    $strip = $tone === 'alert' ? 'via-theme-alert/55' : 'via-theme-rim/55';
@endphp
<column native:key="{{ $key }}" class="w-full items-center justify-center" :scale="$bar->interpolate([0.0, 1.0], [0.4, 1.0])" :opacity="Motion::fadeIn($bar, 0.2)" a11y-label="{{ trim(strip_tags((string) $slot)) }}">
    <column native:key="{{ $key }}-word" class="items-center py-[{{ Theme::SpaceMedium }}]" rotate="-4">
        <text native:key="{{ $key }}-size" font="{{ Theme::FontDisplay }}" opacity="0" class="text-[{{ $size }}] text-theme-night">{{ $slot }}</text>
    </column>
    <column native:key="{{ $key }}-strip" class="absolute top-0 bottom-0 left-0 right-0 bg-gradient-to-r from-theme-rim/0 {{ $strip }} to-theme-rim/0" />
    <column native:key="{{ $key }}-glow" class="absolute top-0 bottom-0 left-0 right-0 items-center justify-center blur-[18px]" rotate="-4">
        <text native:key="{{ $key }}-glow-text" font="{{ Theme::FontDisplay }}" class="text-[{{ $size }}] text-theme-rim">{{ $slot }}</text>
    </column>
    <column native:key="{{ $key }}-rim" class="absolute top-0 bottom-0 left-0 right-0 items-center justify-center" rotate="-4">
        <text native:key="{{ $key }}-rim-text" font="{{ Theme::FontDisplay }}" text-outline="8" class="text-[{{ $size }}] text-theme-rim-lip">{{ $slot }}</text>
    </column>
    <column native:key="{{ $key }}-face" class="absolute top-0 bottom-0 left-0 right-0 items-center justify-center" rotate="-4">
        <text native:key="{{ $key }}-face-text" font="{{ Theme::FontDisplay }}" class="text-[{{ $size }}] text-theme-cream">{{ $slot }}</text>
    </column>
</column>
