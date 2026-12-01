{{-- A skin a level-up unlocked, revealed in a popup: each skin's picture grows in, smaller when a big jump unlocks three. --}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@php
    $art = count($skins) > 2 ? 84 : 128;
@endphp
<row native:key="reveal-skins" class="w-full justify-center gap-[{{ Theme::SpaceMedium }}]">
    @foreach ($skins as $skin)
        <column native:key="reveal-{{ $skin->value }}" class="items-center gap-[{{ Theme::SpaceSmall }}]" :scale="$reveal->interpolate([0.0, 1.0], [0.3, 1.0])" :opacity="Motion::fadeIn($reveal, 0.2)">
            <image native:key="reveal-{{ $skin->value }}-art" src="{{ $skin->picture() }}" fit="contain" alt="{{ $skin->label() }}" class="w-[{{ $art }}] h-[{{ $art }}]" />
            <text native:key="reveal-{{ $skin->value }}-name" font="{{ Theme::FontDisplay }}" class="text-[{{ count($skins) > 2 ? 16 : 22 }}] text-theme-cream">{{ $skin->label() }}</text>
        </column>
    @endforeach
</row>
<text native:key="reveal-line" font="{{ Theme::FontText }}" class="w-full text-[14] text-theme-dim text-center">Unlocked on your way to level {{ $summary->levelAfter }}. Wear it from Skins.</text>
<x-ui.button key="reveal-ok" press="closeReveal" variant="violet" size="md">NICE!</x-ui.button>
