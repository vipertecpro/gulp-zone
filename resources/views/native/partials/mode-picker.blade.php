{{-- Home's mode picker: one segment a mode, and the chosen one's line. --}}
@use('App\Ui\Theme')
<row native:key="modes-row" class="w-full gap-[6] p-[4] rounded-full bg-theme-night/60">
    @foreach ($modes as $mode)
        <x-ui.segment :key="'mode-'.$mode->value" :press="'pickMode(\''.$mode->value.'\')'" :selected="$mode === $chosen">{{ $mode->label() }}</x-ui.segment>
    @endforeach
</row>
<text native:key="modes-line" font="{{ Theme::FontText }}" class="w-full text-center text-[14] text-theme-cream/85 px-[{{ Theme::SpaceSmall }}]">{{ $chosen->line() }}</text>
