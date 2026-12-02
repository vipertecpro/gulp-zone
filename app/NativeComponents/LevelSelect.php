<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Campaign;
use App\Game\Level;
use App\Game\NodeState;
use App\Game\PathNode;
use App\Game\Skin;
use App\NativeComponents\Concerns\KnowsTheBars;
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
 * Levels mode's path: the numbered levels winding up the screen from
 * Cone Corner to Sunset Square, each locked, open or cleared with its best
 * stars, the next one to play marked. It shows Home's running city, dimmed,
 * so it opens from Home with no reload.
 *
 * Tapping a level shows its goal card (what it asks, its time limit, what
 * each star takes); Play starts it. Sunset Square is this very world, so
 * the round takes it over as Home's does. Any other level is a district of
 * its own: night falls first, then the round loads it under the night.
 */
final class LevelSelect extends NativeComponent
{
    use KnowsTheBars;

    /** The current level's marker pops as the path shows. */
    public const string Pop = 'levels-pop';

    /** The level whose goal card is up, or null. */
    public ?string $selected = null;

    /** The level night is falling for, before its round opens; null while the path stays. */
    public ?string $going = null;

    public function world(): Scene
    {
        return $this->worlds()->world($this->worlds()->home);
    }

    /** The path shows the world (Home's, or the menus' city again after a round): the hole in the player's skin, the night lifted, and the next level's marker popped. */
    public function onReady(string $payload = ''): void
    {
        $this->going = null;
        $batch = Game3d::scene(CityScene::Engine);
        $this->worlds()->rig($this->worlds()->home)->wear($batch, $this->skin());
        resolve(SettingsApplier::class)->onWorld(resolve(ProfileRepository::class)->settings(), $batch, $this->worlds()->life($this->worlds()->home))
            ->fade(0.0, Theme::Night, over: config()->float('gulp.home.reveal'))
            ->push(Motion::bar(self::Pop, config()->float('gulp.level_select.pop'), config()->float('gulp.level_select.pop_at'), 'outBack'))
            ->send();
    }

    /** Back from a round: the stars it banked show on the path. */
    public function onResume(): void
    {
        $this->going = null;
        $this->selected = null;
    }

    /** A level was tapped: its goal card (a locked one says what opens it). */
    public function pick(string $level): void
    {
        if ($this->going !== null || resolve(Campaign::class)->number($level) === null) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->selected = $level;
    }

    public function closeCard(): void
    {
        resolve(Feedback::class)->tap();
        $this->selected = null;
    }

    /** The goal card's Play: Sunset Square at once, a district once night is down. */
    public function play(): void
    {
        $level = $this->selected;
        if ($level === null || $this->going !== null || $this->card()?->playable() !== true) {
            return;
        }
        resolve(Feedback::class)->confirm();
        $this->going = $level;
        $this->selected = null;
        if ($this->worlds()->isHome($level)) {
            $this->navigate('/play', ['level' => $level], Transition::Fade);

            return;
        }
        $this->worlds()->stage($this->worlds()->home)->nightfall(Game3d::scene(CityScene::Engine))->send();
    }

    /** Night is down over the city: open the district's round, which loads its world under it. */
    public function onFade(string $payload): void
    {
        $data = json_decode($payload, true);
        $to = is_array($data) ? ($data['to'] ?? null) : null;
        if ($this->going === null || $this->worlds()->isHome($this->going) || ! is_numeric($to) || (float) $to < 1.0) {
            return;
        }
        $this->navigate('/play', ['level' => $this->going], Transition::Fade);
    }

    /** The top bar's back, and the phone's: close the card, or go Home. */
    public function home(): void
    {
        if ($this->going !== null) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->back(Transition::Fade);
    }

    public function onBackPressed(): void
    {
        if ($this->selected !== null) {
            $this->closeCard();

            return;
        }
        $this->home();
    }

    /** @return list<PathNode> the path, first level to last, as the player stands */
    public function nodes(): array
    {
        return resolve(Campaign::class)->nodes(resolve(ProfileRepository::class)->load()->level_stars);
    }

    /** The node whose goal card is up, or null. */
    public function card(): ?PathNode
    {
        foreach ($this->nodes() as $node) {
            if ($node->level === $this->selected) {
                return $node;
            }
        }

        return null;
    }

    public function render(): View
    {
        // Every binding is made here, before the element opens (PLUGIN_ROADMAP G-12).
        $live = Live::make();
        $nodes = $this->nodes();
        $card = $this->card();
        $level = $card instanceof PathNode ? $this->worlds()->level($card->level) : null;

        return view('native.levels', [
            'live' => $live,
            'pop' => $live->value(Motion::progress(self::Pop)),
            'rows' => self::rows($nodes),
            'names' => array_combine(
                array_map(fn (PathNode $node): string => $node->level, $nodes),
                array_map(fn (PathNode $node): string => $this->worlds()->level($node->level)->name, $nodes),
            ),
            'stars' => array_sum(array_map(fn (PathNode $node): int => $node->stars, $nodes)),
            'most' => 3 * count($nodes),
            'card' => $card,
            'level' => $level,
            'goal' => $level instanceof Level ? $level->goal : null,
            'dim' => config()->float('gulp.level_select.dim'),
            'skin' => $this->skin(),
        ]);
    }

    /**
     * The path as the screen draws it, top row first: three slots a row,
     * winding up from the bottom (1 2 3, then 6 5 4 …), a short last row kept
     * on the side the path climbs into (an empty slot is null), each row with
     * the side its climb to the row above leaves from.
     *
     * @param  list<PathNode>  $nodes
     * @return list<array{nodes: list<PathNode|null>, climb: 'left'|'right'|null, lit: bool}>
     */
    public static function rows(array $nodes): array
    {
        $rows = [];
        foreach (array_chunk($nodes, 3) as $index => $row) {
            $last = $row[count($row) - 1];
            $above = $nodes[$last->number] ?? null;
            $slots = array_pad($row, 3, null);
            $rows[] = [
                'nodes' => $index % 2 === 0 ? $slots : array_reverse($slots),
                'climb' => $above instanceof PathNode ? ($index % 2 === 0 ? 'right' : 'left') : null,
                'lit' => $above instanceof PathNode && $above->state !== NodeState::Locked,
            ];
        }

        return array_reverse($rows);
    }

    /** The skin the player wears: it rides the next level's marker. */
    private function skin(): Skin
    {
        return Skin::tryFrom(resolve(ProfileRepository::class)->load()->equipped_skin) ?? Skin::VioletRim;
    }

    private function worlds(): Worlds
    {
        return resolve(Worlds::class);
    }
}
