<?php

declare(strict_types=1);

namespace App\Game;

/** What buying a skin with coins came to: bought, already owned, not sold for coins, or too few coins. */
enum Purchase: string
{
    case Bought = 'bought';
    case Owned = 'owned';
    case NotForSale = 'not-for-sale';
    case TooFewCoins = 'too-few-coins';
}
