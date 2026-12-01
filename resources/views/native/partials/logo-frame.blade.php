{{-- The top of Splash and Home: the bar's height, then the wordmark, so it stands at the same place on both. --}}
@use('App\Ui\Theme')
<column native:key="{{ $key }}-logo-frame" class="w-full items-center pt-[{{ Theme::SpaceSmall + Theme::BarHeight + Theme::SpaceLarge }}]">
    <x-ui.title :key="$key.'-logo'" :bound="$logo" />
</column>
