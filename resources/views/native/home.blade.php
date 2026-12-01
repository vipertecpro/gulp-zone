{{-- The menu over the orbiting city: see App\NativeComponents\Home. --}}
@use('App\Ui\Theme')
<native:game3d name="gulp" :scene="$this->world()" @ready="onReady" @fade="onFade" class="w-full h-full bg-theme-night">
    <column native:key="home" class="w-full h-full">
        <row native:key="home-bar" class="absolute top-[{{ Theme::SpaceSmall }}] left-[{{ Theme::Gutter }}] right-[{{ Theme::Gutter }}] h-[{{ Theme::BarHeight }}] items-center justify-between">
            <row native:key="home-level" a11y-label="Level {{ $level }}" class="h-[40] px-[{{ Theme::SpaceMedium }}] gap-[6] items-center rounded-full bg-theme-night/80 border border-theme-rim/40">
                <text native:key="home-level-label" font="{{ Theme::FontTextStrong }}" class="text-[13] text-theme-dim">LEVEL</text>
                <text native:key="home-level-number" font="{{ Theme::FontNumber }}" class="text-[22] text-theme-cream">{{ $level }}</text>
            </row>
            <x-ui.coins key="home-coins" :amount="$coins" />
        </row>

        @include('native.partials.logo-frame', ['key' => 'home', 'logo' => null])
        <row native:key="home-tagline" class="w-full justify-center pt-[{{ Theme::SpaceMedium }}]">
            <text native:key="home-tagline-text" font="{{ Theme::FontTextStrong }}" class="text-[14] text-theme-cream px-[{{ Theme::SpaceMedium }}] py-[4] rounded-full bg-theme-night/60">Swallow the city, one street at a time.</text>
        </row>

        <column native:key="home-space" class="flex-1" />

        <column native:key="home-menu" class="w-full px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}]">
            <x-ui.panel key="home-modes" body="native.partials.mode-picker" :with="['modes' => $modes, 'chosen' => $chosen]" class="p-[{{ Theme::SpaceMedium }}]" />
            <row native:key="home-actions" class="w-full items-center gap-[{{ Theme::SpaceMedium }}]">
                <x-ui.icon-button key="home-skins" press="openSkins" icon="palette" label="Skins" />
                <column native:key="home-play-wrap" class="flex-1">
                    <x-ui.button key="home-play" press="play" label="Play {{ $chosen->label() }}">PLAY</x-ui.button>
                </column>
                <x-ui.icon-button key="home-settings" press="openSettings" icon="settings" label="Settings" />
            </row>
        </column>
    </column>

    <modal native:key="home-settings-modal" :visible="$settingsOpen" @dismiss="closeSettings" transition="fade" a11y-label="Settings">
        @include('native.partials.settings', ['sound' => $sound, 'music' => $music, 'haptics' => $haptics, 'quality' => $quality, 'qualities' => $qualities])
    </modal>

    <modal native:key="home-soon-modal" :visible="$soon !== null" @dismiss="closeSoon" transition="fade" a11y-label="Coming next">
        <column native:key="soon" class="w-full flex-1 px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}] justify-center safe-area-bottom">
            <x-ui.heading key="soon-title" :size="36">Coming next</x-ui.heading>
            <text native:key="soon-line" font="{{ Theme::FontText }}" class="text-[17] text-theme-cream/90">{{ $this->soonText() }}</text>
            <x-ui.button key="soon-ok" press="closeSoon" variant="violet" size="md">OK</x-ui.button>
        </column>
    </modal>
</native:game3d>
