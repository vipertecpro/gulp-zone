<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Campaign;
use App\Game\Goal;
use App\Game\GoalKind;
use App\Game\Mode;
use App\Game\ModeRules;
use App\Game\Progression;
use App\Game\RoundSummary;
use App\Game\Skin;
use App\NativeComponents\Concerns\KnowsTheBars;
use App\Scenes\CityScene;
use App\Scenes\Worlds;
use App\Services\Feedback;
use App\Services\ProfileRepository;
use App\Ui\Motion;
use App\Ui\Pips;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\SharedValue;
use Native\Mobile\Edge\Transition;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Live;
use Vipertecpro\Game3d\Scene;

/**
 * The tally after a round, over the same world dimmed: the stars land one
 * by one, the score and the coins count up, the XP bar fills (with a
 * level-up: the badge pops and the bar fills again from the new level), and
 * a skin a level-up unlocked is revealed. The round was banked by Play
 * before this screen opened; this one only shows it.
 *
 * Every count-up and fill is a Motion bar the engine runs, the numbers and
 * pips bound to its live progress, so nothing waits on PHP while it plays.
 * PHP hears only the ends that matter (the level-up, the last fill) for a
 * sound, a buzz and the reveal.
 *
 * Play again puts the city back under night (`scene.reset`) and opens a new
 * round in place; Home does the same and goes back. After a level of Levels
 * mode it shows the goal's outcome and, the first time the level is
 * cleared, the next level opening; Next level opens that level's world
 * under night, Retry plays this one again in place, and Levels goes back to
 * the level select.
 */
final class Results extends NativeComponent
{
    use KnowsTheBars;

    public const string Star = 'results-star-';

    public const string StarSounds = 'results-stars';

    public const string Score = 'results-score';

    public const string Best = 'results-best';

    public const string Coins = 'results-coins';

    public const string Xp = 'results-xp';

    public const string LevelUp = 'results-level-up';

    public const string Refill = 'results-refill';

    public const string Reveal = 'results-reveal';

    /** @var array<string, mixed> the round, as Play handed it over (RoundSummary::toArray()) */
    public array $summary = [];

    /** The tally has been sent to the engine (once a visit). */
    public bool $tallied = false;

    /** The new-skin card is up. */
    public bool $revealing = false;

    /** The new skins have been revealed (once). */
    public bool $revealed = false;

    /** Where the screen goes once night is down: `again`, `next` or `home`; null while it stays. */
    public ?string $leaving = null;

    public function mount(): void
    {
        $data = $this->data('summary', []);
        $this->summary = RoundSummary::fromArray(is_array($data) ? $data : [])->toArray();
    }

    /** The world the round was played in, so nothing reloads. */
    public function world(): Scene
    {
        return $this->worlds()->world($this->levelId());
    }

    /** Results shows the world: play the tally. */
    public function onReady(string $payload = ''): void
    {
        if ($this->tallied) {
            return;
        }
        $this->tallied = true;
        $this->tally(Game3d::scene(CityScene::Engine))->send();
    }

    /** The level-up badge has landed (a reward's sound and buzz), or the XP bar is full: reveal what it unlocked. */
    public function onTween(string $payload): void
    {
        $data = json_decode($payload, true);
        $id = is_array($data) ? ($data['id'] ?? null) : null;
        $summary = $this->result();
        if ($id === self::LevelUp) {
            resolve(Feedback::class)->unlock();

            return;
        }
        $last = $summary->leveledUp() ? self::Refill : self::Xp;
        if ($id !== $last || $summary->unlocks === [] || $this->revealed || $this->leaving !== null) {
            return;
        }
        $this->revealed = true;
        $this->revealing = true;
        resolve(Feedback::class)->unlock();
        Game3d::scene(CityScene::Engine)
            ->push(Motion::bar(self::Reveal, config()->float('gulp.results.level_up_seconds') * 2, ease: 'outBack'))
            ->send();
    }

    public function closeReveal(): void
    {
        resolve(Feedback::class)->tap();
        $this->revealing = false;
    }

    public function playAgain(): void
    {
        $this->leave('again');
    }

    /** Levels: the next level on the path, once this one has opened it. */
    public function nextLevel(): void
    {
        if ($this->next() !== null) {
            $this->leave('next');
        }
    }

    public function home(): void
    {
        $this->leave('home');
    }

    /** The night is down: put the world back, then a new round or Home. */
    public function onFade(string $payload): void
    {
        $data = json_decode($payload, true);
        $to = is_array($data) ? ($data['to'] ?? null) : null;
        if ($this->leaving === null || ! is_numeric($to) || (float) $to < 1.0) {
            return;
        }
        $levels = $this->result()->mode === Mode::Levels;
        if ($this->leaving === 'next') {
            // A different level is a different world: it loads under this night.
            $this->replace('/play', ['level' => $this->next()], Transition::Fade);

            return;
        }
        if ($this->leaving === 'again' || $this->worlds()->isHome($this->levelId())) {
            $this->worlds()->stage($this->levelId())->again(Game3d::scene(CityScene::Engine))->send();
        }
        if ($this->leaving === 'again') {
            $this->replace('/play', $levels ? ['level' => $this->levelId()] : [], Transition::Fade);

            return;
        }
        $this->back(Transition::Fade);
    }

    /** The phone's back: close the new-skin card, or go Home. */
    public function onBackPressed(): void
    {
        if ($this->revealing) {
            $this->closeReveal();

            return;
        }
        $this->home();
    }

    public function result(): RoundSummary
    {
        return RoundSummary::fromArray($this->summary);
    }

    /** The line under the title: the level, or how the round went by the clock. */
    public function line(): string
    {
        $summary = $this->result();
        if ($summary->mode === Mode::Levels) {
            return 'Level '.(resolve(Campaign::class)->number($this->levelId()) ?? 1).' · '.$this->worlds()->level($this->levelId())->name;
        }
        $time = ModeRules::clock($summary->seconds);

        return $summary->cleared ? "{$summary->mode->label()} · cleared in {$time}" : "{$summary->mode->label()} · {$time}";
    }

    /** The title: a Levels pass or fail, or how a Timed or Solo round ended. */
    public function title(): string
    {
        $summary = $this->result();
        if ($summary->mode === Mode::Levels) {
            return $summary->passed() ? 'LEVEL CLEAR!' : 'OUT OF TIME';
        }

        return $summary->cleared ? 'CLEARED!' : "TIME'S UP!";
    }

    /** Levels: the goal and how this round did against it ("Eat 45% of the block · 52% eaten"). */
    public function outcome(): string
    {
        $summary = $this->result();
        $goal = $this->worlds()->level($this->levelId())->goal;
        if ($summary->mode !== Mode::Levels || ! $goal instanceof Goal) {
            return '';
        }
        $how = match (true) {
            $goal->kind === GoalKind::Eat => "{$summary->percent}% eaten",
            $summary->passed() => ModeRules::clock(max(0, $goal->seconds - $summary->seconds)).' to spare',
            default => 'the clock ran out',
        };

        return $goal->sentence().' · '.$how;
    }

    /** Levels: the next level on the path if the player can play it now, else null. */
    public function next(): ?string
    {
        $summary = $this->result();
        $campaign = resolve(Campaign::class);
        $next = $summary->mode === Mode::Levels ? $campaign->next($this->levelId()) : null;

        return $next !== null && $campaign->unlocked($next, resolve(ProfileRepository::class)->load()->level_stars) ? $next : null;
    }

    /** Levels: the number of the level this round opened, or null. */
    public function opened(): ?int
    {
        $next = $this->result()->opened ? resolve(Campaign::class)->next($this->levelId()) : null;

        return $next === null ? null : resolve(Campaign::class)->number($next);
    }

    /** @return list<Skin> the skins this round unlocked, known ones only */
    public function unlockedSkins(): array
    {
        return array_values(array_filter(array_map(Skin::tryFrom(...), $this->result()->unlocks)));
    }

    public function render(): View
    {
        $summary = $this->result();
        $progression = resolve(Progression::class);
        $xpAfter = $summary->xpBefore + $summary->xp;
        $pips = config()->integer('gulp.results.xp_pips');
        $from = $progression->progress($summary->xpBefore);
        $to = $summary->leveledUp() ? 1.0 : $progression->progress($xpAfter);

        // Every binding is made here, before the element opens (PLUGIN_ROADMAP G-12).
        $live = Live::make();
        $bar = static fn (string $id): SharedValue => $live->value(Motion::progress($id));

        return view('native.results', [
            'live' => $live,
            'summary' => $summary,
            'title' => $this->title(),
            'line' => $this->line(),
            'outcome' => $this->outcome(),
            'opened' => $this->opened(),
            'next' => $this->next(),
            'skins' => $this->unlockedSkins(),
            'stars' => [1 => $bar(self::Star.'1'), 2 => $bar(self::Star.'2'), 3 => $bar(self::Star.'3')],
            'score' => $live->digits(Motion::progress(self::Score), strlen((string) $summary->score), (float) $summary->score),
            'scoreCommas' => Motion::thousands($bar(self::Score), $summary->score),
            'coins' => $live->digits(Motion::progress(self::Coins), strlen((string) $summary->coins), (float) $summary->coins),
            'coinsCommas' => Motion::thousands($bar(self::Coins), $summary->coins),
            'best' => $bar(self::Best),
            'xp' => [
                'bar' => $bar(self::Xp),
                'pips' => Pips::fill($from, $to, $pips),
                'levelUp' => $bar(self::LevelUp),
                'refill' => $bar(self::Refill),
                'refillPips' => $summary->leveledUp() ? Pips::fill(0.0, $progression->progress($xpAfter), $pips) : [],
            ],
            'reveal' => $bar(self::Reveal),
            'dim' => config()->float('gulp.results.dim'),
        ]);
    }

    /** The tally's timeline, all in the engine: the stars and their sounds, the count-ups, the XP fill and any level-up. */
    private function tally(Scene $batch): Scene
    {
        $summary = $this->result();
        $at = static fn (string $key): float => config()->float('gulp.results.'.$key);
        $steps = [];
        for ($star = 1; $star <= $summary->stars; $star++) {
            $delay = $at('stars_at') + ($star - 1) * $at('star_gap');
            $batch->push(Motion::bar(self::Star.$star, $at('star_seconds'), $delay, 'outBack'));
            $steps[] = ['at' => $delay, 'commands' => Game3d::scene(CityScene::Engine)
                ->sound(config()->string('gulp.results.star_sound.file'), config()->float('gulp.results.star_sound.volume'), pitch: 1.0 + 0.12 * ($star - 1))
                ->toArray()];
        }
        if ($steps !== []) {
            $batch->sequence(self::StarSounds, $steps, clock: 'seen');
        }
        $batch->push(Motion::bar(self::Score, $at('score_seconds'), $at('score_at'), 'out'));
        if ($summary->newBest()) {
            $batch->push(Motion::bar(self::Best, $at('star_seconds'), $at('score_at') + $at('score_seconds'), 'outBack'));
        }
        $batch->push(Motion::bar(self::Coins, $at('coins_seconds'), $at('coins_at'), 'out'))
            ->push(Motion::bar(self::Xp, $at('xp_seconds'), $at('xp_at'), report: true));
        if ($summary->leveledUp()) {
            $landed = $at('xp_at') + $at('xp_seconds');
            $batch->push(Motion::bar(self::LevelUp, $at('level_up_seconds'), $landed, 'outBack', report: true))
                ->push(Motion::bar(self::Refill, $at('refill_seconds'), $landed + $at('level_up_seconds'), report: true));
        }

        return $batch;
    }

    private function leave(string $to): void
    {
        if ($this->leaving !== null) {
            return;
        }
        resolve(Feedback::class)->confirm();
        $this->leaving = $to;
        $this->revealing = false;
        $this->worlds()->stage($this->levelId())->nightfall(Game3d::scene(CityScene::Engine))->send();
    }

    /** The level the round was on: the menus' city for a summary that names none. */
    private function levelId(): string
    {
        $level = $this->result()->level;

        return $level !== '' && is_file(config()->string('gulp.levels_path').'/'.$level.'.json') ? $level : $this->worlds()->home;
    }

    private function worlds(): Worlds
    {
        return resolve(Worlds::class);
    }
}
