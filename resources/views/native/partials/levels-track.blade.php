{{-- A piece of the path's track between two cells: solid violet once lit, a dashed line before. --}}
<column native:key="{{ $key }}" class="flex-1 h-[{{ App\Ui\Theme::LevelNode }}] justify-center">
    @if ($lit)
        <column native:key="{{ $key }}-bar" class="w-full h-[6] rounded-full bg-theme-rim/70" />
    @else
        <row native:key="{{ $key }}-dashes" class="w-full h-[5] justify-between">
            @foreach ([1, 2, 3, 4] as $dash)
                <column native:key="{{ $key }}-dash-{{ $dash }}" class="w-[8] h-[5] rounded-full bg-theme-floor-hi" />
            @endforeach
        </row>
    @endif
</column>
