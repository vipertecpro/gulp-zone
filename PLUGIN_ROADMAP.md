# game3d roadmap from building Gulp Zone

Every plugin gap or bug found while building this game, with the release that
fixed it. The game only ever uses a released plugin version.

- **Plugin:** vipertecpro/game3d. When this file was started, 2.1.4 was the
  current version.
- **Rule:** block the game only on changes it can't work around. Batch the
  rest into the next minor and keep building on the workaround meanwhile.
- **Bump:** a patch fixes behaviour; a minor adds a command or an option and
  breaks nothing; a major changes or removes something existing games rely
  on.

| ID | Need | Type | Bump | Blocks game? | Workaround in game | Status | Released in | Verified in game |
|----|------|------|------|--------------|--------------------|--------|-------------|------------------|
| G-01 | Pairs of body layers that never touch (`physics` `ignore`), so a prop over the hole stops resting on the ground | feature | minor | yes: the core of the fall | none that looks real | released | 2.2.0 | emulator, 1 Dec 2026 |
| G-02 | Change a body in place (`body.set`: layer, gravity, damping, friction, bounce, shape), keeping its pose and speed; usable from contact rules | feature | minor | yes: props switch to falling, and the hole grows without rebuilding its collider | none | released | 2.2.0 | emulator, 1 Dec 2026 |
| G-03 | Ring and compound body shapes for the apron round the opening and the shaft walls. A ring `drop` slopes the lip into the opening (a funnel): without it, a person tipped flat lay bridged across a small hole instead of sliding in | feature | minor | yes | none | released | 2.2.0 | emulator, 1 Dec 2026 |
| G-04 | A kinematic body that follows its entity when `control`, `tween` or `attach` moves it (opt-in `follow`). Today `control` does not move a kinematic body at all | feature | minor | yes: the rim and shaft must move with the hole | none | released | 2.2.0 | emulator, 1 Dec 2026 |
| G-05 | Stencil cut-out: a shape that opens a see-through hole in the models drawn after it, so sinking props are seen going down into the shaft instead of vanishing through the ground plane | feature | minor | yes, for the look | props vanish at ground level | released | 2.3.0 | emulator, 1 Dec 2026: the mouth is `mask: 1`, every ground piece `maskedBy: 1`, an `insideOut` shaft and a masked rim disc held by the hole; props seen sinking at sizes 1 and 2, the one scale tween growing mouth, shaft and rim together |
| G-06 | Ease the sun's direction, the sky colour and the ambient light over time (sunset to night) | feature | minor | no | step the sky in three stages; `look` eases the grading | planned | | |
| G-07 | Fade an opaque model's opacity per entity, for buildings between the camera and the hole | feature | minor | no | a second mask (group 2) held by the hole for a round: the shops, the bus and the clock tower are `maskedBy` it, so where they would hide the hole on screen they are not drawn (at the last size, where they fall in, it goes) | not possible (game3d 2.4.0: Filament fixes blending per material; use a mask) | | emulator, 2 Dec 2026: the hole under and behind a shop in the fall lab, seen through the cut with its ring and arrow |
| G-08 | Camera occlusion: fade or cut away what hides the camera's target. The orbit camera's `collide` casts only against static bodies, and every prop is dynamic | feature | minor | no | a sensor along the camera's line to the hole (following the hole on its own control, which never turns it) `emit`s as something too big starts and stops crossing it; PHP counts them and, while any covers the hole, shows the ring and arrow and tips the camera up 20° and in to 85% | planned | | emulator, 2 Dec 2026 (workaround) |
| G-09 | Haptics on events (a buzz on each swallow) | feature | minor | no | none in v1 | planned | | |
| G-10 | The `ready` event and the engine log report version 0.1.0 (a constant in native/src/engine.cpp), not the package version | bug | patch | no | read the version from composer if a screen needs it | planned | | |
| G-11 | Own the Android window background: NativePHP writes themes.xml with no `windowBackground`, so on a phone in light mode a cold start shows a white starting window (Android 12+ system splash, default icon) before the app's first frame. game3d's build hook could set `windowBackground` and `windowSplashScreenBackground` (and the splash icon) from config, so a game is its own colour from the tap | feature | minor | no | `public/splash.png` in the night colour covers from the app's first frame; the system's white window before it stays | planned | | |
| G-12 | `:live` reads the Live's bindings when the element's attributes are applied, so a `Live::value()` made after the element opens (in its children, a Blade component) is dropped without a word and the HUD stays at its first value. Read the bindings when the tree is published, or warn | bug | patch | no | make every binding in `render()` before the view (App\Ui\Logo::bindings) | planned | | |
| G-13 | Until the engine's first frame the 3D view is black (about 3 s on the emulator while the first scene compiles); the element's background class does not show through. Draw a given colour (the element's background, or a `clear` attribute) from the moment the view exists | feature | minor | no | Splash covers the view with a night layer (`:safe="false"`) until it hands over | planned | | |
| G-14 | A clock bound to live values: `Live::digits()` takes a scale but no offset and has no minutes-and-seconds form, and a repeating timer's `timer.<id>.left` is only the seconds to its next tick, so a HUD can't show 1:30 counting down (or 0:42 counting up) without PHP. Add `timer.<id>.remaining` (and `.elapsed`) across all repeats, and a `clock` form for digits (minutes, then two-digit seconds) | feature | minor | no | PHP re-draws the clock on each one-second tick; only its last-seconds pulse is bound (to `timer.<id>.left`) | planned | | |
| G-15 | A primitive has one flat colour. A shaft that darkens with depth (or any gradient) needs vertex colours or a top-to-bottom `gradient` on `primitive` | feature | minor | no | our own funnel model (resources/game3d/hole/funnel.glb) carries the gradient in vertex colours, unlit, from the lip to the throat; the shaft below stays one deep violet-black | planned | | |
| G-16 | A tween bar (`tween.<id>.progress`) reads 0 before it first runs and 1 after it ends, so a pop that rests at both ends needs two nested elements (one scale rising, one falling). A `yoyo` tween (0 to 1 and back) or a `pulse.<id>` value would bind a pop to one element | feature | minor | no | App\Ui\Motion::rise() and settle() on two nested elements | planned | | |
| G-17 | Flat ground shapes beyond box and cylinder: a `ring` (annulus) and a rounded rectangle on `primitive`, for a path round a fountain, a running track or a kerb with rounded corners. Each district's ground is laid from boxes and discs scaled per entity (one instanced model per kind) | feature | minor | no | paving discs and boxes only; Park Ring's path round the fountain is a paved disc instead of a ring | planned | | |
| G-18 | A looping value to bind a resting pulse to (`pulse.<id>` or a repeating tween), so a menu marker (the next level on the path) can breathe without a timer that keeps firing into the next screen on the same engine. Related to G-16 | feature | minor | no | the next level's marker pops in once as the path shows | planned | | |
| G-19 | A pull field on a body: what lies on the hole's layers within a radius is drawn toward its axis and down, so a long thing with one end over the opening slides in end first instead of lying bridged on the lip | feature | minor | yes, for long things | none | released | 2.4.0 | emulator, 2 Dec 2026: a lamp knocked flat across the opening rests on the rim, then tips in end first as the hole moves along it; lamps and a tree drawn into the funnel on autoplay. One lying centred across stays until the hole moves (a known limit) |
| G-20 | A label that turns with its entity's heading (`turn: yaw`): a flat arrow on the hole showing where it is going. Labels on an entity took only its position | feature | minor | no | none | released | 2.4.0 | emulator, 2 Dec 2026: the hole's arrow turns as it turns (`control` `turn` 540°/s) |
| G-21 | Labels are drawn behind solid models: a label riding the hole is hidden by a shop in front of it on the emulator, though the 2.4.0 docs (commands.md, "An arrow showing the hole's heading") say labels draw over everything and show under a building. Draw labels (with no `layer`) over solid models, or add an `onTop` option, and fix the docs | bug | patch | no | the window mask (G-07) cuts the building, so the labels behind it show | planned | | |
| D-01 | Docs: `layer` on a body is only a tag for contact rules today. It is not a collision filter, and every moving body touches every other | docs | - | no | - | released | 2.2.0 | docs |
| D-02 | Docs: `emit` drops past 30 events of one name a second. A burst of swallows needs a reporting body's `collision` events instead | docs | - | no | swallows reported by a sensor body | released | 2.2.0 | docs |
| D-03 | Docs: like `fade`, the `look` outlasts a scene: a scene whose `look` leaves out `vignette` keeps the last scene's vignette (Home's dimmed edges showed in the round). Say so beside `look`, as it is said for `fade` | docs | - | no | the round eases it out (`easeLook(vignette: false)`) as the camera flies down | planned | | |
| D-04 | Docs: say whether an entity's `scale` scales its body's own shapes (`size`, `radius`, `height`, a compound's `parts` and offsets). The dice recipe shows a body with no shape following the scale of the model's box; the hole's rig (a scaled entity with a compound body in metres) shows given shapes are not scaled again. Say it beside `body`, and for `body.set` | docs | - | no | every city model is scaled by `PropModels` and its body given in metres, from the file's facts times the scale | planned | | |
| D-06 | Docs: `control` with `enabled: false` removes the control and its settings, so a later `enabled: true` starts from the defaults (speed 4, accel 24, turn 720°/s, radius 0.12, no bounds). Say so beside `control` | docs | - | no | the round turns the hole's stick on with all of it (CityScene::stick) | planned | | |
| D-05 | Docs: a skinned model compressed with meshopt or `quantize` (glTF Transform) has its facts box in quantized units (here 1.46 x 2.0 x 1.0 m for a 0.49 x 0.67 x 0.34 m person), as the tool folds the scale into the inverse bind matrices. Say so in assets.md beside "a skinned mesh's box ignores its skeleton", or have `game3d:facts` undo it | docs | - | no | the people ship uncompressed (about 90 KB each), so their facts are true | planned | | |

Checked and not a gap (the plugin already does it): name tags over each
hole (`label` riding an entity), per-play sound pitch (`sound` `pitch` and
`vary`), the Monster Mouth bite (`damage` `morph` on glTF morph targets),
Star Vortex (`effect` `ring` spawn with `swirl`), steering with one finger
(`control` on a drag channel), a camera pitch tween (`tween` on the camera's
`height` and `angle`).

## Releases

- **2.2.0 (physics for real falls), released 1 Dec 2026:** G-01, G-02, G-03,
  G-04, D-01 and D-02 (game3d#66, tag v2.2.0). The game builds on the
  binary package buyers get.
- **2.3.0 (see-through openings), released 1 Dec 2026:** G-05. The game
  requires `^2.3`.
- **2.4.0 (falls and a moving city), released 2 Dec 2026:** G-19 (`pull`)
  and G-20 (label `turn`), with `body.set` `motion` and `follow` for phase L.
  G-07 is not possible (a mask is the answer). The game requires `^2.4`.
- **Later:** G-21 (patch), G-06, G-08, G-09 and G-11 to G-18, batched once
  the game has shipped without them.
