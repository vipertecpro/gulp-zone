{{--
    The tally after a round: see App\NativeComponents\Results. The world
    stays behind it, dimmed; every count-up, star and fill is bound to the
    engine's live values and plays without PHP.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<native:game3d name="gulp" :scene="$this->world()" :live="$live" :dim="$dim" @ready="onReady" @tween="onTween" @fade="onFade" class="w-full h-full bg-theme-night">
    <column native:key="results" class="w-full h-full px-[{{ Theme::Gutter }}] pt-[{{ Theme::SpaceLarge }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}]">
        <column native:key="results-head" class="w-full items-center gap-[2]">
            <text native:key="results-title" font="{{ Theme::FontTitle }}" class="text-[46] {{ $summary->passed() ? 'text-theme-cream' : 'text-theme-amber' }}">{{ $title }}</text>
            <text native:key="results-line" font="{{ Theme::FontText }}" class="text-[15] text-theme-dim">{{ $line }}</text>
        </column>

        @include('native.partials.results-stars')

        @if ($outcome !== '')
            @include('native.partials.results-goal')
        @endif

        <column native:key="results-score-card" class="w-full items-center rounded-[{{ Theme::RadiusCard }}] bg-theme-floor/90 border border-theme-rim/30 py-[{{ Theme::SpaceMedium }}] gap-[2]">
            <text native:key="results-score-label" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-dim tracking-wide">SCORE</text>
            <x-ui.digits key="results-score-digits" :digits="$score" :size="54" />
            @if ($summary->bonus > 0)
                <text native:key="results-bonus" font="{{ Theme::FontText }}" class="text-[13] text-theme-cream/85">including {{ number_format($summary->bonus) }} for the time left</text>
            @endif
            @if ($summary->newBest())
                <row native:key="results-best-new" class="h-[30] px-[12] items-center rounded-full bg-theme-amber" :scale="$best->interpolate([0.0, 1.0], [0.3, 1.0])" :opacity="Motion::fadeIn($best, 0.2)">
                    <text native:key="results-best-new-text" font="{{ Theme::FontNumber }}" class="text-[17] text-theme-night">NEW BEST!</text>
                </row>
            @else
                <text native:key="results-best" font="{{ Theme::FontTextStrong }}" class="text-[14] text-theme-dim">BEST {{ number_format($summary->best) }}</text>
            @endif
        </column>

        <row native:key="results-coins" class="w-full h-[64] items-center justify-center gap-[{{ Theme::SpaceSmall }}] rounded-[{{ Theme::RadiusCard }}] bg-theme-floor/90 border border-theme-amber/30">
            <column native:key="results-coin" class="w-[32] h-[32] rounded-full bg-theme-amber border-[3] border-theme-amber-lip items-center justify-center">
                <column native:key="results-coin-shine" class="w-[9] h-[14] rounded-full bg-theme-cream/70" />
            </column>
            <text native:key="results-coins-plus" font="{{ Theme::FontNumber }}" class="text-[30] text-theme-amber">+</text>
            <x-ui.digits key="results-coins-digits" :digits="$coins" :size="34" ink="text-theme-amber" />
        </row>

        @include('native.partials.results-xp')

        <column native:key="results-space" class="flex-1" />

        <column native:key="results-actions" class="w-full gap-[{{ Theme::SpaceMedium }}]">
            @if ($summary->mode === App\Game\Mode::Levels)
                @if ($next !== null)
                    <x-ui.button key="results-next" press="nextLevel">NEXT LEVEL</x-ui.button>
                @endif
                <row native:key="results-level-actions" class="w-full gap-[{{ Theme::SpaceMedium }}]">
                    <column native:key="results-retry-wrap" class="flex-1">
                        <x-ui.button key="results-retry" press="playAgain" :variant="$next === null ? 'primary' : 'violet'" size="md">RETRY</x-ui.button>
                    </column>
                    <column native:key="results-levels-wrap" class="flex-1">
                        <x-ui.button key="results-levels" press="home" variant="secondary" size="md">LEVELS</x-ui.button>
                    </column>
                </row>
            @else
                <x-ui.button key="results-again" press="playAgain">PLAY AGAIN</x-ui.button>
                <x-ui.button key="results-home" press="home" variant="secondary" size="md">HOME</x-ui.button>
            @endif
        </column>
    </column>

    <modal native:key="results-reveal-modal" :visible="$revealing" @dismiss="closeReveal" transition="fade" a11y-label="New skin">
        @include('native.partials.results-reveal')
    </modal>
</native:game3d>
