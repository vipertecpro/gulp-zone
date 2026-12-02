<?php

declare(strict_types=1);

namespace App\Game;

/**
 * Every kind of thing a city holds for the hole to eat. The value is the
 * key the level files use.
 */
enum PropKind: string
{
    case Bollard = 'bollard';
    case Cone = 'cone';
    case Hydrant = 'hydrant';
    case Person = 'person';
    case Bin = 'bin';
    case Mailbox = 'mailbox';
    case Planter = 'planter';
    case Lamp = 'lamp';
    case Scooter = 'scooter';
    case Bench = 'bench';
    case Tree = 'tree';
    case FoodCart = 'food_cart';
    case BusShelter = 'bus_shelter';
    case Car = 'car';
    case Fountain = 'fountain';
    case Van = 'van';
    case Shop = 'shop';
    case Bus = 'bus';
    case ClockTower = 'clock_tower';

    /** People walk the city's pavements (a level's routes). */
    public function walks(): bool
    {
        return $this === self::Person;
    }

    /** Cars, vans, scooters and the bus drive its roads. */
    public function drives(): bool
    {
        return in_array($this, [self::Car, self::Van, self::Bus, self::Scooter], true);
    }

    /** Whether it can go round a route at all: everything else stands where it is put. */
    public function moves(): bool
    {
        return $this->walks() || $this->drives();
    }

    /** Its name in a sentence (a level's goal: "Eat the bus shelter"). */
    public function label(): string
    {
        return match ($this) {
            self::FoodCart => 'food cart',
            self::BusShelter => 'bus shelter',
            self::ClockTower => 'clock tower',
            default => $this->value,
        };
    }
}
