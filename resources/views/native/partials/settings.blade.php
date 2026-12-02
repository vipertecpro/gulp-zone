{{--
    Settings, in a popup over Home: sound, music and haptics, each a row with
    its own switch; the graphics quality; and the version. Each change is
    saved as it is made (Home::toggleSetting, Home::setQuality).
--}}
@use('App\Ui\Theme')
@php
    $switches = [
        ['sound', 'Sound', 'volume_up', $sound],
        ['music', 'Music', 'music_note', $music],
        ['haptics', 'Haptics', 'vibration', $haptics],
    ];
@endphp
<x-ui.section-head key="settings-sound-head">SOUND</x-ui.section-head>
<column native:key="settings-switches" class="w-full">
    @foreach ($switches as [$name, $title, $glyph, $on])
        <x-ui.switch-row :key="'settings-'.$name" :title="$title" :glyph="$glyph" :on="$on" :press="'toggleSetting(\''.$name.'\')'" :last="$loop->last" />
    @endforeach
</column>
<x-ui.section-head key="settings-graphics-head" :top="true">GRAPHICS</x-ui.section-head>
<row native:key="settings-quality-row" class="w-full h-[46] p-[4] gap-[4] rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi">
    @foreach ($qualities as $option)
        <x-ui.segment :key="'quality-'.$option->value" :press="'setQuality(\''.$option->value.'\')'" :selected="$option->value === $quality" :size="16">{{ $option->label() }}</x-ui.segment>
    @endforeach
</row>
<text native:key="settings-quality-line" font="{{ Theme::FontText }}" class="text-[12] text-theme-dim">Auto adjusts to keep the game smooth.</text>
<column native:key="settings-about" class="w-full items-center pt-[{{ Theme::SpaceSmall }}] gap-[2]">
    <text native:key="settings-saved" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-dim">Saved on this phone.</text>
    <text native:key="settings-version" font="{{ Theme::FontText }}" class="text-[12] text-theme-dim">Version {{ $version }}</text>
</column>
