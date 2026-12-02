<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Skin;
use App\Game\Tier;
use App\Game\TierLadder;
use App\Ui\Theme;
use Vipertecpro\Game3d\Scene;

/**
 * The hole's physics, sized for a tier. Everything here runs in the engine:
 * PHP only hears, through the bottom sensor's collisions, what fell in.
 *
 * - `hole` (moved by `control`): a following kinematic compound on layer
 *   `hole`. Its parts are the lip, a ring sloping down from `lip_share`
 *   past the opening to the opening (a funnel), the apron, a flat ring
 *   round the lip that reaches past the largest thing that fits, and the
 *   shaft, a ring below them that tall things scrape down. It draws the
 *   whole lip as a mask (group `Cut`): the ground's pieces are masked by
 *   it, so nothing resting on the lip looks sunk in the pavement.
 * - `hole-funnel`: our own funnel model (resources/game3d/hole/funnel.glb),
 *   the lip's slope seen from inside, violet at the rim and darkening down
 *   its throat, made for a lip of `lip_share`. `hole-shaft`: a cylinder
 *   drawn inside out under the funnel's throat, deep enough for the largest
 *   tier. `hole-rim`: a violet disc just above the ground, masked too, so
 *   only a glowing ring of it shows round the lip. All three are held by the
 *   hole and take its scale across, so a growth tween widens them together;
 *   the funnel's own scale is the lip's drop, eased with it. The funnel's
 *   gradient is grey, so a skin tints it (`wear()`), as it colours the rim
 *   ring, its glow and the shaft; the world itself wears Violet Rim.
 * - `hole-mouth`: a sensor over the whole lip. What fits goes to
 *   `falling-N`, lets go of its grip and slides down the funnel, drawn in
 *   by the hole's pull (game3d 2.4); a person walking or a vehicle driving
 *   (CityLife) turns dynamic there and then and falls in mid-move; what is
 *   too big gets a wobble.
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

    public const string Funnel = 'hole-funnel';

    /** Our funnel model: a lip of `lip_share` round a throat of radius 1, one unit deep, then a collar. */
    public const string FunnelFile = 'hole/funnel.glb';

    /** The funnel model's one material, which a skin tints. */
    public const string FunnelMaterial = 'funnel';

    /** The mask group the mouth cuts; every piece of ground is masked by it. */
    public const int Cut = 1;

    /** The shaft's wall and floor: a deep violet-black, drawn flat (no light reaches down a hole). */
    public const string ShaftColor = '#140c34';

    /** How much wider than the opening the shaft is, and how far (in radii) the rim glow reaches past the lip. */
    private const float ShaftWidth = 1.05;

    private const float GlowWidth = 0.12;

    /** The rim glow's height over the ground: just above the plaza, the highest flat piece. */
    private const float GlowLift = 0.035;

    public const string Mouth = 'hole-mouth';

    public const string Sink = 'hole-sink';

    public const string Bottom = 'hole-bottom';

    /**
     * @param  array{mouth_margin: float, lip_share: float, lip_slope: float, rim_friction: float, fall_friction: float, pull_share: float, pull_extra: float, pull_strength: float, pull_down: float, apron_share: float, apron_extra: float, shaft_share: float, shaft_extra: float, wall: float}  $tuning
     */
    public function __construct(private TierLadder $ladder, private array $tuning) {}

    /** The hole's models, entities and bodies at its first tier, standing at x, z. */
    public function build(Scene $scene, Tier $tier, float $x, float $z): Scene
    {
        $lip = $this->lip();
        $scene->primitive('hole-opening', 'cylinder', radius: $lip, height: 0.01, lit: false, shadows: false, segments: 64, mask: self::Cut)
            ->model(self::Funnel, self::FunnelFile, shadows: false)
            ->primitive('hole-shaft', 'cylinder', radius: self::ShaftWidth, height: $this->shaftHeight(), color: self::ShaftColor, lit: false, shadows: false, segments: 48, insideOut: true)
            ->primitive('hole-glow', 'cylinder', radius: round($lip + self::GlowWidth, 3), height: 0.01, color: Theme::Rim, lit: false, shadows: false, segments: 64, maskedBy: self::Cut)
            ->primitive('hole-sensor', 'sphere', radius: 0.01, lit: false, instances: 4, shadows: false)
            ->entity(self::Hole, model: 'hole-opening', position: [$x, 0.0, $z], scale: [$tier->radius, 1.0, $tier->radius])
            ->entity(self::Funnel, model: self::Funnel, position: [$x, 0.0, $z], scale: [1.0, $this->drop($tier), 1.0])
            ->attach(self::Funnel, self::Hole)
            ->entity(self::Shaft, model: 'hole-shaft', position: [$x, $this->shaftAt($tier), $z])
            ->attach(self::Shaft, self::Hole, offset: [0.0, $this->shaftAt($tier), 0.0])
            ->entity(self::Rim, model: 'hole-glow', position: [$x, self::GlowLift, $z])
            ->attach(self::Rim, self::Hole, offset: [0.0, self::GlowLift, 0.0])
            ->body(self::Hole, 'compound', 'kinematic', ['follow' => true, 'layer' => Layers::Hole, 'friction' => $this->tuning['rim_friction'], 'parts' => $this->holeParts($tier), 'pull' => $this->pull($tier)])
            ->entity(self::Mouth, model: 'hole-sensor', position: [$x, 0.0, $z])
            ->attach(self::Mouth, self::Hole)
            ->body(self::Mouth, 'cylinder', 'kinematic', ['follow' => true, 'sensor' => true, 'layer' => Layers::Mouth] + $this->mouth($tier))
            ->entity(self::Sink, model: 'hole-sensor', position: [$x, -1.1, $z])
            ->attach(self::Sink, self::Hole, offset: [0.0, -1.1, 0.0])
            ->body(self::Sink, 'cylinder', 'kinematic', ['follow' => true, 'sensor' => true, 'layer' => Layers::Sink] + $this->sink($tier))
            ->entity(self::Bottom, model: 'hole-sensor', position: [$x, -$this->shaftDepth($tier), $z])
            ->attach(self::Bottom, self::Hole, offset: [0.0, -$this->shaftDepth($tier), 0.0])
            ->body(self::Bottom, 'cylinder', 'kinematic', ['follow' => true, 'sensor' => true, 'report' => true, 'layer' => Layers::Bottom] + $this->bottom($tier));

        return $this->wear($scene, Skin::VioletRim);
    }

    /**
     * Dress the hole in a skin, in the world or as a batch for a running one:
     * the rim ring in the skin's colour, glowing in it and pulsing as the
     * skin does, the funnel's grey gradient tinted, and the shaft coloured.
     * A world put back (`scene.reset`) wears Violet Rim again, so each screen
     * that shows the hole dresses it in the player's skin as the world shows.
     */
    public function wear(Scene $scene, Skin $skin): Scene
    {
        $glow = $skin->glow();

        return $scene->material(['baseColor' => $skin->rim(), 'emissive' => $skin->rim()], entity: self::Rim, envelope: ['pulse' => $glow['pulse'], 'low' => $glow['low']])
            ->material(['baseColor' => $skin->funnel()], entity: self::Funnel, name: self::FunnelMaterial)
            ->material(['baseColor' => $skin->inner()], entity: self::Shaft);
    }

    /**
     * Grow to `$tier` in place: the hole (with the funnel, shaft and rim it
     * holds) eased wider and the funnel deeper, the shaft put under the new
     * throat (the funnel's collar hides the step while it eases), the bodies
     * re-shaped and the sensors' rules widened.
     */
    public function grow(Scene $scene, Tier $tier, float $seconds): Scene
    {
        return $scene->tween('hole-grow', ['scale' => [$tier->radius, 1.0, $tier->radius]], self::Hole, $seconds, ease: 'outBack', report: false)
            ->tween('hole-funnel-grow', ['scale' => [1.0, $this->drop($tier), 1.0]], self::Funnel, $seconds, ease: 'outBack', report: false)
            ->attach(self::Shaft, self::Hole, offset: [0.0, $this->shaftAt($tier), 0.0])
            ->setBody(self::Hole, ['parts' => $this->holeParts($tier), 'pull' => $this->pull($tier)])
            ->setBody(self::Mouth, $this->mouth($tier))
            ->setBody(self::Sink, $this->sink($tier))
            ->attach(self::Bottom, self::Hole, offset: [0.0, -$this->shaftDepth($tier), 0.0])
            ->setBody(self::Bottom, $this->bottom($tier));
    }

    /** The lip's outer edge, in radii of the opening: what the mask cuts and the funnel model is made for. */
    public function lip(): float
    {
        return round(1.0 + $this->tuning['lip_share'], 3);
    }

    /** How far the lip falls from its outer edge to the opening at a tier, metres: the funnel model's height. */
    public function drop(Tier $tier): float
    {
        return round(($this->lip() - 1.0) * $tier->radius * $this->tuning['lip_slope'], 3);
    }

    public function shaftDepth(Tier $tier): float
    {
        return round($this->tuning['shaft_share'] * $tier->radius + $this->tuning['shaft_extra'], 2);
    }

    /** @return list<array<string, mixed>> */
    public function holeParts(Tier $tier): array
    {
        $outer = $tier->radius * (1.0 + $this->tuning['apron_share']) + $this->tuning['apron_extra'];
        $lip = $tier->radius * $this->lip();
        $depth = $this->shaftDepth($tier);

        return [
            ['shape' => 'ring', 'radius' => round($lip, 3), 'inner' => $tier->radius, 'height' => 2.0, 'segments' => 32, 'drop' => $this->drop($tier), 'offset' => [0.0, -1.0, 0.0]],
            ['shape' => 'ring', 'radius' => round(max($outer, $lip + 0.5), 3), 'inner' => round($lip, 3), 'height' => 2.0, 'segments' => 32, 'offset' => [0.0, -1.0, 0.0]],
            ['shape' => 'ring', 'radius' => round($tier->radius + $this->tuning['wall'], 3), 'inner' => $tier->radius, 'height' => $depth, 'segments' => 32, 'offset' => [0.0, round(-$depth / 2, 3), 0.0]],
        ];
    }

    /**
     * The hole's pull (game3d 2.4): what the mouth has taken (the falling
     * layers of every tier up to this one) with its middle within reach is
     * drawn across toward the hole's axis and down. A long thing with one end
     * over the opening is drawn in until its middle passes the rim, and tips
     * in end first instead of lying bridged on the lip.
     *
     * @return array{layers: list<string>, radius: float, height: float, strength: float, down: float, falloff: string}
     */
    public function pull(Tier $tier): array
    {
        $layers = [];
        foreach ($this->ladder->tiers as $each) {
            if ($each->number <= $tier->number) {
                $layers[] = Layers::falling($each->number);
            }
        }
        $radius = round($tier->radius * $this->tuning['pull_share'] + $this->tuning['pull_extra'], 3);

        return [
            'layers' => $layers,
            'radius' => $radius,
            'height' => $radius,
            'strength' => $this->tuning['pull_strength'],
            'down' => $this->tuning['pull_down'],
            'falloff' => 'none',
        ];
    }

    /** The shaft's height: as deep as the largest tier's, and a metre more. */
    private function shaftHeight(): float
    {
        return round($this->shaftDepth($this->ladder->last()) + 1.0, 3);
    }

    /** Where the shaft's middle is held, under the funnel's throat at a tier. */
    private function shaftAt(Tier $tier): float
    {
        return round(-$this->shaftHeight() / 2 - $this->drop($tier) - 0.01, 3);
    }

    /** @return array<string, mixed> */
    private function mouth(Tier $tier): array
    {
        $onContact = [];
        $onContactEnd = [];
        foreach ($this->ladder->tiers as $each) {
            $fits = Layers::fits($each->number);
            $walking = Layers::walking($each->number);
            $driving = Layers::driving($each->number);
            if ($each->number <= $tier->number) {
                // It lets go of the ground for the hole's apron and lip, and of its grip: the hole slides under
                // it instead of carrying it, so a long thing lying across is left with an end over the opening.
                $fall = ['cmd' => 'body.set', 'entity' => '@other', 'layer' => Layers::falling($each->number), 'friction' => $this->tuning['fall_friction']];
                $onContact[$fits] = [$fall];
                // Someone walking or something driving is taken off its route mid-move (game3d 2.4 `motion`):
                // dynamic now, it keeps the speed it had and falls in like the rest, let go of its carrier,
                // a person playing its fall.
                $taken = $fall + ['motion' => 'dynamic'];
                $letGo = ['cmd' => 'attach', 'entity' => '@other', 'enabled' => false];
                $onContact[$walking] = [$taken, $letGo, ['cmd' => 'animate', 'entity' => '@other', 'clip' => CityLife::Fall, 'loop' => false]];
                $onContact[$driving] = [$taken, $letGo];
            } else {
                // Too big: it wobbles toward the hole and settles back; one on the move keeps going.
                $wobble = [['cmd' => 'punch', 'entity' => '@other', 'rotation' => [6, 0, 6], 'duration' => 0.6, 'vibrato' => 3]];
                $onContact[$fits] = $wobble;
                $onContact[$walking] = $wobble;
                $onContact[$driving] = $wobble;
            }
            $onContactEnd[Layers::falling($each->number)] = [['cmd' => 'body.set', 'entity' => '@other', 'layer' => $fits, 'friction' => PropModels::Friction]];
        }

        return [
            'radius' => round($tier->radius * $this->lip() + $this->tuning['mouth_margin'], 3),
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
        // A scooter's rider goes with its scooter: let go at the bottom as the scooter is taken away, it is taken too.
        $onContact = [Layers::Sunk => $remove, Layers::Rider => $remove];
        foreach ($this->ladder->tiers as $each) {
            $onContact[Layers::falling($each->number)] = $remove;
        }

        return ['radius' => $tier->radius + $this->tuning['wall'], 'height' => 2.0, 'onContact' => $onContact];
    }
}
