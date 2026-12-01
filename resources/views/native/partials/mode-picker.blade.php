{{-- Home's mode picker: one segment a mode on a dark track, and the chosen one's line under it. --}}
@use('App\Ui\Theme')
<column native:key="modes" class="w-full gap-[6]">
    <row native:key="modes-row" class="w-full h-[46] p-[4] gap-[4] rounded-full bg-theme-night-deep/85 border-2 border-theme-floor-hi">
        @foreach ($modes as $mode)
            <x-ui.segment :key="'mode-'.$mode->value" :press="'pickMode(\''.$mode->value.'\')'" :selected="$mode === $chosen">{{ $mode->label() }}</x-ui.segment>
        @endforeach
    </row>
    <text native:key="modes-line" font="{{ Theme::FontText }}" class="w-full text-center text-[13] text-theme-cream/85">{{ $chosen->line() }}</text>
</column>
