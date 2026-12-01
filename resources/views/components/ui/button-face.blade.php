{{-- What sits on a ui.button's face: the gloss band, an icon, the label and its small second line. Included by ui.button. --}}
@use('App\Ui\Theme')
<column native:key="{{ $key }}-gloss" class="absolute top-[5] left-[12] right-[12] h-[{{ $gloss }}] rounded-[{{ $radius - 6 }}] bg-gradient-to-b from-theme-cream/35 to-theme-cream/0" />
<row native:key="{{ $key }}-label" class="items-center gap-[{{ Theme::SpaceSmall }}]">
    @if ($icon !== null)
        <icon native:key="{{ $key }}-icon" name="{{ $icon }}" size="{{ $large ? 28 : 22 }}" color="{{ $glyph }}" />
    @endif
    <column native:key="{{ $key }}-words" class="items-center">
        <text native:key="{{ $key }}-text" font="{{ Theme::FontDisplay }}" class="text-[{{ $type }}] {{ $ink }} tracking-wide">{{ $words }}</text>
        @if ($sub !== null)
            <text native:key="{{ $key }}-sub" font="{{ Theme::FontTextStrong }}" class="text-[13] {{ $subInk }}">{{ $sub }}</text>
        @endif
    </column>
</row>
