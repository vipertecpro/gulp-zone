{{--
    The hole skins, for coins: see App\NativeComponents\Skins. Over the
    dimmed world, the menu backdrop; then (an absolute layer, so it draws on
    top) the bar, the stage with the skin's picture on a glowing pedestal,
    its name and rarity, the tiles, and the one button that does what can be
    done. A skin just bought pops on the stage under NEW SKIN!.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@php
    [$pill, $pillInk] = match ($skin->rarity()) {
        App\Game\Rarity::Common => ['bg-theme-floor-hi', 'text-theme-cream'],
        App\Game\Rarity::Rare => ['bg-theme-rim', 'text-theme-night'],
        App\Game\Rarity::Legendary => ['bg-theme-amber', 'text-theme-night'],
    };
@endphp
<native:game3d name="gulp" :scene="$this->world()" :live="$live" :dim="$dim" :safe="false" @ready="onReady" class="w-full h-full bg-theme-night">
    <x-ui.backdrop key="skins-backdrop" />

    <column native:key="skins" class="absolute inset-0 safe-area px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceMedium }}]">
        <row native:key="skins-bar" class="w-full pt-[{{ Theme::SpaceSmall }}] h-[{{ Theme::BarHeight + Theme::SpaceSmall + Theme::PressDrop }}] items-center justify-between">
            <x-ui.icon-button key="skins-back" press="close" icon="arrow_back" label="Back to Home" :size="44" />
            <text native:key="skins-title" font="{{ Theme::FontDisplay }}" class="text-[28] text-theme-cream tracking-wide">SKINS</text>
            <x-ui.coins key="skins-coins" :amount="$coins" />
        </row>

        <column native:key="skins-stage" class="w-full h-[250] items-center justify-center">
            <row native:key="skins-beam-at" class="absolute top-0 left-0 right-0 justify-center">
                <column native:key="skins-beam" class="w-[170] h-[230] rounded-[85] bg-gradient-to-t from-theme-rim/30 to-theme-rim/0" />
            </row>
            <row native:key="skins-pedestal-at" class="absolute bottom-[14] left-0 right-0 justify-center">
                <column native:key="skins-pedestal" class="w-[220] h-[64] rounded-full bg-gradient-to-b from-theme-rim/50 to-theme-rim/0 blur-[12px]" />
            </row>
            <column native:key="skins-bob" translate-y="-6" animate-duration="2400" animate-easing="ease-in-out" animate-loop="true">
                <column native:key="skins-pop-rise" :scale="Motion::rise($pop, 1.2, 0.35)">
                    <column native:key="skins-pop-settle" :scale="Motion::settle($pop, 1.2, 0.35)">
                        <image native:key="skins-picture" src="{{ $skin->picture() }}" fit="contain" alt="{{ $skin->label() }}" class="w-[190] h-[190]" />
                    </column>
                </column>
            </column>
            <row native:key="skins-arrows" class="absolute top-[96] left-0 right-0 justify-between">
                <x-ui.icon-button key="skins-before" press="step(-1)" icon="chevron_left" label="Skin before" :size="44" />
                <x-ui.icon-button key="skins-after" press="step(1)" icon="chevron_right" label="Skin after" :size="44" />
            </row>
        </column>

        <column native:key="skins-plate" class="w-full items-center gap-[{{ Theme::SpaceHair }}]">
            <row native:key="skins-name-row" class="items-center gap-[{{ Theme::SpaceSmall }}]">
                <text native:key="skins-name" font="{{ Theme::FontDisplay }}" class="text-[28] text-theme-cream">{{ $skin->label() }}</text>
                <row native:key="skins-rarity" class="h-[24] px-[10] items-center rounded-full {{ $pill }}">
                    <text native:key="skins-rarity-text" font="{{ Theme::FontTextStrong }}" class="text-[11] tracking-wide {{ $pillInk }}">{{ $skin->rarity()->label() }}</text>
                </row>
            </row>
            <text native:key="skins-line" font="{{ Theme::FontText }}" class="text-[14] text-theme-dim">{{ $line }}</text>
        </column>

        @foreach (array_chunk($tiles, 2) as $row => $pair)
            <row native:key="skins-row-{{ $row }}" class="w-full gap-[{{ Theme::SpaceMedium }}] pt-[{{ Theme::SpaceSmall }}]">
                @foreach ($pair as $tile)
                    @include('native.partials.skins-tile', ['tile' => $tile, 'viewed' => $tile['skin'] === $skin])
                @endforeach
            </row>
        @endforeach

        <column native:key="skins-space" class="flex-1" />

        <x-ui.button key="skins-act" press="act" :variant="$action['variant']" :size="$action['size']" :disabled="! $action['enabled']" :label="$action['words'].', '.$skin->label()">{{ $action['words'] }}</x-ui.button>
    </column>

    @if ($bought !== null)
        <column native:key="skins-new" class="absolute inset-0 items-center justify-center pb-[260]" :opacity="Motion::fadeOut($popOut, 0.0)">
            <x-ui.banner key="skins-new-banner" :bar="$pop" :size="56">NEW SKIN!</x-ui.banner>
        </column>
    @endif
</native:game3d>
