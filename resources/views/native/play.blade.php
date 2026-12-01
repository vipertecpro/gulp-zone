{{--
    A round: see App\NativeComponents\Play. The HUD sits in the safe area:
    the score with its pops, the clock and Pause across the top, the size
    bar under them. Everything that moves every frame (the pops, the combo
    fading with its window, the clock's pulse in its last seconds, the
    banners) is bound to the engine's live values; PHP only re-draws the
    numbers when a thing goes down or the clock ticks.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<native:game3d name="gulp" :scene="$this->world()" :live="$live" touch="drag:stick" @ready="onReady" @collision="onCollision" @timer="onTimer" @custom="onCustom" @fade="onFade" @lifecycle="onLifecycle" class="w-full h-full bg-theme-night">
    <column native:key="hud" class="w-full px-[{{ Theme::Gutter }}] pt-[{{ Theme::SpaceSmall }}] gap-[{{ Theme::SpaceMedium }}]">
        <row native:key="hud-top" class="w-full items-start justify-between">
            @include('native.partials.hud-score')
            @include('native.partials.hud-clock')
            <x-ui.icon-button key="hud-pause" press="pause" icon="pause" label="Pause" :size="52" />
        </row>
        @include('native.partials.hud-size')
        @if ($goal !== null)
            @include('native.partials.hud-goal')
        @endif
    </column>

    <column native:key="hud-go" class="absolute inset-0 items-center justify-center pb-[{{ Theme::BannerLift }}]" :opacity="Motion::fadeOut($pop['goOut'], 0.0)">
        <x-ui.banner key="hud-go-banner" :bar="$pop['go']">GO!</x-ui.banner>
    </column>
    @if ($over)
        <column native:key="hud-end" class="absolute inset-0 items-center justify-center pb-[{{ Theme::BannerLift }}]">
            <x-ui.banner key="hud-end-banner" :bar="$pop['end']" :size="64">{{ $banner }}</x-ui.banner>
        </column>
    @endif

    <modal native:key="pause-modal" :visible="$paused" @dismiss="resume" transition="fade" a11y-label="Paused">
        @include('native.partials.pause')
    </modal>
</native:game3d>
