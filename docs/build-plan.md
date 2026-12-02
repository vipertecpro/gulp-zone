# Gulp Zone build plan

Gulp Zone is a 3D hole game for Android. The game design (screens, modes,
tiers, level data, camera rules, skins and asset sources) is the design page
of 1 Dec 2026. This file is the order the work is built in. Plugin gaps live
in [PLUGIN_ROADMAP.md](../PLUGIN_ROADMAP.md).

## Ground rules

- Free only: CC0 or CC-BY models (Kenney, KayKit free tier, Quaternius,
  Poly Pizza CC0, Poly Haven, ambientCG), our own Blender work, and open
  source tools. Every model gets a row in CREDITS.md in the same commit that
  adds it.
- All art, names, screens and the city are our own. Nothing is copied from
  any existing hole game.
- PHP 8.5: NativePHP Mobile 4.9 runs PHP 8.5.13 on the phone (its
  `nativephp.lock`), so the design page's PHP 8.4 target was raised.
- Checks: `composer ci` runs Pint, PHPStan (Larastan, level max, with the
  strict and deprecation rules), Rector (dry run), Pest with architecture
  tests, and type coverage at 100%. It runs on this Mac through Muryōkūsho
  before every push. GitHub Actions can't install the paid plugin, so its
  workflow takes the plugin out and checks what doesn't need it: Pint, and
  PHPStan and Pest on the rules in `app/Game`.
- Functional checks run on the Android emulator. Anything about feel,
  frame rate or look is judged on a real phone.

## Milestones

1. **Hole, fall, growth, one block** (now):
   - plugin 2.2.0 (physics), 2.3.0 (see-through openings) and 2.4.0 (the
     pull that tips long things in end first, labels that turn);
   - the hole steered with one finger;
   - props that tip over the rim, teeter, slide in and sink, the tall ones
     slowly;
   - too-big props wobble and bonk;
   - five tiers, with the collider and camera growing at each;
   - Sunset Square laid out from `resources/levels/sunset-square.json` with
     stand-in shapes;
   - the rules (fit, tiers, scoring, combo, stars) as plain PHP with Pest
     tests.
2. **The city looks finished:**
   - CC0 kits recoloured to the palette, with bevels, baked AO and LODs;
   - our own hero models: the clock tower and the shop fronts;
   - the camera rules (a blocker cut away over the hole with a mask, the
     camera's tip-up, the ring and the heading arrow: done in phase P;
     the map-edge stop);
   - the sunset-to-night light and the lit windows.
3. **Screens:** splash, home with the mode switch, the in-round HUD, pause,
   results, settings, credits and "Get the plugin", plus saved coins, stars
   and best scores.
4. **Modes and skins:**
   - Battle (three bot holes, name tags, the live board; version 2) and
     Clear;
   - the skins: Violet Rim, Monster Mouth, Alien Maw and Star Vortex, with
     their unlocks, a coins-only Skins screen and each skin's look on the
     hole (done in phase E, with the restyle of every screen).
5. **Polish and release:**
   - sounds and music, swallow effects, people with walk cycles;
   - performance on the phone;
   - README, CREDITS and the plugin notice;
   - the public repo and the first tag.

## How a swallow works (2.2.0 and later)

- The ground is static, on layer `ground`. Props are dynamic, on layers
  `t1` to `t5` by size tier.
- The hole entity is moved by `control` on the drag channel. It carries a
  following kinematic body on layer `hole`. That body is an apron flush
  with the ground, its inner edge on the opening and wide enough for the
  largest prop that fits, plus a shaft ring below it.
- A following kinematic sensor, `mouth`, sits over the opening. Its contact
  rules move each prop that fits to layer `falling`, which ignores the
  ground but rests on the apron. The prop then tips over the rim under its
  own weight. A prop that leaves the mouth while still above ground goes
  back to its tier layer.
- A sensor just below ground level moves what reaches it to `sunk`, which
  never goes back. A sensor at the shaft's bottom reports each prop to PHP
  (its `collision` events), and PHP scores it and removes it.
- Props too big for the hole touch the mouth too. Its rules for them play a
  wobble (`punch`) and a bonk.
- Growing re-shapes the apron, shaft and sensors in place with `body.set`,
  so nothing mid-fall loses its support.
