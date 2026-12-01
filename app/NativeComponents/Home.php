<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Mode;
use App\Game\Progression;
use App\Game\Quality;
use App\Game\Settings;
use App\Scenes\CityScene;
use App\Scenes\HomeScene;
use App\Services\Feedback;
use App\Services\ProfileRepository;
use App\Services\SettingsApplier;
use App\Ui\Theme;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\Transition;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Scene;

/**
 * The menu over the orbiting city: coins and level, the wordmark, the
 * mode picker, Play (a round, or in Levels the level select), Skins and
 * Settings. It shows Splash's running world
 * (the same scene) and lifts the night off it as it opens. Play hands the
 * very same world to the round with a fade of the menu: the city never
 * reloads, and Play flies the camera down to the hole. A round comes back
 * here with the city put back under night, which this screen lifts again.
 */
final class Home extends NativeComponent
{
    public string $mode = 'timed';

    public int $coins = 0;

    public int $level = 1;

    public bool $settingsOpen = false;

    public bool $sound = true;

    public bool $music = true;

    public bool $haptics = true;

    public string $quality = 'auto';

    /** What the "coming next" sheet is about: a mode's value or `skins`; null when it is closed. */
    public ?string $soon = null;

    /** Play was pressed and the round is opening: a second tap does nothing. */
    public bool $leaving = false;

    public function mount(): void
    {
        $profile = resolve(ProfileRepository::class)->load();
        $this->mode = $profile->mode->value;
        $this->sound = $profile->sound;
        $this->music = $profile->music;
        $this->haptics = $profile->haptics;
        $this->quality = $profile->quality->value;
        $this->refresh();
    }

    /** Back from a round: the coins and level it banked. */
    public function onResume(): void
    {
        $this->leaving = false;
        $this->refresh();
    }

    public function world(): Scene
    {
        return resolve(HomeScene::class)->build();
    }

    /** Home shows the world (Splash's, or its own again after a round): lift the night. Safe to run again. */
    public function onReady(string $payload = ''): void
    {
        $this->leaving = false;
        $batch = Game3d::scene(CityScene::Engine);
        resolve(SettingsApplier::class)->onWorld($this->settings(), $batch)
            ->fade(0.0, Theme::Night, over: config()->float('gulp.home.reveal'))
            ->send();
    }

    public function pickMode(string $mode): void
    {
        $chosen = Mode::tryFrom($mode);
        if (! $chosen instanceof Mode) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->mode = resolve(ProfileRepository::class)->chooseMode($chosen)->mode->value;
    }

    /** Play: a round of Timed or Solo, Levels mode's path, or the "coming next" sheet for Battle. All keep this running world. */
    public function play(): void
    {
        if ($this->leaving) {
            return;
        }
        $mode = Mode::tryFrom($this->mode) ?? Mode::Timed;
        if (! $mode->playable()) {
            resolve(Feedback::class)->tap();
            $this->soon = $mode->value;

            return;
        }
        resolve(Feedback::class)->confirm();
        $this->leaving = true;
        $this->navigate($mode->quickPlay() ? '/play' : '/levels', transition: Transition::Fade);
    }

    public function openSkins(): void
    {
        resolve(Feedback::class)->tap();
        $this->soon = 'skins';
    }

    public function closeSoon(): void
    {
        resolve(Feedback::class)->tap();
        $this->soon = null;
    }

    public function openSettings(): void
    {
        resolve(Feedback::class)->tap();
        $this->settingsOpen = true;
    }

    public function closeSettings(): void
    {
        resolve(Feedback::class)->confirm();
        $this->settingsOpen = false;
    }

    public function updatedSound(): void
    {
        $this->saveSettings();
    }

    public function updatedMusic(): void
    {
        $this->saveSettings();
    }

    public function updatedHaptics(): void
    {
        $this->saveSettings();
    }

    public function setQuality(string $quality): void
    {
        if (! Quality::tryFrom($quality) instanceof Quality) {
            return;
        }
        $this->quality = $quality;
        $settings = $this->saveSettings();
        resolve(SettingsApplier::class)->quality($settings, Game3d::scene(CityScene::Engine))->send();
    }

    /** The line on the "coming next" sheet. */
    public function soonText(): string
    {
        $mode = $this->soon === null ? null : Mode::tryFrom($this->soon);

        return $mode instanceof Mode
            ? $mode->label().' is coming next. Levels, Timed and Solo are ready to play now.'
            : 'Hole skins are coming next: Violet Rim, Monster Mouth, Alien Maw and Star Vortex.';
    }

    public function render(): View
    {
        return view('native.home', [
            'modes' => Mode::cases(),
            'chosen' => Mode::tryFrom($this->mode) ?? Mode::Timed,
            'qualities' => Quality::cases(),
        ]);
    }

    private function refresh(): void
    {
        $profile = resolve(ProfileRepository::class)->load();
        $this->coins = $profile->coins;
        $this->level = resolve(Progression::class)->level($profile->xp);
    }

    private function settings(): Settings
    {
        return new Settings($this->sound, $this->music, $this->haptics, Quality::tryFrom($this->quality) ?? Quality::Auto);
    }

    /** Save the switches, set the volumes, and answer the tap with the new settings (a sound only if sound is now on). */
    private function saveSettings(): Settings
    {
        $settings = $this->settings();
        resolve(ProfileRepository::class)->saveSettings($settings);
        resolve(SettingsApplier::class)->volumes($settings);
        resolve(Feedback::class)->tap();

        return $settings;
    }
}
