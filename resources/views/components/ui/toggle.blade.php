{{--
    An on/off switch: a violet track with a cream knob to the right when on,
    a dark track with a dim knob to the left when off. Tapping it calls the
    screen's method, which flips and saves the setting.
    <x-ui.toggle key="sound-toggle" press="toggleSetting('sound')" :on="$sound" label="Sound" />
--}}
@props(['key', 'press', 'on', 'label'])
<pressable native:key="{{ $key }}" @press="{{ $press }}" press-scale="0.94" a11y-label="{{ $label }}, {{ $on ? 'on' : 'off' }}" class="w-[56] h-[32] rounded-full border-2 {{ $on ? 'bg-theme-rim border-theme-rim-lip/60' : 'bg-theme-night-deep border-theme-floor-hi' }}">
    <column native:key="{{ $key }}-knob" class="absolute top-[2] left-[{{ $on ? 26 : 2 }}] w-[24] h-[24] rounded-full {{ $on ? 'bg-theme-cream' : 'bg-theme-dim' }}" />
</pressable>
