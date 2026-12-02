{{--
    One setting with its switch, the same in Settings and Pause: an icon in a
    violet square, the name and whether it is on, the switch at the end, and
    a dashed line under every row but the last.
    <x-ui.switch-row key="settings-sound" title="Sound" glyph="volume_up" :on="$sound" press="toggleSetting('sound')" />
--}}
@use('App\Ui\Theme')
@props(['key', 'title', 'glyph', 'on', 'press', 'last' => false])
<row native:key="{{ $key }}" class="w-full h-[60] items-center gap-[{{ Theme::SpaceMedium }}] {{ $last ? '' : 'border-b border-dashed border-theme-floor-hi' }}">
    <column native:key="{{ $key }}-tile" class="w-[44] h-[44] rounded-[{{ Theme::RadiusSquare }}] bg-theme-rim/20 items-center justify-center">
        <icon native:key="{{ $key }}-icon" name="{{ $glyph }}" size="24" color="{{ $on ? Theme::Rim : Theme::Dim }}" />
    </column>
    <column native:key="{{ $key }}-text" class="flex-1">
        <text native:key="{{ $key }}-label" font="{{ Theme::FontTextStrong }}" class="text-[16] text-theme-cream">{{ $title }}</text>
        <text native:key="{{ $key }}-line" font="{{ Theme::FontTextStrong }}" class="text-[12] text-theme-dim">{{ $on ? 'On' : 'Off' }}</text>
    </column>
    <x-ui.toggle :key="$key.'-toggle'" :press="$press" :on="$on" :label="$title" />
</row>
