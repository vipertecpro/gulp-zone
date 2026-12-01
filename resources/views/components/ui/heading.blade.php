{{--
    A section title in Baloo 2, with an optional small line under it in Inter.
    <x-ui.heading key="settings-title" line="Saved on this phone.">Settings</x-ui.heading>
--}}
@use('App\Ui\Theme')
@props(['key', 'line' => null, 'size' => 30])
<column native:key="{{ $key }}" class="w-full gap-[2]">
    <text native:key="{{ $key }}-text" font="{{ Theme::FontTitle }}" class="text-[{{ $size }}] text-theme-cream">{{ $slot }}</text>
    @if ($line !== null)
        <text native:key="{{ $key }}-line" font="{{ Theme::FontText }}" class="text-[14] text-theme-dim">{{ $line }}</text>
    @endif
</column>
