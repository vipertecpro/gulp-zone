{{--
    The score, top right, in a dark capsule so it reads over a bright
    street, with PTS beside it. It pops as a thing goes down (two nested
    scales, so it rests at 1 before and after), and the points just won float
    up from under it, larger the more they are worth, on a night outline.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@php
    $gainSize = match (true) {
        $gained >= 50 => 30,
        $gained >= 10 => 24,
        default => 18,
    };
@endphp
<column native:key="hud-score" class="w-[{{ Theme::HudSide }}] items-end">
    <column native:key="hud-score-rise" :scale="Motion::rise($pop['swallow'], 1.12)">
        <row native:key="hud-score-pill" class="h-[44] pl-[14] pr-[12] gap-[4] items-center rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi" :scale="Motion::settle($pop['swallow'], 1.12)">
            <text native:key="hud-score-value" font="{{ Theme::FontTitle }}" class="text-[24] text-theme-cream" a11y-label="Score {{ number_format($score) }}">{{ number_format($score) }}</text>
            <text native:key="hud-score-label" font="{{ Theme::FontTextStrong }}" class="text-[10] text-theme-dim tracking-wide">PTS</text>
        </row>
    </column>
    @if ($gained > 0)
        <column native:key="hud-gain" class="absolute top-[52] right-[{{ Theme::SpaceMedium }}] items-end" :opacity="Motion::fadeIn($pop['swallow'])" :translate-y="$pop['swallow']->interpolate([0.0, 1.0], [0.0, -30.0])">
            <column native:key="hud-gain-fade" :opacity="Motion::fadeOut($pop['swallow'])">
                <text native:key="hud-gain-outline" font="{{ Theme::FontTitle }}" text-outline="3" class="text-[{{ $gainSize }}] text-theme-night">+{{ number_format($gained) }}</text>
                <column native:key="hud-gain-face" class="absolute inset-0 items-center justify-center">
                    <text native:key="hud-gain-text" font="{{ Theme::FontTitle }}" class="text-[{{ $gainSize }}] text-theme-amber">+{{ number_format($gained) }}</text>
                </column>
            </column>
        </column>
    @endif
</column>
