{{--
    A chunky game button, layered bottom to top: a soft glow (the screen's one
    main action only), the lip (the face's hue, darker), the face (a gradient
    lit from the top, a darker outline), a gloss band over its top, and the
    label in Lilita One. Pressed, the face drops onto the lip and squashes a
    little (native press feedback, no PHP round trip). Every layer is
    absolute: an absolute child draws over one in the flow, so the face comes
    last to sit on top.
    <x-ui.button key="play" press="play" :hero="true" sub="Timed">PLAY</x-ui.button>
    variant: primary (amber), violet, secondary (floor); size: lg, md;
    disabled: drawn as secondary, faded, and not pressable. hero: the glow
    and an idle pulse, for the one next action on Home and Results.
--}}
@use('App\Ui\Theme')
@props(['key', 'press' => null, 'variant' => 'primary', 'size' => 'lg', 'label' => null, 'sub' => null, 'icon' => null, 'hero' => false, 'disabled' => false])
@php
    $variant = $disabled ? 'secondary' : $variant;
    [$hi, $base, $lip, $edge, $ink, $glyph] = match ($variant) {
        'secondary' => ['from-theme-floor-hi', 'via-theme-floor to-theme-floor', 'bg-theme-floor-lip', 'border-theme-rim/35', 'text-theme-cream', Theme::Cream],
        'violet' => ['from-theme-rim-hi', 'via-theme-rim to-theme-rim', 'bg-theme-rim-lip', 'border-theme-rim-lip/60', 'text-theme-night', Theme::Night],
        default => ['from-theme-amber-hi', 'via-theme-amber to-theme-amber', 'bg-theme-amber-lip', 'border-theme-amber-lip/60', 'text-theme-night', Theme::Night],
    };
    $large = $size === 'lg';
    $height = $large ? Theme::ButtonLarge : Theme::ButtonMedium;
    $drop = $large ? Theme::PressDropLarge : Theme::PressDrop;
    $radius = $large ? Theme::RadiusButton : Theme::RadiusButtonMedium;
    $type = $large ? ($sub !== null ? 30 : 32) : 22;
    $gloss = $large ? 26 : 18;
    $pulse = $hero && ! $disabled;
    $said = $label ?? trim(strip_tags((string) $slot)).($sub !== null ? ', '.$sub : '');
@endphp
<column native:key="{{ $key }}" class="w-full h-[{{ $height + $drop }}]" scale="{{ $pulse ? 1.035 : 1 }}" animate-duration="{{ $pulse ? 1100 : 0 }}" animate-delay="{{ $pulse ? 2500 : 0 }}" animate-easing="ease-in-out" animate-loop="{{ $pulse ? 'true' : 'false' }}">
    @if ($pulse)
        <column native:key="{{ $key }}-glow" class="absolute -top-[6] -left-[6] -right-[6] h-[{{ $height + $drop + 12 }}] rounded-[{{ $radius + 6 }}] bg-theme-amber/20 blur-[12px]" />
    @endif
    <column native:key="{{ $key }}-lip" class="absolute top-[{{ $drop }}] left-0 right-0 h-[{{ $height }}] rounded-[{{ $radius }}] {{ $lip }}" />
    @php
        $inside = ['key' => $key, 'large' => $large, 'gloss' => $gloss, 'radius' => $radius, 'icon' => $icon, 'glyph' => $glyph, 'type' => $type, 'ink' => $ink, 'sub' => $sub, 'subInk' => $variant === 'secondary' ? 'text-theme-dim' : 'text-theme-night/70', 'words' => (string) $slot];
    @endphp
    @if ($disabled || $press === null)
        <column native:key="{{ $key }}-face" a11y-label="{{ $said }}{{ $disabled ? ', not available' : '' }}" opacity="{{ $disabled ? '0.55' : '1' }}" class="absolute top-0 left-0 right-0 h-[{{ $height }}] rounded-[{{ $radius }}] bg-gradient-to-b {{ $hi }} {{ $base }} border-2 {{ $edge }} items-center justify-center">
            @include('components.ui.button-face', $inside)
        </column>
    @else
        <pressable native:key="{{ $key }}-face" @press="{{ $press }}" press-translate-y="{{ $drop }}" press-scale="0.97" press-opacity="1" a11y-label="{{ $said }}" class="absolute top-0 left-0 right-0 h-[{{ $height }}] rounded-[{{ $radius }}] bg-gradient-to-b {{ $hi }} {{ $base }} border-2 {{ $edge }} items-center justify-center">
            @include('components.ui.button-face', $inside)
        </pressable>
    @endif
</column>
