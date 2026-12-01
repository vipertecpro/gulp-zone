{{--
    A small alert badge: a count or "!" in cream on the alert colour, ringed in
    night so it stands off whatever it sits on. The digits ride a night
    outline layer, as cream on alert alone is too faint to read.
    <x-ui.badge key="skins-badge">!</x-ui.badge>
--}}
@use('App\Ui\Theme')
@props(['key'])
<column native:key="{{ $key }}" class="w-[22] h-[22] rounded-full bg-theme-alert border-2 border-theme-night items-center justify-center" a11y-label="{{ trim(strip_tags((string) $slot)) }}">
    <text native:key="{{ $key }}-outline" font="{{ Theme::FontNumber }}" text-outline="2" class="text-[13] text-theme-night">{{ $slot }}</text>
    <column native:key="{{ $key }}-face" class="absolute inset-0 items-center justify-center">
        <text native:key="{{ $key }}-text" font="{{ Theme::FontNumber }}" class="text-[13] text-theme-cream">{{ $slot }}</text>
    </column>
</column>
