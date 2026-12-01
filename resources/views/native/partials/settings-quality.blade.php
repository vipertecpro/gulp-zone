{{-- The graphics quality: Auto lets the engine pick and adjust as the phone warms up. --}}
@use('App\Ui\Theme')
<column native:key="settings-quality-text" class="w-full gap-[2]">
    <text native:key="settings-quality-label" font="{{ Theme::FontNumber }}" class="text-[20] text-theme-cream">Quality</text>
    <text native:key="settings-quality-line" font="{{ Theme::FontText }}" class="text-[13] text-theme-dim">Auto adjusts to keep the game smooth.</text>
</column>
<row native:key="settings-quality-row" class="w-full gap-[6] p-[4] rounded-full bg-theme-night/60">
    @foreach ($qualities as $option)
        <x-ui.segment :key="'quality-'.$option->value" :press="'setQuality(\''.$option->value.'\')'" :selected="$option->value === $quality">{{ $option->label() }}</x-ui.segment>
    @endforeach
</row>
