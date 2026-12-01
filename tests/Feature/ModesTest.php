<?php

declare(strict_types=1);

use App\Game\Level;
use App\Game\Mode;
use App\Game\Modes;
use App\Game\Skin;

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

it('has no round yet for Levels and Battle', function (Mode $mode): void {
    expect($mode->playable())->toBeFalse();
    resolve(Modes::class)->rules($mode, resolve(Level::class));
})->with([Mode::Levels, Mode::Battle])->throws(InvalidArgumentException::class);

it('names every skin the config lists and unlocks', function (): void {
    $ids = [...config()->array('gulp.skins'), ...array_values(config()->array('gulp.progression.unlocks'))];

    foreach ($ids as $id) {
        expect(Skin::tryFrom(is_string($id) ? $id : ''))->toBeInstanceOf(Skin::class);
    }
    expect(Skin::MonsterMouth->label())->toBe('Monster Mouth');
});
