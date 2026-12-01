{{--
    Levels mode's goal, under the size bar: the level's number, what it asks,
    a bar of how far the round has come, and the share eaten, the size or
    what the landmark needs. It turns violet once the goal is met. PHP
    re-draws it as things go down.
--}}
@use('App\Ui\Theme')
@php
    $met = $goalProgress >= 1.0;
@endphp
<row native:key="hud-goal" class="w-full h-[40] pl-[4] pr-[{{ Theme::SpaceMedium }}] gap-[{{ Theme::SpaceSmall }}] items-center rounded-full border-2 {{ $met ? 'bg-gradient-to-b from-theme-rim-hi to-theme-rim border-theme-rim-lip' : 'bg-theme-night-deep/85 border-theme-floor-hi' }}" a11y-label="Level {{ $number }}: {{ $goal->sentence() }}, {{ $goalStatus }}">
    <column native:key="hud-goal-badge" class="w-[28] h-[28] rounded-full items-center justify-center {{ $met ? 'bg-theme-night' : 'bg-gradient-to-b from-theme-rim-hi to-theme-rim' }}">
        @if ($met)
            <icon native:key="hud-goal-tick" name="check" size="18" color="{{ Theme::Rim }}" />
        @else
            <text native:key="hud-goal-number" font="{{ Theme::FontNumber }}" class="text-[15] text-theme-night">{{ $number }}</text>
        @endif
    </column>
    <column native:key="hud-goal-body" class="flex-1 gap-[3]">
        <text native:key="hud-goal-text" font="{{ Theme::FontTextStrong }}" class="text-[13] {{ $met ? 'text-theme-night' : 'text-theme-cream' }}" max-lines="1">{{ $goal->sentence() }}</text>
        <row native:key="hud-goal-track" class="w-full h-[6] rounded-full {{ $met ? 'bg-theme-night/30' : 'bg-theme-floor' }}">
            @if ($goalProgress > 0.0)
                <column native:key="hud-goal-fill" class="w-[{{ max(4, min(100, (int) round($goalProgress * 100))) }}%] h-full rounded-full {{ $met ? 'bg-theme-night' : 'bg-theme-rim' }}" />
            @endif
        </row>
    </column>
    <text native:key="hud-goal-status" font="{{ Theme::FontNumber }}" class="text-[15] {{ $met ? 'text-theme-night' : 'text-theme-cream' }}">{{ $goalStatus }}</text>
</row>
