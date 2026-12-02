// The repository's social preview, drawn from code with CoreGraphics and
// CoreText (MIT, this repository): 1280 x 640, for GitHub's Settings >
// Social preview.
//
//   swift art/social-preview.swift <home.png> <round.png> docs/media/social-preview.png
//
// The two pictures are emulator screenshots (1080 x 2400) of Home and a
// round. The words are set in the game's own fonts: Lilita One and Inter
// (SIL OFL 1.1, resources/fonts).

import CoreGraphics
import CoreText
import Foundation
import ImageIO
import UniformTypeIdentifiers

let arguments = CommandLine.arguments
guard arguments.count == 4 else {
    print("usage: swift art/social-preview.swift <home.png> <round.png> <out.png>")
    exit(1)
}

let space = CGColorSpace(name: CGColorSpace.sRGB)!
let width = 1280
let height = 640

func rgb(_ hex: UInt32, _ alpha: CGFloat = 1) -> CGColor {
    CGColor(
        colorSpace: space,
        components: [CGFloat((hex >> 16) & 0xff) / 255, CGFloat((hex >> 8) & 0xff) / 255, CGFloat(hex & 0xff) / 255, alpha]
    )!
}

func font(_ file: String, _ size: CGFloat) -> CTFont {
    let url = URL(fileURLWithPath: file) as CFURL
    let descriptors = CTFontManagerCreateFontDescriptorsFromURL(url) as! [CTFontDescriptor]
    return CTFontCreateWithFontDescriptor(descriptors[0], size, nil)
}

func image(_ file: String) -> CGImage {
    let source = CGImageSourceCreateWithURL(URL(fileURLWithPath: file) as CFURL, nil)!
    return CGImageSourceCreateImageAtIndex(source, 0, nil)!
}

/// Text with its baseline at y (CoreGraphics' own y-up space), optionally outlined first.
func text(_ c: CGContext, _ words: String, _ face: CTFont, _ ink: CGColor, x: CGFloat, y: CGFloat, outline: CGColor? = nil, outlineWidth: CGFloat = 0) {
    if let outline {
        let stroked = NSAttributedString(string: words, attributes: [
            NSAttributedString.Key(kCTFontAttributeName as String): face,
            NSAttributedString.Key(kCTStrokeColorAttributeName as String): outline,
            NSAttributedString.Key(kCTStrokeWidthAttributeName as String): outlineWidth,
        ])
        c.textPosition = CGPoint(x: x, y: y)
        CTLineDraw(CTLineCreateWithAttributedString(stroked), c)
    }
    let filled = NSAttributedString(string: words, attributes: [
        NSAttributedString.Key(kCTFontAttributeName as String): face,
        NSAttributedString.Key(kCTForegroundColorAttributeName as String): ink,
    ])
    c.textPosition = CGPoint(x: x, y: y)
    CTLineDraw(CTLineCreateWithAttributedString(filled), c)
}

/// A screenshot as a phone: rounded, framed in violet, with a soft shadow.
func phone(_ c: CGContext, _ picture: CGImage, x: CGFloat, y: CGFloat, height h: CGFloat, turn: CGFloat) {
    let w = h * CGFloat(picture.width) / CGFloat(picture.height)
    c.saveGState()
    c.translateBy(x: x + w / 2, y: y + h / 2)
    c.rotate(by: turn * .pi / 180)
    let frame = CGRect(x: -w / 2, y: -h / 2, width: w, height: h)
    let shape = CGPath(roundedRect: frame, cornerWidth: 26, cornerHeight: 26, transform: nil)
    c.setShadow(offset: CGSize(width: 0, height: -14), blur: 34, color: rgb(0x000000, 0.55))
    c.addPath(shape)
    c.setFillColor(rgb(0x0b0e26))
    c.fillPath()
    c.setShadow(offset: .zero, blur: 0, color: nil)
    c.saveGState()
    c.addPath(shape)
    c.clip()
    c.draw(picture, in: frame)
    c.restoreGState()
    c.addPath(shape)
    c.setStrokeColor(rgb(0x8f7bff))
    c.setLineWidth(6)
    c.strokePath()
    c.restoreGState()
}

let c = CGContext(data: nil, width: width, height: height, bitsPerComponent: 8, bytesPerRow: 0, space: space, bitmapInfo: CGImageAlphaInfo.premultipliedLast.rawValue)!
c.setShouldAntialias(true)

// The night, lighter at the top, with a violet glow behind the phones.
let night = CGGradient(colorsSpace: space, colors: [rgb(0x0b0e26), rgb(0x1b2150)] as CFArray, locations: [0, 1])!
c.drawLinearGradient(night, start: CGPoint(x: 0, y: 0), end: CGPoint(x: 0, y: CGFloat(height)), options: [])
let glow = CGGradient(colorsSpace: space, colors: [rgb(0x8f7bff, 0.38), rgb(0x8f7bff, 0)] as CFArray, locations: [0, 1])!
c.drawRadialGradient(glow, startCenter: CGPoint(x: 990, y: 320), startRadius: 0, endCenter: CGPoint(x: 990, y: 320), endRadius: 420, options: [])

phone(c, image(arguments[2]), x: 1000, y: 70, height: 500, turn: -5)
phone(c, image(arguments[1]), x: 760, y: 52, height: 536, turn: 4)

let fonts = "resources/fonts/"
let display = font(fonts + "LilitaOne-Regular.ttf", 150)
let strong = font(fonts + "Inter-SemiBold.ttf", 34)
let plain = font(fonts + "Inter-Regular.ttf", 24)

text(c, "GULP", display, rgb(0xf3ecdf), x: 72, y: 410, outline: rgb(0x8f7bff), outlineWidth: 14)
text(c, "ZONE", display, rgb(0xffb347), x: 72, y: 262, outline: rgb(0x8f7bff), outlineWidth: 14)
text(c, "A 3D hole game for Android,", strong, rgb(0xf3ecdf), x: 76, y: 190)
text(c, "written in PHP.", strong, rgb(0xf3ecdf), x: 76, y: 146)
text(c, "Laravel · NativePHP Mobile · game3d", plain, rgb(0x8d93c2), x: 76, y: 84)

let destination = CGImageDestinationCreateWithURL(URL(fileURLWithPath: arguments[3]) as CFURL, UTType.png.identifier as CFString, 1, nil)!
CGImageDestinationAddImage(destination, c.makeImage()!, nil)
CGImageDestinationFinalize(destination)
print("wrote \(arguments[3])")
