<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Where a player stands with a skin: wearing it, owning it, able to buy it
 * with coins (whether or not they have enough yet), or waiting for the
 * player level that unlocks it.
 */
enum SkinStatus: string
{
    case Equipped = 'equipped';
    case Owned = 'owned';
    case ForSale = 'for-sale';
    case ByLevel = 'by-level';

    public function owned(): bool
    {
        return $this === self::Equipped || $this === self::Owned;
    }
}
