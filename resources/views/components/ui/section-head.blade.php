{{--
    A popup section's heading, the same in every popup: small, dim, spaced capitals.
    <x-ui.section-head key="settings-sound-head">SOUND</x-ui.section-head>
--}}
@use('App\Ui\Theme')
@props(['key', 'top' => false])
<text native:key="{{ $key }}" font="{{ Theme::FontTextStrong }}" class="w-full {{ $top ? 'pt-['.Theme::SpaceSmall.']' : '' }} text-[12] text-theme-dim tracking-wide">{{ $slot }}</text>
