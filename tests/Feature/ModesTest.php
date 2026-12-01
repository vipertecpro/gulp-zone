<?php

declare(strict_types=1);

use App\Game\Level;
use App\Game\Mode;
use App\Game\Modes;
use App\Game\Skin;
use App\Scenes\Worlds;

it('gives Timed the level\'s seconds and Solo its three-minute count-up with a clear bonus', function (): void {
    $level = resolve(Level::class);
    $timed = resolve(Modes::class)->rules(Mode::Timed, $level);
    $solo = resolve(Modes::class)->rules(Mode::Solo, $level);

    expect($timed->limit)->toBe(90)
        ->and($timed->countsUp)->toBeFalse()
        ->and($solo->limit)->toBe(180)
        ->and($solo->countsUp)->toBeTrue()
        ->and($solo->endsWhenCleared)->toBeTrue()
        ->and($solo->clearBonus)->toBe(100);
});

it('gives Levels each level\'s own time limit (Sunset Square\'s 250 seconds, not Timed\'s 90), ending early only on a clear', function (): void {
    $level = resolve(Worlds::class)->level('hydrant-lanes');
    $rules = resolve(Modes::class)->rules(Mode::Levels, $level);

    expect($rules->limit)->toBe(165)
        ->and($rules->countsUp)->toBeFalse()
        ->and($rules->endsWhenCleared)->toBeTrue()
        ->and($rules->clearBonus)->toBe(0)
        ->and(resolve(Modes::class)->rules(Mode::Levels, resolve(Level::class))->limit)->toBe(250)
        ->and(Mode::Levels->playable())->toBeTrue()
        ->and(Mode::Levels->quickPlay())->toBeFalse();
});

it('has no round yet for Battle', function (): void {
    expect(Mode::Battle->playable())->toBeFalse();
    resolve(Modes::class)->rules(Mode::Battle, resolve(Level::class));
})->throws(InvalidArgumentException::class);

it('names every skin the config lists and unlocks', function (): void {
    $ids = [...config()->array('gulp.skins'), ...array_values(config()->array('gulp.progression.unlocks'))];

    foreach ($ids as $id) {
        expect(Skin::tryFrom(is_string($id) ? $id : ''))->toBeInstanceOf(Skin::class);
    }
    expect(Skin::MonsterMouth->label())->toBe('Monster Mouth');
});
