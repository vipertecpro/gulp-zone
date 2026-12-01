{{--
    Three stars, the middle one larger and higher, the outer two tipped out.
    Each won lands in its slot in turn (its Motion bar eases out past full
    size and back): amber on its darker outline with a cream glint. A star
    not won is a dark slot on a floor outline.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<row native:key="results-stars" class="w-full items-end justify-center gap-[{{ Theme::SpaceSmall }}]" a11y-label="{{ $summary->stars }} of 3 stars">
    @foreach ($stars as $number => $landing)
        @php
            $size = $number === 2 ? 76 : 58;
            $tilt = match ($number) { 1 => -12, 3 => 12, default => 0 };
        @endphp
        <column native:key="results-star-{{ $number }}" class="w-[{{ $size + 10 }}] h-[{{ $size + 10 }}] items-center justify-center {{ $number === 2 ? 'mb-[16]' : '' }}" rotate="{{ $tilt }}">
            <icon native:key="results-star-{{ $number }}-edge" name="star" size="{{ $size + 10 }}" color="{{ Theme::FloorHi }}" />
            <column native:key="results-star-{{ $number }}-slot" class="absolute inset-0 items-center justify-center">
                <icon native:key="results-star-{{ $number }}-slot-icon" name="star" size="{{ $size - 4 }}" color="{{ Theme::NightDeep }}" />
            </column>
            @if ($number <= $summary->stars)
                <column native:key="results-star-{{ $number }}-won" class="absolute inset-0 items-center justify-center" :scale="$landing->interpolate([0.0, 1.0], [0.2, 1.0])" :opacity="Motion::fadeIn($landing, 0.2)">
                    <icon native:key="results-star-{{ $number }}-lip" name="star" size="{{ $size + 10 }}" color="{{ Theme::AmberLip }}" />
                    <column native:key="results-star-{{ $number }}-face" class="absolute inset-0 items-center justify-center">
                        <icon native:key="results-star-{{ $number }}-icon" name="star" size="{{ $size - 2 }}" color="{{ Theme::Amber }}" />
                    </column>
                    <column native:key="results-star-{{ $number }}-glint" class="absolute top-[{{ (int) round($size * 0.36) }}] left-[{{ (int) round($size * 0.36) }}] w-[10] h-[10] rounded-full bg-theme-cream/80" />
                </column>
            @endif
        </column>
    @endforeach
</row>
