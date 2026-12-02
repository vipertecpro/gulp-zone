{{--
    Levels mode's path: see App\NativeComponents\LevelSelect. Over the
    dimmed city, the menu backdrop; then (an absolute layer, so it draws on
    top) the bar, the levels winding up the screen three to a row, joined by
    a track that is solid as far as the player has opened, and PLAY LEVEL N
    at the foot. The next level to play pops in as the path shows; tapping
    any level opens its goal card.
--}}
@use('App\Ui\Theme')
@php
    $next = collect($rows)->flatMap(fn (array $row): array => $row['nodes'])->first(fn ($node): bool => $node !== null && $node->current);
@endphp
<native:game3d name="gulp" :scene="$this->world()" :live="$live" :dim="$dim" :safe="false" @ready="onReady" @fade="onFade" class="w-full h-full bg-theme-night">
    <x-ui.backdrop key="levels-backdrop" />

    <column native:key="levels" class="absolute inset-0 safe-area px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceMedium }}]">
        <row native:key="levels-bar" class="w-full pt-[{{ Theme::SpaceSmall }}] h-[{{ Theme::BarHeight + Theme::SpaceSmall + Theme::PressDrop }}] items-center justify-between">
            <x-ui.icon-button key="levels-back" press="home" icon="arrow_back" label="Back to Home" :size="44" />
            <text native:key="levels-title" font="{{ Theme::FontDisplay }}" class="text-[28] text-theme-cream tracking-wide">LEVELS</text>
            <row native:key="levels-stars" a11y-label="{{ $stars }} of {{ $most }} stars" class="h-[40] pl-[4] pr-[14] gap-[4] items-center rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi">
                <icon native:key="levels-stars-icon" name="star" size="28" color="{{ Theme::Amber }}" />
                <text native:key="levels-stars-count" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream">{{ $stars }}/{{ $most }}</text>
            </row>
        </row>

        <column native:key="levels-path" class="w-full flex-1 justify-center px-[{{ Theme::SpaceMedium }}]">
            @foreach ($rows as $index => $row)
                @include('native.partials.levels-row', ['index' => $index, 'row' => $row])
            @endforeach
        </column>

        @if ($next !== null)
            <x-ui.button key="levels-next" :press="'pick(\''.$next->level.'\')'" :hero="true" :sub="'NEXT UP · '.$names[$next->level]" :label="'Next up: level '.$next->number.', '.$names[$next->level]">PLAY LEVEL {{ $next->number }}</x-ui.button>
        @else
            <text native:key="levels-done" font="{{ Theme::FontTextStrong }}" class="w-full text-center text-[15] text-theme-cream/90">Every level cleared. Go back for three stars on each.</text>
        @endif
    </column>

    <modal native:key="levels-card-modal" :visible="$card !== null" @dismiss="closeCard" transition="fade" a11y-label="Level goal">
        @if ($card !== null && $level !== null && $goal !== null)
            <x-ui.popup key="card" :title="'LEVEL '.$card->number" close="closeCard" :bottom="$bottomBar" body="native.partials.levels-card" :with="['card' => $card, 'level' => $level, 'goal' => $goal]" />
        @endif
    </modal>
</native:game3d>
