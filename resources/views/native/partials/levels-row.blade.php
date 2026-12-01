{{--
    One row of the path: up to three levels joined by the track (an empty
    slot keeps a short last row on its side), with the climb from the row
    below drawn over it on the side the path turns. Track pieces are solid
    violet once the level they lead to is open, a dashed line before.
--}}
@use('App\Game\NodeState')
@use('App\Ui\Theme')
@if ($row['climb'] !== null)
    <row native:key="levels-climb-{{ $index }}" class="w-full h-[30] {{ $row['climb'] === 'right' ? 'justify-end' : 'justify-start' }}">
        <column native:key="levels-climb-{{ $index }}-cell" class="w-[{{ Theme::LevelCell }}] h-full items-center">
            @if ($row['lit'])
                <column native:key="levels-climb-{{ $index }}-bar" class="w-[6] h-full rounded-full bg-theme-rim/70" />
            @else
                <column native:key="levels-climb-{{ $index }}-dashes" class="w-[5] h-full justify-between">
                    @foreach ([1, 2, 3] as $dash)
                        <column native:key="levels-climb-{{ $index }}-dash-{{ $dash }}" class="w-[5] h-[6] rounded-full bg-theme-floor-hi" />
                    @endforeach
                </column>
            @endif
        </column>
    </row>
@endif
<row native:key="levels-row-{{ $index }}" class="w-full items-start">
    @foreach ($row['nodes'] as $position => $node)
        @php
            $before = $position > 0 ? $row['nodes'][$position - 1] : null;
        @endphp
        @if ($position > 0)
            @if ($node !== null && $before !== null)
                @php
                    $later = $node->number > $before->number ? $node : $before;
                @endphp
                <column native:key="levels-track-{{ $node->number }}-{{ $before->number }}" class="flex-1 h-[{{ Theme::LevelNode }}] justify-center">
                    @if ($later->state !== NodeState::Locked)
                        <column native:key="levels-track-{{ $node->number }}-{{ $before->number }}-bar" class="w-full h-[6] rounded-full bg-theme-rim/70" />
                    @else
                        <row native:key="levels-track-{{ $node->number }}-{{ $before->number }}-dashes" class="w-full h-[5] justify-between">
                            @foreach ([1, 2, 3, 4] as $dash)
                                <column native:key="levels-track-{{ $node->number }}-{{ $before->number }}-dash-{{ $dash }}" class="w-[8] h-[5] rounded-full bg-theme-floor-hi" />
                            @endforeach
                        </row>
                    @endif
                </column>
            @else
                <column native:key="levels-gap-{{ $index }}-{{ $position }}" class="flex-1" />
            @endif
        @endif
        @if ($node !== null)
            @include('native.partials.levels-node', ['node' => $node])
        @else
            <column native:key="levels-empty-{{ $index }}-{{ $position }}" class="w-[{{ Theme::LevelCell }}]" />
        @endif
    @endforeach
</row>
