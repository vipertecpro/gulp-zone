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
| G-05 | Stencil cut-out: a shape that opens a see-through hole in the models drawn after it, so sinking props are seen going down into the shaft instead of vanishing through the ground plane | feature | minor | yes, for the look | props vanish at ground level | planned | 2.3.0 | |
| G-06 | Ease the sun's direction, the sky colour and the ambient light over time (sunset to night) | feature | minor | no | step the sky in three stages; `look` eases the grading | planned | | |
| G-07 | Fade an opaque model's opacity per entity, for buildings between the camera and the hole | feature | minor | no | swap the blocker to a see-through material | planned | | |
| G-08 | Camera occlusion: fade or cut away what hides the camera's target | feature | minor | no | a raycast from the camera to the hole on a timer, then G-07 | planned | | |
| G-09 | Haptics on events (a buzz on each swallow) | feature | minor | no | none in v1 | planned | | |
| G-10 | The `ready` event and the engine log report version 0.1.0 (a constant in native/src/engine.cpp), not the package version | bug | patch | no | read the version from composer if a screen needs it | planned | | |
| G-11 | Own the Android window background: NativePHP writes themes.xml with no `windowBackground`, so on a phone in light mode a cold start shows a white starting window (Android 12+ system splash, default icon) before the app's first frame. game3d's build hook could set `windowBackground` and `windowSplashScreenBackground` (and the splash icon) from config, so a game is its own colour from the tap | feature | minor | no | `public/splash.png` in the night colour covers from the app's first frame; the system's white window before it stays | planned | | |
| G-12 | `:live` reads the Live's bindings when the element's attributes are applied, so a `Live::value()` made after the element opens (in its children, a Blade component) is dropped without a word and the HUD stays at its first value. Read the bindings when the tree is published, or warn | bug | patch | no | make every binding in `render()` before the view (App\Ui\Logo::bindings) | planned | | |
| G-13 | Until the engine's first frame the 3D view is black (about 3 s on the emulator while the first scene compiles); the element's background class does not show through. Draw a given colour (the element's background, or a `clear` attribute) from the moment the view exists | feature | minor | no | Splash covers the view with a night layer (`:safe="false"`) until it hands over | planned | | |
 Docs: `layer` on a body is only a tag for contact rules today. It is not a collision filter, and every moving body touches every other | docs | - | no | - | released | 2.2.0 | docs |
| D-02 | Docs: `emit` drops past 30 events of one name a second. A burst of swallows needs a reporting body's `collision` events instead | docs | - | no | swallows reported by a sensor body | released | 2.2.0 | docs |
| D-03 | Docs: like `fade`, the `look` outlasts a scene: a scene whose `look` leaves out `vignette` keeps the last scene's vignette (Home's dimmed edges showed in the round). Say so beside `look`, as it is said for `fade` | docs | - | no | the round's scene sets `vignette: false` | planned | | |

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
- **2.3.0 (see-through openings):** G-05.
- **Later minors:** G-06 to G-09, batched once the game has shipped
  without them.
