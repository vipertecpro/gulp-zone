<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Progression;
use App\Game\Purchase;
use App\Game\Skin;
use App\Game\SkinStatus;
use App\Scenes\CityScene;
use App\Scenes\Worlds;
use App\Services\Feedback;
use App\Services\ProfileRepository;
use App\Services\SettingsApplier;
use App\Ui\Motion;
use App\Ui\Theme;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\Transition;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Live;
use Vipertecpro\Game3d\Scene;

/**
 * The hole skins, bought with coins earned in play and nothing else (the
 * game sells nothing). A picture of the skin being looked at stands on a
 * stage at the top, with its name and rarity; under it every skin is a
 * tile showing where the player stands with it (wearing it, owning it, its
 * price, or the level that unlocks it); one button at the foot does what
 * can be done: wear it, buy it, or say what it still needs.
 *
 * Buying goes through ProfileRepository::buySkin() (Progression::purchase()
 * decides), and a skin bought is worn at once: NEW SKIN! pops and the hole
 * in the world behind (Home's, dimmed here) is dressed in it, so Home shows
 * it straight away.
 */
final class Skins extends NativeComponent
{
    /** The bought skin's picture pops and NEW SKIN! shows, then goes. */
    public const string Pop = 'skins-pop';

    public const string PopOut = 'skins-pop-out';

    /** The skin on the stage (an id). */
    public string $viewing = '';

    public int $coins = 0;

    /** The skin just bought, while NEW SKIN! shows; null otherwise. */
    public ?string $bought = null;

    public function mount(): void
    {
        $profile = resolve(ProfileRepository::class)->load();
        $this->viewing = $this->skin($profile->equipped_skin)->value;
        $this->coins = $profile->coins;
    }

    /** The menus' world, as Home shows it, so going back reloads nothing. */
    public function world(): Scene
    {
        return $this->worlds()->world($this->worlds()->home);
    }

    /** The world shows (dimmed, under the screen): the hole in the player's skin, and the night lifted. */
    public function onReady(string $payload = ''): void
    {
        $home = $this->worlds()->home;
        $batch = Game3d::scene(CityScene::Engine);
        $this->worlds()->rig($home)->wear($batch, $this->skin(resolve(ProfileRepository::class)->load()->equipped_skin));
        resolve(SettingsApplier::class)->onWorld(resolve(ProfileRepository::class)->settings(), $batch, $this->worlds()->life($home))
            ->fade(0.0, Theme::Night, over: config()->float('gulp.home.reveal'))
            ->send();
    }

    /** A tile was tapped: that skin goes on the stage. */
    public function show(string $skin): void
    {
        $chosen = Skin::tryFrom($skin);
        if (! $chosen instanceof Skin) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->viewing = $chosen->value;
    }

    /** The stage's arrows: the skin before or after, round the list. */
    public function step(int $by): void
    {
        $skins = Skin::cases();
        $at = array_search($this->skin($this->viewing), $skins, true);
        resolve(Feedback::class)->tap();
        $this->viewing = $skins[((is_int($at) ? $at : 0) + $by + count($skins)) % count($skins)]->value;
    }

    /** The button at the foot: wear the skin on the stage if it is owned, buy it (and wear it) if the coins are there; otherwise it does nothing. */
    public function act(): void
    {
        $skin = $this->skin($this->viewing);
        $status = $this->status($skin);
        if ($status === SkinStatus::Owned) {
            $this->wear($skin);
            resolve(Feedback::class)->confirm();

            return;
        }
        if ($status !== SkinStatus::ForSale || resolve(ProfileRepository::class)->buySkin($skin->value) !== Purchase::Bought) {
            return;
        }
        $this->coins = resolve(ProfileRepository::class)->load()->coins;
        $this->bought = $skin->value;
        resolve(Feedback::class)->unlock();
        $this->wear($skin, celebrate: true);
    }

    public function close(): void
    {
        resolve(Feedback::class)->tap();
        $this->back(Transition::Fade);
    }

    public function onBackPressed(): void
    {
        $this->close();
    }

    /** Where the player stands with a skin now. */
    public function status(Skin $skin): SkinStatus
    {
        $profile = resolve(ProfileRepository::class)->load();

        return resolve(Progression::class)->status($skin->value, $profile->owned_skins, $profile->equipped_skin);
    }

    /**
     * What the button at the foot says and does for the skin on the stage:
     * its words, its variant, and whether it can be pressed.
     *
     * @return array{words: string, variant: string, size: string, enabled: bool}
     */
    public function action(Skin $skin): array
    {
        $progression = resolve(Progression::class);
        $price = $progression->price($skin->value) ?? 0;

        return match ($this->status($skin)) {
            SkinStatus::Equipped => ['words' => 'WEARING IT', 'variant' => 'secondary', 'size' => 'md', 'enabled' => false],
            SkinStatus::Owned => ['words' => 'EQUIP', 'variant' => 'violet', 'size' => 'md', 'enabled' => true],
            SkinStatus::ForSale => $this->coins >= $price
                ? ['words' => 'UNLOCK · '.number_format($price), 'variant' => 'primary', 'size' => 'lg', 'enabled' => true]
                : ['words' => 'NEED '.number_format($price - $this->coins).' MORE', 'variant' => 'secondary', 'size' => 'md', 'enabled' => false],
            SkinStatus::ByLevel => ['words' => 'REACH LEVEL '.($progression->unlockLevel($skin->value) ?? 1), 'variant' => 'secondary', 'size' => 'md', 'enabled' => false],
        };
    }

    /** The line under the skin's name: where the player stands with it, in a few words. */
    public function line(Skin $skin): string
    {
        $progression = resolve(Progression::class);

        return match ($this->status($skin)) {
            SkinStatus::Equipped => 'Your hole wears it now.',
            SkinStatus::Owned => 'Yours. Equip it to wear it.',
            SkinStatus::ForSale => number_format($progression->price($skin->value) ?? 0).' coins, earned in play.',
            SkinStatus::ByLevel => 'Unlocks at player level '.($progression->unlockLevel($skin->value) ?? 1).'.',
        };
    }

    public function render(): View
    {
        // Every binding is made here, before the element opens (PLUGIN_ROADMAP G-12).
        $live = Live::make();
        $progression = resolve(Progression::class);
        $viewing = $this->skin($this->viewing);
        $tiles = array_map(fn (Skin $skin): array => [
            'skin' => $skin,
            'status' => $this->status($skin),
            'price' => $progression->price($skin->value),
            'level' => $progression->unlockLevel($skin->value),
        ], Skin::cases());

        return view('native.skins', [
            'live' => $live,
            'pop' => $live->value(Motion::progress(self::Pop)),
            'popOut' => $live->value(Motion::progress(self::PopOut)),
            'skin' => $viewing,
            'tiles' => $tiles,
            'action' => $this->action($viewing),
            'line' => $this->line($viewing),
            'dim' => config()->float('gulp.skin_shop.dim'),
        ]);
    }

    /** Wear a skin: saved, and the hole in the world behind dressed in it (with the unlock's pop when it was just bought). */
    private function wear(Skin $skin, bool $celebrate = false): void
    {
        resolve(ProfileRepository::class)->equipSkin($skin->value);
        $batch = Game3d::scene(CityScene::Engine);
        $this->worlds()->rig($this->worlds()->home)->wear($batch, $skin);
        if ($celebrate) {
            $pop = config()->float('gulp.skin_shop.pop');
            $batch->push(Motion::bar(self::Pop, $pop, ease: 'outBack'))
                ->push(Motion::bar(self::PopOut, $pop, delay: config()->float('gulp.skin_shop.banner_hold')));
        }
        $batch->send();
    }

    private function skin(string $id): Skin
    {
        return Skin::tryFrom($id) ?? Skin::VioletRim;
    }

    private function worlds(): Worlds
    {
        return resolve(Worlds::class);
    }
}
