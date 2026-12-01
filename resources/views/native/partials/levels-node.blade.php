{{--
    One level on the path: locked (a padlock on the floor colour), open
    (violet, its number), cleared (violet, its stars lit on a plate under it)
    or the next to play (amber in a glowing ring, popping in as the path
    shows). The plate hangs over the ring's foot, so the track climbing from
    it runs on unbroken.
--}}
@use('App\Game\NodeState')
@use('App\Ui\Theme')
@php
    $locked = $node->state === NodeState::Locked;
    [$face, $ink] = match (true) {
        $locked => ['bg-theme-floor border-[3] border-theme-floor-lip', Theme::Dim],
        $node->current => ['bg-theme-amber border-[3] border-theme-amber-lip', Theme::Night],
        default => ['bg-theme-rim border-[3] border-theme-rim-lip', Theme::Night],
    };
    $label = 'Level '.$node->number.', '.$names[$node->level].', '.($locked ? 'locked' : ($node->stars > 0 ? $node->stars.' of 3 stars' : ($node->current ? 'next to play' : 'open')));
@endphp
<column native:key="levels-node-{{ $node->number }}" class="w-[{{ Theme::LevelCell }}] h-[{{ Theme::LevelNode + Theme::LevelStars }}] items-center">
    <column native:key="levels-node-{{ $node->number }}-ring" class="w-[{{ Theme::LevelNode }}] h-[{{ Theme::LevelNode }}] items-center justify-center rounded-full {{ $node->current ? 'bg-theme-amber/25' : '' }}" :scale="$node->current ? $pop->interpolate([0.0, 1.0], [0.6, 1.0]) : 1.0">
        <pressable native:key="levels-node-{{ $node->number }}-face" @press="pick('{{ $node->level }}')" press-scale="0.9" press-opacity="0.85" a11y-label="{{ $label }}" class="w-[{{ Theme::LevelNode - 12 }}] h-[{{ Theme::LevelNode - 12 }}] rounded-full {{ $face }} items-center justify-center">
            @if ($locked)
                <icon native:key="levels-node-{{ $node->number }}-lock" name="lock" size="26" color="{{ $ink }}" />
            @else
                <text native:key="levels-node-{{ $node->number }}-number" font="{{ Theme::FontNumber }}" class="text-[28]" color="{{ $ink }}">{{ $node->number }}</text>
            @endif
        </pressable>
    </column>
    @if (! $locked)
        <row native:key="levels-node-{{ $node->number }}-plate" class="absolute bottom-0 left-0 right-0 justify-center">
            <row native:key="levels-node-{{ $node->number }}-stars" class="h-[{{ Theme::LevelStars * 2 }}] px-[6] gap-[1] items-center rounded-full bg-theme-night border border-theme-floor">
                @foreach ([1, 2, 3] as $star)
                    <icon native:key="levels-node-{{ $node->number }}-star-{{ $star }}" name="star" size="16" color="{{ $star <= $node->stars ? Theme::Amber : Theme::Floor }}" />
                @endforeach
            </row>
        </row>
    @endif
</column>
