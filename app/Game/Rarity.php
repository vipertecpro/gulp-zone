<?php

declare(strict_types=1);

namespace App\Game;

/**
 * How rare a hole skin is: three tiers drawn from the game's own palette
 * (common in floor and cream, rare in violet, legendary in amber), shown
 * on its tile and its name plate in Skins.
 */
enum Rarity: string
{
    case Common = 'common';
    case Rare = 'rare';
    case Legendary = 'legendary';

    public function label(): string
    {
        return match ($this) {
            self::Common => 'COMMON',
            self::Rare => 'RARE',
            self::Legendary => 'LEGENDARY',
        };
    }
}
