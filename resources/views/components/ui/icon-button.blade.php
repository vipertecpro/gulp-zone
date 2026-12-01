{{--
    A round button with a Material icon, on the same face-and-lip as ui.button.
    <x-ui.icon-button key="settings" press="openSettings" icon="settings" label="Settings" />
--}}
@use('App\Ui\Theme')
@props(['key', 'press', 'icon', 'label', 'variant' => 'secondary', 'size' => 56])
@php
    [$face, $lip, $ink] = match ($variant) {
        'violet' => ['bg-theme-rim', 'bg-theme-rim-lip', Theme::Night],
        default => ['bg-theme-floor', 'bg-theme-floor-lip', Theme::Cream],
    };
@endphp
<column native:key="{{ $key }}" class="w-[{{ $size }}] h-[{{ $size + Theme::PressDrop }}]">
    <column native:key="{{ $key }}-lip" class="absolute top-[{{ Theme::PressDrop }}] left-0 w-[{{ $size }}] h-[{{ $size }}] rounded-full {{ $lip }}" />
    <pressable native:key="{{ $key }}-face" @press="{{ $press }}" press-translate-y="{{ Theme::PressDrop }}" press-opacity="0.86" a11y-label="{{ $label }}" class="absolute top-0 left-0 w-[{{ $size }}] h-[{{ $size }}] rounded-full {{ $face }} items-center justify-center">
        <icon native:key="{{ $key }}-icon" name="{{ $icon }}" size="{{ (int) round($size * 0.48) }}" color="{{ $ink }}" />
    </pressable>
</column>
