{{--
    The score, top left. It pops as a thing goes down (two nested scales, so
    it rests at 1 before and after), the points just won float up off it, and
    the combo under it pops at each step and fades as its window runs out
    (laid under the size bar, so it never pushes the HUD about).
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<column native:key="hud-score" class="w-[{{ Theme::HudSide }}] gap-[6]">
    <column native:key="hud-score-card" class="items-start px-[12] pt-[4] pb-[2] rounded-[16] bg-theme-night/70">
        <text native:key="hud-score-label" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-dim tracking-wide">SCORE</text>
        <column native:key="hud-score-rise" :scale="Motion::rise($pop['swallow'], 1.16)">
            <column native:key="hud-score-settle" :scale="Motion::settle($pop['swallow'], 1.16)">
                <text native:key="hud-score-value" font="{{ Theme::FontNumber }}" class="text-[28] text-theme-cream" a11y-label="Score {{ number_format($score) }}">{{ number_format($score) }}</text>
            </column>
        </column>
    </column>
    @if ($gained > 0)
        <column native:key="hud-gain" class="absolute top-[18] left-[{{ Theme::HudGainLeft }}]" :opacity="Motion::fadeIn($pop['swallow'])" :translate-y="$pop['swallow']->interpolate([0.0, 1.0], [0.0, -26.0])">
            <text native:key="hud-gain-text" font="{{ Theme::FontNumber }}" :opacity="Motion::fadeOut($pop['swallow'])" class="text-[20] text-theme-amber">+{{ number_format($gained) }}</text>
        </column>
    @endif
    @if ($multiplier > 1)
        <row native:key="hud-combo" class="absolute top-[{{ $goal !== null ? Theme::HudComboTopGoal : Theme::HudComboTop }}] left-0 items-center" :opacity="Motion::fadeOut($pop['window'], 0.7)">
            <column native:key="hud-combo-rise" :scale="Motion::rise($pop['combo'], 1.35, 0.4)">
                <row native:key="hud-combo-pill" class="h-[30] px-[10] gap-[4] items-center rounded-full bg-theme-amber" :scale="Motion::settle($pop['combo'], 1.35, 0.4)">
                    <text native:key="hud-combo-times" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-night">×{{ $multiplier }}</text>
                    <text native:key="hud-combo-word" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-night tracking-wide">COMBO</text>
                </row>
            </column>
        </row>
    @endif
</column>
