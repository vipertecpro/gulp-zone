// Gulp Zone's app icon and logo, drawn from code with CoreGraphics and
// CoreText (MIT, this repository). They replace NativePHP's default icon.
//
//   swift art/brand.swift public/icon.png docs/media/logo.png
//
// - public/icon.png, 1024 x 1024: NativePHP makes every Android launcher size
//   from it. The adaptive icon draws it at 69% of its 108 dp canvas, over the
//   middle 72 dp a launcher shows. Its border is one edge colour, and
//   config/game3d.php paints the layer behind it the same, not NativePHP's
//   white. The mark stays inside a 420 px radius, so no mask clips it.
// - docs/media/logo.png, 600 px tall: the mark beside the wordmark, on a night
//   panel that reads on GitHub's light and dark themes alike.
//
// The mark is our own: a glowing violet hole seen at a slant, with a traffic
// cone sinking into it, leaning as it goes. The words are set in Lilita One
// (SIL OFL 1.1, resources/fonts), as on the game's Home screen.

import CoreGraphics
import CoreText
import Foundation
import ImageIO
import UniformTypeIdentifiers

let arguments = CommandLine.arguments
guard arguments.count == 3 else {
    print("usage: swift art/brand.swift <icon.png> <logo.png>")
    exit(1)
}

let space = CGColorSpace(name: CGColorSpace.sRGB)!

func rgb(_ hex: UInt32, _ alpha: CGFloat = 1) -> CGColor {
    CGColor(
        colorSpace: space,
        components: [CGFloat((hex >> 16) & 0xff) / 255, CGFloat((hex >> 8) & 0xff) / 255, CGFloat(hex & 0xff) / 255, alpha]
    )!
}

func gradient(_ stops: [(UInt32, CGFloat, CGFloat)]) -> CGGradient {
    CGGradient(
        colorsSpace: space,
        colors: stops.map { rgb($0.0, $0.1) } as CFArray,
        locations: stops.map { $0.2 }
    )!
}

func font(_ file: String, _ size: CGFloat) -> CTFont {
    let url = URL(fileURLWithPath: file) as CFURL
    let descriptors = CTFontManagerCreateFontDescriptorsFromURL(url) as! [CTFontDescriptor]
    return CTFontCreateWithFontDescriptor(descriptors[0], size, nil)
}

/// Text with its baseline at y (CoreGraphics' y-up space), outlined first so the outline sits behind the fill.
func text(_ c: CGContext, _ words: String, _ face: CTFont, _ ink: CGColor, x: CGFloat, y: CGFloat, outline: CGColor, outlineWidth: CGFloat) {
    let stroked = NSAttributedString(string: words, attributes: [
        NSAttributedString.Key(kCTFontAttributeName as String): face,
        NSAttributedString.Key(kCTStrokeColorAttributeName as String): outline,
        NSAttributedString.Key(kCTStrokeWidthAttributeName as String): outlineWidth,
    ])
    c.textPosition = CGPoint(x: x, y: y)
    CTLineDraw(CTLineCreateWithAttributedString(stroked), c)
    let filled = NSAttributedString(string: words, attributes: [
        NSAttributedString.Key(kCTFontAttributeName as String): face,
        NSAttributedString.Key(kCTForegroundColorAttributeName as String): ink,
    ])
    c.textPosition = CGPoint(x: x, y: y)
    CTLineDraw(CTLineCreateWithAttributedString(filled), c)
}

/// A four-point sparkle centred on (x, y).
func sparkle(_ c: CGContext, x: CGFloat, y: CGFloat, size s: CGFloat, ink: CGColor) {
    let path = CGMutablePath()
    path.move(to: CGPoint(x: x, y: y + s))
    path.addQuadCurve(to: CGPoint(x: x + s, y: y), control: CGPoint(x: x + s * 0.18, y: y + s * 0.18))
    path.addQuadCurve(to: CGPoint(x: x, y: y - s), control: CGPoint(x: x + s * 0.18, y: y - s * 0.18))
    path.addQuadCurve(to: CGPoint(x: x - s, y: y), control: CGPoint(x: x - s * 0.18, y: y - s * 0.18))
    path.addQuadCurve(to: CGPoint(x: x, y: y + s), control: CGPoint(x: x - s * 0.18, y: y + s * 0.18))
    c.addPath(path)
    c.setFillColor(ink)
    c.fillPath()
}

/// Half of the hole's rim: the far half (0 to pi) or the near half (pi to 2 pi), in y-up space.
func rimHalf(_ hole: CGRect, near: Bool) -> CGPath {
    let path = CGMutablePath()
    let around = CGAffineTransform(translationX: hole.midX, y: hole.midY).scaledBy(x: hole.width / 2, y: hole.height / 2)
    path.addArc(center: .zero, radius: 1, startAngle: near ? .pi : 0, endAngle: near ? 2 * .pi : .pi, clockwise: false, transform: around)
    return path
}

/// The mark in a box `unit` wide with its middle at (cx, cy): the hole and a traffic cone sinking into it.
func mark(_ c: CGContext, cx: CGFloat, cy: CGFloat, unit u: CGFloat) {
    let hole = CGRect(x: cx - u * 0.34, y: cy - u * 0.24, width: u * 0.68, height: u * 0.34)
    let middle = CGPoint(x: hole.midX, y: hole.midY)

    // A soft violet light the hole throws round itself.
    c.drawRadialGradient(
        gradient([(0x8f7bff, 0.38, 0), (0x8f7bff, 0, 1)]),
        startCenter: middle, startRadius: 0, endCenter: middle, endRadius: u * 0.42, options: []
    )

    // The opening: deep at its middle, lighter toward the rim, as a funnel.
    c.saveGState()
    c.addEllipse(in: hole)
    c.clip()
    c.drawRadialGradient(
        gradient([(0x05060f, 1, 0), (0x140f3a, 1, 0.62), (0x3b2c8f, 1, 1)]),
        startCenter: CGPoint(x: middle.x, y: middle.y + u * 0.02), startRadius: 0,
        endCenter: middle, endRadius: u * 0.34, options: [.drawsAfterEndLocation]
    )
    c.restoreGState()

    // The far half of the rim, behind the cone, and a light line along its inner edge.
    c.saveGState()
    c.setLineCap(.round)
    c.setShadow(offset: .zero, blur: u * 0.05, color: rgb(0x8f7bff, 0.9))
    c.setLineWidth(u * 0.036)
    c.setStrokeColor(rgb(0x8f7bff))
    c.addPath(rimHalf(hole, near: false))
    c.strokePath()
    c.restoreGState()
    c.saveGState()
    c.setLineCap(.round)
    c.setLineWidth(u * 0.010)
    c.setStrokeColor(rgb(0xc6b8ff, 0.9))
    c.addPath(rimHalf(hole.insetBy(dx: u * 0.013, dy: u * 0.013), near: false))
    c.strokePath()
    c.restoreGState()

    // The cone, leaning as it sinks: what is below ground shows only through the opening.
    c.saveGState()
    let seen = CGMutablePath()
    seen.addRect(CGRect(x: hole.minX - u, y: hole.midY, width: hole.width + 2 * u, height: 2 * u))
    seen.addPath(rimHalf(hole, near: true))
    seen.closeSubpath()
    c.addPath(seen)
    c.clip()
    c.translateBy(x: middle.x + u * 0.02, y: middle.y - u * 0.115)
    c.rotate(by: -0.42)

    let body = CGMutablePath()
    body.move(to: CGPoint(x: -u * 0.10, y: u * 0.035))
    body.addLine(to: CGPoint(x: -u * 0.024, y: u * 0.40))
    body.addArc(center: CGPoint(x: 0, y: u * 0.40), radius: u * 0.024, startAngle: .pi, endAngle: 0, clockwise: true)
    body.addLine(to: CGPoint(x: u * 0.10, y: u * 0.035))
    body.closeSubpath()
    let plate = CGPath(roundedRect: CGRect(x: -u * 0.15, y: 0, width: u * 0.30, height: u * 0.05), cornerWidth: u * 0.014, cornerHeight: u * 0.014, transform: nil)

    c.addPath(plate)
    c.setFillColor(rgb(0xd9661a))
    c.fillPath()
    c.saveGState()
    c.addPath(body)
    c.clip()
    c.drawLinearGradient(
        gradient([(0xe8791c, 1, 0), (0xffc46b, 1, 0.38), (0xf59a2e, 1, 0.62), (0xd9661a, 1, 1)]),
        start: CGPoint(x: -u * 0.10, y: 0), end: CGPoint(x: u * 0.10, y: 0), options: []
    )
    c.setFillColor(rgb(0xf3ecdf))
    c.fill(CGRect(x: -u * 0.2, y: u * 0.15, width: u * 0.4, height: u * 0.05))
    c.fill(CGRect(x: -u * 0.2, y: u * 0.265, width: u * 0.4, height: u * 0.04))
    c.restoreGState()

    // Below ground the hole's dark takes over, from the plate up to the lip.
    c.saveGState()
    c.addPath(body)
    c.addPath(plate)
    c.clip()
    c.drawLinearGradient(
        gradient([(0x05060f, 0.88, 0), (0x140f3a, 0.55, 0.55), (0x140f3a, 0, 1)]),
        start: .zero, end: CGPoint(x: 0, y: u * 0.17), options: [.drawsBeforeStartLocation]
    )
    c.restoreGState()
    c.restoreGState()

    // The near half of the rim, over the cone's foot.
    c.saveGState()
    c.setLineCap(.round)
    c.setShadow(offset: .zero, blur: u * 0.05, color: rgb(0x8f7bff, 0.9))
    c.setLineWidth(u * 0.036)
    c.setStrokeColor(rgb(0x8f7bff))
    c.addPath(rimHalf(hole, near: true))
    c.strokePath()
    c.restoreGState()

    sparkle(c, x: cx - u * 0.25, y: cy + u * 0.24, size: u * 0.045, ink: rgb(0xf3ecdf, 0.95))
    sparkle(c, x: cx + u * 0.31, y: cy + u * 0.17, size: u * 0.03, ink: rgb(0xffb347, 0.9))
    sparkle(c, x: cx - u * 0.36, y: cy + u * 0.06, size: u * 0.022, ink: rgb(0xc6b8ff, 0.8))
}

func canvas(width: Int, height: Int) -> CGContext {
    CGContext(
        data: nil, width: width, height: height, bitsPerComponent: 8, bytesPerRow: 0, space: space,
        bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue
    )!
}

func save(_ c: CGContext, _ file: String) {
    let url = URL(fileURLWithPath: file) as CFURL
    let destination = CGImageDestinationCreateWithURL(url, UTType.png.identifier as CFString, 1, nil)!
    CGImageDestinationAddImage(destination, c.makeImage()!, nil)
    guard CGImageDestinationFinalize(destination) else {
        print("could not write \(file)")
        exit(1)
    }
}

/// The night background: floor colour at the top fading to night, with a lift behind the mark.
func night(_ c: CGContext, _ rect: CGRect) {
    c.drawLinearGradient(
        gradient([(0x262d6e, 1, 0), (0x161b45, 1, 0.55), (0x0b0e26, 1, 1)]),
        start: CGPoint(x: rect.midX, y: rect.maxY), end: CGPoint(x: rect.midX, y: rect.minY), options: []
    )
}

/// The icon's edge colour: config/game3d.php paints the layer behind the icon the same.
let edge: UInt32 = 0x10143a

// The app icon: full bleed, lighter behind the mark and the edge colour from the middle of each side out.
let icon = canvas(width: 1024, height: 1024)
icon.drawRadialGradient(
    gradient([(0x2a3278, 1, 0), (0x1c2257, 1, 0.55), (edge, 1, 1)]),
    startCenter: CGPoint(x: 512, y: 512), startRadius: 0,
    endCenter: CGPoint(x: 512, y: 512), endRadius: 500, options: [.drawsAfterEndLocation]
)
mark(icon, cx: 512, cy: 500, unit: 1000)
save(icon, arguments[1])

// The logo: the mark beside the wordmark on a rounded night panel, as wide as the words need.
let display = font("resources/fonts/LilitaOne-Regular.ttf", 230)
func width(_ words: String) -> CGFloat {
    let line = CTLineCreateWithAttributedString(NSAttributedString(string: words, attributes: [NSAttributedString.Key(kCTFontAttributeName as String): display]))
    return CGFloat(CTLineGetTypographicBounds(line, nil, nil, nil))
}
let wordsAt: CGFloat = 660
let logoWidth = Int(wordsAt + max(width("GULP"), width("ZONE")) + 120)
let logo = canvas(width: logoWidth, height: 600)
logo.addPath(CGPath(roundedRect: CGRect(x: 0, y: 0, width: logoWidth, height: 600), cornerWidth: 64, cornerHeight: 64, transform: nil))
logo.clip()
night(logo, CGRect(x: 0, y: 0, width: logoWidth, height: 600))
mark(logo, cx: 320, cy: 300, unit: 600)
text(logo, "GULP", display, rgb(0xf3ecdf), x: wordsAt, y: 330, outline: rgb(0x8f7bff), outlineWidth: 16)
text(logo, "ZONE", display, rgb(0xffb347), x: wordsAt, y: 110, outline: rgb(0x8f7bff), outlineWidth: 16)
save(logo, arguments[2])
