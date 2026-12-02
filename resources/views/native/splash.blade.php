{{--
    The first screen: see App\NativeComponents\Splash. A night layer covers
    the whole view, bars included (:safe="false"), so nothing shows while
    the engine starts; the wordmark sits in the safe area at Home's place,
    so the fade between the two screens keeps it still, and drops in as
    soon as the screen is laid out.
--}}
@use('App\Ui\Logo')
<native:game3d name="gulp" :scene="$this->world()" :safe="false" @ready="onReady" @timer="onTimer" class="w-full h-full bg-theme-night">
    <column native:key="splash-night" class="absolute inset-0 bg-theme-night" />
    <column native:key="splash-safe" class="absolute inset-0 safe-area">
        @include('native.partials.logo-frame', ['key' => 'splash', 'logo' => Logo::state($shown), 'animate' => config()->integer('gulp.splash.drop_ms')])
    </column>
</native:game3d>
