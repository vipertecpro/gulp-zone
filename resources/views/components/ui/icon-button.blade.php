{{--
    A round (or square) button with a Material icon or a picture, on the same
    lip, face, outline and gloss as ui.button, with an optional caption under
    it and an optional badge on its corner.
    <x-ui.icon-button key="settings" press="openSettings" icon="settings" label="Settings" />
    <x-ui.icon-button key="skins" press="openSkins" image="img/skins/violet-rim.webp" label="Skins" caption="Skins" badge="!" />
    variant: secondary (floor), violet, alert (the close X); shape: circle, square.
--}}
@use('App\Ui\Theme')
@props(['key', 'press', 'icon' => null, 'image' => null, 'label', 'variant' => 'secondary', 'size' => 52, 'shape' => 'circle', 'caption' => null, 'badge' => null])
@php
    [$hi, $base, $lip, $edge, $ink] = match ($variant) {
        'violet' => ['from-theme-rim-hi', 'to-theme-rim', 'bg-theme-rim-lip', 'border-theme-rim-lip/60', Theme::Night],
        'alert' => ['from-theme-alert', 'to-theme-alert', 'bg-theme-alert-lip', 'border-theme-night/40', Theme::Cream],
        default => ['from-theme-floor-hi', 'to-theme-floor', 'bg-theme-floor-lip', 'border-theme-rim/35', Theme::Cream],
    };
    $round = $shape === 'circle' ? 'rounded-full' : 'rounded-['.Theme::RadiusSquare.']';
    $drop = $variant === 'alert' ? 3 : Theme::PressDrop;
@endphp
<column native:key="{{ $key }}" class="w-[{{ $caption !== null ? max($size, 72) : $size }}] items-center gap-[{{ Theme::SpaceHair }}]">
    <column native:key="{{ $key }}-button" class="w-[{{ $size }}] h-[{{ $size + $drop }}]">
        <column native:key="{{ $key }}-lip" class="absolute top-[{{ $drop }}] left-0 w-[{{ $size }}] h-[{{ $size }}] {{ $round }} {{ $lip }}" />
        <pressable native:key="{{ $key }}-face" @press="{{ $press }}" press-translate-y="{{ $drop }}" press-scale="0.95" press-opacity="1" a11y-label="{{ $label }}{{ $badge !== null ? ', new' : '' }}" class="absolute top-0 left-0 w-[{{ $size }}] h-[{{ $size }}] {{ $round }} bg-gradient-to-b {{ $hi }} {{ $base }} border-2 {{ $edge }} items-center justify-center">
            <column native:key="{{ $key }}-gloss" class="absolute top-[4] left-[{{ (int) round($size * 0.2) }}] right-[{{ (int) round($size * 0.2) }}] h-[{{ (int) round($size * 0.32) }}] rounded-full bg-gradient-to-b from-theme-cream/30 to-theme-cream/0" />
            @if ($image !== null)
                <image native:key="{{ $key }}-image" src="{{ $image }}" fit="contain" class="w-[{{ (int) round($size * 0.78) }}] h-[{{ (int) round($size * 0.78) }}]" />
            @else
                <icon native:key="{{ $key }}-icon" name="{{ $icon }}" size="{{ (int) round($size * 0.5) }}" color="{{ $ink }}" />
            @endif
        </pressable>
        @if ($badge !== null)
            <column native:key="{{ $key }}-badge-at" class="absolute -top-[6] -right-[6] w-[22] h-[22]">
                <x-ui.badge :key="$key.'-badge'">{{ $badge }}</x-ui.badge>
            </column>
        @endif
    </column>
    @if ($caption !== null)
        <text native:key="{{ $key }}-caption" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-cream">{{ $caption }}</text>
    @endif
</column>
