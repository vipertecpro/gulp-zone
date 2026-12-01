{{--
    A number the engine counts: for each place, ten glyphs stacked in one
    slot, each shown while Live::digits() says that place is that glyph
    (leading zeros stay hidden). PHP never sees the number change. An
    invisible 0 sizes each slot; the glyphs are absolute over it.
    <x-ui.digits key="results-score" :digits="$score" :size="56" />
--}}
@use('App\Ui\Theme')
@props(['key', 'digits', 'size' => 48, 'ink' => 'text-theme-cream'])
<row native:key="{{ $key }}" class="items-center justify-center">
    @for ($place = count($digits) - 1; $place >= 0; $place--)
        <column native:key="{{ $key }}-{{ $place }}" class="items-center justify-center">
            <text native:key="{{ $key }}-{{ $place }}-size" font="{{ Theme::FontNumber }}" opacity="0" class="text-[{{ $size }}] {{ $ink }}">0</text>
            @foreach ($digits[$place] as $glyph => $shown)
                <column native:key="{{ $key }}-{{ $place }}-{{ $glyph }}" class="absolute inset-0 items-center justify-center" :opacity="$shown">
                    <text native:key="{{ $key }}-{{ $place }}-{{ $glyph }}-text" font="{{ Theme::FontNumber }}" class="text-[{{ $size }}] {{ $ink }}">{{ $glyph }}</text>
                </column>
            @endforeach
        </column>
    @endfor
</row>
