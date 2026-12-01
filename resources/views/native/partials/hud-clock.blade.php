{{--
    The clock, top middle: what is left (Timed, Levels) or what has gone
    (Solo, with the things still standing under it). PHP sets the digits each
    second; in a countdown's last seconds it turns alert red and pulses on
    every tick, the pulse bound to the clock timer's own live value.
--}}
@use('App\Ui\Theme')
<column native:key="hud-clock" class="items-center gap-[{{ Theme::SpaceHair }}]">
    <row native:key="hud-clock-pill" class="h-[44] min-w-[108] px-[{{ Theme::SpaceLarge }}] items-center justify-center rounded-full bg-theme-night-deep/85 border-2 {{ $hurry ? 'border-theme-alert' : 'border-theme-floor-hi' }}" :scale="$hurry ? $pop['tick']->interpolate([0.7, 1.0], [1.0, 1.08]) : 1.0">
        <text native:key="hud-clock-time" font="{{ Theme::FontTitle }}" class="text-[28] {{ $hurry ? 'text-theme-alert' : 'text-theme-cream' }}" a11y-label="{{ $rules->countsUp ? 'Time' : 'Time left' }} {{ $clock }}">{{ $clock }}</text>
    </row>
    @if ($rules->endsWhenCleared && $goal === null)
        <text native:key="hud-left" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-cream/90 px-[10] py-[2] rounded-full bg-theme-night-deep/70 tracking-wide">{{ number_format($left) }} LEFT</text>
    @endif
</column>
