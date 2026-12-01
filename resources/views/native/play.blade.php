{{-- A round: see App\NativeComponents\Play. --}}
<native:game3d name="gulp" :scene="$this->world()" touch="drag:stick" @ready="onReady" @collision="onCollision" @timer="onTimer" class="w-full h-full">
    <column native:key="play-hud" class="w-full pt-4 px-4 gap-2">
        <row native:key="play-top" class="w-full items-center justify-between">
            <text native:key="play-score" class="text-2xl font-bold text-white">{{ number_format($score) }}</text>
            <text native:key="play-clock" class="text-xl font-bold text-white">{{ intdiv($secondsLeft, 60) }}:{{ str_pad((string) ($secondsLeft % 60), 2, '0', STR_PAD_LEFT) }}</text>
        </row>
        <row native:key="play-size" class="w-full items-center gap-2">
            <text native:key="play-tier" class="text-sm font-bold text-white">Size {{ $tier }}</text>
            <progress-bar native:key="play-bar" class="flex-1" :value="$this->progress()" :color="theme('rim')" :track-color="theme('night')" />
        </row>
        @if ($multiplier > 1)
            <text native:key="play-combo" class="text-lg font-bold text-theme-amber">×{{ $multiplier }}</text>
        @endif
        @if ($over)
            <text native:key="play-over" class="text-3xl font-bold text-white text-center w-full pt-40">Nightfall</text>
        @endif
    </column>
</native:game3d>
