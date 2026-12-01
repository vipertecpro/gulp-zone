{{--
    A card: the floor colour, a faint violet edge, rounded and padded,
    around a partial. (A native element can't come through a Blade slot:
    a slot runs before the component, so its elements would land outside
    the card. The card includes its body instead.)
    <x-ui.panel key="settings-card" body="native.partials.settings-body" />
--}}
@use('App\Ui\Theme')
@props(['key', 'body', 'with' => [], 'class' => ''])
<column native:key="{{ $key }}" class="w-full rounded-[{{ Theme::RadiusCard }}] bg-theme-floor/90 border border-theme-rim/30 p-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceMedium }}] {{ $class }}">
    @include($body, $with)
</column>
