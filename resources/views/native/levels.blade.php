{{--
    Levels mode's path over the dimmed city: see App\NativeComponents\LevelSelect.
    The levels wind up the screen three to a row, joined by a track that
    lights up as far as the player has opened. The next level to play is amber
    and pops in as the path shows; tapping any level opens its goal card.
--}}
@use('App\Game\NodeState')
@use('App\Ui\Theme')
<native:game3d name="gulp" :scene="$this->world()" :live="$live" :dim="$dim" @ready="onReady" @fade="onFade" class="w-full h-full bg-theme-night">
    <column native:key="levels" class="w-full h-full px-[{{ Theme::Gutter }}] pt-[{{ Theme::SpaceSmall }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceMedium }}]">
        <row native:key="levels-bar" class="w-full h-[{{ Theme::BarHeight + Theme::PressDrop + 4 }}] items-center justify-between">
            <x-ui.icon-button key="levels-back" press="home" icon="arrow_back" label="Back to Home" :size="48" />
            <text native:key="levels-title" font="{{ Theme::FontTitle }}" class="text-[34] text-theme-cream">Levels</text>
            <row native:key="levels-stars" a11y-label="{{ $stars }} of {{ $most }} stars" class="h-[40] px-[{{ Theme::SpaceMedium }}] gap-[4] items-center rounded-full bg-theme-night/80 border border-theme-amber/40">
                <icon native:key="levels-stars-icon" name="star" size="22" color="{{ Theme::Amber }}" />
                <text native:key="levels-stars-count" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream">{{ $stars }}/{{ $most }}</text>
            </row>
        </row>

        <column native:key="levels-path" class="w-full flex-1 justify-center">
            @foreach ($rows as $index => $row)
                @include('native.partials.levels-row', ['index' => $index, 'row' => $row])
            @endforeach
        </column>

        @php
            $next = collect($rows)->flatMap(fn (array $row): array => $row['nodes'])->first(fn ($node): bool => $node !== null && $node->current);
        @endphp
        @if ($next !== null)
            <pressable native:key="levels-next" @press="pick('{{ $next->level }}')" press-scale="0.97" a11y-label="Next up: level {{ $next->number }}, {{ $names[$next->level] }}" class="w-full h-[64] rounded-[{{ Theme::RadiusCard }}] bg-theme-floor/90 border border-theme-amber/50">
                <row native:key="levels-next-row" class="w-full h-full px-[{{ Theme::SpaceMedium }}] gap-[{{ Theme::SpaceMedium }}] items-center">
                    <column native:key="levels-next-badge" class="w-[40] h-[40] rounded-full bg-theme-amber items-center justify-center">
                        <text native:key="levels-next-number" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-night">{{ $next->number }}</text>
                    </column>
                    <column native:key="levels-next-body" class="flex-1">
                        <text native:key="levels-next-label" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-dim tracking-wide">NEXT UP</text>
                        <text native:key="levels-next-name" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream" max-lines="1">{{ $names[$next->level] }}</text>
                    </column>
                    <icon native:key="levels-next-go" name="play_arrow" size="30" color="{{ Theme::Amber }}" />
                </row>
            </pressable>
        @else
            <text native:key="levels-done" font="{{ Theme::FontTextStrong }}" class="w-full text-center text-[15] text-theme-cream/90">Every level cleared. Go back for three stars on each.</text>
        @endif
    </column>

    <modal native:key="levels-card-modal" :visible="$card !== null" @dismiss="closeCard" transition="fade" a11y-label="Level goal">
        @if ($card !== null && $level !== null && $goal !== null)
            @include('native.partials.levels-card')
        @endif
    </modal>
</native:game3d>
