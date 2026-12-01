{{--
    The player's coins: a coin and the amount, on a dark pill.
    <x-ui.coins key="home-coins" :amount="$coins" />
--}}
@use('App\Ui\Theme')
@props(['key', 'amount'])
<row native:key="{{ $key }}" a11y-label="{{ number_format($amount) }} coins" class="h-[40] pl-[6] pr-[{{ Theme::SpaceMedium }}] gap-[{{ Theme::SpaceSmall }}] items-center rounded-full bg-theme-night/80 border border-theme-amber/40">
    <column native:key="{{ $key }}-coin" class="w-[28] h-[28] rounded-full bg-theme-amber border-[3] border-theme-amber-lip items-center justify-center">
        <column native:key="{{ $key }}-shine" class="w-[8] h-[12] rounded-full bg-theme-cream/70" />
    </column>
    <text native:key="{{ $key }}-amount" font="{{ Theme::FontNumber }}" class="text-[22] text-theme-cream">{{ number_format($amount) }}</text>
</row>
