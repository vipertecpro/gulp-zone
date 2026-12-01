{{--
    Pause, in a popup over the frozen world: how the round stands, quick
    switches for sound, music and haptics, then Resume (the phone's back
    resumes too), Restart, and Home (or the level select, in Levels).
--}}
@use('App\Ui\Theme')
@php
    $switches = [
        ['sound', 'Sound', $settings->sound, 'volume_up', 'volume_off'],
        ['music', 'Music', $settings->music, 'music_note', 'music_off'],
        ['haptics', 'Haptics', $settings->haptics, 'vibration', 'mobile_off'],
    ];
    $where = $goal !== null ? 'Level '.$number : $rules->mode->label();
@endphp
<text native:key="pause-line" font="{{ Theme::FontTextStrong }}" class="w-full text-center text-[14] text-theme-dim">{{ $where }} · {{ $clock }}{{ $rules->countsUp ? '' : ' left' }} · {{ number_format($score) }} points</text>
<row native:key="pause-switches" class="w-full justify-center gap-[{{ Theme::SpaceMedium }}] py-[{{ Theme::SpaceSmall }}]">
    @foreach ($switches as [$name, $title, $on, $glyph, $off])
        <column native:key="pause-{{ $name }}" class="items-center gap-[{{ Theme::SpaceHair }}]">
            <column native:key="pause-{{ $name }}-tile" class="w-[64] h-[67]">
                <column native:key="pause-{{ $name }}-lip" class="absolute top-[3] left-0 w-[64] h-[64] rounded-[{{ Theme::RadiusTile }}] {{ $on ? 'bg-theme-rim-lip' : 'bg-theme-floor-lip' }}" />
                <pressable native:key="pause-{{ $name }}-face" @press="toggleSetting('{{ $name }}')" press-translate-y="3" press-scale="0.95" press-opacity="1" a11y-label="{{ $title }}, {{ $on ? 'on' : 'off' }}" class="absolute top-0 left-0 w-[64] h-[64] rounded-[{{ Theme::RadiusTile }}] border-2 items-center justify-center {{ $on ? 'bg-gradient-to-b from-theme-rim-hi to-theme-rim border-theme-rim-lip/60' : 'bg-gradient-to-b from-theme-floor-hi to-theme-floor border-theme-floor-hi' }}">
                    <icon native:key="pause-{{ $name }}-icon" name="{{ $on ? $glyph : $off }}" size="30" color="{{ $on ? Theme::Night : Theme::Dim }}" />
                </pressable>
            </column>
            <text native:key="pause-{{ $name }}-caption" font="{{ Theme::FontTextStrong }}" class="text-[12] {{ $on ? 'text-theme-cream' : 'text-theme-dim' }}">{{ $title }}</text>
        </column>
    @endforeach
</row>
<x-ui.button key="pause-resume" press="resume">RESUME</x-ui.button>
<x-ui.button key="pause-restart" press="restart" variant="violet" size="md" icon="replay">RESTART</x-ui.button>
<x-ui.button key="pause-home" press="home" variant="secondary" size="md" :icon="$goal !== null ? 'map' : 'home'">{{ $goal !== null ? 'LEVELS' : 'HOME' }}</x-ui.button>
