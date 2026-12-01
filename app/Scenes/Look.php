<?php

declare(strict_types=1);

namespace App\Scenes;

/**
 * How one kind of thing looks before its real model lands: a main shape
 * that stands on the ground and carries the body, parts held on it, colours
 * painted in turn, and a compound body when the main shape alone is not
 * the thing's outline.
 */
final readonly class Look
{
    /**
     * @param  array<string, Shape>  $parts  by part name
     * @param  list<string>  $colors
     * @param  list<Shape>|null  $body
     */
    public function __construct(
        public Shape $main,
        public array $parts = [],
        public array $colors = [],
        public ?array $body = null,
    ) {}
}
