{{-- Settings, in a modal over Home: the three switches and the quality, each saved as it changes. --}}
@use('App\Ui\Theme')
<column native:key="settings" class="w-full flex-1 px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}] safe-area-bottom">
    <x-ui.heading key="settings-title" line="Saved on this phone." :size="36">Settings</x-ui.heading>
    <x-ui.panel key="settings-switches" body="native.partials.settings-switches" :with="['sound' => $sound, 'music' => $music, 'haptics' => $haptics]" />
    <x-ui.panel key="settings-quality" body="native.partials.settings-quality" :with="['quality' => $quality, 'qualities' => $qualities]" />
    <column native:key="settings-space" class="flex-1" />
    <x-ui.button key="settings-done" press="closeSettings" variant="violet" size="md">DONE</x-ui.button>
</column>
