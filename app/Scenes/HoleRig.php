<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Tier;
use App\Game\TierLadder;
use App\Ui\Theme;
use Vipertecpro\Game3d\Scene;

/**
 * The hole's physics, sized for a tier. Everything here runs in the engine:
 * PHP only hears, through the bottom sensor's collisions, what fell in.
 *
 * - `hole` (moved by `control`): a following kinematic compound on layer
 *   `hole`. One part is the apron, a ring flush with the ground whose
 *   inner edge is the opening and which reaches past the largest thing
 *   that fits. The other is the shaft, a ring below it that tall things
 *   scrape down. It draws the opening as a mask (group `Cut`): the ground's
 *   pieces are masked by it, so they are not drawn over the mouth and what
 *   sinks is seen going down.
 * - `hole-shaft`: a cylinder drawn inside out under the mouth, deep enough
 *   for the largest tier, and `hole-rim`: a violet disc just above the
 *   ground, masked too, so only a glowing ring of it shows round the mouth.
 *   Both are held by the hole and take its scale, so a growth tween widens
 *   the mouth, the shaft and the ring together.
 * - `hole-mouth`: a sensor over the opening. What fits goes to
 *   `falling-N`; what is too big gets a wobble.
 * - `hole-sink`: a sensor just below ground level. What reaches it is
 *   `sunk` and never comes back up.
 * - `hole-bottom`: a reporting sensor at the foot of the shaft. It removes
 *   what reaches it and tells PHP.
 */
final readonly class HoleRig
{
    public const string Hole = 'hole';

    public const string Rim = 'hole-rim';

    public const string Shaft = 'hole-shaft';

    /** The mask group the mouth cuts; every piece of ground is masked by it. */
    public const int Cut = 1;

    /** The shaft's wall and floor: a deep violet-black, drawn flat (no light reaches down a hole). */
    public const string ShaftColor = '#140c34';

    /** How much wider than the mouth the shaft is, and how far the rim glow reaches past it. */
    private const float ShaftWidth = 1.05;

    private const float GlowWidth = 1.12;

    /** The rim glow's height over the ground: just above the plaza, the highest flat piece. */
    private const float GlowLift = 0.035;

    public const string Mouth = 'hole-mouth';

    public const string Sink = 'hole-sink';

    public const string Bottom = 'hole-bottom';

    /**
     * @param  array{mouth_margin: float, lip_share: float, lip_extra: float, lip_slope: float, rim_friction: float, apron_share: float, apron_extra: float, shaft_share: float, shaft_extra: float, wall: float}  $tuning
     */
    public function __construct(private TierLadder $ladder, private array $tuning) {}

    /** The hole's models, entities and bodies at its first tier, standing at x, z. */
    public function build(Scene $scene, Tier $tier, float $x, float $z): Scene
    {
        $depth = $this->shaftDepth($this->ladder->last()) + 1.0;
        $shaftAt = round(-$depth / 2 - 0.01, 3);
        $scene->primitive('hole-opening', 'cylinder', radius: 1.0, height: 0.01, lit: false, shadows: false, segments: 64, mask: self::Cut)
            ->primitive('hole-shaft', 'cylinder', radius: self::ShaftWidth, height: $depth, color: self::ShaftColor, lit: false, shadows: false, segments: 48, insideOut: true)
            ->primitive('hole-glow', 'cylinder', radius: self::GlowWidth, height: 0.01, color: Theme::Rim, lit: false, shadows: false, segments: 64, maskedBy: self::Cut)
            ->primitive('hole-sensor', 'sphere', radius: 0.01, lit: false, instances: 3, shadows: false)
            ->entity(self::Hole, model: 'hole-opening', position: [$x, 0.0, $z], scale: [$tier->radius, 1.0, $tier->radius])
            ->entity(self::Shaft, model: 'hole-shaft', position: [$x, $shaftAt, $z])
            ->attach(self::Shaft, self::Hole, offset: [0.0, $shaftAt, 0.0])
            ->entity(self::Rim, model: 'hole-glow', position: [$x, self::GlowLift, $z])
            ->attach(self::Rim, self::Hole, offset: [0.0, self::GlowLift, 0.0])
            ->body(self::Hole, 'compound', 'kinematic', ['follow' => true, 'layer' => Layers::Hole, 'friction' => $this->tuning['rim_friction'], 'parts' => $this->holeParts($tier)])
            ->entity(self::Mouth, model: 'hole-sensor', position: [$x, 0.0, $z])
            ->attach(self::Mouth, self::Hole)
            ->body(self::Mouth, 'cylinder', 'kinematic', ['follow' => true, 'sensor' => true, 'layer' => Layers::Mouth] + $this->mouth($tier))
            ->entity(self::Sink, model: 'hole-sensor', position: [$x, -1.1, $z])
            ->attach(self::Sink, self::Hole, offset: [0.0, -1.1, 0.0])
            ->body(self::Sink, 'cylinder', 'kinematic', ['follow' => true, 'sensor' => true, 'layer' => Layers::Sink] + $this->sink($tier))
            ->entity(self::Bottom, model: 'hole-sensor', position: [$x, -$this->shaftDepth($tier), $z])
            ->attach(self::Bottom, self::Hole, offset: [0.0, -$this->shaftDepth($tier), 0.0])
            ->body(self::Bottom, 'cylinder', 'kinematic', ['follow' => true, 'sensor' => true, 'report' => true, 'layer' => Layers::Bottom] + $this->bottom($tier));

        return $scene;
    }

    /** Grow to `$tier` in place: the mouth (with the shaft and rim it holds) eased wider, the bodies re-shaped, the sensors' rules widened. */
    public function grow(Scene $scene, Tier $tier, float $seconds): Scene
    {
        return $scene->tween('hole-grow', ['scale' => [$tier->radius, 1.0, $tier->radius]], self::Hole, $seconds, ease: 'outBack', report: false)
            ->setBody(self::Hole, ['parts' => $this->holeParts($tier)])
            ->setBody(self::Mouth, $this->mouth($tier))
            ->setBody(self::Sink, $this->sink($tier))
            ->attach(self::Bottom, self::Hole, offset: [0.0, -$this->shaftDepth($tier), 0.0])
            ->setBody(self::Bottom, $this->bottom($tier));
    }

    public function shaftDepth(Tier $tier): float
    {
        return round($this->tuning['shaft_share'] * $tier->radius + $this->tuning['shaft_extra'], 2);
    }

    /** @return list<array<string, mixed>> */
    public function holeParts(Tier $tier): array
    {
        $outer = $tier->radius * (1.0 + $this->tuning['apron_share']) + $this->tuning['apron_extra'];
        $lip = $tier->radius + $tier->radius * $this->tuning['lip_share'] + $this->tuning['lip_extra'];
        $drop = ($lip - $tier->radius) * $this->tuning['lip_slope'];
        $depth = $this->shaftDepth($tier);

        return [
            ['shape' => 'ring', 'radius' => round($lip, 3), 'inner' => $tier->radius, 'height' => 2.0, 'segments' => 32, 'drop' => round($drop, 3), 'offset' => [0.0, -1.0, 0.0]],
            ['shape' => 'ring', 'radius' => round(max($outer, $lip + 0.5), 3), 'inner' => round($lip, 3), 'height' => 2.0, 'segments' => 32, 'offset' => [0.0, -1.0, 0.0]],
            ['shape' => 'ring', 'radius' => round($tier->radius + $this->tuning['wall'], 3), 'inner' => $tier->radius, 'height' => $depth, 'segments' => 32, 'offset' => [0.0, round(-$depth / 2, 3), 0.0]],
        ];
    }

    /** @return array<string, mixed> */
    private function mouth(Tier $tier): array
    {
        $onContact = [];
        $onContactEnd = [];
        foreach ($this->ladder->tiers as $each) {
            $fits = Layers::fits($each->number);
            if ($each->number <= $tier->number) {
                $onContact[$fits] = [['cmd' => 'body.set', 'entity' => '@other', 'layer' => Layers::falling($each->number)]];
            } else {
                // Too big: it wobbles toward the hole and settles back.
                $onContact[$fits] = [['cmd' => 'punch', 'entity' => '@other', 'rotation' => [6, 0, 6], 'duration' => 0.6, 'vibrato' => 3]];
            }
            $onContactEnd[Layers::falling($each->number)] = [['cmd' => 'body.set', 'entity' => '@other', 'layer' => $fits]];
        }

        return [
            'radius' => round($tier->radius + $this->tuning['mouth_margin'], 3),
            'height' => 2.4,
            'onContact' => $onContact,
            'onContactEnd' => $onContactEnd,
        ];
    }

    /** @return array<string, mixed> */
    private function sink(Tier $tier): array
    {
        $onContact = [];
        foreach ($this->ladder->tiers as $each) {
            $onContact[Layers::falling($each->number)] = [['cmd' => 'body.set', 'entity' => '@other', 'layer' => Layers::Sunk]];
        }

        return ['radius' => $tier->radius, 'height' => 1.0, 'onContact' => $onContact];
    }

    /** @return array<string, mixed> */
    private function bottom(Tier $tier): array
    {
        $remove = [['cmd' => 'entity.remove', 'id' => '@other']];
        $onContact = [Layers::Sunk => $remove];
        foreach ($this->ladder->tiers as $each) {
            $onContact[Layers::falling($each->number)] = $remove;
        }

        return ['radius' => $tier->radius + $this->tuning['wall'], 'height' => 2.0, 'onContact' => $onContact];
    }
}
