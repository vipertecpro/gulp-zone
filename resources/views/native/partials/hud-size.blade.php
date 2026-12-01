{{-- The hole's size and how far it is to the next, under the top bar; the badge pops as the hole grows. --}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<row native:key="hud-size" class="w-full items-center gap-[{{ Theme::SpaceSmall }}] h-[32] pl-[4] pr-[{{ Theme::SpaceMedium }}] rounded-full bg-theme-night/70">
    <column native:key="hud-size-rise" :scale="Motion::rise($pop['grow'], 1.3, 0.35)">
        <row native:key="hud-size-badge" class="h-[24] px-[10] gap-[4] items-center rounded-full bg-theme-rim" :scale="Motion::settle($pop['grow'], 1.3, 0.35)">
            <text native:key="hud-size-label" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-night tracking-wide">SIZE</text>
            <text native:key="hud-size-number" font="{{ Theme::FontNumber }}" class="text-[16] text-theme-night">{{ $tier }}</text>
        </row>
    </column>
    <progress-bar native:key="hud-size-bar" class="flex-1" :value="$progress" :color="Theme::Rim" :track-color="Theme::Floor" a11y-label="Size {{ $tier }}, {{ (int) round($progress * 100) }} percent to the next" />
    @if ($progress >= 1.0)
        <text native:key="hud-size-max" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-amber tracking-wide">MAX</text>
    @endif
</row>
