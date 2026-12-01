{{--
    A menu screen's background over the world: the night gradient (lighter
    at the top) and our faint "Gulp pattern" (public/img/pattern.webp, drawn
    by art/ui-art.swift). It is absolute, so the screen's content goes in an
    absolute layer after it to draw on top.
    <x-ui.backdrop key="levels-backdrop" />
--}}
@props(['key'])
<column native:key="{{ $key }}" class="absolute inset-0 bg-gradient-to-b from-theme-night-hi via-theme-night to-theme-night-deep">
    <image native:key="{{ $key }}-pattern" src="img/pattern.webp" fit="cover" class="absolute inset-0" />
</column>
