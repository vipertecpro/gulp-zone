{{--
    A title on a ribbon: a violet (or, for a win, amber) face lit from the
    top on its darker lip, with a gloss band, the words in Lilita One in
    night ink. It fills the width it is given.
    <x-ui.ribbon key="results-title" tone="amber" :size="34">LEVEL CLEAR!</x-ui.ribbon>
--}}
@use('App\Ui\Theme')
@props(['key', 'tone' => 'rim', 'size' => 26, 'height' => Theme::Ribbon])
@php
    [$face, $lip, $edge] = $tone === 'amber'
        ? ['from-theme-amber-hi to-theme-amber', 'bg-theme-amber-lip', 'border-theme-amber-lip/60']
        : ['from-theme-rim-hi to-theme-rim', 'bg-theme-rim-lip', 'border-theme-rim-lip/60'];
@endphp
<column native:key="{{ $key }}" class="w-full h-[{{ $height + 4 }}]" a11y-label="{{ trim(strip_tags((string) $slot)) }}">
    <column native:key="{{ $key }}-lip" class="absolute top-[4] left-0 right-0 h-[{{ $height }}] rounded-[16] {{ $lip }}" />
    <column native:key="{{ $key }}-face" class="absolute top-0 left-0 right-0 h-[{{ $height }}] rounded-[16] bg-gradient-to-b {{ $face }} border-2 {{ $edge }} items-center justify-center">
        <column native:key="{{ $key }}-gloss" class="absolute top-[4] left-[10] right-[10] h-[{{ (int) round($height * 0.3) }}] rounded-[10] bg-gradient-to-b from-theme-cream/30 to-theme-cream/0" />
        <text native:key="{{ $key }}-text" font="{{ Theme::FontDisplay }}" class="text-[{{ $size }}] text-theme-night tracking-wide">{{ $slot }}</text>
    </column>
</column>
