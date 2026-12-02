# game3d roadmap from building Gulp Zone

Every plugin gap or bug found while building this game, with the release that
fixed it. The game only ever uses a released plugin version.

## Summary

Building Gulp Zone drove seven game3d releases in two days, 2.2.0 to 2.6.1
(1 and 2 Dec 2026). Each was released, installed from the binary package
buyers get, and checked in the game on the Android emulator:

| Release | What the game needed | Rows |
|---|---|---|
| 2.2.0 | Physics for real falls: layer pairs that never touch, bodies changed in place, ring and compound shapes with a funnel lip, kinematic bodies that follow their entity | G-01 to G-04, D-01, D-02 |
| 2.3.0 | See-through openings: a mask that cuts a hole you can see into, and inside-out shapes for the shaft | G-05 |
| 2.4.0 | A pull field that tips long things in end first, labels that turn with their entity, and bodies switched between kinematic and dynamic mid-move | G-19, G-20 |
| 2.5.0 | Labels drawn over every model (`onTop`) | G-21 |
| 2.5.1 | Wheels that roll however a model moves, and animations kept in files with an all-zero accessor | G-23, G-25 |
| 2.6.0, 2.6.1 | The layer behind the launcher icon in the icon's own colour (`game3d.icon_background`), and 2.6.1's corrected notes on when it shows | G-27 | The layer behind the launcher icon in the icon's own colour. NativePHP draws `public/icon.png` at 69% of the adaptive icon's canvas over a fixed white layer, which shows wherever the picture is see-through. The `copy_assets` hook paints the layer `game3d.icon_background`. (A pale ring first seen round the icon was the Pixel launcher's ring for a suggested app in the dock, not this layer; 2.6.1 corrects the plugin's notes.) | feature | minor | no | none needed: public/icon.png is drawn to its edge; config/game3d.php sets `'#10143a'`, its edge colour, so nothing white sits behind it | released | 2.6.0 (notes 2.6.1) | emulator (Android 17), 2 Dec 2026: the build logs the layer as #10143a, and the app drawer shows the icon to its mask's edge |

The game requires `^2.6.1`. Of the rest, G-07 can't be done in the engine
(a mask does the job), and the others are open with a workaround in the
game, none of them blocking: they are batched for later minors.

- **Plugin:** vipertecpro/game3d. When this file was started, 2.1.4 was the
  current version; the game now requires `^2.6.1`.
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
| G-06 | Ease the sun's direction, the sky colour and the ambient light over time (sunset to night) | feature | minor | no | one fixed sunset light for the whole round; `look` eases only the grading (the vignette as the round starts) | planned | | |
| G-07 | Fade an opaque model's opacity per entity, for buildings between the camera and the hole | feature | minor | no | a second mask (group 2) held by the hole for a round: the shops, the bus and the clock tower are `maskedBy` it, so where they would hide the hole on screen they are not drawn (at the last size, where they fall in, it goes) | not possible (game3d 2.4.0: Filament fixes blending per material; use a mask) | | emulator, 2 Dec 2026: the hole under and behind a shop in the fall lab, seen through the cut with its ring and arrow |
| G-08 | Camera occlusion: fade or cut away what hides the camera's target. The orbit camera's `collide` casts only against static bodies, and every prop is dynamic | feature | minor | no | a sensor along the camera's line to the hole (following the hole on its own control, which never turns it) `emit`s as something too big starts and stops crossing it; PHP counts them and, while any covers the hole, shows the ring and arrow and tips the camera up 20° and in to 85% | planned | | emulator, 2 Dec 2026 (workaround) |
| G-09 | Haptics on events (a buzz on each swallow) | feature | minor | no | none needed in v1: the design keeps haptics to taps and rewards, at least 150 ms apart, never one per swallow | planned | | |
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
| G-21 | Labels are drawn behind solid models: a label riding the hole is hidden by a shop in front of it on the emulator, though the 2.4.0 docs (commands.md, "An arrow showing the hole's heading") say labels draw over everything and show under a building. Draw labels (with no `layer`) over solid models, or add an `onTop` option, and fix the docs | bug | patch | no | the window mask (G-07) cuts the building, so the labels behind it show | released | 2.5.0 (`onTop` on `label`) | emulator, 2 Dec 2026: with the hole under a van, the rim outline draws over the van's roof between the camera and the hole, and the arrow beside it |
| G-22 | A repeating route for an entity and its following body, or simply commands run again every N steps (a `repeat` on `sequence`): a mover's moves over and over for ever. A tween ends, and a sequence can't start itself again (its steps would have to hold itself) | feature | minor | no | an engine clock (App\Scenes\CityLife): a speck runs a short track a tick long far under the ground and meets a sensor whose `onContact` hands out the next tick's moves (each carrier's tweens, waiting their `delay`) and sets it off on the next track. The world runs in fixed steps, so every tick starts on the same step for every mover and nothing drifts, unlike the first workaround (a sensor at each corner, each adding up to a step of lateness, different per route). Every mover rides a carrier with no body; the timing, the signals and the give-way are worked out in PHP as a level loads (App\Game\Traffic). A `repeat` on `sequence` would replace the clock's track and sensors | planned | | OnePlus CPH2767, 2 Dec 2026 (workaround): through traffic on all five levels |
| G-23 | `rig` wheels roll only for a `drive`, or by an entity's own world-z `velocity`: a vehicle moved by a tween, `attach` or a following body keeps its wheels still, and one heading along x or toward -z would roll them sideways or backwards. Roll them by how far the entity moved along its heading each step | bug | patch | no | none now. Until 2.5.1 each held vehicle was given its own `velocity` [0, 0, speed / scale] to spin its wheels, and the mouth zeroed it; both are gone | released | 2.5.1 | emulator, 2 Dec 2026: with the camera brought low over the life lab's road, the cars' and the van's wheels roll forward as their carriers move them, frame by frame |
| G-24 | Animate only the characters near the camera: `far` stops posing characters past it but also stops drawing them. A distance past which a character holds its pose and is still drawn would let a whole city of people walk at the cost of the few near the camera | feature | minor | no | a walker budget: 30 at most a city (`gulp.life.walkers.most`; Sunset Square has 24), and low quality keeps 12 walking | planned | | emulator, 2 Dec 2026 (workaround) |
| G-25 | A glTF accessor with no bufferView (all zeros, valid glTF, as glTF Transform writes one) makes the engine's Filament drop every animation in the file: `animate` says the model "has no animations" and the log lists none, while `Game3d::facts()` lists the clips. Give such accessors zeros as the file loads, or have `game3d:doctor` and `facts` name the file | bug | patch | no | none now. Until 2.5.1 the four people files carried real zeros written in, and a test checked every model file; the files are back to glTF Transform's own output and the test is gone | released | 2.5.1 | emulator, 2 Dec 2026: the log says each people file "has 1 accessor with no bufferView (all zeros); given zeros as it loads" and lists fall, idle, sprint and walk; the people walk their loops and play their fall into the hole |
| G-26 | A music list of one track does not loop seamlessly: when it ends, `Game3d::music()` starts it again with its fade-in (the player gets no `isLooping`, and the crossfade needs two tracks). Loop a lone track in place (`MediaPlayer.isLooping`), or take a `loop` option | bug | patch | no | the loop's fade-in is short (`gulp.music.fade`, 1.5 s), so it comes round as a soft restart | planned | | emulator, 2 Dec 2026: logcat shows `music: playing Asset(path=music/loop-town.ogg)` again as the 1:58 loop ends |
| G-27 | The launcher icon's background layer in the icon's own colour. NativePHP draws `public/icon.png` at 69% of the adaptive icon's canvas over a fixed white layer, and Android 17's launcher shows more than the middle 72 dp, so a pale ring (`#cad2ff` there) showed round the icon. The `copy_assets` hook paints the layer `game3d.icon_background` | feature | minor | no | none now: config/game3d.php sets `'#10143a'`, the edge colour of public/icon.png | released | 2.6.0 | emulator (Android 17), 2 Dec 2026: the launcher shows the icon to its mask's edge with no ring |
| D-01 | Docs: `layer` on a body is only a tag for contact rules today. It is not a collision filter, and every moving body touches every other | docs | - | no | - | released | 2.2.0 | docs |
| D-02 | Docs: `emit` drops past 30 events of one name a second. A burst of swallows needs a reporting body's `collision` events instead | docs | - | no | swallows reported by a sensor body | released | 2.2.0 | docs |
| D-03 | Docs: like `fade`, the `look` outlasts a scene: a scene whose `look` leaves out `vignette` keeps the last scene's vignette (Home's dimmed edges showed in the round). Say so beside `look`, as it is said for `fade` | docs | - | no | the round eases it out (`easeLook(vignette: false)`) as the camera flies down | planned | | |
| D-04 | Docs: say whether an entity's `scale` scales its body's own shapes (`size`, `radius`, `height`, a compound's `parts` and offsets). The dice recipe shows a body with no shape following the scale of the model's box; the hole's rig (a scaled entity with a compound body in metres) shows given shapes are not scaled again. Say it beside `body`, and for `body.set` | docs | - | no | every city model is scaled by `PropModels` and its body given in metres, from the file's facts times the scale | planned | | |
| D-05 | Docs: a skinned model compressed with meshopt or `quantize` (glTF Transform) has its facts box in quantized units (here 1.46 x 2.0 x 1.0 m for a 0.49 x 0.67 x 0.34 m person), as the tool folds the scale into the inverse bind matrices. Say so in assets.md beside "a skinned mesh's box ignores its skeleton", or have `game3d:facts` undo it | docs | - | no | the people ship uncompressed (about 90 KB each), so their facts are true | planned | | |
| D-06 | Docs: `control` with `enabled: false` removes the control and its settings, so a later `enabled: true` starts from the defaults (speed 4, accel 24, turn 720°/s, radius 0.12, no bounds). Say so beside `control` | docs | - | no | the round turns the hole's stick on with all of it (CityScene::stick) | planned | | |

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
- **2.5.0 (labels on top), released 2 Dec 2026:** G-21 (`onTop` on
  `label`). The game requires `^2.5`; the hole's arrow and rim outline are
  `onTop`, and the window mask stays to show the hole itself.
- **2.5.1 (wheels and clips), released 2 Dec 2026:** G-23 (wheels roll
  however a model moves) and G-25 (an all-zero accessor no longer costs a
  file its clips). No API change. The game requires `^2.5.1`; the held
  vehicles' spin velocity and the people files' written-in zeros are gone.
- **2.6.0 (the icon's background), released 2 Dec 2026:** G-27
  (`game3d.icon_background`), for the game's own icon (game3d#72).
- **2.6.1 (notes), released 2 Dec 2026:** corrects 2.6.0's notes on when
  the layer shows (only where the icon is see-through). The game requires
  `^2.6.1`.
- **Later:** G-06, G-08, G-09, G-11 to G-18, G-22 and G-24 (minors), G-10
  and G-26 (patches), and D-03 to D-06 (docs), batched once the game has shipped
  without them.

## NativePHP / mobile-ui (outside game3d)

Gaps met while restyling the screens (phase E). They are not game3d's, so
they are noted here for NativePHP and worked around in the game.

| ID | Need | Workaround in game |
|----|------|--------------------|
| M-01 | A modal that the phone's back still closes, without the stock close button: today `dismissible` brings both or neither, and the hidden button's row (the status bar plus 64 dp) still pushes the content down, off centre | none needed now: popups are drawn in the screen, not in modals (M-08) |
| M-02 | An outline or border drawn under a node's children, or a way to lift a child over its parent's border: a coin standing proud of its capsule is cut by the capsule's outline | the coin is an absolute layer beside the capsule, not inside it (ui.coins) |
| M-03 | A soft glow or orb behind a box: `blur-[N]` on a filled, rounded box draws it with hard edges on the emulator (it softens text, as the wordmark's glow shows), and there is no radial gradient | glows are kept faint; the menus' backdrop has no orb |
| M-04 | The system's reduce-motion setting, readable from PHP, so a screen can drop its idle loops (pulse, bob, breathe) for players who ask for less motion | none yet: the loops are short and slow |
| M-05 | The app icon's adaptive background colour and a monochrome (themed) layer: the build draws `public/icon.png` at 69% of the canvas over a fixed white background, which shows wherever the picture is see-through, with no `monochrome` layer, so Android 13+ themed icons fall back to the full-colour icon | game3d 2.6.0 paints the background (G-27, config/game3d.php) the icon's edge colour; no themed icon yet |
| M-06 | Theme colours with an alpha (`#RRGGBBAA`, or `red-500/50`) come out wrong in an installed app. `Theme::load()` converts them to wire format (`#AARRGGBB`) and writes the result back into the config; `config:cache` (run as the app installs) then caches the converted value, and the next boot converts it again: `#070920D1` (night at 82%) reaches the phone as `#20D10709` (a faint red). Six-digit and fully clear colours survive. Convert only authored values, or don't write the converted set back into the cached config | no eight-digit theme colours: a popup's scrim is a class (`bg-theme-night-deep/60`), converted once, as it renders |
| M-07 | The ProGuard options (`obfuscate`, `keep_line_numbers`, `keep_source_file`, `custom_proguard_rules`) are written into `nativephp/android/app/proguard-rules.pro` once: the build fills the template's placeholders, and later builds find none. Changing them after the first build silently does nothing (minify and shrink, set in Gradle, follow every build). Rewrite the rules file's configurable block on every build | a fresh clone's first build takes `config/nativephp.php` as committed; on an existing Android project, edit the rules file or reinstall it (README, Going to production) |
| M-08 | A modal in a full-screen app: a modal is a Dialog, a window of its own, and Android shows the status and navigation bars again while it is open (and the screen behind re-lays out for them), so a game that hides the bars (`Game3d::immersive()`) gets them back over every popup. Hide the bars in the Dialog's window too when the activity's are hidden | popups are drawn in the screen itself (components/ui/popup): its last layer, the scrim taking stray taps, the screen's `onBackPressed` closing it |
