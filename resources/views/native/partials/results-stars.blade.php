{{-- Three star slots, the middle one larger; each star earned lands in its slot in turn (its Motion bar eases out past full size and back). --}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<row native:key="results-stars" class="w-full items-end justify-center gap-[{{ Theme::SpaceMedium }}]" a11y-label="{{ $summary->stars }} of 3 stars">
    @foreach ($stars as $number => $landing)
        @php
            $size = $number === 2 ? 84 : 64;
        @endphp
        <column native:key="results-star-{{ $number }}" class="w-[{{ $size }}] h-[{{ $size }}] items-center justify-center {{ $number === 2 ? '' : 'mb-[6]' }}">
            <icon native:key="results-star-{{ $number }}-slot" name="star" size="{{ $size }}" color="{{ Theme::FloorLip }}" />
            @if ($number <= $summary->stars)
                <column native:key="results-star-{{ $number }}-won" class="absolute inset-0 items-center justify-center" :scale="$landing->interpolate([0.0, 1.0], [0.2, 1.0])" :opacity="Motion::fadeIn($landing, 0.2)">
                    <icon native:key="results-star-{{ $number }}-icon" name="star" size="{{ $size }}" color="{{ Theme::Amber }}" />
                </column>
            @endif
        </column>
    @endforeach
</row>
