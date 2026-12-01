<?php

declare(strict_types=1);

namespace App\Scenes;

use App\Game\Tier;
use App\Game\TierLadder;
use App\Ui\Theme;
use Vipertecpro\Game3d\Scene;

/**
 * The hole kept in sight when something bigger stands over it or between
 * it and the camera (a shop, the bus, the clock tower).
 *
 * - `hole-window`: a disc a little wider than the lip, held by the hole for
 *   a round, that masks group `Window`. The kinds only the last size
 *   swallows are masked by it (PropModels), so where one of them would hide
 *   the hole on screen, that part of it is not drawn: the hole, its funnel
 *   and the marks show through, as if cut away. Nothing behind the hole is
 *   cut, as nothing behind it is drawn over it. At the last size those
 *   kinds fall in themselves, so the window goes.
 * - `hole-sight`: a sensor along the camera's line to the hole. It follows
 *   the hole on a control of its own that never turns it, so it keeps
 *   pointing at the camera while the hole turns to face where it goes.
 * - The sight `emit`s `Cover` as something too big starts and stops
 *   covering the hole (standing over it, or between it and the camera); the
 *   round counts them and, while any covers it, shows the marks and tips the
 *   camera up.
 * - The marks: an outline of the rim and an arrow ahead of it that turns
 *   with the hole's heading (labels, game3d 2.4 `turn`), drawn over every
 *   model (game3d 2.5 `onTop`), so a shop in front never hides them. The
 *   window stays for what the marks can't show: the hole itself, with what
 *   is falling into it.
 */
final readonly class HoleMarks
{
    public const string Window = 'hole-window';

    public const string Sight = 'hole-sight';

    public const string Arrow = 'hole-arrow';

    public const string Outline = 'hole-outline';

    /** The mask group the window cuts. */
    public const int WindowGroup = 2;

    /** The event the sight sends as a thing too big starts or stops covering the hole. */
    public const string Cover = 'gulp.cover';

    /** The labels' font, among the game files: Inter (OFL) has the ring and the arrow. */
    public const string Font = 'fonts/Inter-Regular.ttf';

    private const string Ring = '○';

    private const string Pointer = '▲';

    /**
     * @param  array{window: float, sight: float, ring_glyph: float, ring_out: float, arrow_gap: float, arrow_size: float}  $tuning
     */
    public function __construct(private HoleRig $rig, private TierLadder $ladder, private float $cameraAngle, private array $tuning) {}

    /**
     * The world's part: the window's model, the labels' font, and the sight
     * sensor standing on the hole with its own control to follow it.
     */
    public function build(Scene $scene, Tier $tier, float $x, float $z): Scene
    {
        return $scene->primitive(self::Window, 'cylinder', radius: round($this->rig->lip() + $this->tuning['window'], 3), height: 0.01, lit: false, shadows: false, segments: 64, mask: self::WindowGroup)
            ->label(self::Outline, '', ['font' => self::Font])
            ->entity(self::Sight, model: 'hole-sensor', position: [$x, 0.0, $z])
            ->body(self::Sight, 'compound', 'kinematic', ['follow' => true, 'sensor' => true, 'layer' => Layers::Sight] + $this->sight($tier))
            ->control(self::Sight, self::Sight, $this->tuning['sight'], options: ['follow' => HoleRig::Hole, 'near' => 0.0, 'turn' => 0.0, 'accel' => 1000.0]);
    }

    /** A round starts: the window opens over the hole (none at the last size, where everything falls in). */
    public function open(Scene $batch, Tier $tier): Scene
    {
        if ($tier->number >= $this->ladder->last()->number) {
            return $batch;
        }

        return $batch->entity(self::Window, model: self::Window, position: [0.0, -0.005, 0.0])
            ->attach(self::Window, HoleRig::Hole, offset: [0.0, -0.005, 0.0]);
    }

    /** The hole grew: the sight widens and reaches as far as the new camera, and at the last size the window goes. */
    public function grow(Scene $batch, Tier $tier): Scene
    {
        $batch->setBody(self::Sight, $this->sight($tier));

        return $tier->number >= $this->ladder->last()->number ? $batch->removeEntity(self::Window) : $batch;
    }

    /** Something covers the hole: the rim's outline and the heading arrow, sized to this tier. */
    public function show(Scene $batch, Tier $tier): Scene
    {
        $lip = $this->rig->lip() * $tier->radius;

        return $batch
            ->label(self::Outline, self::Ring, [
                'font' => self::Font, 'entity' => HoleRig::Hole, 'offset' => [0.0, 0.12, 0.0], 'billboard' => false, 'tilt' => -90.0, 'onTop' => true,
                'size' => round(2 * ($lip + $this->tuning['ring_out'] * $tier->radius) / $this->tuning['ring_glyph'], 2), 'color' => Theme::Cream,
            ])
            ->label(self::Arrow, self::Pointer, [
                'font' => self::Font, 'entity' => HoleRig::Hole, 'turn' => 'yaw', 'yaw' => 180.0, 'onTop' => true,
                'offset' => [0.0, 0.15, round($lip + $this->tuning['arrow_gap'] * $tier->radius, 2)], 'billboard' => false, 'tilt' => -90.0,
                'size' => round($this->tuning['arrow_size'] * $tier->radius, 2), 'color' => Theme::Amber,
            ]);
    }

    /** Nothing covers the hole any more. */
    public function hide(Scene $batch): Scene
    {
        return $batch->label(self::Outline, '')->label(self::Arrow, '');
    }

    /**
     * A contact rule's half: the sensor tells the round that what it touched
     * started (`on`) or stopped covering the hole.
     *
     * @return list<array<string, mixed>>
     */
    public static function cover(string $by, bool $on): array
    {
        return [['cmd' => 'emit', 'name' => self::Cover, 'data' => ['entity' => '@other', 'by' => $by, 'on' => $on]]];
    }

    /**
     * The sight at a tier: a column from the hole's middle toward the camera
     * (behind the hole, up at the level's pitch), as wide as the opening and
     * nearly as long as the camera is far, telling the round of everything
     * too big for this size that crosses it: a building over the hole or in
     * front of it, not one it only brushes past.
     *
     * @return array<string, mixed>
     */
    private function sight(Tier $tier): array
    {
        $length = round($tier->cameraDistance * 0.9, 2);
        $pitch = deg2rad($this->cameraAngle);
        $onContact = [];
        $onContactEnd = [];
        foreach ($this->ladder->tiers as $each) {
            if ($each->number > $tier->number) {
                $onContact[Layers::fits($each->number)] = self::cover('sight', true);
                $onContactEnd[Layers::fits($each->number)] = self::cover('sight', false);
            }
        }

        return [
            'parts' => [[
                'shape' => 'cylinder',
                'radius' => $tier->radius,
                'height' => $length,
                // Its foot one radius up the line, so its round end reaches over the hole's middle
                // but not behind it: a building just behind the hole does not count.
                'offset' => [0.0, round(($length / 2 + $tier->radius) * sin($pitch), 3), round(($length / 2 + $tier->radius) * cos($pitch), 3)],
                // Tipped from standing toward the camera (+Z): pitch turns +Y toward +Z.
                'rotation' => [round(90.0 - $this->cameraAngle, 3), 0.0, 0.0],
            ]],
            'onContact' => $onContact,
            'onContactEnd' => $onContactEnd,
        ];
    }
}
