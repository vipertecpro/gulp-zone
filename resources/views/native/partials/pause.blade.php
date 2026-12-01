{{-- Pause, in a modal over the frozen world: resume, restart the round, or go Home. --}}
@use('App\Ui\Theme')
<column native:key="pause" class="w-full flex-1 px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}] justify-center safe-area">
    <x-ui.heading key="pause-title" :line="$rules->mode->label().' · '.$clock.($rules->countsUp ? '' : ' left').' · '.number_format($score).' points'" :size="44">Paused</x-ui.heading>
    <x-ui.button key="pause-resume" press="resume">RESUME</x-ui.button>
    <x-ui.button key="pause-restart" press="restart" variant="violet" size="md">RESTART</x-ui.button>
    <x-ui.button key="pause-home" press="home" variant="secondary" size="md">{{ $goal !== null ? 'LEVELS' : 'HOME' }}</x-ui.button>
</column>
