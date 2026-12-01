{{--
    A level's goal card, in a popup over the path: its name, what it asks
    and in how long, what each star takes (the ones won lit), a tip on the
    first levels, and Play. A locked level says what opens it instead.
--}}
@use('App\Ui\Theme')
<text native:key="card-name" font="{{ Theme::FontDisplay }}" class="w-full text-center text-[30] text-theme-cream">{{ $level->name }}</text>
<column native:key="card-goal" class="w-full rounded-[16] bg-theme-night/60 border border-theme-floor-hi p-[{{ Theme::SpaceMedium }}] gap-[{{ Theme::SpaceSmall }}]">
    <row native:key="card-goal-row" class="w-full items-center gap-[{{ Theme::SpaceSmall }}]">
        <icon native:key="card-goal-icon" name="flag" size="22" color="{{ Theme::Rim }}" />
        <text native:key="card-goal-text" font="{{ Theme::FontTextStrong }}" class="flex-1 text-[17] text-theme-cream">{{ $goal->sentence() }}</text>
    </row>
    <row native:key="card-time-row" class="w-full items-center gap-[{{ Theme::SpaceSmall }}]">
        <icon native:key="card-time-icon" name="hourglass_bottom" size="22" color="{{ Theme::Dim }}" />
        <text native:key="card-time-text" font="{{ Theme::FontText }}" class="text-[15] text-theme-cream/90">{{ App\Game\ModeRules::clock($goal->seconds) }} on the clock</text>
    </row>
    @if ($level->tip !== null)
        <text native:key="card-tip" font="{{ Theme::FontText }}" class="text-[13] text-theme-dim">{{ $level->tip }}</text>
    @endif
</column>
<column native:key="card-stars" class="w-full gap-[6]">
    @foreach ($goal->starRules() as $stars => $rule)
        <row native:key="card-star-{{ $stars }}" class="w-full items-center gap-[{{ Theme::SpaceMedium }}]" a11y-label="{{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}: {{ $rule }}{{ $stars <= $card->stars ? ', won' : '' }}">
            <row native:key="card-star-{{ $stars }}-icons" class="w-[72] gap-[1]">
                @foreach (range(1, $stars) as $icon)
                    <icon native:key="card-star-{{ $stars }}-icon-{{ $icon }}" name="star" size="22" color="{{ $stars <= $card->stars ? Theme::Amber : Theme::FloorHi }}" />
                @endforeach
            </row>
            <text native:key="card-star-{{ $stars }}-rule" font="{{ Theme::FontTextStrong }}" class="flex-1 text-[15] {{ $stars <= $card->stars ? 'text-theme-amber' : 'text-theme-cream' }}">{{ $rule }}</text>
        </row>
    @endforeach
</column>
@if ($card->playable())
    <x-ui.button key="card-play" press="play" label="Play level {{ $card->number }}">PLAY</x-ui.button>
@else
    <row native:key="card-locked" class="w-full items-center justify-center gap-[{{ Theme::SpaceSmall }}] py-[{{ Theme::SpaceSmall }}]">
        <icon native:key="card-locked-icon" name="lock" size="20" color="{{ Theme::Dim }}" />
        <text native:key="card-locked-text" font="{{ Theme::FontTextStrong }}" class="text-[14] text-theme-dim">Win a star on level {{ $card->number - 1 }} to open it.</text>
    </row>
@endif
