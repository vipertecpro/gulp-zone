{{--
    A level's goal card, over the path: its number and name, what it asks and
    in how long, what each star takes (the ones won lit), a tip on the first
    levels, and Play. A locked level says what opens it instead.
--}}
@use('App\Ui\Theme')
<column native:key="card" class="w-full flex-1 px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}] justify-center safe-area">
    <column native:key="card-head" class="w-full gap-[2]">
        <text native:key="card-number" font="{{ Theme::FontTextStrong }}" class="text-[14] text-theme-amber tracking-wide">LEVEL {{ $card->number }}</text>
        <text native:key="card-name" font="{{ Theme::FontTitle }}" class="text-[40] text-theme-cream">{{ $level->name }}</text>
    </column>

    <column native:key="card-goal" class="w-full rounded-[{{ Theme::RadiusCard }}] bg-theme-floor/90 border border-theme-rim/30 p-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceMedium }}]">
        <row native:key="card-goal-row" class="w-full items-center gap-[{{ Theme::SpaceSmall }}]">
            <icon native:key="card-goal-icon" name="flag" size="24" color="{{ Theme::Rim }}" />
            <text native:key="card-goal-text" font="{{ Theme::FontNumber }}" class="flex-1 text-[22] text-theme-cream">{{ $goal->sentence() }}</text>
        </row>
        <row native:key="card-time-row" class="w-full items-center gap-[{{ Theme::SpaceSmall }}]">
            <icon native:key="card-time-icon" name="hourglass_bottom" size="22" color="{{ Theme::Dim }}" />
            <text native:key="card-time-text" font="{{ Theme::FontText }}" class="text-[16] text-theme-cream/90">{{ App\Game\ModeRules::clock($goal->seconds) }} on the clock</text>
        </row>
        @if ($level->tip !== null)
            <text native:key="card-tip" font="{{ Theme::FontText }}" class="text-[14] text-theme-dim">{{ $level->tip }}</text>
        @endif
    </column>

    <column native:key="card-stars" class="w-full rounded-[{{ Theme::RadiusCard }}] bg-theme-floor/90 border border-theme-amber/30 px-[{{ Theme::SpaceLarge }}] py-[{{ Theme::SpaceMedium }}] gap-[{{ Theme::SpaceSmall }}]">
        @foreach ($goal->starRules() as $stars => $rule)
            <row native:key="card-star-{{ $stars }}" class="w-full items-center gap-[{{ Theme::SpaceMedium }}]" a11y-label="{{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}: {{ $rule }}{{ $stars <= $card->stars ? ', won' : '' }}">
                <row native:key="card-star-{{ $stars }}-icons" class="w-[78] gap-[1]">
                    @foreach (range(1, $stars) as $icon)
                        <icon native:key="card-star-{{ $stars }}-icon-{{ $icon }}" name="star" size="24" color="{{ $stars <= $card->stars ? Theme::Amber : Theme::Dim }}" />
                    @endforeach
                </row>
                <text native:key="card-star-{{ $stars }}-rule" font="{{ Theme::FontTextStrong }}" class="flex-1 text-[16] {{ $stars <= $card->stars ? 'text-theme-amber' : 'text-theme-cream' }}">{{ $rule }}</text>
            </row>
        @endforeach
    </column>

    @if ($card->playable())
        <x-ui.button key="card-play" press="play" label="Play level {{ $card->number }}">PLAY</x-ui.button>
    @else
        <row native:key="card-locked" class="w-full items-center justify-center gap-[{{ Theme::SpaceSmall }}]">
            <icon native:key="card-locked-icon" name="lock" size="20" color="{{ Theme::Dim }}" />
            <text native:key="card-locked-text" font="{{ Theme::FontTextStrong }}" class="text-[15] text-theme-dim">Win a star on level {{ $card->number - 1 }} to open it.</text>
        </row>
    @endif
    <x-ui.button key="card-close" press="closeCard" variant="secondary" size="md">CLOSE</x-ui.button>
</column>
