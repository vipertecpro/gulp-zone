<?php

declare(strict_types=1);

namespace App\Game;

/** A level's place on the Levels path: not yet open, open to play, or cleared (a star or more). */
enum NodeState: string
{
    case Locked = 'locked';
    case Open = 'open';
    case Cleared = 'cleared';
}
