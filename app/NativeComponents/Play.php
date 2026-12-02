<?php

declare(strict_types=1);

namespace App\NativeComponents;

use App\Game\Campaign;
use App\Game\Combo;
use App\Game\Goal;
use App\Game\Level;
use App\Game\Mode;
use App\Game\ModeRules;
use App\Game\Modes;
use App\Game\Placement;
use App\Game\Progression;
use App\Game\Round;
use App\Game\RoundSummary;
use App\Game\Skin;
use App\Game\Stars;
use App\Game\Tier;
use App\NativeComponents\Concerns\KnowsTheBars;
use App\Scenes\CityScene;
use App\Scenes\HoleMarks;
use App\Scenes\HoleRig;
use App\Scenes\RoundStage;
use App\Scenes\Worlds;
use App\Services\Feedback;
use App\Services\MusicSpot;
use App\Services\ProfileRepository;
use App\Services\SettingsApplier;
use App\Ui\Motion;
use Illuminate\View\View;
use Native\Mobile\Edge\NativeComponent;
use Native\Mobile\Edge\SharedValue;
use Native\Mobile\Edge\Transition;
use Vipertecpro\Game3d\Facades\Game3d;
use Vipertecpro\Game3d\Live;
use Vipertecpro\Game3d\Scene;

/**
 * A round of Gulp Zone: in the mode picked on Home (Timed or Solo) on the
 * menus' city, or (opened from the level select with a `level`) a level of
 * Levels mode with its goal.
 *
 * On the menus' city it shows the very world Home was showing (HomeScene),
 * so nothing reloads. A district is a world of its own (DistrictScene): it
 * loads under night, which the round lifts. Either way, as it opens,
 * RoundStage flies the camera down to the hole, and on landing the hole
 * wakes and the clock starts. The engine does the falling; this screen
 * hears each thing that reaches the bottom of the shaft (a `collision` with
 * the bottom sensor), scores it, grows the hole when its points say so, and
 * judges the round over by its mode's rules (and in Levels, its goal: a
 * size or landmark goal ends the round the moment it is met; time running
 * out first is a fail). Then it banks the result
 * (ProfileRepository::bankRound) and hands it to Results.
 *
 * Pause freezes the world (`pause`) under a modal: resume, restart (a new
 * round on the city put back under night) or leave (Home, or the level
 * select in Levels), with quick switches for sound, music and haptics.
 *
 * The hole wears the player's skin from the moment the world shows.
 */
final class Play extends NativeComponent
{
    use KnowsTheBars;

    public const string Pilot = 'autopilot';

    public string $mode = 'timed';

    /** The level being played (its file's id): the menus' city in Timed and Solo. */
    public string $level = '';

    public int $basePoints = 0;

    public int $score = 0;

    public int $multiplier = 1;

    public ?float $lastSwallowAt = null;

    /** @var array<string, int> by kind value, and `@<id>` for each thing eaten */
    public array $eaten = [];

    public int $tier = 1;

    /** Seconds of the round gone: the clock's ticks. */
    public int $elapsed = 0;

    /** Things still standing in the city. */
    public int $left = 0;

    /** The last swallow's points, shown as it pops off the score. */
    public int $gained = 0;

    public float $startedAt = 0.0;

    /** The camera has been sent down to the hole (once a visit). */
    public bool $begun = false;

    public bool $over = false;

    /** Points a clear earned (Solo), added to the score at the end. */
    public int $bonus = 0;

    public bool $cleared = false;

    public bool $paused = false;

    /** Where the screen goes once night is down: `again` (a new round) or `home`; null while it stays. */
    public ?string $leaving = null;

    /** @var array<string, mixed> the finished round, for Results (RoundSummary::toArray()) */
    public array $summary = [];

    /** Whether the hole plays itself (config gulp.autoplay): the demo round. */
    public bool $autoplay = false;

    public ?string $target = null;

    /** Where the hole is thought to be: the last thing it ate, or where it started. */
    public float $atX = 0.0;

    public float $atZ = 0.0;

    public int $swallowsAtLastCheck = 0;

    /** @var array<string, bool> ids the autopilot gave up on */
    public array $skipped = [];

    /** @var list<string> what covers the hole now, as `<sensor>:<entity>` (HoleMarks): the marks show and the camera tips up while any does */
    public array $covers = [];

    /** A level handed over by the level select plays in Levels mode, if it is open; anything else is a quick round on the menus' city. */
    public function mount(): void
    {
        $profile = resolve(ProfileRepository::class)->load();
        $asked = $this->data('level');
        if (is_string($asked) && resolve(Campaign::class)->unlocked($asked, $profile->level_stars)) {
            $this->mode = Mode::Levels->value;
            $this->level = $asked;
        } else {
            $this->mode = ($profile->mode->quickPlay() ? $profile->mode : Mode::Timed)->value;
            $this->level = $this->worlds()->home;
        }
        $this->left = count($this->level()->placements);
        $this->startedAt = microtime(true);
        $this->autoplay = config()->boolean('gulp.autoplay');
        [$this->atX, $this->atZ] = $this->level()->holeStart;
    }

    /** The level's world: on the menus' city the one world Home shows, so it becomes the round with no reload; a district of its own otherwise. */
    public function world(): Scene
    {
        return $this->worlds()->world($this->level);
    }

    /** The world is on screen: the player's settings apply, the camera flies down to the hole, and a hole that plays itself sets off. */
    public function onReady(string $payload = ''): void
    {
        if ($this->begun) {
            return;
        }
        $this->begun = true;
        $this->startedAt = microtime(true);
        $batch = Game3d::scene(CityScene::Engine);
        $profile = resolve(ProfileRepository::class)->load();
        $this->worlds()->rig($this->level)->wear($batch, Skin::tryFrom($profile->equipped_skin) ?? Skin::VioletRim);
        resolve(SettingsApplier::class)->onWorld($profile->settings(), $batch, $this->worlds()->life($this->level), MusicSpot::Round);
        $this->stage()->begin($batch, $this->level()->ladder->first(), $this->modeRules());
        if ($this->autoplay) {
            // Every two seconds of world time (held by pause), the autopilot checks it is getting somewhere.
            $batch->timer(self::Pilot, config()->float('gulp.autopilot_check'), repeat: 0, clock: 'world');
        }
        $batch->send();
        if ($this->autoplay && $this->target === null) {
            $this->steer();
        }
    }

    /** A thing reached the bottom of the shaft: score it, take its held parts away, and grow if it is time. */
    public function onCollision(string $payload): void
    {
        $data = json_decode($payload, true);
        $pair = is_array($data) ? [$data['a'] ?? null, $data['b'] ?? null] : [];
        if ($this->over || ! in_array(HoleRig::Bottom, $pair, true)) {
            return;
        }
        $id = $pair[0] === HoleRig::Bottom ? $pair[1] : $pair[0];
        $placement = is_string($id) ? $this->level()->placement($id) : null;
        if (! $placement instanceof Placement || ($this->eaten['@'.$placement->id] ?? 0) > 0) {
            return;
        }

        $before = $this->multiplier;
        $swallowed = $this->round()->swallow($this->level()->type($placement->kind), microtime(true) - $this->startedAt);
        $this->basePoints = $swallowed->round->basePoints;
        $this->score = $swallowed->round->score;
        $this->gained = $swallowed->gained;
        $this->multiplier = $swallowed->multiplier;
        $this->lastSwallowAt = $swallowed->round->combo->lastAt;
        $this->eaten = $swallowed->round->eaten + ['@'.$placement->id => 1];
        $this->left = max(0, $this->left - 1);
        [$this->atX, $this->atZ] = [$placement->x, $placement->z];

        $batch = Game3d::scene(CityScene::Engine);
        $stage = $this->stage();
        $stage->swallowed($batch, $this->multiplier > 1 && $this->multiplier !== $before);
        $reached = $this->level()->ladder->at($this->basePoints);
        if ($reached->number > $this->tier) {
            $this->tier = $reached->number;
            $scene = $this->worlds()->city($this->level);
            $seconds = config()->float('gulp.hole.grow_seconds');
            // What fits now no longer covers the hole: its contact ends under the new rules, which say nothing.
            $this->covers = array_values(array_filter($this->covers, fn (string $key): bool => ! $this->fitsNow(substr($key, (int) strpos($key, ':') + 1))));
            $this->worlds()->rig($this->level)->grow($batch, $reached, $seconds)
                ->tween('camera-grow', $scene->framing($reached, $this->covers !== []), duration: $seconds, ease: 'out', report: false)
                ->control(HoleRig::Hole, CityScene::Stick, $reached->speed, options: ['bounds' => $scene->bounds($reached)]);
            $marks = $this->worlds()->marks($this->level);
            $marks->grow($batch, $reached);
            $this->covers === [] ? $marks->hide($batch) : $marks->show($batch, $reached);
            $stage->grew($batch);
        }
        $batch->send();

        if ($this->modeRules()->over($this->elapsed, $this->left) || $this->goalEnds()) {
            $this->finish();
        } elseif ($this->autoplay) {
            $this->steer();
        }
    }

    /**
     * Something too big started or stopped covering the hole (the mouth's or
     * the sight's `emit`, HoleMarks::Cover). The first to cover it shows the
     * marks and tips the camera up; the last to leave takes them away.
     */
    public function onCustom(string $payload): void
    {
        $event = json_decode($payload, true);
        $data = is_array($event) && ($event['name'] ?? null) === HoleMarks::Cover && is_array($event['data'] ?? null) ? $event['data'] : null;
        if ($data === null || ! is_string($data['entity'] ?? null) || ! is_string($data['by'] ?? null) || $this->over) {
            return;
        }
        $key = $data['by'].':'.$data['entity'];
        $was = $this->covers !== [];
        $this->covers = ($data['on'] ?? false) === true
            ? array_values(array_unique([...$this->covers, $key]))
            : array_values(array_diff($this->covers, [$key]));
        $now = $this->covers !== [];
        if ($was === $now) {
            return;
        }
        $tier = $this->level()->ladder->at($this->basePoints);
        $marks = $this->worlds()->marks($this->level);
        $batch = Game3d::scene(CityScene::Engine);
        $now ? $marks->show($batch, $tier) : $marks->hide($batch);
        $batch->tween('camera-cover', $this->worlds()->city($this->level)->framing($tier, $now), duration: config()->float('gulp.marks.tip_seconds'), ease: 'inOut', report: false)
            ->send();
    }

    /** The round's clock (a tick a second, held by pause), the autopilot's check, and the moment Results is due. */
    public function onTimer(string $payload): void
    {
        $data = json_decode($payload, true);
        $id = is_array($data) ? ($data['id'] ?? null) : null;
        if ($id === self::Pilot) {
            $this->checkPilot();

            return;
        }
        if ($id === RoundStage::Results) {
            $this->replace('/results', ['summary' => $this->summary], Transition::FadeFromBottom);

            return;
        }
        if ($id !== RoundStage::Clock || $this->over) {
            return;
        }
        $this->elapsed = is_int($data['count'] ?? null) ? min($data['count'], $this->modeRules()->limit) : $this->elapsed;
        if ($this->modeRules()->over($this->elapsed, $this->left)) {
            $this->finish();
        }
    }

    public function pause(): void
    {
        if (! $this->begun || $this->over || $this->paused || $this->leaving !== null) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->freeze();
    }

    public function resume(): void
    {
        if (! $this->paused || $this->leaving !== null) {
            return;
        }
        resolve(Feedback::class)->tap();
        $this->paused = false;
        Game3d::scene(CityScene::Engine)->pause(false)->send();
    }

    /** One of Pause's quick switches (`sound`, `music` or `haptics`): turned over, saved and applied. */
    public function toggleSetting(string $switch): void
    {
        $repository = resolve(ProfileRepository::class);
        $settings = $repository->settings()->flipped($switch);
        $repository->saveSettings($settings);
        resolve(SettingsApplier::class)->volumes($settings, MusicSpot::Round);
        resolve(Feedback::class)->tap();
    }

    /** Pause's Restart: a new round on the city put back, under night. */
    public function restart(): void
    {
        $this->leave('again');
    }

    /** Pause's Home (the level select, in Levels): the city put back under night, then back. */
    public function home(): void
    {
        $this->leave('home');
    }

    /** The night is down after Restart or Home: put the world back and go. */
    public function onFade(string $payload): void
    {
        $data = json_decode($payload, true);
        $to = is_array($data) ? ($data['to'] ?? null) : null;
        if ($this->leaving === null || ! is_numeric($to) || (float) $to < 1.0) {
            return;
        }
        $this->stage()->again(Game3d::scene(CityScene::Engine))->send();
        if ($this->leaving === 'again') {
            $this->replace('/play', $this->playsLevel() ? ['level' => $this->level] : [], Transition::Fade);

            return;
        }
        $this->back(Transition::Fade);
    }

    /** The phone's back: pause a running round, resume a paused one. */
    public function onBackPressed(): void
    {
        if ($this->paused) {
            $this->resume();

            return;
        }
        $this->pause();
    }

    /** The app went to the background mid-round: it comes back paused. */
    public function onLifecycle(string $payload): void
    {
        $data = json_decode($payload, true);
        if (is_array($data) && ($data['phase'] ?? null) === 'background' && $this->begun && ! $this->over && ! $this->paused && $this->leaving === null) {
            $this->freeze();
        }
    }

    public function progress(): float
    {
        return $this->level()->ladder->progress($this->basePoints);
    }

    /** Whether this is a level of Levels mode, with a goal. */
    public function playsLevel(): bool
    {
        return $this->mode === Mode::Levels->value;
    }

    /** The goal of the level being played in Levels, or null in Timed and Solo. */
    public function goal(): ?Goal
    {
        return $this->playsLevel() ? $this->level()->goal : null;
    }

    /** The banner as the round ends: a Levels pass or fail, or how a Timed or Solo round went. */
    public function banner(): string
    {
        if ($this->playsLevel()) {
            return $this->goal()?->met($this->level(), $this->round()) === true ? 'CLEAR!' : 'OUT OF TIME';
        }

        return $this->cleared ? 'CLEARED!' : "TIME'S UP!";
    }

    public function modeRules(): ModeRules
    {
        return resolve(Modes::class)->rules(Mode::tryFrom($this->mode) ?? Mode::Timed, $this->level());
    }

    /** The clock as the HUD shows it: what is left (Timed) or what has gone (Solo). */
    public function clock(): string
    {
        return ModeRules::clock($this->modeRules()->shown($this->elapsed));
    }

    public function hurrying(): bool
    {
        return ! $this->over && $this->modeRules()->hurrying($this->elapsed, config()->integer('gulp.round.hurry'));
    }

    public function render(): View
    {
        // Every binding is made here, before the element opens (PLUGIN_ROADMAP G-12).
        $live = Live::make();
        $bar = static fn (string $id): SharedValue => $live->value(Motion::progress($id));

        $goal = $this->goal();

        return view('native.play', [
            'live' => $live,
            'goal' => $goal,
            'banner' => $this->over ? $this->banner() : '',
            'goalProgress' => $goal?->progress($this->level(), $this->round()) ?? 0.0,
            'goalStatus' => $goal?->status($this->level(), $this->round()) ?? '',
            'number' => resolve(Campaign::class)->number($this->level),
            'rules' => $this->modeRules(),
            'clock' => $this->clock(),
            'hurry' => $this->hurrying(),
            'progress' => $this->progress(),
            'settings' => resolve(ProfileRepository::class)->settings(),
            'pop' => [
                'swallow' => $bar(RoundStage::Swallow),
                'combo' => $bar(RoundStage::Combo),
                'window' => $bar(RoundStage::ComboWindow),
                'grow' => $bar(RoundStage::Grow),
                'go' => $bar(RoundStage::Go),
                'goOut' => $bar(RoundStage::GoOut),
                'end' => $bar(RoundStage::End),
                'tick' => $live->value('timer.'.RoundStage::Clock.'.left'),
            ],
        ]);
    }

    /** Whether a Levels round's goal ends it now: a size or landmark goal, just met. */
    private function goalEnds(): bool
    {
        $goal = $this->goal();

        return $goal instanceof Goal && $goal->endsWhenMet() && $goal->met($this->level(), $this->round());
    }

    /**
     * The clock ran out, the city is clear or the goal is met: stop the hole,
     * bank the result (with the stars its mode gives, and in Levels whether
     * it opened the next level), and set Results going.
     */
    private function finish(): void
    {
        $this->over = true;
        $rules = $this->modeRules();
        $level = $this->level();
        $round = $this->round();
        $goal = $this->goal();
        $this->cleared = $rules->cleared($this->left) || ($goal instanceof Goal && $goal->met($level, $round));
        $this->bonus = $rules->bonus($this->elapsed, $this->left);
        $score = $this->score + $this->bonus;
        $stars = $goal instanceof Goal ? $goal->stars($level, $round, $rules->limit - $this->elapsed) : Stars::earned($level, $round);
        $percent = (int) floor(100 * $round->basePoints / max(1, $level->totalBasePoints()) + 1e-9);

        $repository = resolve(ProfileRepository::class);
        $profile = $repository->load();
        $xpBefore = $profile->xp;
        $starsBefore = $profile->level_stars[$level->id] ?? 0;
        $best = $repository->best($rules->mode, $level->id);
        $award = resolve(Progression::class)->award($xpBefore, $percent, $stars);
        $repository->bankRound($award, $rules->mode, $level->id, $stars, $score);
        $opened = $goal instanceof Goal && $starsBefore === 0 && $stars > 0 && resolve(Campaign::class)->next($level->id) !== null;
        $this->summary = RoundSummary::of($rules, $level->id, $award, [
            'score' => $score,
            'bonus' => $this->bonus,
            'stars' => $stars,
            'percent' => $percent,
            'seconds' => $this->elapsed,
            'cleared' => $this->cleared,
        ], $best, $xpBefore, $opened)->toArray();

        resolve(Feedback::class)->confirm();
        $this->stage()->end(Game3d::scene(CityScene::Engine))->send();
    }

    private function freeze(): void
    {
        $this->paused = true;
        Game3d::scene(CityScene::Engine)->pause()->send();
    }

    private function leave(string $to): void
    {
        if ($this->leaving !== null) {
            return;
        }
        resolve(Feedback::class)->confirm();
        $this->leaving = $to;
        $this->paused = false;
        $this->stage()->nightfall(Game3d::scene(CityScene::Engine))->send();
    }

    /** At each check: a target not swallowed since the last one is given up on (stuck on the rim, knocked away). */
    private function checkPilot(): void
    {
        if (! $this->autoplay || $this->over) {
            return;
        }
        $swallows = count(array_filter(array_keys($this->eaten), fn (string $key): bool => str_starts_with($key, '@')));
        if ($swallows === $this->swallowsAtLastCheck && $this->target !== null) {
            $this->skipped[$this->target] = true;
            $placement = $this->level()->placement($this->target);
            if ($placement instanceof Placement) {
                [$this->atX, $this->atZ] = [$placement->x, $placement->z];
            }
            $this->steer();
        }
        $this->swallowsAtLastCheck = $swallows;
    }

    /** Send the hole after the nearest thing it can swallow now. */
    private function steer(): void
    {
        $gone = $this->skipped;
        foreach (array_keys($this->eaten) as $key) {
            if (str_starts_with($key, '@')) {
                $gone[substr($key, 1)] = true;
            }
        }
        $tier = $this->level()->ladder->at($this->basePoints);
        $next = $this->worlds()->autopilot($this->level)->next($tier, $this->atX, $this->atZ, $gone);
        if (! $next instanceof Placement && $this->skipped !== []) {
            // Everything left was given up on once (knocked over, stuck on the rim): try them all again.
            $this->skipped = [];

            $this->steer();

            return;
        }
        $this->target = $next?->id;
        if ($next instanceof Placement) {
            Game3d::scene(CityScene::Engine)
                ->control(HoleRig::Hole, CityScene::Stick, $tier->speed, options: ['follow' => $next->id, 'near' => 0.0])
                ->send();
        }
    }

    /** Whether the hole, at its size now, swallows the thing with this id. */
    private function fitsNow(string $id): bool
    {
        $placement = $this->level()->placement($id);
        if (! $placement instanceof Placement) {
            return true;
        }
        $fitting = $this->level()->ladder->smallestFitting($this->level()->type($placement->kind)->size);

        return $fitting instanceof Tier && $fitting->number <= $this->tier;
    }

    private function round(): Round
    {
        $eaten = array_filter($this->eaten, fn (string $key): bool => ! str_starts_with($key, '@'), ARRAY_FILTER_USE_KEY);
        $combo = new Combo(config()->float('gulp.combo.window'), config()->integer('gulp.combo.cap'), $this->multiplier, $this->lastSwallowAt);

        return new Round($combo, $this->basePoints, $this->score, $eaten);
    }

    private function level(): Level
    {
        return $this->worlds()->level($this->level);
    }

    private function stage(): RoundStage
    {
        return $this->worlds()->stage($this->level);
    }

    private function worlds(): Worlds
    {
        return resolve(Worlds::class);
    }
}
