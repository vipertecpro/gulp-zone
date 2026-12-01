{{-- Sound, music and haptics, each its own switch. native:model needs the property's name written out, so the rows are too; Home's updated* hooks save them. --}}
@use('App\Ui\Theme')
<row native:key="settings-sound" class="w-full items-center justify-between gap-[{{ Theme::SpaceMedium }}]">
    <column native:key="settings-sound-text" class="flex-1 gap-[2]">
        <text native:key="settings-sound-label" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream">Sound</text>
        <text native:key="settings-sound-line" font="{{ Theme::FontText }}" class="text-[13] text-theme-dim">Taps and game sounds.</text>
    </column>
    <toggle native:key="settings-sound-toggle" native:model="sound" a11y-label="Sound" />
</row>
<row native:key="settings-music" class="w-full items-center justify-between gap-[{{ Theme::SpaceMedium }}]">
    <column native:key="settings-music-text" class="flex-1 gap-[2]">
        <text native:key="settings-music-label" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream">Music</text>
        <text native:key="settings-music-line" font="{{ Theme::FontText }}" class="text-[13] text-theme-dim">Background music.</text>
    </column>
    <toggle native:key="settings-music-toggle" native:model="music" a11y-label="Music" />
</row>
<row native:key="settings-haptics" class="w-full items-center justify-between gap-[{{ Theme::SpaceMedium }}]">
    <column native:key="settings-haptics-text" class="flex-1 gap-[2]">
        <text native:key="settings-haptics-label" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream">Haptics</text>
        <text native:key="settings-haptics-line" font="{{ Theme::FontText }}" class="text-[13] text-theme-dim">A light buzz on taps.</text>
    </column>
    <toggle native:key="settings-haptics-toggle" native:model="haptics" a11y-label="Haptics" />
</row>
