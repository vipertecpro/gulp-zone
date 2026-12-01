{{--
    A chunky game button: a face on a darker lip. Pressed, the face drops
    onto the lip and darkens (native press feedback, no PHP round trip).
    Both layers are absolute: an absolute child draws over one in the flow,
    so the face comes last to sit on top.
    <x-ui.button key="play" press="play">PLAY</x-ui.button>
    variant: primary (amber), secondary (floor), violet; size: lg, md.
--}}
@use('App\Ui\Theme')
@props(['key', 'press', 'variant' => 'primary', 'size' => 'lg', 'label' => null])
@php
    [$face, $lip, $ink] = match ($variant) {
        'secondary' => ['bg-theme-floor', 'bg-theme-floor-lip', 'text-theme-cream'],
        'violet' => ['bg-theme-rim', 'bg-theme-rim-lip', 'text-theme-night'],
        default => ['bg-theme-amber', 'bg-theme-amber-lip', 'text-theme-night'],
    };
    $height = $size === 'lg' ? 72 : 52;
    $type = $size === 'lg' ? 34 : 22;
@endphp
<column native:key="{{ $key }}" class="w-full h-[{{ $height + Theme::PressDrop }}]">
    <column native:key="{{ $key }}-lip" class="absolute top-[{{ Theme::PressDrop }}] left-0 right-0 h-[{{ $height }}] rounded-[{{ Theme::RadiusButton }}] {{ $lip }}" />
    <pressable native:key="{{ $key }}-face" @press="{{ $press }}" press-translate-y="{{ Theme::PressDrop }}" press-opacity="0.86" a11y-label="{{ $label ?? trim(strip_tags((string) $slot)) }}" class="absolute top-0 left-0 right-0 h-[{{ $height }}] rounded-[{{ Theme::RadiusButton }}] {{ $face }} items-center justify-center">
        <text native:key="{{ $key }}-text" font="{{ Theme::FontNumber }}" class="text-[{{ $type }}] {{ $ink }} tracking-wide">{{ $slot }}</text>
    </pressable>
</column>
