{{--
    The clock, top middle: what is left (Timed) or what has gone (Solo, with
    the things still standing under it). PHP sets the digits each second; in
    a countdown's last seconds it turns amber and pulses on every tick, the
    pulse bound to the clock timer's own live value.
--}}
@use('App\Ui\Theme')
<column native:key="hud-clock" class="items-center gap-[4]">
    <row native:key="hud-clock-pill" class="h-[48] px-[{{ Theme::SpaceLarge }}] gap-[6] items-center rounded-full bg-theme-night/75 border {{ $hurry ? 'border-theme-amber' : 'border-theme-rim/40' }}" :scale="$hurry ? $pop['tick']->interpolate([0.75, 1.0], [1.0, 1.14]) : 1.0">
        <icon native:key="hud-clock-icon" name="{{ $rules->countsUp ? 'timer' : 'hourglass_bottom' }}" size="20" color="{{ $hurry ? Theme::Amber : Theme::Dim }}" />
        <text native:key="hud-clock-time" font="{{ Theme::FontNumber }}" class="text-[28] {{ $hurry ? 'text-theme-amber' : 'text-theme-cream' }}" a11y-label="{{ $rules->countsUp ? 'Time' : 'Time left' }} {{ $clock }}">{{ $clock }}</text>
    </row>
    @if ($rules->endsWhenCleared && $goal === null)
        <text native:key="hud-left" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-cream/90 px-[10] py-[2] rounded-full bg-theme-night/60 tracking-wide">{{ number_format($left) }} LEFT</text>
    @endif
</column>
