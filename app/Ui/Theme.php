<?php

declare(strict_types=1);

namespace App\Ui;

/**
 * Gulp Zone's look in one place: the palette, the darker shades buttons
 * press into, the spacing scale and the fonts. config/native-ui.php reads
 * the palette from here (so `bg-theme-night` and `text-theme-cream` work in
 * every view) and the ui components read the rest.
 */
final class Theme
{
    public const string Night = '#0b0e26';

    public const string Floor = '#1b2150';

    public const string Rim = '#8f7bff';

    public const string Amber = '#ffb347';

    public const string Cream = '#f3ecdf';

    public const string Dim = '#8d93c2';

    /** The lip under an amber button: what shows when it is pressed down. */
    public const string AmberLip = '#c27a22';

    /** The lip under a violet button. */
    public const string RimLip = '#5a48c4';

    /** The lip under a floor-coloured button or a card's edge. */
    public const string FloorLip = '#10143a';

    /** How far (dp) a button's face drops onto its lip when pressed. */
    public const int PressDrop = 4;

    /** The spacing scale, dp: between small things, between groups, the screen's side gutter. */
    public const int SpaceSmall = 8;

    public const int SpaceMedium = 12;

    public const int SpaceLarge = 20;

    public const int Gutter = 20;

    /** The height of the bar across the top of Home (coins, level). */
    public const int BarHeight = 44;

    /** The width (dp) of the score's corner of the HUD, so the clock stays in the middle; the points won float up beside the score at `HudGainLeft`. */
    public const int HudSide = 120;

    public const int HudGainLeft = 72;

    /** How far (dp) below the top of the HUD the combo sits: just under the size bar, on the left. */
    public const int HudComboTop = 108;

    /** In Levels the goal's row sits under the size bar, so the combo goes under that. */
    public const int HudComboTopGoal = 160;

    /** The width (dp) of each side of the XP card's top row (the level, the XP won), so LEVEL UP! sits in the middle. */
    public const int XpSide = 110;

    /** How far (dp) a round's banners (GO!, TIME'S UP!) sit above the middle, clear of the hole. */
    public const int BannerLift = 180;

    /** The level select's path: a level's column width and its marker's size, dp. */
    public const int LevelCell = 84;

    public const int LevelNode = 76;

    /** How far (dp) a level's star plate hangs below its marker. */
    public const int LevelStars = 12;

    /** Corner radii, dp. */
    public const int RadiusButton = 22;

    public const int RadiusCard = 20;

    /** Font aliases (config/native-ui.php `fonts`): Baloo 2 for titles and numbers, Inter for text. */
    public const string FontTitle = 'title';

    public const string FontNumber = 'number';

    public const string FontText = 'text';

    public const string FontTextStrong = 'text-strong';

    /**
     * The theme tokens for native-ui: the palette by name, plus the Material
     * roles its own controls (toggles, modals) draw with.
     *
     * @return array<string, string>
     */
    public static function tokens(): array
    {
        return [
            'night' => self::Night,
            'floor' => self::Floor,
            'rim' => self::Rim,
            'amber' => self::Amber,
            'cream' => self::Cream,
            'dim' => self::Dim,
            'amber-lip' => self::AmberLip,
            'rim-lip' => self::RimLip,
            'floor-lip' => self::FloorLip,
            'primary' => self::Rim,
            'on-primary' => self::Night,
            'secondary' => self::Floor,
            'on-secondary' => self::Cream,
            'surface' => self::Floor,
            'on-surface' => self::Cream,
            'background' => self::Night,
            'on-background' => self::Cream,
            'surface-variant' => self::Floor,
            'on-surface-variant' => self::Dim,
            'outline' => self::Dim,
            'outline-variant' => self::Floor,
            'accent' => self::Amber,
            'on-accent' => self::Night,
        ];
    }
}
