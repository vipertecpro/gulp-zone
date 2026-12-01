{{-- Levels: the goal and how the round did against it, and (the first time the level is cleared) the next level opening, as the last star lands. --}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<column native:key="results-goal" class="w-full items-center gap-[{{ Theme::SpaceSmall }}]">
    <row native:key="results-goal-pill" class="px-[{{ Theme::SpaceMedium }}] py-[6] gap-[6] items-center rounded-full bg-theme-night/70 border {{ $summary->passed() ? 'border-theme-rim/40' : 'border-theme-amber/60' }}">
        <icon native:key="results-goal-icon" name="{{ $summary->passed() ? 'flag' : 'timer_off' }}" size="18" color="{{ $summary->passed() ? Theme::Rim : Theme::Amber }}" />
        <text native:key="results-goal-text" font="{{ Theme::FontTextStrong }}" class="text-[14] text-theme-cream">{{ $outcome }}</text>
    </row>
    @if ($opened !== null)
        @php
            $landed = $stars[max(1, min(3, $summary->stars))];
        @endphp
        <row native:key="results-opened" class="h-[34] px-[14] gap-[6] items-center rounded-full bg-theme-rim" :scale="$landed->interpolate([0.0, 1.0], [0.6, 1.0])" :opacity="Motion::fadeIn($landed, 0.3)">
            <icon native:key="results-opened-icon" name="lock_open" size="18" color="{{ Theme::Night }}" />
            <text native:key="results-opened-text" font="{{ Theme::FontNumber }}" class="text-[17] text-theme-night">LEVEL {{ $opened }} UNLOCKED</text>
        </row>
    @endif
</column>
