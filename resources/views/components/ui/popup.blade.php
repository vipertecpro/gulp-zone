{{--
    A popup over the screen, every popup the same: a framed panel with a
    violet ribbon over its top edge carrying the title, and a round alert
    close button over its top-right corner calling `close`, the screen's
    method, on a scrim that dims the screen behind it.

    It is drawn in the screen itself, the last layer of its game3d element,
    not in a mobile-ui modal: a modal is a window of its own and brings the
    phone's bars back over a full-screen game (PLUGIN_ROADMAP M-08). So the
    screen closes it on the phone's back (its onBackPressed), and the scrim
    takes every tap that misses the card's buttons (NativeComponents\Concerns\HasPopups),
    so none reaches the screen behind. The scrim reaches past the element's
    edges, which a safe element pads its children inside; `safe` centres the
    card between the phone's bars and cutout, for an element drawn under
    them (`:safe="false"`). The ribbon and the close button are absolute, so
    they draw over the frame, placed from the frame's top (an absolute child
    is placed inside its parent's padding). The body is a partial: a native
    element can't come through a Blade slot (a slot runs before the
    component, so its elements would land outside the frame).
    @if ($settingsOpen) <x-ui.popup key="settings" title="SETTINGS" close="closeSettings" :safe="true" body="native.partials.settings" /> @endif
--}}
@use('App\Ui\Theme')
@props(['key', 'title', 'body', 'close', 'with' => [], 'safe' => false])
<column native:key="{{ $key }}" class="absolute inset-0">
    <pressable native:key="{{ $key }}-scrim" @press="stayOnPopup" press-opacity="1" a11y-label="{{ $title }}" class="absolute -top-[120] -bottom-[120] -left-[48] -right-[48] bg-theme-night-deep/{{ Theme::ScrimOpacity }}" />
    <column native:key="{{ $key }}-place" class="absolute inset-0 {{ $safe ? 'safe-area' : '' }} items-center justify-center px-[{{ Theme::SpaceSection }}]">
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
