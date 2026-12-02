{{--
    The tally after a round: see App\NativeComponents\Results. The world
    stays behind it, dimmed, with our sunburst breathing behind the stars;
    the tally is an absolute layer after it, so it draws on top. In order:
    the title on its ribbon (amber for a win), the stars, the goal, the
    score, the coins, the XP card, then the buttons. Every count-up, star and
    fill is bound to the engine's live values and plays without PHP.
--}}
@use('App\Game\Mode')
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@php
    $won = $summary->mode === Mode::Levels ? $summary->passed() : $summary->stars > 0 || $summary->cleared;
@endphp
<native:game3d name="gulp" :scene="$this->world()" :live="$live" :dim="$dim" @ready="onReady" @tween="onTween" @fade="onFade" class="w-full h-full bg-theme-night">
    <row native:key="results-burst-at" class="absolute -top-[60] left-0 right-0 justify-center">
        <column native:key="results-burst-breathe" opacity="0.45" scale="1.06" animate-duration="4000" animate-easing="ease-in-out" animate-loop="true">
            <image native:key="results-burst" src="img/sunburst.webp" fit="contain" class="w-[420] h-[420]" rotate="-6" />
        </column>
    </row>

    <column native:key="results" class="absolute inset-0 px-[24] pt-[{{ Theme::SpaceLarge }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}]">
        <column native:key="results-head" class="w-full items-center gap-[6]">
            <column native:key="results-title-width" class="w-[86%]">
                <x-ui.ribbon key="results-title" :tone="$won ? 'amber' : 'rim'" :size="34" :height="60">{{ $title }}</x-ui.ribbon>
            </column>
            <text native:key="results-line" font="{{ Theme::FontTextStrong }}" class="px-[12] py-[3] rounded-full bg-theme-night-deep/70 text-[14] text-theme-cream/90">{{ $line }}</text>
        </column>

        @include('native.partials.results-stars')

        @if ($outcome !== '')
            @include('native.partials.results-goal')
        @endif

        <column native:key="results-score-card" class="w-full items-center gap-[2]">
            <text native:key="results-score-label" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-dim tracking-wide">SCORE</text>
            <x-ui.digits key="results-score-digits" :digits="$score" :commas="$scoreCommas" :size="56" />
            @if ($summary->bonus > 0)
                <text native:key="results-bonus" font="{{ Theme::FontText }}" class="text-[13] text-theme-cream/85">including {{ number_format($summary->bonus) }} for the time left</text>
            @endif
            @if ($summary->newBest())
                <row native:key="results-best-new" class="h-[30] px-[12] items-center rounded-full bg-theme-alert border-2 border-theme-alert-lip" rotate="8" :scale="$best->interpolate([0.0, 1.0], [0.3, 1.0])" :opacity="Motion::fadeIn($best, 0.2)">
                    <text native:key="results-best-new-text" font="{{ Theme::FontDisplay }}" class="text-[17] text-theme-cream tracking-wide">NEW BEST!</text>
                </row>
            @else
                <text native:key="results-best" font="{{ Theme::FontTextStrong }}" class="text-[13] text-theme-dim">BEST {{ number_format($summary->best) }}</text>
            @endif
        </column>

        <row native:key="results-coins-row" class="w-full justify-center">
            <row native:key="results-coins" class="h-[48] items-center">
                <row native:key="results-coins-pill" class="ml-[18] h-[48] pl-[34] pr-[18] gap-[2] items-center rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi" a11y-label="{{ number_format($summary->coins) }} coins earned">
                    <text native:key="results-coins-plus" font="{{ Theme::FontTitle }}" class="text-[28] text-theme-amber">+</text>
                    <x-ui.digits key="results-coins-digits" :digits="$coins" :commas="$coinsCommas" :size="30" ink="text-theme-amber" />
                </row>
                <column native:key="results-coin-at" class="absolute left-0 top-[2]">
                    <x-ui.coin key="results-coin" :size="44" />
                </column>
            </row>
        </row>

        @include('native.partials.results-xp')

        <column native:key="results-space" class="flex-1" />

        <column native:key="results-actions" class="w-full gap-[{{ Theme::SpaceMedium }}]">
            @if ($summary->mode === Mode::Levels)
                @if ($next !== null)
                    <x-ui.button key="results-next" press="nextLevel" :hero="true">NEXT LEVEL</x-ui.button>
                    <row native:key="results-level-actions" class="w-full gap-[{{ Theme::SpaceMedium }}]">
                        <column native:key="results-retry-wrap" class="flex-1">
                            <x-ui.button key="results-retry" press="playAgain" variant="violet" size="md" icon="replay">RETRY</x-ui.button>
                        </column>
                        <column native:key="results-levels-wrap" class="flex-1">
                            <x-ui.button key="results-levels" press="home" variant="secondary" size="md" icon="map">LEVELS</x-ui.button>
                        </column>
                    </row>
                @else
                    <x-ui.button key="results-retry" press="playAgain" :hero="true" icon="replay">RETRY</x-ui.button>
                    <x-ui.button key="results-levels" press="home" variant="secondary" size="md" icon="map">LEVELS</x-ui.button>
                @endif
            @else
                <x-ui.button key="results-again" press="playAgain" :hero="true" icon="replay">PLAY AGAIN</x-ui.button>
                <x-ui.button key="results-home" press="home" variant="secondary" size="md" icon="home">HOME</x-ui.button>
            @endif
        </column>
    </column>

    <modal native:key="results-reveal-modal" :visible="$revealing" @dismiss="closeReveal" transition="fade" a11y-label="New skin">
        <x-ui.popup key="reveal" title="NEW SKIN!" close="closeReveal" :bottom="$bottomBar" body="native.partials.results-reveal" :with="['skins' => $skins, 'reveal' => $reveal, 'summary' => $summary]" />
    </modal>
</native:game3d>
