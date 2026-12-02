{{--
    A round: see App\NativeComponents\Play. The HUD keeps to the top of the
    safe area, leaving the rest of the screen to the city and the thumb:
    Pause, the clock and the score across the top, the size bar under them,
    and in Levels the goal. Everything that moves every frame (the pops, the
    combo fading with its window, the clock's pulse in its last seconds, the
    banners) is bound to the engine's live values; PHP only re-draws the
    numbers when a thing goes down or the clock ticks.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<native:game3d name="gulp" :scene="$this->world()" :live="$live" touch="drag:stick" @ready="onReady" @collision="onCollision" @timer="onTimer" @custom="onCustom" @fade="onFade" @lifecycle="onLifecycle" class="w-full h-full bg-theme-night">
    <column native:key="hud" class="w-full px-[{{ Theme::HudGutter }}] pt-[{{ Theme::SpaceSmall }}] gap-[10]">
        <row native:key="hud-top" class="w-full items-start justify-between">
            <column native:key="hud-left" class="w-[{{ Theme::HudSide }}] items-start">
                <x-ui.icon-button key="hud-pause" press="pause" icon="pause" label="Pause" shape="square" :size="44" />
            </column>
            @include('native.partials.hud-clock')
            @include('native.partials.hud-score')
        </row>
        @include('native.partials.hud-size')
        @if ($goal !== null)
            @include('native.partials.hud-goal')
        @endif
    </column>

    @if ($multiplier > 1)
        <row native:key="hud-combo" class="absolute top-[{{ $goal !== null ? Theme::HudComboTopGoal : Theme::HudComboTop }}] left-[{{ Theme::HudGutter }}] items-center" :opacity="Motion::fadeOut($pop['window'], 0.7)">
            <column native:key="hud-combo-rise" :scale="Motion::rise($pop['combo'], 1.35, 0.4)">
                <column native:key="hud-combo-settle" :scale="Motion::settle($pop['combo'], 1.35, 0.4)" rotate="-6">
                    <row native:key="hud-combo-outline" class="items-end gap-[4]">
                        <text native:key="hud-combo-times-outline" font="{{ Theme::FontDisplay }}" text-outline="4" class="text-[30] text-theme-night">×{{ $multiplier }}</text>
                        <text native:key="hud-combo-word-outline" font="{{ Theme::FontDisplay }}" text-outline="4" class="text-[22] text-theme-night">COMBO</text>
                    </row>
                    <row native:key="hud-combo-face" class="absolute inset-0 items-end gap-[4]">
                        <text native:key="hud-combo-times" font="{{ Theme::FontDisplay }}" class="text-[30] text-theme-amber">×{{ $multiplier }}</text>
                        <text native:key="hud-combo-word" font="{{ Theme::FontDisplay }}" class="text-[22] text-theme-amber">COMBO</text>
                    </row>
                </column>
            </column>
        </row>
    @endif

    <column native:key="hud-go" class="absolute inset-0 items-center justify-center pb-[{{ Theme::BannerLift }}]" :opacity="Motion::fadeOut($pop['goOut'], 0.0)">
        <x-ui.banner key="hud-go-banner" :bar="$pop['go']" :size="72">GO!</x-ui.banner>
    </column>
    @if ($over)
        <column native:key="hud-end" class="absolute inset-0 items-center justify-center pb-[{{ Theme::BannerLift }}]">
            <x-ui.banner key="hud-end-banner" :bar="$pop['end']" :size="56" :tone="in_array($banner, ['CLEAR!', 'CLEARED!'], true) ? 'rim' : 'alert'">{{ $banner }}</x-ui.banner>
        </column>
    @endif

    <modal native:key="pause-modal" :visible="$paused" @dismiss="resume" transition="fade" a11y-label="Paused">
        <x-ui.popup key="pause" title="PAUSED" close="resume" :bottom="$bottomBar" body="native.partials.pause" :with="['settings' => $settings, 'rules' => $rules, 'clock' => $clock, 'goal' => $goal, 'number' => $number, 'score' => $score]" />
    </modal>
</native:game3d>
