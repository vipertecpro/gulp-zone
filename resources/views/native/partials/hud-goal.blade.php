{{--
    Levels mode's goal, under the size bar: the level's number, what it asks,
    a bar of how far the round has come, and the share eaten, the size or
    what the landmark needs. PHP re-draws it as things go down.
--}}
@use('App\Ui\Theme')
<row native:key="hud-goal" class="w-full items-center gap-[{{ Theme::SpaceSmall }}] h-[40] pl-[4] pr-[{{ Theme::SpaceMedium }}] rounded-full bg-theme-night/70 border {{ $goalProgress >= 1.0 ? 'border-theme-amber' : 'border-theme-rim/30' }}" a11y-label="Level {{ $number }}: {{ $goal->sentence() }}, {{ $goalStatus }}">
    <column native:key="hud-goal-badge" class="w-[32] h-[32] rounded-full items-center justify-center {{ $goalProgress >= 1.0 ? 'bg-theme-amber' : 'bg-theme-rim' }}">
        <text native:key="hud-goal-number" font="{{ Theme::FontNumber }}" class="text-[16] text-theme-night">{{ $number }}</text>
    </column>
    <column native:key="hud-goal-body" class="flex-1 gap-[3]">
        <text native:key="hud-goal-text" font="{{ Theme::FontTextStrong }}" class="text-[13] text-theme-cream" max-lines="1">{{ $goal->sentence() }}</text>
        <progress-bar native:key="hud-goal-bar" class="w-full" :value="$goalProgress" :color="$goalProgress >= 1.0 ? Theme::Amber : Theme::Rim" :track-color="Theme::Floor" />
    </column>
    <text native:key="hud-goal-status" font="{{ Theme::FontNumber }}" class="text-[15] {{ $goalProgress >= 1.0 ? 'text-theme-amber' : 'text-theme-cream' }}">{{ $goalStatus }}</text>
</row>
