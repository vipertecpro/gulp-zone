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
<text native:key="settings-sound-head" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-dim tracking-wide">SOUND</text>
<column native:key="settings-switches" class="w-full">
    @foreach ($switches as [$name, $title, $glyph, $on])
        <row native:key="settings-{{ $name }}" class="w-full h-[60] items-center gap-[{{ Theme::SpaceMedium }}] {{ $loop->last ? '' : 'border-b border-dashed border-theme-floor-hi' }}">
            <column native:key="settings-{{ $name }}-tile" class="w-[44] h-[44] rounded-[{{ Theme::RadiusSquare }}] bg-theme-rim/20 items-center justify-center">
                <icon native:key="settings-{{ $name }}-icon" name="{{ $glyph }}" size="24" color="{{ Theme::Rim }}" />
            </column>
            <column native:key="settings-{{ $name }}-text" class="flex-1">
                <text native:key="settings-{{ $name }}-label" font="{{ Theme::FontTextStrong }}" class="text-[16] text-theme-cream">{{ $title }}</text>
                <text native:key="settings-{{ $name }}-line" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-dim">{{ $on ? 'On' : 'Off' }}</text>
            </column>
            <x-ui.toggle :key="'settings-'.$name.'-toggle'" :press="'toggleSetting(\''.$name.'\')'" :on="$on" :label="$title" />
        </row>
    @endforeach
</column>
<text native:key="settings-graphics-head" font="{{ Theme::FontTextStrong }}" class="pt-[{{ Theme::SpaceSmall }}] text-[12] text-theme-dim tracking-wide">GRAPHICS</text>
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
