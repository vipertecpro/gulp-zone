{{--
    One level on the path, every layer placed in its cell round the same
    middle: cleared (a violet button with its number, its stars on a plate
    under it), the next to play (larger and amber, in a breathing ring on an
    amber glow, with the player's hole skin bobbing over it, popping in as
    the path shows) or locked (a small dark button with a padlock).
--}}
@use('App\Game\NodeState')
@use('App\Ui\Theme')
@php
    $locked = $node->state === NodeState::Locked;
    [$size, $lip, $face, $lipColour, $ink, $type] = match (true) {
        $locked => [Theme::LevelLocked, 3, 'bg-theme-floor border-2 border-theme-floor-hi', 'bg-theme-floor-lip', Theme::Dim, 24],
        $node->current => [Theme::LevelNode, 5, 'bg-gradient-to-b from-theme-amber-hi to-theme-amber border-2 border-theme-amber-lip/60', 'bg-theme-amber-lip', Theme::Night, 30],
        default => [Theme::LevelDone, 4, 'bg-gradient-to-b from-theme-rim-hi to-theme-rim border-2 border-theme-rim-lip/60', 'bg-theme-rim-lip', Theme::Night, 24],
    };
    $middle = (int) (Theme::LevelNode / 2);
    $top = $middle - (int) ($size / 2);
    $left = (int) ((Theme::LevelCell - $size) / 2);
    $ring = Theme::LevelNode + 16;
    $label = 'Level '.$node->number.', '.$names[$node->level].', '.($locked ? 'locked' : ($node->stars > 0 ? $node->stars.' of 3 stars' : ($node->current ? 'next to play' : 'open')));
@endphp
<column native:key="levels-node-{{ $node->number }}" class="w-[{{ Theme::LevelCell }}] h-[{{ Theme::LevelNode + Theme::LevelStars }}]" :scale="$node->current ? $pop->interpolate([0.0, 1.0], [0.6, 1.0]) : 1.0">
    @if ($node->current)
        <column native:key="levels-node-{{ $node->number }}-ring" class="absolute top-[{{ $middle - (int) ($ring / 2) }}] left-[{{ (int) ((Theme::LevelCell - $ring) / 2) }}] w-[{{ $ring }}] h-[{{ $ring }}] rounded-full border-4 border-theme-amber/70" scale="1.12" animate-duration="1200" animate-easing="ease-in-out" animate-loop="true" />
    @endif
    <column native:key="levels-node-{{ $node->number }}-lip" class="absolute top-[{{ $top + $lip }}] left-[{{ $left }}] w-[{{ $size }}] h-[{{ $size }}] rounded-full {{ $lipColour }}" />
    <pressable native:key="levels-node-{{ $node->number }}-face" @press="pick('{{ $node->level }}')" press-translate-y="{{ $lip }}" press-scale="0.95" press-opacity="1" a11y-label="{{ $label }}" class="absolute top-[{{ $top }}] left-[{{ $left }}] w-[{{ $size }}] h-[{{ $size }}] rounded-full {{ $face }} items-center justify-center">
        @if (! $locked)
            <column native:key="levels-node-{{ $node->number }}-gloss" class="absolute top-[4] left-[{{ (int) round($size * 0.22) }}] right-[{{ (int) round($size * 0.22) }}] h-[{{ (int) round($size * 0.3) }}] rounded-full bg-gradient-to-b from-theme-cream/35 to-theme-cream/0" />
        @endif
        @if ($locked)
            <icon native:key="levels-node-{{ $node->number }}-lock" name="lock" size="22" color="{{ $ink }}" />
        @else
            <text native:key="levels-node-{{ $node->number }}-number" font="{{ $node->current ? Theme::FontTitle : Theme::FontNumber }}" class="text-[{{ $type }}]" color="{{ $ink }}">{{ $node->number }}</text>
        @endif
    </pressable>
    @if (! $locked && ! $node->current)
        <row native:key="levels-node-{{ $node->number }}-plate" class="absolute bottom-0 left-0 right-0 justify-center">
            <row native:key="levels-node-{{ $node->number }}-stars" class="w-[56] h-[20] gap-[1] items-center justify-center rounded-full bg-theme-night-deep/90 border border-theme-floor-hi">
                @foreach ([1, 2, 3] as $star)
                    <icon native:key="levels-node-{{ $node->number }}-star-{{ $star }}" name="star" size="14" color="{{ $star <= $node->stars ? Theme::Amber : Theme::FloorHi }}" />
                @endforeach
            </row>
        </row>
    @endif
    @if ($node->current)
        <row native:key="levels-node-{{ $node->number }}-pin" class="absolute -top-[22] left-0 right-0 justify-center" translate-y="-5" animate-duration="900" animate-easing="ease-in-out" animate-loop="true">
            <image native:key="levels-node-{{ $node->number }}-skin" src="{{ $skin->picture() }}" fit="contain" class="w-[34] h-[34]" />
        </row>
    @endif
</column>
