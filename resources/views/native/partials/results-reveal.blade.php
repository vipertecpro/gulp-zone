{{-- A skin a level-up unlocked, revealed in a modal: each skin's rim and opening grow in on a soft halo of its colour, smaller when a big jump unlocks three. --}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
@php
    $art = count($skins) > 2 ? 96 : 136;
@endphp
<column native:key="reveal" class="w-full flex-1 px-[{{ Theme::Gutter }}] pb-[{{ Theme::SpaceLarge }}] gap-[{{ Theme::SpaceLarge }}] items-center justify-center safe-area">
    <text native:key="reveal-title" font="{{ Theme::FontTitle }}" class="text-[44] text-theme-amber">NEW SKIN!</text>
    <row native:key="reveal-skins" class="w-full justify-center gap-[{{ Theme::SpaceLarge }}]">
        @foreach ($skins as $skin)
            <column native:key="reveal-{{ $skin->value }}" class="items-center gap-[{{ Theme::SpaceMedium }}]" :scale="$reveal->interpolate([0.0, 1.0], [0.3, 1.0])" :opacity="Motion::fadeIn($reveal, 0.2)">
                <column native:key="reveal-{{ $skin->value }}-art" class="w-[{{ $art }}] h-[{{ $art }}] rounded-full bg-[{{ $skin->rim() }}55] items-center justify-center">
                    <column native:key="reveal-{{ $skin->value }}-rim" class="w-[{{ (int) round($art * 0.82) }}] h-[{{ (int) round($art * 0.82) }}] rounded-full bg-[{{ $skin->rim() }}] items-center justify-center">
                        <column native:key="reveal-{{ $skin->value }}-mouth" class="w-[{{ (int) round($art * 0.56) }}] h-[{{ (int) round($art * 0.56) }}] rounded-full bg-[{{ $skin->inner() }}]" />
                    </column>
                </column>
                <text native:key="reveal-{{ $skin->value }}-name" font="{{ Theme::FontNumber }}" class="text-[{{ count($skins) > 2 ? 17 : 22 }}] text-theme-cream">{{ $skin->label() }}</text>
            </column>
        @endforeach
    </row>
    <text native:key="reveal-line" font="{{ Theme::FontText }}" class="text-[15] text-theme-dim text-center">Unlocked on your way to level {{ $summary->levelAfter }}.</text>
    <x-ui.button key="reveal-ok" press="closeReveal" variant="violet" size="md">NICE!</x-ui.button>
</column>
