{{--
    Pause, in a popup over the frozen world: how the round stands, the same
    sound, music and haptics rows as Settings, then Resume (the close button
    and the phone's back resume too), Restart, and Home (or the level
    select, in Levels).
--}}
@use('App\Ui\Theme')
@php
    $switches = [
        ['sound', 'Sound', 'volume_up', $settings->sound],
        ['music', 'Music', 'music_note', $settings->music],
        ['haptics', 'Haptics', 'vibration', $settings->haptics],
    ];
    $where = $goal !== null ? 'Level '.$number : $rules->mode->label();
@endphp
<text native:key="pause-line" font="{{ Theme::FontTextStrong }}" class="w-full text-center text-[14] text-theme-dim">{{ $where }} · {{ $clock }}{{ $rules->countsUp ? '' : ' left' }} · {{ number_format($score) }} points</text>
<x-ui.section-head key="pause-sound-head">SOUND</x-ui.section-head>
<column native:key="pause-switches" class="w-full">
    @foreach ($switches as [$name, $title, $glyph, $on])
        <x-ui.switch-row :key="'pause-'.$name" :title="$title" :glyph="$glyph" :on="$on" :press="'toggleSetting(\''.$name.'\')'" :last="$loop->last" />
    @endforeach
</column>
<x-ui.button key="pause-resume" press="resume">RESUME</x-ui.button>
<x-ui.button key="pause-restart" press="restart" variant="violet" size="md" icon="replay">RESTART</x-ui.button>
<x-ui.button key="pause-home" press="home" variant="secondary" size="md" :icon="$goal !== null ? 'map' : 'home'">{{ $goal !== null ? 'LEVELS' : 'HOME' }}</x-ui.button>
