{{--
    A popup inside a mobile-ui modal (whose see-through night is the scrim),
    every popup the same: a framed panel with a violet ribbon over its top
    edge carrying the title, and a round alert close button over its
    top-right corner calling `close`, the screen's method, all over its own
    scrim (the modal's own fill is clear: Theme::ScrimOpacity). It sits centred
    between the phone's bars: its foot is padded by the row the modal puts
    above it (Theme::ModalTopRow, the status bar included) and by `bottom`,
    the bottom bar's height (NativeComponents\Concerns\KnowsTheBars). The ribbon and the close button are absolute,
    so they draw over the frame, placed from the frame's top (an absolute
    child is placed inside its parent's padding). The body is a partial:
    a native element can't come through a Blade slot (a slot runs before the
    component, so its elements would land outside the frame).
    <x-ui.popup key="settings" title="SETTINGS" close="closeSettings" body="native.partials.settings-body" />
--}}
@use('App\Ui\Theme')
@props(['key', 'title', 'body', 'close', 'with' => [], 'bottom' => 0.0])
<column native:key="{{ $key }}" class="w-full h-full">
    {{-- The scrim reaches up over the row the modal puts above it, to the screen's top edge; the popup is an absolute layer after it, so it draws on top. --}}
    <column native:key="{{ $key }}-scrim" class="absolute -top-[240] left-0 right-0 bottom-0 bg-theme-night-deep/{{ Theme::ScrimOpacity }}" />
    <column native:key="{{ $key }}-place" class="absolute inset-0 items-center justify-center px-[{{ Theme::SpaceSection }}] pb-[{{ Theme::ModalTopRow + (int) round($bottom) }}]">
        <column native:key="{{ $key }}-wrap" class="w-full max-w-[{{ Theme::PopupWidth }}] pt-[{{ (int) (Theme::Ribbon / 2) }}]">
            <column native:key="{{ $key }}-lip" class="w-full rounded-[{{ Theme::RadiusPopup }}] bg-theme-rim-lip/80 pb-[5]">
                <column native:key="{{ $key }}-frame" class="w-full rounded-[{{ Theme::RadiusPopup }}] bg-gradient-to-b from-theme-floor-hi to-theme-floor border-[3] border-theme-rim/50 px-[{{ Theme::SpaceLarge }}] pt-[{{ Theme::Ribbon / 2 + 18 }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceMedium }}]">
                    @include($body, $with)
                </column>
            </column>
            <row native:key="{{ $key }}-ribbon-at" class="absolute -top-[{{ (int) (Theme::Ribbon / 2) }}] left-0 right-0 justify-center">
                <column native:key="{{ $key }}-ribbon-width" class="w-[70%]">
                    <x-ui.ribbon :key="$key.'-ribbon'">{{ $title }}</x-ui.ribbon>
                </column>
            </row>
            <column native:key="{{ $key }}-close-at" class="absolute -top-[14] -right-[14]">
                <x-ui.icon-button :key="$key.'-close'" :press="$close" icon="close" label="Close" variant="alert" :size="44" />
            </column>
        </column>
    </column>
</column>
