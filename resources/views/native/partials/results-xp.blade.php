{{--
    The level and the XP bar. The pips light as the fill passes them (App\Ui\Pips).
    On a level-up the bar fills to the end, LEVEL UP! pops, the old level's
    fill fades and the new level's fills from empty.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@php
    $up = $summary->leveledUp();
    $pip = static fn (float|array $lights, \Native\Mobile\Edge\SharedValue $bar): \Native\Mobile\Edge\SharedValue|float => is_array($lights) ? $bar->interpolate($lights, [0.0, 1.0]) : $lights;
@endphp
<column native:key="results-xp-lip" class="w-full rounded-[{{ Theme::RadiusCard }}] bg-theme-floor-lip pb-[3]">
<column native:key="results-xp" class="w-full rounded-[{{ Theme::RadiusCard }}] bg-gradient-to-b from-theme-floor-hi to-theme-floor border-2 border-theme-rim/25 p-[{{ Theme::SpaceMedium }}] gap-[{{ Theme::SpaceSmall }}]">
    <row native:key="results-xp-head" class="w-full items-center justify-between">
        <column native:key="results-level" class="w-[{{ Theme::XpSide }}]">
            <text native:key="results-level-before" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream" :opacity="$up ? Motion::fadeOut($xp['levelUp'], 0.0) : 1.0">LEVEL {{ $summary->levelBefore }}</text>
            @if ($up)
                <column native:key="results-level-after" class="absolute inset-0" :opacity="Motion::fadeIn($xp['levelUp'], 0.5)">
                    <text native:key="results-level-after-text" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-amber">LEVEL {{ $summary->levelAfter }}</text>
                </column>
            @endif
        </column>
        @if ($up)
            <row native:key="results-level-up" class="h-[28] px-[10] items-center rounded-full bg-gradient-to-b from-theme-amber-hi to-theme-amber border-2 border-theme-amber-lip" :scale="$xp['levelUp']->interpolate([0.0, 1.0], [0.3, 1.0])" :opacity="Motion::fadeIn($xp['levelUp'], 0.2)">
                <text native:key="results-level-up-text" font="{{ Theme::FontDisplay }}" class="text-[15] text-theme-night tracking-wide">LEVEL UP!</text>
            </row>
        @endif
        <text native:key="results-xp-gained" font="{{ Theme::FontTextStrong }}" class="w-[{{ Theme::XpSide }}] text-right text-[14] text-theme-dim">+{{ number_format($summary->xp) }} XP</text>
    </row>
    <column native:key="results-xp-bar" class="w-full h-[16]" a11y-label="Level {{ $summary->levelAfter }}">
        <row native:key="results-xp-track" class="absolute inset-0 gap-[3]">
            @foreach ($xp['pips'] as $index => $lights)
                <column native:key="results-xp-track-{{ $index }}" class="flex-1 h-[16] rounded-[4] bg-theme-night-deep/90" />
            @endforeach
        </row>
        <row native:key="results-xp-fill" class="absolute inset-0 gap-[3]" :opacity="$up ? Motion::fadeOut($xp['levelUp'], 0.0) : 1.0">
            @foreach ($xp['pips'] as $index => $lights)
                <column native:key="results-xp-fill-{{ $index }}" class="flex-1 h-[16] rounded-[4] bg-gradient-to-b from-theme-rim-hi to-theme-rim" :opacity="$pip($lights, $xp['bar'])" />
            @endforeach
        </row>
        @if ($up)
            <row native:key="results-xp-refill" class="absolute inset-0 gap-[3]">
                @foreach ($xp['refillPips'] as $index => $lights)
                    <column native:key="results-xp-refill-{{ $index }}" class="flex-1 h-[16] rounded-[4] bg-gradient-to-b from-theme-rim-hi to-theme-rim" :opacity="$pip($lights, $xp['refill'])" />
                @endforeach
            </row>
        @endif
    </column>
</column>
</column>
