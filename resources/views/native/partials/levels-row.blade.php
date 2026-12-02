{{--
    One row of the path: up to three levels joined by the track (an empty
    slot keeps a short last row on its side), with the climb from the row
    below drawn over it on the side the path turns. Track pieces are solid
    violet once the level they lead to is open, a dashed line before. The
    top row's empty slot beside the last level holds the trophy at the
    path's end, so every row is full: dim, and gold once every level is
    cleared.
--}}
@use('App\Game\NodeState')
@use('App\Ui\Theme')
@php
    $goal = null;
    $last = $index === 0 ? collect($row['nodes'])->filter()->sortByDesc('number')->keys()->first() : null;
    if (is_int($last)) {
        foreach ([$last - 1, $last + 1] as $slot) {
            if (array_key_exists($slot, $row['nodes']) && $row['nodes'][$slot] === null) {
                $goal = $slot;
                break;
            }
        }
    }
    $cleared = $next === null;
@endphp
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
                @include('native.partials.levels-track', ['key' => 'levels-track-'.$node->number.'-'.$before->number, 'lit' => $later->state !== NodeState::Locked])
            @elseif ($goal !== null && ($goal === $position || $goal === $position - 1) && ($node ?? $before) !== null)
                @include('native.partials.levels-track', ['key' => 'levels-track-goal', 'lit' => $cleared])
            @else
                <column native:key="levels-gap-{{ $index }}-{{ $position }}" class="flex-1" />
            @endif
        @endif
        @if ($node !== null)
            @include('native.partials.levels-node', ['node' => $node])
        @elseif ($position === $goal)
            <column native:key="levels-goal" class="w-[{{ Theme::LevelCell }}] h-[{{ Theme::LevelNode + Theme::LevelStars }}] items-center" a11y-label="The end of the path: {{ $stars }} of {{ $most }} stars">
                <column native:key="levels-goal-at" class="w-[{{ Theme::LevelLocked }}] h-[{{ Theme::LevelLocked + 3 }}] mt-[{{ (int) ((Theme::LevelNode - Theme::LevelLocked) / 2) }}]">
                    <column native:key="levels-goal-lip" class="absolute top-[3] left-0 w-[{{ Theme::LevelLocked }}] h-[{{ Theme::LevelLocked }}] rounded-full {{ $cleared ? 'bg-theme-amber-lip' : 'bg-theme-floor-lip' }}" />
                    <column native:key="levels-goal-face" class="absolute top-0 left-0 w-[{{ Theme::LevelLocked }}] h-[{{ Theme::LevelLocked }}] rounded-full border-2 items-center justify-center {{ $cleared ? 'bg-gradient-to-b from-theme-amber-hi to-theme-amber border-theme-amber-lip/60' : 'bg-theme-floor border-theme-floor-hi' }}">
                        <icon native:key="levels-goal-icon" name="emoji_events" size="28" color="{{ $cleared ? Theme::Night : Theme::Dim }}" />
                    </column>
                </column>
            </column>
        @else
            <column native:key="levels-empty-{{ $index }}-{{ $position }}" class="w-[{{ Theme::LevelCell }}]" />
        @endif
    @endforeach
</row>
