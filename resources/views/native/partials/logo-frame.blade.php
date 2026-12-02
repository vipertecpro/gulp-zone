{{-- The wordmark under the top bar: on Splash at the bar's height and more, so it stands where Home's does (Home's sits under its own bar, `top` below it). Splash's springs in (`animate`, ms); Home's stands still. --}}
@use('App\Ui\Theme')
<column native:key="{{ $key }}-logo-frame" class="w-full items-center pt-[{{ $top ?? Theme::SpaceSmall + Theme::BarHeight + Theme::SpaceLarge }}]">
    <x-ui.title :key="$key.'-logo'" :bound="$logo" :animate="$animate ?? 0" />
</column>
