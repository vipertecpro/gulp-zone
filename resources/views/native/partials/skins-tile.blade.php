{{--
    One skin's tile on the Skins screen: its picture and name on a face
    tinted by its rarity, and where the player stands with it: a tick when
    worn, OWNED, its price in coins (amber when the coins are there), or a
    padlock and the level that unlocks it. The skin on the stage is drawn a
    little larger.
--}}
@use('App\Game\Rarity')
@use('App\Game\SkinStatus')
@use('App\Ui\Theme')
@php
    $skin = $tile['skin'];
    $status = $tile['status'];
    $key = 'skins-tile-'.$skin->value;
    [$face, $edge] = match ($skin->rarity()) {
        Rarity::Common => ['from-theme-floor-hi to-theme-floor', 'border-theme-floor-hi'],
        Rarity::Rare => ['from-theme-rim/45 to-theme-floor', 'border-theme-rim'],
        Rarity::Legendary => ['from-theme-amber/40 to-theme-floor', 'border-theme-amber'],
    };
    $edge = $status === SkinStatus::Equipped ? 'border-[3] border-theme-amber' : 'border-2 '.$edge;
    $waiting = $status === SkinStatus::ByLevel;
    $affordable = $tile['price'] !== null && $coins >= $tile['price'];
    $said = $skin->label().', '.match ($status) {
        SkinStatus::Equipped => 'worn',
        SkinStatus::Owned => 'owned',
        SkinStatus::ForSale => number_format((int) $tile['price']).' coins',
        SkinStatus::ByLevel => 'unlocks at level '.$tile['level'],
    };
@endphp
<column native:key="{{ $key }}" class="flex-1 h-[134]" scale="{{ $viewed ? 1.05 : 1 }}" animate-duration="160" animate-easing="ease-out">
    <column native:key="{{ $key }}-lip" class="absolute top-[3] left-0 right-0 h-[118] rounded-[{{ Theme::RadiusTile }}] bg-theme-floor-lip" />
    <pressable native:key="{{ $key }}-face" @press="show('{{ $skin->value }}')" press-translate-y="3" press-scale="0.97" press-opacity="1" a11y-label="{{ $said }}{{ $viewed ? ', on show' : '' }}" class="absolute top-0 left-0 right-0 h-[118] rounded-[{{ Theme::RadiusTile }}] bg-gradient-to-b {{ $face }} {{ $edge }} items-center pt-[10] gap-[4]">
        <column native:key="{{ $key }}-art" class="items-center gap-[4]" opacity="{{ $waiting ? '0.5' : '1' }}">
            <image native:key="{{ $key }}-picture" src="{{ $skin->picture() }}" fit="contain" class="w-[64] h-[64]" />
            <text native:key="{{ $key }}-name" font="{{ Theme::FontTextStrong }}" class="text-[13] text-theme-cream">{{ $skin->label() }}</text>
        </column>
        @if ($status->owned())
            <text native:key="{{ $key }}-owned" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-dim tracking-wide">{{ $status === SkinStatus::Equipped ? 'EQUIPPED' : 'OWNED' }}</text>
        @endif
    </pressable>
    @if ($status === SkinStatus::Equipped)
        <column native:key="{{ $key }}-tick" class="absolute -top-[6] -right-[6] w-[26] h-[26] rounded-full bg-theme-amber border-2 border-theme-night items-center justify-center">
            <icon native:key="{{ $key }}-tick-icon" name="check" size="16" color="{{ Theme::Night }}" />
        </column>
    @endif
    @if ($viewed)
        <column native:key="{{ $key }}-viewed" class="absolute -top-[3] -left-[3] -right-[3] h-[124] rounded-[21] border-2 border-theme-rim-hi/70" />
    @endif
    @if ($status === SkinStatus::ForSale)
        <row native:key="{{ $key }}-price-at" class="absolute top-[106] left-0 right-0 justify-center">
            <row native:key="{{ $key }}-price" class="h-[26] pl-[3] pr-[10] gap-[4] items-center rounded-full bg-theme-night-deep border-2 {{ $affordable ? 'border-theme-amber/70' : 'border-theme-floor-hi' }}">
                <x-ui.coin :key="$key.'-coin'" :size="18" />
                <text native:key="{{ $key }}-price-text" font="{{ Theme::FontNumber }}" class="text-[14] {{ $affordable ? 'text-theme-amber' : 'text-theme-dim' }}">{{ number_format((int) $tile['price']) }}</text>
            </row>
        </row>
    @elseif ($waiting)
        <row native:key="{{ $key }}-lock-at" class="absolute top-[106] left-0 right-0 justify-center">
            <row native:key="{{ $key }}-lock" class="h-[26] px-[10] gap-[4] items-center rounded-full bg-theme-night-deep border-2 border-theme-floor-hi">
                <icon native:key="{{ $key }}-lock-icon" name="lock" size="14" color="{{ Theme::Dim }}" />
                <text native:key="{{ $key }}-lock-text" font="{{ Theme::FontNumber }}" class="text-[14] text-theme-dim">LV {{ $tile['level'] }}</text>
            </row>
        </row>
    @endif
</column>
