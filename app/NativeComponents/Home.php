<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Campaign;
use App\Game\Mode;
use App\Game\Progression;
use App\Game\Quality;
use App\Game\Settings;
use App\Game\Skin;
use App\Game\SkinStatus;
use App\NativeComponents\Concerns\HasPopups;
use App\Scenes\CityLife;
use App\Scenes\CityScene;
use App\Scenes\HomeScene;
use App\Scenes\Worlds;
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
 * The menu over the orbiting city: the player's level and coins, the
 * wordmark, Levels and Skins down the side (Skins badged when a skin can be
 * bought), the mode picker (Levels, Timed, Solo), Play (a round, or in
 * Levels the level select) and Settings. It shows Splash's running world
 * (the same scene), dresses the hole in the player's skin and lifts the
 * night off it as it opens. Play hands the very same world to the round
 * with a fade of the menu: the city never reloads, and Play flies the
 * camera down to the hole. A round comes back here with the city put back
 * under night, which this screen lifts again.
 */
final class Home extends NativeComponent
{
    use HasPopups;

    public string $mode = 'timed';

    public int $coins = 0;

    public int $level = 1;

    public bool $settingsOpen = false;

    public bool $sound = true;

    public bool $music = true;

    public bool $haptics = true;

    public string $quality = 'auto';

    /** Play was pressed and the round is opening: a second tap does nothing. */
    public bool $leaving = false;

    public function mount(): void
    {
        $profile = resolve(ProfileRepository::class)->load();
        $this->mode = ($profile->mode->playable() ? $profile->mode : Mode::Timed)->value;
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

    /** Home shows the world (Splash's, or its own again after a round): the hole in the player's skin, and the night lifted. Safe to run again. */
    public function onReady(string $payload = ''): void
    {
        $this->leaving = false;
        $worlds = resolve(Worlds::class);
        $batch = Game3d::scene(CityScene::Engine);
        $worlds->rig($worlds->home)->wear($batch, $this->skin());
        resolve(SettingsApplier::class)->onWorld($this->settings(), $batch, $this->life())
            ->fade(0.0, Theme::Night, over: config()->float('gulp.home.reveal'))
            ->send();
    }

    public function pickMode(string $mode): void
    {
        $chosen = Mode::tryFrom($mode);
        if (! $chosen instanceof Mode || ! $chosen->playable()) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->mode = resolve(ProfileRepository::class)->chooseMode($chosen)->mode->value;
    }

    /** Play: a round of Timed or Solo, or Levels mode's path. Both keep this running world. */
    public function play(): void
    {
        if ($this->leaving) {
            return;
        }
        $mode = Mode::tryFrom($this->mode) ?? Mode::Timed;
        resolve(Feedback::class)->confirm();
        $this->leaving = true;
        $this->navigate($mode->quickPlay() ? '/play' : '/levels', transition: Transition::Fade);
    }

    /** The side column's Skins: the skins screen, over this same world. */
    public function openSkins(): void
    {
        if ($this->leaving) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->navigate('/skins', transition: Transition::Fade);
    }

    /** The side column's Levels: Levels mode's path, whatever mode is picked. */
    public function openLevels(): void
    {
        if ($this->leaving) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->navigate('/levels', transition: Transition::Fade);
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

    /** A settings switch tapped (`sound`, `music` or `haptics`): turned over and saved. */
    public function toggleSetting(string $switch): void
    {
        $flipped = $this->settings()->flipped($switch);
        $this->sound = $flipped->sound;
        $this->music = $flipped->music;
        $this->haptics = $flipped->haptics;
        $this->saveSettings();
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
        resolve(SettingsApplier::class)->quality($settings, Game3d::scene(CityScene::Engine), $this->life())->send();
    }

    /** The skin the player wears. */
    public function skin(): Skin
    {
        return Skin::tryFrom(resolve(ProfileRepository::class)->load()->equipped_skin) ?? Skin::VioletRim;
    }

    /** Whether a skin is for sale that the player has the coins for: Skins wears a badge. */
    public function skinAffordable(): bool
    {
        $profile = resolve(ProfileRepository::class)->load();
        $progression = resolve(Progression::class);

        return array_any(Skin::cases(), fn (Skin $skin): bool => $progression->status($skin->value, $profile->owned_skins, $profile->equipped_skin) === SkinStatus::ForSale && $profile->coins >= ($progression->price($skin->value) ?? PHP_INT_MAX));
    }

    /** The line under PLAY: the mode, or in Levels the level that is next. */
    public function playLine(Mode $mode): string
    {
        if ($mode !== Mode::Levels) {
            return $mode->label();
        }
        foreach (resolve(Campaign::class)->nodes(resolve(ProfileRepository::class)->load()->level_stars) as $node) {
            if ($node->current) {
                return 'Level '.$node->number;
            }
        }

        return 'Levels';
    }

    /** The phone's back: close Settings, or leave the app as Android does. */
    public function onBackPressed(): void
    {
        if ($this->settingsOpen) {
            $this->closeSettings();

            return;
        }
        parent::onBackPressed();
    }

    public function render(): View
    {
        $chosen = Mode::tryFrom($this->mode) ?? Mode::Timed;

        return view('native.home', [
            'modes' => Mode::picker(),
            'chosen' => $chosen,
            'playLine' => $this->playLine($chosen),
            'qualities' => Quality::cases(),
            'xpShare' => resolve(Progression::class)->progress(resolve(ProfileRepository::class)->load()->xp),
            'skin' => $this->skin(),
            'badge' => $this->skinAffordable(),
            'version' => config()->string('nativephp.version'),
        ]);
    }

    private function refresh(): void
    {
        $profile = resolve(ProfileRepository::class)->load();
        $this->coins = $profile->coins;
        $this->level = resolve(Progression::class)->level($profile->xp);
    }

    /** The menus' city's people and traffic, for the quality's thinning. */
    private function life(): CityLife
    {
        $worlds = resolve(Worlds::class);

        return $worlds->life($worlds->home);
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
