<?php

declare(strict_types=1);

namespace App\Game;

/** What a level asks: eat a share of the block, grow to a size, or eat its landmark. The value is the level files' `goal.type`. */
enum GoalKind: string
{
    case Eat = 'eat';
    case Size = 'size';
    case Landmark = 'landmark';
}
