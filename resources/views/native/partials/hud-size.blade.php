{{--
    The hole's size and how far it is to the next: a violet cap holding the
    size number at the start of a bar that fills violet, with a tick every
    tenth. The cap pops as the hole grows.
--}}
@use('App\Ui\Motion')
@use('App\Ui\Theme')
<row native:key="hud-size" class="w-full h-[{{ Theme::SizeCap }}] items-center" a11y-label="Size {{ $tier }}, {{ (int) round($progress * 100) }} percent to the next">
    <column native:key="hud-size-track" class="flex-1 ml-[{{ Theme::SizeCap / 2 }}] h-[{{ Theme::SizeBar }}] rounded-full bg-theme-night-deep/80 border-2 border-theme-floor-hi">
        @if ($progress > 0.0)
            <column native:key="hud-size-fill" class="w-[{{ max(4, min(100, (int) round($progress * 100))) }}%] h-full rounded-full bg-gradient-to-r from-theme-rim to-theme-rim-hi" />
        @endif
        <row native:key="hud-size-ticks" class="absolute inset-0">
            @for ($tick = 1; $tick <= 10; $tick++)
                <column native:key="hud-size-tick-{{ $tick }}" class="flex-1 h-full {{ $tick < 10 ? 'border-r-2 border-theme-night/40' : '' }}" />
            @endfor
        </row>
    </column>
    <column native:key="hud-size-cap-at" class="absolute left-0 top-0" :scale="Motion::rise($pop['grow'], 1.25, 0.35)">
        <column native:key="hud-size-cap" class="w-[{{ Theme::SizeCap }}] h-[{{ Theme::SizeCap }}] rounded-full bg-gradient-to-b from-theme-rim-hi to-theme-rim border-2 border-theme-rim-lip items-center justify-center" :scale="Motion::settle($pop['grow'], 1.25, 0.35)">
            <text native:key="hud-size-number" font="{{ Theme::FontNumber }}" class="text-[16] text-theme-night">{{ $tier }}</text>
        </column>
    </column>
    @if ($progress >= 1.0)
        <row native:key="hud-size-max-at" class="absolute top-0 bottom-0 right-[{{ Theme::SpaceSmall }}] items-center">
            <text native:key="hud-size-max" font="{{ Theme::FontDisplay }}" class="text-[12] text-theme-night tracking-wide">MAX</text>
        </row>
    @endif
</row>
