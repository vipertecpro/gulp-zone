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

    /** The top and the foot of the night gradient; the foot also fills scrims, capsules and tracks. */
    public const string NightHi = '#151a42';

    public const string NightDeep = '#070920';

    /** The top of a panel's or card's gradient, outlines, and stars not won. */
    public const string FloorHi = '#283070';

    /** The top of violet and amber gradients (amber's also the gloss). */
    public const string RimHi = '#b5a8ff';

    public const string AmberHi = '#ffd48a';

    /** Badges, the close button, the last seconds on the clock and BEST! stamps: never anything else. */
    public const string Alert = '#ff5c7a';

    public const string AlertLip = '#b83350';

    /**
     * How strongly a popup's own scrim dims the screen behind it, % of
     * night-deep (components/ui/popup). Not the modal's `background`
     * token: mobile-ui writes its converted theme back into the config,
     * the cached config then gets converted again, and any colour with an
     * alpha comes out wrong in an installed app (PLUGIN_ROADMAP, M-06).
     */
    public const int ScrimOpacity = 60;

    /** Fully clear: a modal's own fill and close button, as our popups draw their own scrim and close button. */
    public const string Clear = '#00000000';

    /** The lip under an amber button: what shows when it is pressed down. */
    public const string AmberLip = '#c27a22';

    /** The lip under a violet button. */
    public const string RimLip = '#5a48c4';

    /** The lip under a floor-coloured button or a card's edge. */
    public const string FloorLip = '#10143a';

    /** How far (dp) a button's face drops onto its lip when pressed: a medium or round button's, and a large one's. */
    public const int PressDrop = 4;

    public const int PressDropLarge = 6;

    /** Button heights (dp, the face; the lip shows under it). */
    public const int ButtonLarge = 72;

    public const int ButtonMedium = 52;

    /** The spacing scale, dp: a hairline, between small things, between groups, the screen's side gutter, between sections. */
    public const int SpaceHair = 4;

    public const int SpaceSmall = 8;

    public const int SpaceMedium = 12;

    public const int SpaceLarge = 20;

    public const int Gutter = 20;

    public const int SpaceSection = 32;

    /** The height of the bar across the top of Home (coins, level). */
    public const int BarHeight = 44;

    /** The width (dp) of each corner of the HUD (Pause, the score), so the clock stays in the middle. */
    public const int HudSide = 120;

    /** The HUD's side gutter, dp. */
    public const int HudGutter = 16;

    /** How far (dp) below the top of the HUD the combo sits: just under the size bar, on the left. */
    public const int HudComboTop = 116;

    /** In Levels the goal's row sits under the size bar, so the combo goes under that. */
    public const int HudComboTopGoal = 160;

    /** The size bar's height and its end cap's size, dp. */
    public const int SizeBar = 14;

    public const int SizeCap = 32;

    /** The width (dp) of each side of the XP card's top row (the level, the XP won), so LEVEL UP! sits in the middle. */
    public const int XpSide = 110;

    /** How far (dp) a round's banners (GO!, TIME'S UP!) sit above the middle, clear of the hole. */
    public const int BannerLift = 180;

    /** The level select's path: a level's column width and its marker's size, dp (the next level's; a cleared one is `LevelDone`, a locked one `LevelLocked`). */
    public const int LevelCell = 84;

    public const int LevelNode = 76;

    public const int LevelDone = 64;

    public const int LevelLocked = 60;

    /** How far (dp) a level's star plate hangs below its marker. */
    public const int LevelStars = 12;

    /** Corner radii, dp: a large button, a medium one, a card, a popup, a tile, a square icon button. */
    public const int RadiusButton = 22;

    public const int RadiusButtonMedium = 18;

    public const int RadiusCard = 20;

    public const int RadiusPopup = 28;

    public const int RadiusTile = 18;

    public const int RadiusSquare = 14;

    /** A popup's frame: at most this wide (dp), the ribbon over its top this tall. */
    public const int PopupWidth = 340;

    public const int Ribbon = 52;

    /**
     * The row a dismissible mobile-ui modal puts above its content (8 dp
     * padding, a 48 dp close button, 8 dp; the status bar's height on top):
     * a popup pads its foot by it, and by the bottom bar, to sit centred
     * between the phone's bars.
     */
    public const int ModalTopRow = 64;

    /**
     * Font aliases (config/native-ui.php `fonts`): Lilita One for display
     * (buttons, ribbons, banners, screen titles), Baloo 2 for numbers and the
     * wordmark (ExtraBold for the big ones), Inter for labels and text.
     */
    public const string FontDisplay = 'display';

    public const string FontTitle = 'title';

    public const string FontNumber = 'number';

    public const string FontText = 'text';

    public const string FontTextStrong = 'text-strong';

    /**
     * The theme tokens for native-ui: the palette by name, plus the Material
     * roles its own controls draw with. A modal fills itself with
     * `background` and draws a close button in `on-surface-variant` while it
     * can be dismissed (which is also what lets the phone's back close it):
     * both clear, so our popups show over the screen with their own scrim
     * and close button (PLUGIN_ROADMAP, mobile-ui M-01 and M-06).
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
            'night-hi' => self::NightHi,
            'night-deep' => self::NightDeep,
            'floor-hi' => self::FloorHi,
            'rim-hi' => self::RimHi,
            'amber-hi' => self::AmberHi,
            'alert' => self::Alert,
            'alert-lip' => self::AlertLip,
            'amber-lip' => self::AmberLip,
            'rim-lip' => self::RimLip,
            'floor-lip' => self::FloorLip,
            'primary' => self::Rim,
            'on-primary' => self::Night,
            'secondary' => self::Floor,
            'on-secondary' => self::Cream,
            'surface' => self::Floor,
            'on-surface' => self::Cream,
            'background' => self::Clear,
            'on-background' => self::Cream,
            'surface-variant' => self::Floor,
            'on-surface-variant' => self::Clear,
            'outline' => self::Dim,
            'outline-variant' => self::Floor,
            'accent' => self::Amber,
            'on-accent' => self::Night,
        ];
    }
}
