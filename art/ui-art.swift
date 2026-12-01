// Gulp Zone's own UI art, drawn from code with CoreGraphics (MIT, this repository).
//
//   swift art/ui-art.swift public/img
//   for f in public/img/*.png public/img/skins/*.png; do cwebp -q 80 -alpha_q 85 -m 6 "$f" -o "${f%.png}.webp" && rm "$f"; done
//
// Writes PNGs into the folder given (the game ships them as WebP, made by the
// second line):
// - pattern.png: the faint "Gulp pattern" behind Level select and Skins:
//   rings (a hole), dots, a tiny skyline and four-point sparkles in
//   cream at 7%, on a 96 dp grid (252 px at 420 dpi), alternate rows offset
//   by half, the whole turned -12 degrees. 1080 x 2400, so nothing tiles at runtime.
// - sunburst.png: 16 cream wedges fading toward the edge, behind Results' stars.
// - skins/<id>.png: each hole skin seen from above, for the Skins screen and
//   the reveal card (the shop shows pictures, never a live 3D preview).
//
// Nothing here is traced from or modelled on another game's art.

import CoreGraphics
import Foundation
import ImageIO
import UniformTypeIdentifiers

let out = CommandLine.arguments.count > 1 ? CommandLine.arguments[1] : "public/img"
try? FileManager.default.createDirectory(atPath: out + "/skins", withIntermediateDirectories: true)

let space = CGColorSpace(name: CGColorSpace.sRGB)!

func rgb(_ hex: UInt32, _ alpha: CGFloat = 1) -> CGColor {
    CGColor(
        colorSpace: space,
        components: [CGFloat((hex >> 16) & 0xff) / 255, CGFloat((hex >> 8) & 0xff) / 255, CGFloat(hex & 0xff) / 255, alpha]
    )!
}

func canvas(_ width: Int, _ height: Int) -> CGContext {
    let context = CGContext(data: nil, width: width, height: height, bitsPerComponent: 8, bytesPerRow: 0, space: space, bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue)!
    // y down, as the screen draws.
    context.translateBy(x: 0, y: CGFloat(height))
    context.scaleBy(x: 1, y: -1)
    context.setShouldAntialias(true)
    return context
}

func save(_ context: CGContext, _ name: String) {
    let url = URL(fileURLWithPath: out + "/" + name) as CFURL
    let destination = CGImageDestinationCreateWithURL(url, UTType.png.identifier as CFString, 1, nil)!
    CGImageDestinationAddImage(destination, context.makeImage()!, nil)
    CGImageDestinationFinalize(destination)
}

func sparkle(_ c: CGContext, _ x: CGFloat, _ y: CGFloat, _ r: CGFloat) {
    let w = r * 0.28
    c.move(to: CGPoint(x: x, y: y - r))
    c.addQuadCurve(to: CGPoint(x: x + r, y: y), control: CGPoint(x: x + w, y: y - w))
    c.addQuadCurve(to: CGPoint(x: x, y: y + r), control: CGPoint(x: x + w, y: y + w))
    c.addQuadCurve(to: CGPoint(x: x - r, y: y), control: CGPoint(x: x - w, y: y + w))
    c.addQuadCurve(to: CGPoint(x: x, y: y - r), control: CGPoint(x: x - w, y: y - w))
    c.fillPath()
}

// The Gulp pattern.
do {
    let (width, height) = (1080, 2400)
    let c = canvas(width, height)
    let cell: CGFloat = 252
    c.setFillColor(rgb(0xf3ecdf, 0.07))
    c.setStrokeColor(rgb(0xf3ecdf, 0.07))
    c.translateBy(x: CGFloat(width) / 2, y: CGFloat(height) / 2)
    c.rotate(by: -12 * .pi / 180)
    var row = 0
    for y in stride(from: -1500.0, through: 1500.0, by: Double(cell) / 2) {
        let offset = row % 2 == 0 ? 0 : cell / 2
        var column = 0
        for x in stride(from: -900.0, through: 900.0, by: Double(cell)) {
            let px = CGFloat(x) + offset
            let py = CGFloat(y)
            switch (row + column * 3) % 4 {
            case 0:
                // A hole: a ring.
                c.setLineWidth(9)
                c.strokeEllipse(in: CGRect(x: px - 30, y: py - 30, width: 60, height: 60))
            case 1:
                c.fillEllipse(in: CGRect(x: px - 11, y: py - 11, width: 22, height: 22))
            case 2:
                // A tiny skyline: four blocks.
                for (index, block) in [(16.0, 40.0), (14.0, 62.0), (18.0, 30.0), (12.0, 50.0)].enumerated() {
                    let left = px - 34 + CGFloat(index) * 18
                    c.fill(CGRect(x: left, y: py + 26 - CGFloat(block.1), width: CGFloat(block.0), height: CGFloat(block.1)))
                }
            default:
                sparkle(c, px, py, 22)
            }
            column += 1
        }
        row += 1
    }
    save(c, "pattern.png")
}

// The sunburst.
do {
    let size = 1080
    let c = canvas(size, size)
    let middle = CGPoint(x: CGFloat(size) / 2, y: CGFloat(size) / 2)
    let reach = CGFloat(size) / 2
    for wedge in 0 ..< 16 {
        let from = CGFloat(wedge) * 2 * .pi / 16
        c.move(to: middle)
        c.addArc(center: middle, radius: reach, startAngle: from, endAngle: from + .pi / 16, clockwise: false)
        c.closePath()
    }
    c.clip()
    let fade = CGGradient(colorsSpace: space, colors: [rgb(0xf3ecdf, 0.5), rgb(0xf3ecdf, 0.18), rgb(0xf3ecdf, 0)] as CFArray, locations: [0, 0.55, 1])!
    c.drawRadialGradient(fade, startCenter: middle, startRadius: 0, endCenter: middle, endRadius: reach, options: [])
    save(c, "sunburst.png")
}

// The skins, from above: a soft halo, the rim (lit from the top), the
// funnel darkening toward its throat, and each skin's own touch.
struct Look {
    let id: String
    let rim: UInt32
    let rimHi: UInt32
    let rimLow: UInt32
    let funnel: UInt32
    let throat: UInt32
}

let looks = [
    Look(id: "violet-rim", rim: 0x8f7bff, rimHi: 0xc9bfff, rimLow: 0x5a48c4, funnel: 0x6a55f0, throat: 0x0b0720),
    Look(id: "monster-mouth", rim: 0xe0566f, rimHi: 0xff9aab, rimLow: 0x9c2a40, funnel: 0xb8324c, throat: 0x1a040a),
    Look(id: "alien-maw", rim: 0x6dff8a, rimHi: 0xc4ffd0, rimLow: 0x2a9e48, funnel: 0x2fbf5c, throat: 0x021208),
    Look(id: "star-vortex", rim: 0xffb347, rimHi: 0xffe0a8, rimLow: 0xc27a22, funnel: 0x4b55e8, throat: 0x080626),
]

for look in looks {
    let size: CGFloat = 512
    let c = canvas(Int(size), Int(size))
    let middle = CGPoint(x: size / 2, y: size / 2)
    let rimOuter: CGFloat = 180
    let rimInner: CGFloat = 146

    // Halo.
    let halo = CGGradient(colorsSpace: space, colors: [rgb(look.rim, 0.55), rgb(look.rim, 0)] as CFArray, locations: [0.55, 1])!
    c.drawRadialGradient(halo, startCenter: middle, startRadius: 0, endCenter: middle, endRadius: 250, options: [])

    // Alien Maw: tentacles reaching out past the rim, drawn under it.
    if look.id == "alien-maw" {
        for index in 0 ..< 7 {
            let angle = CGFloat(index) * 2 * .pi / 7 - .pi / 2
            let bend: CGFloat = index % 2 == 0 ? 0.35 : -0.35
            let base = CGPoint(x: middle.x + cos(angle) * 160, y: middle.y + sin(angle) * 160)
            let tip = CGPoint(x: middle.x + cos(angle + bend * 0.4) * 238, y: middle.y + sin(angle + bend * 0.4) * 238)
            let side = CGPoint(x: -sin(angle) * 22, y: cos(angle) * 22)
            c.move(to: CGPoint(x: base.x + side.x, y: base.y + side.y))
            c.addQuadCurve(to: tip, control: CGPoint(x: middle.x + cos(angle + bend) * 215 + side.x * 0.4, y: middle.y + sin(angle + bend) * 215 + side.y * 0.4))
            c.addQuadCurve(to: CGPoint(x: base.x - side.x, y: base.y - side.y), control: CGPoint(x: middle.x + cos(angle + bend) * 200 - side.x * 0.4, y: middle.y + sin(angle + bend) * 200 - side.y * 0.4))
            c.closePath()
            c.setFillColor(rgb(look.rimLow))
            c.fillPath()
            c.setFillColor(rgb(look.rimHi, 0.9))
            c.fillEllipse(in: CGRect(x: tip.x - 9, y: tip.y - 9, width: 18, height: 18))
        }
    }

    // Rim: lit from the top, darker at the foot, with a dark outline.
    c.saveGState()
    c.addEllipse(in: CGRect(x: middle.x - rimOuter, y: middle.y - rimOuter, width: rimOuter * 2, height: rimOuter * 2))
    c.addEllipse(in: CGRect(x: middle.x - rimInner, y: middle.y - rimInner, width: rimInner * 2, height: rimInner * 2))
    c.clip(using: .evenOdd)
    let lit = CGGradient(colorsSpace: space, colors: [rgb(look.rimHi), rgb(look.rim), rgb(look.rimLow)] as CFArray, locations: [0, 0.45, 1])!
    c.drawLinearGradient(lit, start: CGPoint(x: middle.x, y: middle.y - rimOuter), end: CGPoint(x: middle.x, y: middle.y + rimOuter), options: [])
    c.restoreGState()
    c.setStrokeColor(rgb(look.rimLow))
    c.setLineWidth(6)
    c.strokeEllipse(in: CGRect(x: middle.x - rimOuter, y: middle.y - rimOuter, width: rimOuter * 2, height: rimOuter * 2))

    // Funnel: the skin's colour at the lip, darkening to the throat, which sits a little low (the hole has depth).
    c.saveGState()
    c.addEllipse(in: CGRect(x: middle.x - rimInner, y: middle.y - rimInner, width: rimInner * 2, height: rimInner * 2))
    c.clip()
    let throat = CGPoint(x: middle.x, y: middle.y + 22)
    let funnel = CGGradient(colorsSpace: space, colors: [rgb(look.throat), rgb(look.throat), rgb(look.funnel)] as CFArray, locations: [0, 0.38, 1])!
    c.drawRadialGradient(funnel, startCenter: throat, startRadius: 0, endCenter: middle, endRadius: rimInner, options: [.drawsAfterEndLocation])

    if look.id == "star-vortex" {
        // A swirl of three arms and a scatter of stars, all inside the funnel.
        c.setStrokeColor(rgb(0xb5a8ff, 0.55))
        c.setLineCap(.round)
        for arm in 0 ..< 3 {
            c.setLineWidth(10)
            let start = CGFloat(arm) * 2 * .pi / 3
            var first = true
            for step in 0 ... 40 {
                let t = CGFloat(step) / 40
                let angle = start + t * 2.6
                let radius = 18 + t * 118
                let point = CGPoint(x: throat.x + cos(angle) * radius, y: throat.y + sin(angle) * radius * 0.92)
                if first { c.move(to: point); first = false } else { c.addLine(to: point) }
            }
            c.strokePath()
        }
        c.setFillColor(rgb(0xffe0a8))
        for (x, y, r) in [(-70.0, -60.0, 16.0), (64.0, -78.0, 11.0), (86.0, 30.0, 14.0), (-92.0, 44.0, 10.0), (-20.0, 92.0, 12.0), (30.0, -20.0, 8.0)] {
            sparkle(c, middle.x + CGFloat(x), middle.y + CGFloat(y), CGFloat(r))
        }
    }
    c.restoreGState()

    if look.id == "monster-mouth" {
        // A ring of teeth on the gum, pointing in.
        for index in 0 ..< 12 {
            let angle = CGFloat(index) * 2 * .pi / 12 + .pi / 12
            let across = CGPoint(x: -sin(angle), y: cos(angle))
            let out = CGPoint(x: cos(angle), y: sin(angle))
            let base = CGPoint(x: middle.x + out.x * (rimInner + 6), y: middle.y + out.y * (rimInner + 6))
            let tip = CGPoint(x: middle.x + out.x * (rimInner - 38), y: middle.y + out.y * (rimInner - 38))
            c.move(to: CGPoint(x: base.x + across.x * 17, y: base.y + across.y * 17))
            c.addLine(to: tip)
            c.addLine(to: CGPoint(x: base.x - across.x * 17, y: base.y - across.y * 17))
            c.closePath()
            c.setFillColor(rgb(0xf3ecdf))
            c.setStrokeColor(rgb(0x9c2a40))
            c.setLineWidth(4)
            c.drawPath(using: .fillStroke)
        }
    }

    // Gloss on the rim's top edge.
    c.saveGState()
    c.addEllipse(in: CGRect(x: middle.x - rimOuter + 14, y: middle.y - rimOuter + 8, width: (rimOuter - 14) * 2, height: rimOuter * 0.9))
    c.addEllipse(in: CGRect(x: middle.x - rimInner + 4, y: middle.y - rimInner + 2, width: (rimInner - 4) * 2, height: rimInner * 2))
    c.clip(using: .evenOdd)
    let gloss = CGGradient(colorsSpace: space, colors: [rgb(0xffffff, 0.45), rgb(0xffffff, 0)] as CFArray, locations: [0, 1])!
    c.drawLinearGradient(gloss, start: CGPoint(x: middle.x, y: middle.y - rimOuter), end: CGPoint(x: middle.x, y: middle.y - rimOuter + 40), options: [])
    c.restoreGState()

    save(c, "skins/\(look.id).png")
}
