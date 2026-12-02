{{--
    The GULP ZONE wordmark: Baloo 2, cream and amber, each word on a violet
    rim with a soft violet glow behind. Given `animate` (ms), it springs
    between App\Ui\Logo's states as `bound` changes (Splash's drop-in);
    without, it stands still at the shown state (Home).
    An invisible copy of each word sizes its box; the drawn layers are
    absolute over it (an absolute child draws over the flow), in paint
    order: glow, rim, face. The glow's box reaches past the word so its
    blur is not cut off at the edges.
    <x-ui.title key="home-logo" />  <x-ui.title key="splash-logo" :bound="Logo::state($shown)" :animate="600" />
--}}
@use('App\Ui\Logo')
@use('App\Ui\Theme')
@props(['key', 'bound' => null, 'animate' => 0, 'size' => 96])
@php
    $bound ??= Logo::state(true);
    $words = [['GULP', 'gulp', 'text-theme-cream'], ['ZONE', 'zone', 'text-theme-amber']];
    $overlap = (int) round($size * 0.5);
    $glowReach = (int) round($size * 0.25);
@endphp
<column native:key="{{ $key }}" class="w-full items-center" rotate="-4" a11y-label="Gulp Zone">
    @foreach ($words as [$word, $part, $ink])
        <column native:key="{{ $key }}-{{ $part }}" class="items-center {{ $loop->first ? '' : '-mt-['.$overlap.']' }}" :scale="$bound[$part]['scale']" :opacity="$bound[$part]['opacity']" :translate-y="$bound[$part]['y']" animate-duration="{{ $animate }}" animate-delay="{{ $bound[$part]['delay'] }}" animate-easing="spring">
            <text native:key="{{ $key }}-{{ $part }}-size" font="{{ Theme::FontTitle }}" opacity="0" class="text-[{{ $size }}] text-theme-night">{{ $word }}</text>
            <column native:key="{{ $key }}-{{ $part }}-glow" class="absolute -inset-[{{ $glowReach }}] items-center justify-center blur-[18px]" :opacity="$bound['glow']['opacity']" animate-duration="{{ $animate }}" animate-delay="{{ $bound['glow']['delay'] }}" animate-easing="ease-out">
                <text native:key="{{ $key }}-{{ $part }}-glow-text" font="{{ Theme::FontTitle }}" class="text-[{{ $size }}] text-theme-rim">{{ $word }}</text>
            </column>
            <column native:key="{{ $key }}-{{ $part }}-rim" class="absolute inset-0 items-center justify-center">
                <text native:key="{{ $key }}-{{ $part }}-rim-text" font="{{ Theme::FontTitle }}" text-outline="9" class="text-[{{ $size }}] text-theme-rim">{{ $word }}</text>
            </column>
            <column native:key="{{ $key }}-{{ $part }}-face" class="absolute inset-0 items-center justify-center">
                <text native:key="{{ $key }}-{{ $part }}-face-text" font="{{ Theme::FontTitle }}" class="text-[{{ $size }}] {{ $ink }}">{{ $word }}</text>
            </column>
        </column>
    @endforeach
</column>
