{{--
    One choice in a row of choices (the mode picker, the quality setting):
    the violet face in Lilita One when chosen, a dim label when not. The row
    is a ui.segments track.
    <x-ui.segment key="mode-timed" press="pickMode('timed')" :selected="true">Timed</x-ui.segment>
--}}
@use('App\Ui\Theme')
@props(['key', 'press', 'selected' => false, 'size' => 18])
<pressable native:key="{{ $key }}" @press="{{ $press }}" press-scale="0.94" a11y-label="{{ trim(strip_tags((string) $slot)) }}{{ $selected ? ', chosen' : '' }}" class="flex-1 h-[34] rounded-full items-center justify-center {{ $selected ? 'bg-gradient-to-b from-theme-rim-hi to-theme-rim border-2 border-theme-rim-lip/50' : '' }}">
    @if ($selected)
        <text native:key="{{ $key }}-text" font="{{ Theme::FontDisplay }}" class="text-[{{ $size }}] text-theme-night tracking-wide">{{ $slot }}</text>
    @else
        <text native:key="{{ $key }}-text" font="{{ Theme::FontTextStrong }}" class="text-[14] text-theme-dim">{{ $slot }}</text>
    @endif
</pressable>
