{{--
    One choice in a row of choices (the mode picker, the quality setting):
    violet when chosen, dim when not.
    <x-ui.segment key="mode-timed" press="pickMode('timed')" :selected="true">Timed</x-ui.segment>
--}}
@use('App\Ui\Theme')
@props(['key', 'press', 'selected' => false])
<pressable native:key="{{ $key }}" @press="{{ $press }}" press-scale="0.94" a11y-label="{{ trim(strip_tags((string) $slot)) }}{{ $selected ? ', chosen' : '' }}" class="flex-1 h-[42] rounded-full items-center justify-center {{ $selected ? 'bg-theme-rim' : 'bg-theme-night/40' }}">
    <text native:key="{{ $key }}-text" font="{{ Theme::FontNumber }}" class="text-[17] {{ $selected ? 'text-theme-night' : 'text-theme-dim' }}">{{ $slot }}</text>
</pressable>
