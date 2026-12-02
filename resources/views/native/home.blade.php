{{--
    The menu over the orbiting city: see App\NativeComponents\Home. Two
    scrims keep the top bar and the menu legible over the city; the menu is
    an absolute layer after them, so it draws on top. Top: the player's level
    (with the way to the next) and coins, and Settings. Then the wordmark,
    Levels on the left and Skins on the right, the mode picker and PLAY.
--}}
@use('App\Ui\Theme')
<native:game3d name="gulp" :scene="$this->world()" :safe="false" @ready="onReady" class="w-full h-full bg-theme-night">
    <column native:key="home-scrim-top" class="absolute top-0 left-0 right-0 h-[140] bg-gradient-to-b from-theme-night/85 to-theme-night/0" />
    <column native:key="home-scrim-bottom" class="absolute bottom-0 left-0 right-0 h-[320] bg-gradient-to-t from-theme-night-deep/90 via-theme-night/50 to-theme-night/0" />

    <column native:key="home" class="absolute inset-0 safe-area">
        <row native:key="home-bar" class="w-full px-[{{ Theme::Gutter }}] pt-[{{ Theme::SpaceSmall }}] h-[{{ Theme::BarHeight + Theme::SpaceSmall + Theme::PressDrop }}] items-center justify-between">
            <row native:key="home-level" a11y-label="Level {{ $level }}, {{ (int) floor($xpShare * 100) }} percent to the next" class="h-[40] pl-[2] pr-[14] gap-[{{ Theme::SpaceSmall }}] items-center rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi">
                <column native:key="home-level-badge" class="w-[34] h-[34] rounded-full bg-gradient-to-b from-theme-rim-hi to-theme-rim border-2 border-theme-rim-lip items-center justify-center">
                    <text native:key="home-level-number" font="{{ Theme::FontNumber }}" class="text-[18] text-theme-night">{{ $level }}</text>
                </column>
                <column native:key="home-level-body" class="gap-[3]">
                    <text native:key="home-level-label" font="{{ Theme::FontTextStrong }}" class="text-[11] text-theme-dim tracking-wide">LEVEL</text>
                    <row native:key="home-level-track" class="w-[64] h-[6] rounded-full bg-theme-night-deep border border-theme-floor-hi">
                        <column native:key="home-level-fill" class="w-[{{ max(4, (int) round($xpShare * 100)) }}%] h-full rounded-full bg-theme-rim" />
                    </row>
                </column>
            </row>
            <row native:key="home-bar-right" class="items-center gap-[{{ Theme::SpaceSmall }}]">
                <x-ui.coins key="home-coins" :amount="$coins" />
                <x-ui.icon-button key="home-settings" press="openSettings" icon="settings" label="Settings" :size="44" />
            </row>
        </row>

        <column native:key="home-logo-bob" class="w-full" translate-y="-6" animate-duration="2400" animate-easing="ease-in-out" animate-loop="true">
            @include('native.partials.logo-frame', ['key' => 'home', 'logo' => null, 'top' => Theme::SpaceLarge - Theme::PressDrop])
        </column>

        <column native:key="home-space" class="flex-1" />

        <column native:key="home-menu" class="w-full px-[{{ Theme::Gutter }}] pb-[28] gap-[{{ Theme::SpaceLarge }}]">
            <row native:key="home-side" class="w-full items-end justify-between">
                <x-ui.icon-button key="home-levels" press="openLevels" icon="map" label="Levels" caption="Levels" :size="56" />
                <x-ui.icon-button key="home-skins" press="openSkins" :image="$skin->picture()" label="Skins" caption="Skins" :size="56" :badge="$badge ? '!' : null" />
            </row>
            @include('native.partials.mode-picker', ['modes' => $modes, 'chosen' => $chosen])
            <x-ui.button key="home-play" press="play" :hero="true" :sub="$playLine" label="Play {{ $playLine }}">PLAY</x-ui.button>
        </column>
    </column>

    <modal native:key="home-settings-modal" :visible="$settingsOpen" @dismiss="closeSettings" transition="fade" a11y-label="Settings">
        <x-ui.popup key="settings" title="SETTINGS" close="closeSettings" :bottom="$bottomBar" body="native.partials.settings" :with="['sound' => $sound, 'music' => $music, 'haptics' => $haptics, 'quality' => $quality, 'qualities' => $qualities, 'version' => $version]" />
    </modal>
</native:game3d>
