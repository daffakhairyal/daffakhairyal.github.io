#!/usr/bin/env python3
"""
Generate authentic 16-bit Harvest Moon / RPG pixel-art PNG assets
for the Qavya Grand Ballroom Wedding RPG theme.

Outputs:
  - public/img/game-ballroom/tileset-ballroom.png
  - public/img/game-ballroom/props-ballroom.png
"""

import math
import os
import struct
import zlib

OUT_DIR = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "public", "img", "game-ballroom")
os.makedirs(OUT_DIR, exist_ok=True)


def hex_rgba(h, a=255):
    h = h.lstrip("#")
    return (int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16), a)


class Canvas:
    def __init__(self, w, h):
        self.w = w
        self.h = h
        self.buf = bytearray(w * h * 4)

    def px(self, x, y, color):
        x, y = int(x), int(y)
        if x < 0 or y < 0 or x >= self.w or y >= self.h:
            return
        r, g, b, a = color
        if a == 0:
            return
        idx = (y * self.w + x) * 4
        if a == 255:
            self.buf[idx] = r
            self.buf[idx + 1] = g
            self.buf[idx + 2] = b
            self.buf[idx + 3] = 255
        else:
            da = self.buf[idx + 3]
            if da == 0:
                self.buf[idx] = r
                self.buf[idx + 1] = g
                self.buf[idx + 2] = b
                self.buf[idx + 3] = a
            else:
                fa = a / 255.0
                inv = 1.0 - fa
                out_a = fa + (da / 255.0) * inv
                if out_a > 0:
                    self.buf[idx] = int((r * fa + self.buf[idx] * (da / 255.0) * inv) / out_a)
                    self.buf[idx + 1] = int((g * fa + self.buf[idx + 1] * (da / 255.0) * inv) / out_a)
                    self.buf[idx + 2] = int((b * fa + self.buf[idx + 2] * (da / 255.0) * inv) / out_a)
                    self.buf[idx + 3] = int(out_a * 255)

    def rect(self, x, y, w, h, color):
        for yy in range(int(y), int(y + h)):
            for xx in range(int(x), int(x + w)):
                self.px(xx, yy, color)

    def rect_outline(self, x, y, w, h, fill, border):
        self.rect(x, y, w, h, fill)
        for xx in range(int(x), int(x + w)):
            self.px(xx, y, border)
            self.px(xx, y + h - 1, border)
        for yy in range(int(y), int(y + h)):
            self.px(x, yy, border)
            self.px(x + w - 1, yy, border)

    def ellipse(self, cx, cy, rx, ry, color):
        for yy in range(int(cy - ry - 1), int(cy + ry + 2)):
            for xx in range(int(cx - rx - 1), int(cx + rx + 2)):
                if rx <= 0 or ry <= 0:
                    continue
                if ((xx - cx) / rx) ** 2 + ((yy - cy) / ry) ** 2 <= 1.0:
                    self.px(xx, yy, color)

    def circle(self, cx, cy, r, color):
        self.ellipse(cx, cy, r, r, color)

    def line(self, x0, y0, x1, y1, color):
        x0, y0, x1, y1 = int(x0), int(y0), int(x1), int(y1)
        dx = abs(x1 - x0)
        dy = -abs(y1 - y0)
        sx = 1 if x0 < x1 else -1
        sy = 1 if y0 < y1 else -1
        err = dx + dy
        while True:
            self.px(x0, y0, color)
            if x0 == x1 and y0 == y1:
                break
            e2 = 2 * err
            if e2 >= dy:
                err += dy
                x0 += sx
            if e2 <= dx:
                err += dx
                y0 += sy

    def save_png(self, path):
        raw = bytearray()
        stride = self.w * 4
        for y in range(self.h):
            raw.append(0)
            start = y * stride
            raw.extend(self.buf[start : start + stride])

        def chunk(tag, data):
            return (
                struct.pack("!I", len(data))
                + tag
                + data
                + struct.pack("!I", zlib.crc32(tag + data) & 0xFFFFFFFF)
            )

        ihdr = struct.pack("!IIBBBBB", self.w, self.h, 8, 6, 0, 0, 0)
        idat = zlib.compress(bytes(raw), 9)
        png = b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", ihdr) + chunk(b"IDAT", idat) + chunk(b"IEND", b"")
        with open(path, "wb") as f:
            f.write(png)


# Royal Grand Ballroom Candlelight, Ivory Marble, Burgundy Velvet & Champagne Gold Palette
P = {
    "marble1": hex_rgba("#efe7d8"),
    "marble2": hex_rgba("#e3d6c0"),
    "marble3": hex_rgba("#cbbca4"),
    "marble_hi": hex_rgba("#fcf8f0"),
    "marble_vein": hex_rgba("#d5c6ae"),
    "parquet1": hex_rgba("#7a4a2e"),
    "parquet2": hex_rgba("#8f5938"),
    "parquet3": hex_rgba("#a86e48"),
    "parquet_dk": hex_rgba("#4e2c1a"),
    "wall1": hex_rgba("#2b2033"),
    "wall2": hex_rgba("#3c2e47"),
    "wall3": hex_rgba("#524061"),
    "night_sky": hex_rgba("#161d38"),
    "night_sky2": hex_rgba("#233059"),
    "gold1": hex_rgba("#a8741e"),
    "gold2": hex_rgba("#d9a43b"),
    "gold3": hex_rgba("#f5d273"),
    "gold_hi": hex_rgba("#fff2bd"),
    "velvet1": hex_rgba("#6e1629"),
    "velvet2": hex_rgba("#94223b"),
    "velvet3": hex_rgba("#bd3754"),
    "blush1": hex_rgba("#e89aa8"),
    "blush2": hex_rgba("#f7c8d1"),
    "white": hex_rgba("#fffdf9"),
    "cream": hex_rgba("#f6eddc"),
    "cream2": hex_rgba("#e6d5b8"),
    "emerald1": hex_rgba("#1d4d40"),
    "emerald2": hex_rgba("#2e6e5c"),
    "emerald3": hex_rgba("#4b947f"),
    "crystal1": hex_rgba("#8fd3f0"),
    "crystal2": hex_rgba("#ccf0ff"),
    "water1": hex_rgba("#3e89a8"),
    "water2": hex_rgba("#62b3d1"),
    "ink": hex_rgba("#22171d"),
    "shadow": (22, 14, 24, 105),
    "shadow_soft": (22, 14, 24, 58),
    "warm_glow": (255, 224, 132, 125),
    "leaf1": hex_rgba("#2f5e39"),
    "leaf2": hex_rgba("#4a8052"),
}


def draw_marble_tile(c, ox, oy, alt=False, sparkle=False):
    base = P["marble2"] if alt else P["marble1"]
    c.rect(ox, oy, 32, 32, base)
    # Checkerboard inset sheen
    c.rect(ox, oy, 16, 16, P["marble1"] if not alt else P["marble2"])
    c.rect(ox + 16, oy + 16, 16, 16, P["marble1"] if not alt else P["marble2"])
    c.rect(ox + 16, oy, 16, 16, P["marble2"] if not alt else P["marble1"])
    c.rect(ox, oy + 16, 16, 16, P["marble2"] if not alt else P["marble1"])
    # Subtle marble veins & grout lines
    for x in range(32):
        c.px(ox + x, oy, P["marble3"])
        c.px(ox + x, oy + 16, P["marble_vein"])
    for y in range(32):
        c.px(ox, oy + y, P["marble3"])
        c.px(ox + 16, oy + y, P["marble_vein"])
    # Glossy corner highlights
    c.rect(ox + 2, oy + 2, 4, 1, P["marble_hi"])
    c.rect(ox + 18, oy + 18, 4, 1, P["marble_hi"])
    # Tiny gold diamond inlay at intersection
    c.px(ox + 16, oy + 15, P["gold2"])
    c.px(ox + 15, oy + 16, P["gold2"])
    c.px(ox + 16, oy + 16, P["gold3"])
    c.px(ox + 17, oy + 16, P["gold2"])
    c.px(ox + 16, oy + 17, P["gold2"])
    if sparkle:
        c.circle(ox + 9, oy + 9, 4, (255, 240, 185, 70))
        c.px(ox + 9, oy + 9, P["gold_hi"])


def draw_floral_bouquet(c, cx, cy, r=6):
    c.circle(cx, cy, r, P["leaf1"])
    c.circle(cx - 1, cy - 1, max(2, r - 2), P["leaf2"])
    for dx, dy, col in [(-3, -2, P["white"]), (2, -2, P["blush2"]), (0, 1, P["gold_hi"]), (3, 1, P["velvet3"]), (-2, 2, P["blush1"])]:
        if abs(dx) <= r and abs(dy) <= r:
            c.circle(cx + dx, cy + dy, 2, col)


def build_tileset():
    # Matches exact 8x4 tile grid (256x128) used by wedding-garden-game.js!
    c = Canvas(256, 128)

    # (0,0) Ballroom Marble A
    draw_marble_tile(c, 0, 0, alt=False)
    # (1,0) Ballroom Marble B
    draw_marble_tile(c, 32, 0, alt=True)
    # (2,0) Ballroom Marble with Chandelier Reflection A
    draw_marble_tile(c, 64, 0, alt=False, sparkle=True)
    # (3,0) Ballroom Marble with Gold Filigree Medallion
    draw_marble_tile(c, 96, 0, alt=True, sparkle=True)
    c.circle(96 + 16, 16, 6, P["gold2"])
    c.circle(96 + 16, 16, 4, P["marble_hi"])
    c.px(96 + 16, 16, P["gold3"])

    # (4,0) Polished Champagne Walkway Marble A
    ox, oy = 128, 0
    c.rect(ox, oy, 32, 32, P["cream"])
    c.rect_outline(ox + 1, oy + 1, 30, 30, P["cream"], P["gold2"])
    c.rect_outline(ox + 4, oy + 4, 24, 24, P["marble_hi"], P["cream2"])

    # (5,0) Polished Champagne Walkway Marble B (with soft gold glints)
    ox, oy = 160, 0
    c.rect(ox, oy, 32, 32, P["cream"])
    c.rect_outline(ox + 1, oy + 1, 30, 30, P["cream"], P["gold2"])
    c.rect_outline(ox + 4, oy + 4, 24, 24, P["marble_hi"], P["cream2"])
    c.px(ox + 10, oy + 11, P["gold3"])
    c.px(ox + 22, oy + 20, P["blush1"])

    # (6,0) Royal Burgundy & Gold Ballroom Aisle Carpet
    ox, oy = 192, 0
    c.rect(ox, oy, 32, 32, P["velvet2"])
    c.rect(ox, oy, 3, 32, P["gold2"])
    c.rect(ox + 29, oy, 3, 32, P["gold2"])
    c.rect(ox + 3, oy, 1, 32, P["gold_hi"])
    c.rect(ox + 28, oy, 1, 32, P["gold_hi"])
    c.rect(ox + 4, oy, 1, 32, P["velvet1"])
    c.rect(ox + 27, oy, 1, 32, P["velvet1"])
    for yy in range(4, 32, 8):
        c.px(ox + 16, oy + yy, P["gold3"])
        c.px(ox + 15, oy + yy + 1, P["velvet3"])
        c.px(ox + 17, oy + yy + 1, P["velvet3"])
        c.px(ox + 16, oy + yy + 2, P["gold2"])
    # Golden rose petals
    for px_, py_ in [(9, 6), (22, 16), (11, 25)]:
        c.px(ox + px_, oy + py_, P["gold_hi"])
        c.px(ox + px_ + 1, oy + py_, P["blush2"])

    # (7,0) Warm Mahogany Ballroom Parquet Floor (Gallery & Lounge Wing)
    ox, oy = 224, 0
    c.rect(ox, oy, 32, 32, P["parquet2"])
    for py_ in range(0, 32, 8):
        c.rect(ox, oy + py_, 32, 1, P["parquet_dk"])
        c.rect(ox, oy + py_ + 1, 32, 1, P["parquet3"])
        c.rect(ox, oy + py_ + 6, 32, 2, P["parquet1"])
        jx = 8 if (py_ // 8) % 2 == 0 else 20
        c.rect(ox + jx, oy + py_, 1, 8, P["parquet_dk"])

    # (0,1) Reflecting Pool / Illuminated Glass Floor Frame 0
    ox, oy = 0, 32
    c.rect(ox, oy, 32, 32, P["water1"])
    c.rect_outline(ox, oy, 32, 32, P["water1"], P["gold2"])
    for y in range(4, 28, 6):
        c.rect(ox + ((y * 3) % 16) + 3, oy + y, 9, 2, P["water2"])
        c.rect(ox + ((y * 3) % 16) + 5, oy + y, 4, 1, P["crystal2"])

    # (1,1) Reflecting Pool Frame 1
    ox, oy = 32, 32
    c.rect(ox, oy, 32, 32, P["water1"])
    c.rect_outline(ox, oy, 32, 32, P["water1"], P["gold2"])
    for y in range(6, 28, 6):
        c.rect(ox + ((y * 5 + 5) % 16) + 3, oy + y, 9, 2, P["water2"])
        c.rect(ox + ((y * 5 + 5) % 16) + 6, oy + y, 4, 1, P["crystal2"])

    # (2,1) Floating Candle & White Lotus on Reflecting Pool
    ox, oy = 64, 32
    c.rect(ox, oy, 32, 32, P["water1"])
    c.circle(ox + 16, oy + 16, 10, P["warm_glow"])
    c.ellipse(ox + 16, oy + 17, 7, 5, P["white"])
    c.ellipse(ox + 16, oy + 16, 4, 3, P["gold3"])
    c.px(ox + 16, oy + 14, P["gold_hi"])

    # (3,1) Gold-Trimmed Glass Bridge Walkway
    ox, oy = 96, 32
    c.rect(ox, oy, 32, 32, P["cream"])
    for x in range(0, 32, 6):
        c.rect(ox + x, oy + 4, 5, 24, P["marble_hi"])
        c.rect(ox + x + 5, oy + 4, 1, 24, P["cream2"])
    c.rect(ox, oy + 1, 32, 3, P["gold2"])
    c.rect(ox, oy + 28, 32, 3, P["gold2"])

    # (4,1) Raised Royal Marble Stage Terrace
    ox, oy = 128, 32
    c.rect(ox, oy, 32, 32, P["marble_hi"])
    c.rect_outline(ox + 1, oy + 1, 30, 30, P["cream"], P["gold2"])
    c.rect_outline(ox + 5, oy + 5, 22, 22, P["marble_hi"], P["gold3"])

    # (5,1) Grand Ballroom Palace Wall with Arched Starry Window & Velvet Drape!
    ox, oy = 160, 32
    c.rect(ox, oy, 32, 32, P["wall1"])
    c.rect(ox, oy + 22, 32, 10, P["wall2"])
    c.rect(ox, oy + 21, 32, 2, P["gold2"])
    c.rect(ox, oy + 30, 32, 2, P["gold1"])
    # Arched window showing starry night sky
    c.rect_outline(ox + 7, oy + 5, 18, 16, P["night_sky"], P["gold2"])
    c.ellipse(ox + 16, oy + 6, 8, 5, P["night_sky2"])
    c.px(ox + 12, oy + 8, P["gold_hi"])
    c.px(ox + 20, oy + 12, P["white"])
    c.px(ox + 15, oy + 15, P["gold3"])
    # Side burgundy drapes
    c.rect(ox + 2, oy + 2, 5, 20, P["velvet2"])
    c.rect(ox + 25, oy + 2, 5, 20, P["velvet2"])

    # (6,1) Gold Velvet Rope Stanchion Horizontal
    ox, oy = 192, 32
    draw_marble_tile(c, ox, oy, alt=False)
    c.rect(ox, oy + 19, 32, 4, P["shadow_soft"])
    c.rect(ox, oy + 14, 32, 3, P["velvet2"])
    c.rect(ox, oy + 15, 32, 1, P["velvet3"])
    for px_ in (3, 23):
        c.rect_outline(ox + px_, oy + 6, 5, 16, P["gold2"], P["gold1"])
        c.circle(ox + px_ + 2, oy + 6, 3, P["gold3"])

    # (7,1) Gold Stanchion Vertical
    ox, oy = 224, 32
    draw_marble_tile(c, ox, oy, alt=True)
    c.rect(ox + 14, oy, 4, 32, P["velvet2"])
    c.rect_outline(ox + 13, oy + 4, 6, 8, P["gold2"], P["gold1"])
    c.rect_outline(ox + 13, oy + 20, 6, 8, P["gold2"], P["gold1"])

    # (0,2) Carpet Horizontal
    ox, oy = 0, 64
    c.rect(ox, oy, 32, 32, P["velvet2"])
    c.rect(ox, oy, 32, 3, P["gold2"])
    c.rect(ox, oy + 29, 32, 3, P["gold2"])

    # (1,2) Carpet Fringe End
    ox, oy = 32, 64
    draw_marble_tile(c, ox, oy, alt=False)
    c.rect(ox, oy, 32, 24, P["velvet2"])
    c.rect(ox, oy, 3, 24, P["gold2"])
    c.rect(ox + 29, oy, 3, 24, P["gold2"])
    c.rect(ox, oy + 21, 32, 3, P["gold2"])
    for fx in range(1, 31, 3):
        c.rect(ox + fx, oy + 24, 2, 4, P["gold3"])

    # (2,2) Altar Royal Gold Heart Medallion
    ox, oy = 64, 64
    c.rect(ox, oy, 32, 32, P["velvet2"])
    c.rect_outline(ox + 2, oy + 2, 28, 28, P["velvet1"], P["gold2"])
    c.circle(ox + 13, oy + 13, 4, P["gold3"])
    c.circle(ox + 19, oy + 13, 4, P["gold3"])
    for dy in range(0, 9):
        w_ = max(1, 9 - dy)
        c.rect(ox + 16 - w_ // 2, oy + 14 + dy, w_, 1, P["gold2"])

    # (3,2) Gold Floral Planter Box (Roses)
    ox, oy = 96, 64
    draw_marble_tile(c, ox, oy, alt=False)
    c.rect_outline(ox + 3, oy + 5, 26, 22, P["gold2"], P["gold1"])
    c.rect(ox + 5, oy + 7, 22, 18, P["leaf1"])
    draw_floral_bouquet(c, ox + 11, oy + 13, 4)
    draw_floral_bouquet(c, ox + 21, oy + 13, 4)
    draw_floral_bouquet(c, ox + 16, oy + 19, 4)

    # (4,2) Ivory Floral Planter Box (White Orchids)
    ox, oy = 128, 64
    draw_marble_tile(c, ox, oy, alt=True)
    c.rect_outline(ox + 3, oy + 5, 26, 22, P["white"], P["gold2"])
    c.rect(ox + 5, oy + 7, 22, 18, P["emerald2"])
    draw_floral_bouquet(c, ox + 16, oy + 16, 6)

    # (5,2) Gold Floor Spotlight Medallion
    ox, oy = 160, 64
    draw_marble_tile(c, ox, oy, alt=False)
    c.circle(ox + 16, oy + 16, 11, P["warm_glow"])
    c.circle(ox + 16, oy + 16, 5, (255, 248, 210, 120))

    # (6,2) Ballroom VIP Carpet Floor
    ox, oy = 192, 64
    c.rect(ox, oy, 32, 32, P["cream"])
    c.rect_outline(ox + 2, oy + 2, 28, 28, P["white"], P["gold2"])

    # (7,2) Soft Shadow
    ox, oy = 224, 64
    c.ellipse(ox + 16, oy + 18, 12, 6, P["shadow"])

    # Row 3: Particles (Gold Champagne Confetti, Shimmering Dust Motes, Hearts, '!' Bubble)
    # (0,3) Gold sparkle confetti A
    c.rect(14, 96 + 14, 4, 4, P["gold3"])
    c.px(15, 96 + 15, P["gold_hi"])
    # (1,3) Blush petal confetti B
    c.ellipse(32 + 16, 96 + 16, 3, 2, P["blush2"])
    c.px(32 + 16, 96 + 15, P["white"])
    # (2,3) Shimmering Chandelier Light Mote 0
    ox, oy = 64, 96
    c.circle(ox + 16, oy + 16, 7, (255, 232, 145, 70))
    c.rect(ox + 15, oy + 10, 2, 12, P["gold_hi"])
    c.rect(ox + 10, oy + 15, 12, 2, P["gold_hi"])
    # (3,3) Shimmering Chandelier Light Mote 1
    ox, oy = 96, 96
    c.circle(ox + 16, oy + 16, 5, (255, 232, 145, 95))
    c.rect(ox + 15, oy + 13, 2, 6, P["white"])
    c.rect(ox + 13, oy + 15, 6, 2, P["white"])
    # (4,3) Royal Rose Heart
    ox, oy = 128, 96
    heart = [
        "  XX  XX  ",
        " XXXX XXXX",
        "XXXXXXXXXX",
        "XXXXXXXXXX",
        " XXXXXXXX ",
        "  XXXXXX  ",
        "   XXXX   ",
        "    XX    ",
    ]
    for ry, row in enumerate(heart):
        for rx, ch in enumerate(row):
            if ch == "X":
                c.rect(ox + 6 + rx * 2, oy + 8 + ry * 2, 2, 2, P["velvet3"])
    c.rect(ox + 10, oy + 10, 2, 2, P["gold_hi"])
    # (5,3) Golden Sparkle Star
    ox, oy = 160, 96
    c.rect(ox + 15, oy + 6, 2, 20, P["gold3"])
    c.rect(ox + 6, oy + 15, 20, 2, P["gold3"])
    c.rect(ox + 13, oy + 13, 6, 6, P["gold_hi"])
    # (6,3) Exclamation prompt bubble
    ox, oy = 192, 96
    c.ellipse(ox + 16, oy + 14, 11, 10, P["ink"])
    c.ellipse(ox + 16, oy + 14, 9, 8, P["gold_hi"])
    c.rect(ox + 14, oy + 22, 4, 4, P["gold_hi"])
    c.rect(ox + 15, oy + 8, 2, 7, P["velvet1"])
    c.rect(ox + 15, oy + 17, 2, 2, P["velvet1"])
    # (7,3) Candlelight Halo
    ox, oy = 224, 96
    c.circle(ox + 16, oy + 16, 10, (255, 224, 125, 65))
    c.circle(ox + 16, oy + 16, 5, (255, 236, 160, 150))
    c.circle(ox + 16, oy + 16, 2, P["white"])

    c.save_png(os.path.join(OUT_DIR, "tileset-ballroom.png"))


def build_props():
    # Exact same 512x384 layout & rects as props-venue.png so engine swaps seamlessly!
    c = Canvas(512, 384)

    # 1. pelaminan_gazebo (0, 0, 160, 128) — Grand Royal Ballroom Stage & Crystal Chandeliers!
    ox, oy = 0, 0
    c.rect(ox + 6, oy + 102, 148, 22, P["shadow"])
    c.rect_outline(ox + 8, oy + 84, 144, 34, P["marble_hi"], P["gold1"])
    c.rect(ox + 10, oy + 86, 140, 28, P["cream"])
    c.rect_outline(ox + 44, oy + 114, 72, 10, P["marble2"], P["gold2"])
    c.rect(ox + 56, oy + 86, 48, 36, P["velvet2"])
    c.rect(ox + 56, oy + 86, 3, 36, P["gold2"])
    c.rect(ox + 101, oy + 86, 3, 36, P["gold2"])
    # Royal Burgundy Velvet Stage Backdrop
    c.rect_outline(ox + 20, oy + 32, 120, 54, P["velvet1"], P["gold2"])
    for x in range(24, 136, 10):
        c.rect(ox + x, oy + 34, 4, 50, P["velvet2"])
    # Illuminated Gold Royal Arch & Chandeliers
    c.ellipse(ox + 80, oy + 62, 32, 24, P["gold2"])
    c.ellipse(ox + 80, oy + 63, 28, 20, P["cream"])
    c.ellipse(ox + 80, oy + 63, 24, 17, P["gold_hi"])
    # Ornate Ballroom Crown Valance Top
    c.rect_outline(ox + 6, oy + 14, 148, 20, P["wall2"], P["gold2"])
    c.rect(ox + 10, oy + 18, 140, 12, P["velvet2"])
    c.rect(ox + 10, oy + 28, 140, 4, P["gold3"])
    c.circle(ox + 80, oy + 8, 6, P["gold2"])
    c.circle(ox + 80, oy + 7, 3, P["gold_hi"])
    # Ivory & Gold Fluted Pillars
    for px_ in (12, 34, 118, 140):
        c.rect_outline(ox + px_, oy + 32, 8, 60, P["marble_hi"], P["gold1"])
        c.rect(ox + px_ + 1, oy + 32, 6, 4, P["gold3"])
        c.rect(ox + px_ + 1, oy + 88, 6, 4, P["gold3"])
    # Hanging Crystal Chandeliers (Left, Center, Right)
    for cx in (48, 80, 112):
        c.circle(ox + cx, oy + 42, 10, P["warm_glow"])
        c.rect(ox + cx - 6, oy + 38, 12, 4, P["gold3"])
        c.rect(ox + cx - 4, oy + 42, 8, 4, P["crystal2"])
        c.px(ox + cx, oy + 46, P["white"])
    # White & Blush Floral Arrangements
    for fx in (26, 52, 108, 134):
        draw_floral_bouquet(c, ox + fx, oy + 82, 6)
    # Royal Gold Loveseat Sofa
    c.rect_outline(ox + 56, oy + 72, 48, 14, P["white"], P["gold1"])
    c.rect(ox + 58, oy + 74, 44, 8, P["cream"])

    # 2. entrance_arch (160, 0, 96, 96) — Grand Ballroom Gold & Mahogany Double Doors Arch!
    ox, oy = 160, 0
    c.ellipse(ox + 14, oy + 88, 10, 4, P["shadow"])
    c.ellipse(ox + 82, oy + 88, 10, 4, P["shadow"])
    c.rect_outline(ox + 6, oy + 20, 14, 70, P["marble_hi"], P["gold1"])
    c.rect_outline(ox + 76, oy + 20, 14, 70, P["marble_hi"], P["gold1"])
    # Ornate arched pediment
    c.rect_outline(ox + 4, oy + 8, 88, 16, P["wall2"], P["gold2"])
    c.rect(ox + 8, oy + 12, 80, 8, P["velvet2"])
    c.rect(ox + 12, oy + 14, 72, 4, P["gold3"])
    # Open Mahogany & Gold Doors swung back inside columns
    c.rect_outline(ox + 18, oy + 26, 8, 56, P["parquet1"], P["gold2"])
    c.rect_outline(ox + 70, oy + 26, 8, 56, P["parquet1"], P["gold2"])
    # Warm Wall Sconces
    c.circle(ox + 13, oy + 40, 7, P["warm_glow"])
    c.circle(ox + 83, oy + 40, 7, P["warm_glow"])
    c.rect(ox + 11, oy + 38, 4, 6, P["gold_hi"])
    c.rect(ox + 81, oy + 38, 4, 6, P["gold_hi"])

    # 3. gallery_board (256, 0, 128, 96) — Museum Gold-Framed Ballroom Art Gallery Wall!
    ox, oy = 256, 0
    c.rect(ox + 6, oy + 82, 116, 10, P["shadow"])
    c.rect_outline(ox + 4, oy + 8, 120, 76, P["wall2"], P["gold2"])
    c.rect(ox + 8, oy + 12, 112, 68, P["velvet1"])
    c.rect(ox + 4, oy + 6, 120, 7, P["gold2"])
    # 3 Museum Spotlight Lamps + Gold Frames (matching exact 23, 53, 83 thumbnail slots!)
    for fx in (21, 51, 81):
        c.circle(ox + fx + 13, oy + 22, 8, P["warm_glow"])
        c.rect(ox + fx + 9, oy + 18, 8, 3, P["gold3"])
        c.rect_outline(ox + fx, oy + 32, 26, 32, P["gold3"], P["gold1"])
        c.rect(ox + fx + 2, oy + 34, 22, 24, P["cream"])
    draw_floral_bouquet(c, ox + 12, oy + 76, 5)
    draw_floral_bouquet(c, ox + 116, oy + 76, 5)

    # 4. gift_pavilion (384, 0, 128, 96) — Royal Ballroom Angpao & VIP Gift Pavilion!
    ox, oy = 384, 0
    c.rect(ox + 8, oy + 82, 112, 10, P["shadow"])
    # Gold & Burgundy Royal Canopy
    c.rect_outline(ox + 4, oy + 8, 120, 20, P["velvet2"], P["gold2"])
    for sx in range(8, 120, 16):
        c.rect(ox + sx, oy + 10, 8, 16, P["velvet1"])
    c.rect(ox + 6, oy + 26, 116, 4, P["gold3"])
    c.rect_outline(ox + 10, oy + 30, 7, 56, P["gold2"], P["gold1"])
    c.rect_outline(ox + 111, oy + 30, 7, 56, P["gold2"], P["gold1"])
    # Marble & Gold Draped Table
    c.rect_outline(ox + 18, oy + 52, 92, 34, P["marble_hi"], P["gold2"])
    c.rect(ox + 20, oy + 54, 88, 6, P["velvet2"])
    c.rect(ox + 20, oy + 60, 88, 24, P["cream"])
    # Crystal & Gold Angpao Vault Chest
    c.rect_outline(ox + 48, oy + 38, 32, 20, P["gold2"], P["gold1"])
    c.rect(ox + 50, oy + 40, 28, 6, P["gold3"])
    c.rect(ox + 56, oy + 42, 16, 2, P["ink"])
    c.rect(ox + 61, oy + 47, 6, 6, P["velvet3"])
    # Luxury Wrapped Gifts
    c.rect_outline(ox + 24, oy + 42, 16, 14, P["velvet3"], P["gold2"])
    c.rect(ox + 31, oy + 42, 2, 14, P["gold_hi"])
    c.rect_outline(ox + 88, oy + 44, 16, 12, P["emerald2"], P["gold2"])
    c.rect(ox + 95, oy + 44, 2, 12, P["gold_hi"])
    # Gold QR Plaque
    c.rect_outline(ox + 84, oy + 64, 14, 14, P["white"], P["gold1"])
    c.rect(ox + 87, oy + 67, 8, 8, P["ink"])
    c.rect(ox + 89, oy + 69, 4, 4, P["white"])

    # 5. tree_oak (0, 128, 64, 96) — Tall Ivory Corinthian Ballroom Marble Pillar with Gold Capital!
    ox, oy = 0, 128
    c.ellipse(ox + 32, oy + 88, 20, 7, P["shadow"])
    c.rect_outline(ox + 16, oy + 76, 32, 12, P["marble2"], P["gold1"])
    c.rect_outline(ox + 20, oy + 20, 24, 58, P["marble_hi"], P["marble3"])
    for fx in (24, 30, 36):
        c.rect(ox + fx, oy + 24, 2, 50, P["marble2"])
    c.rect_outline(ox + 14, oy + 10, 36, 12, P["gold2"], P["gold1"])
    c.rect(ox + 16, oy + 12, 32, 4, P["gold_hi"])
    draw_floral_bouquet(c, ox + 32, oy + 26, 7)

    # 6. tree_sakura (64, 128, 64, 96) — Grand Indoor Potted Ivory Blossom Tree in Gold Urn!
    ox, oy = 64, 128
    c.ellipse(ox + 32, oy + 88, 20, 7, P["shadow"])
    # Gold classical urn
    c.rect_outline(ox + 21, oy + 66, 22, 20, P["gold2"], P["gold1"])
    c.rect(ox + 23, oy + 68, 18, 4, P["gold_hi"])
    c.rect_outline(ox + 28, oy + 44, 8, 24, P["parquet1"], P["parquet_dk"])
    # Glowing Fairy-Lit Blossom Canopy
    c.circle(ox + 32, oy + 36, 22, P["blush1"])
    for cx, cy, r in [(21, 36, 13), (43, 36, 13), (32, 24, 16)]:
        c.circle(ox + cx, oy + cy, r, P["blush2"])
        c.circle(ox + cx - 1, oy + cy - 2, max(4, r - 5), P["white"])
    for lx, ly in [(24, 28), (39, 30), (31, 20), (34, 40)]:
        c.circle(ox + lx, oy + ly, 4, P["warm_glow"])
        c.px(ox + lx, oy + ly, P["gold_hi"])

    # 7. fountain (128, 128, 64, 64) — Sparkling Gold Champagne Tower Fountain!
    ox, oy = 128, 128
    c.ellipse(ox + 32, oy + 54, 26, 9, P["shadow"])
    c.ellipse(ox + 32, oy + 44, 24, 12, P["gold1"])
    c.ellipse(ox + 32, oy + 41, 22, 10, P["cream"])
    c.ellipse(ox + 32, oy + 40, 18, 8, P["gold3"])
    # Tiered Champagne Glasses Pyramid!
    c.rect_outline(ox + 18, oy + 30, 28, 10, P["crystal2"], P["gold2"])
    c.rect_outline(ox + 22, oy + 20, 20, 10, P["crystal2"], P["gold2"])
    c.rect_outline(ox + 27, oy + 11, 10, 9, P["gold_hi"], P["gold2"])
    c.circle(ox + 32, oy + 10, 6, P["warm_glow"])
    c.px(ox + 32, oy + 9, P["white"])

    # 8. rsvp_desk (192, 128, 96, 64) — Marble Hotel Reception & Velvet Guestbook Desk!
    ox, oy = 192, 128
    c.rect(ox + 6, oy + 52, 84, 10, P["shadow"])
    c.rect_outline(ox + 8, oy + 24, 80, 32, P["marble_hi"], P["gold1"])
    c.rect(ox + 10, oy + 32, 76, 22, P["marble2"])
    c.rect(ox + 10, oy + 26, 76, 5, P["velvet2"])
    # Open Gold-Edged Guestbook + Quill
    c.rect_outline(ox + 32, oy + 16, 28, 16, P["white"], P["gold1"])
    c.rect(ox + 45, oy + 17, 2, 14, P["gold2"])
    c.line(ox + 58, oy + 22, ox + 65, oy + 10, P["gold3"])
    draw_floral_bouquet(c, ox + 18, oy + 22, 5)
    draw_floral_bouquet(c, ox + 78, oy + 22, 5)

    # 9. cinema_screen (288, 128, 112, 80) — Grand Ballroom LED Videotron Screen!
    ox, oy = 288, 128
    c.rect(ox + 8, oy + 70, 96, 8, P["shadow"])
    c.rect_outline(ox + 8, oy + 10, 96, 60, P["gold2"], P["gold1"])
    c.rect(ox + 12, oy + 14, 88, 50, P["night_sky"])
    c.rect(ox + 12, oy + 14, 8, 50, P["velvet2"])
    c.rect(ox + 92, oy + 14, 8, 50, P["velvet2"])
    c.circle(ox + 56, oy + 39, 12, P["warm_glow"])
    for i in range(9):
        c.rect(ox + 52 + i, oy + 33 + i // 2, 1, max(1, 13 - i), P["gold_hi"])

    # 10. spiritual_gazebo (400, 128, 112, 96) — Emerald & Gold Moorish Prayer Alcove!
    ox, oy = 400, 128
    c.ellipse(ox + 56, oy + 86, 48, 10, P["shadow"])
    c.rect_outline(ox + 12, oy + 68, 88, 20, P["marble_hi"], P["gold2"])
    c.rect_outline(ox + 16, oy + 34, 8, 46, P["marble_hi"], P["gold1"])
    c.rect_outline(ox + 88, oy + 34, 8, 46, P["marble_hi"], P["gold1"])
    c.ellipse(ox + 56, oy + 30, 44, 22, P["emerald1"])
    c.ellipse(ox + 56, oy + 28, 38, 18, P["emerald2"])
    c.rect_outline(ox + 10, oy + 28, 92, 8, P["gold2"], P["gold1"])
    c.circle(ox + 56, oy + 6, 4, P["gold_hi"])
    c.circle(ox + 56, oy + 52, 11, P["warm_glow"])
    c.rect_outline(ox + 51, oy + 46, 10, 12, P["gold3"], P["gold1"])
    c.rect_outline(ox + 46, oy + 62, 20, 14, P["parquet1"], P["gold2"])
    c.rect(ox + 48, oy + 60, 16, 6, P["white"])

    # 11. story_pedestal (0, 224, 64, 64) — Velvet & Gold Memory Book Pedestal
    ox, oy = 0, 224
    c.ellipse(ox + 32, oy + 54, 18, 6, P["shadow"])
    c.rect_outline(ox + 26, oy + 30, 12, 26, P["gold2"], P["gold1"])
    c.rect_outline(ox + 18, oy + 22, 28, 14, P["velvet2"], P["gold2"])
    c.rect(ox + 20, oy + 24, 24, 10, P["cream"])
    c.circle(ox + 32, oy + 14, 8, P["warm_glow"])
    c.px(ox + 32, oy + 14, P["gold_hi"])

    # 12. dresscode_stand (64, 224, 64, 64) — Gold Couture Frame Stand
    ox, oy = 64, 224
    c.ellipse(ox + 32, oy + 56, 20, 6, P["shadow"])
    c.rect_outline(ox + 16, oy + 14, 32, 34, P["gold2"], P["gold1"])
    c.rect(ox + 19, oy + 17, 26, 28, P["white"])
    for i, col in enumerate([P["wall2"], P["velvet2"], P["gold2"], P["cream2"]]):
        c.circle(ox + 22 + i * 6, oy + 27, 3, col)
    c.rect(ox + 22, oy + 36, 20, 2, P["gold1"])
    c.rect(ox + 20, oy + 48, 3, 9, P["gold1"])
    c.rect(ox + 41, oy + 48, 3, 9, P["gold1"])

    # 13. chair_white (128, 224, 32, 32) — Gold Chiavari Ballroom Chair with Burgundy Ribbon!
    ox, oy = 128, 224
    c.ellipse(ox + 16, oy + 27, 9, 3, P["shadow"])
    c.rect(ox + 9, oy + 20, 2, 8, P["gold1"])
    c.rect(ox + 21, oy + 20, 2, 8, P["gold1"])
    c.rect_outline(ox + 8, oy + 14, 16, 8, P["white"], P["gold2"])
    c.rect_outline(ox + 8, oy + 6, 16, 14, P["gold3"], P["gold1"])
    c.rect(ox + 11, oy + 9, 10, 8, P["cream"])
    c.rect(ox + 9, oy + 11, 14, 3, P["velvet2"])
    c.rect(ox + 14, oy + 10, 4, 5, P["velvet3"])

    # 14 & 15 side chairs
    c.rect_outline(160 + 10, 224 + 8, 12, 16, P["gold3"], P["gold1"])
    c.rect_outline(192 + 10, 224 + 8, 12, 16, P["gold3"], P["gold1"])

    # 16. flower_pillar (224, 224, 32, 48) — Gold Marble Floral Pedestal
    ox, oy = 224, 224
    c.ellipse(ox + 16, oy + 43, 10, 4, P["shadow"])
    c.rect_outline(ox + 9, oy + 38, 14, 6, P["gold2"], P["gold1"])
    c.rect_outline(ox + 11, oy + 18, 10, 20, P["marble_hi"], P["gold2"])
    draw_floral_bouquet(c, ox + 16, oy + 11, 8)

    # 17. lantern_post (256, 224, 32, 64) — Tall Golden Ballroom Candelabra!
    ox, oy = 256, 224
    c.ellipse(ox + 16, oy + 58, 8, 3, P["shadow"])
    c.rect(ox + 14, oy + 18, 4, 41, P["gold2"])
    c.rect(ox + 10, oy + 54, 12, 4, P["gold1"])
    c.rect(ox + 8, oy + 20, 16, 3, P["gold2"])
    for cx, cy in [(9, 13), (16, 9), (23, 13)]:
        c.circle(ox + cx, oy + cy, 6, P["warm_glow"])
        c.rect(ox + cx - 1, oy + cy, 2, 7, P["white"])
        c.px(ox + cx, oy + cy - 1, P["gold_hi"])

    # 18. signpost (288, 224, 32, 48) — Gold Ballroom Floor Directory Stand
    ox, oy = 288, 224
    c.ellipse(ox + 16, oy + 42, 8, 3, P["shadow"])
    c.rect(ox + 14, oy + 20, 4, 23, P["gold1"])
    c.rect_outline(ox + 4, oy + 7, 24, 15, P["wall2"], P["gold2"])
    c.rect(ox + 7, oy + 11, 18, 2, P["gold_hi"])
    c.rect(ox + 7, oy + 16, 14, 2, P["cream"])

    # 19. cake_table (320, 224, 64, 64) — Grand 5-Tier Ballroom Royal Wedding Cake!
    ox, oy = 320, 224
    c.ellipse(ox + 32, oy + 54, 22, 8, P["shadow"])
    c.ellipse(ox + 32, oy + 44, 20, 12, P["cream2"])
    c.ellipse(ox + 32, oy + 36, 20, 11, P["white"])
    c.rect_outline(ox + 18, oy + 28, 28, 9, P["white"], P["gold2"])
    c.rect_outline(ox + 21, oy + 20, 22, 9, P["white"], P["gold2"])
    c.rect_outline(ox + 24, oy + 13, 16, 8, P["white"], P["blush1"])
    c.rect_outline(ox + 27, oy + 7, 10, 7, P["white"], P["gold3"])
    c.circle(ox + 32, oy + 5, 3, P["gold_hi"])

    # 20. schedule_board (384, 224, 64, 64) — Ornate Gold Easel Welcome & Schedule Board
    ox, oy = 384, 224
    c.ellipse(ox + 32, oy + 56, 20, 6, P["shadow"])
    c.rect_outline(ox + 12, oy + 14, 40, 34, P["gold2"], P["gold1"])
    c.rect(ox + 15, oy + 17, 34, 28, P["wall2"])
    c.rect(ox + 18, oy + 21, 28, 3, P["gold_hi"])
    c.rect(ox + 18, oy + 27, 22, 2, P["cream"])
    c.rect(ox + 18, oy + 32, 26, 2, P["cream"])
    c.rect(ox + 18, oy + 37, 18, 2, P["blush2"])
    c.rect(ox + 18, oy + 48, 4, 10, P["gold1"])
    c.rect(ox + 42, oy + 48, 4, 10, P["gold1"])
    draw_floral_bouquet(c, ox + 15, oy + 15, 5)
    draw_floral_bouquet(c, ox + 49, oy + 15, 5)

    # 21. bush_rose (448, 224, 32, 32) — Potted Ballroom White Orchid Centerpiece
    ox, oy = 448, 224
    c.ellipse(ox + 16, oy + 26, 11, 4, P["shadow"])
    c.rect_outline(ox + 10, oy + 18, 12, 8, P["gold2"], P["gold1"])
    draw_floral_bouquet(c, ox + 16, oy + 14, 8)

    # 22. bench_garden (480, 224, 32, 32) — Royal Burgundy Velvet Sofa Bench!
    ox, oy = 480, 224
    c.ellipse(ox + 16, oy + 26, 13, 4, P["shadow"])
    c.rect_outline(ox + 3, oy + 9, 26, 9, P["velvet2"], P["gold2"])
    c.rect_outline(ox + 3, oy + 18, 26, 6, P["velvet3"], P["gold2"])
    c.rect(ox + 5, oy + 24, 3, 4, P["gold1"])
    c.rect(ox + 24, oy + 24, 3, 4, P["gold1"])

    # 23. photo_easel (128, 256, 32, 48) — Gold Ballroom Gallery Easel
    ox, oy = 128, 256
    c.ellipse(ox + 16, oy + 43, 10, 4, P["shadow"])
    c.line(ox + 9, oy + 42, ox + 16, oy + 8, P["gold1"])
    c.line(ox + 23, oy + 42, ox + 16, oy + 8, P["gold1"])
    c.rect_outline(ox + 6, oy + 12, 20, 22, P["gold3"], P["gold1"])
    c.rect(ox + 8, oy + 14, 16, 16, P["cream"])

    # 24. gift_chest (160, 256, 32, 32) — Gold Angpao Box
    ox, oy = 160, 256
    c.ellipse(ox + 16, oy + 27, 12, 4, P["shadow"])
    c.rect_outline(ox + 5, oy + 10, 22, 16, P["velvet2"], P["gold2"])
    c.rect(ox + 5, oy + 16, 22, 2, P["gold3"])
    c.rect(ox + 13, oy + 14, 6, 5, P["gold_hi"])

    # 25. table_buffet (192, 256, 64, 48) — Ballroom Grand Piano / VIP Banquet Table!
    ox, oy = 192, 256
    c.rect(ox + 4, oy + 38, 56, 8, P["shadow"])
    c.rect_outline(ox + 6, oy + 14, 52, 26, P["marble_hi"], P["gold2"])
    c.rect(ox + 8, oy + 22, 48, 16, P["cream"])
    c.rect(ox + 8, oy + 17, 48, 3, P["velvet2"])
    c.ellipse(ox + 18, oy + 14, 6, 3, P["gold3"])
    c.ellipse(ox + 32, oy + 13, 7, 4, P["blush2"])
    c.ellipse(ox + 46, oy + 14, 6, 3, P["gold3"])

    # 26. photobooth_tent (272, 288, 112, 96) — VIP Ballroom Starlight Glamour Photobooth!
    ox, oy = 272, 288
    c.rect(ox + 6, oy + 82, 100, 10, P["shadow"])
    c.rect_outline(ox + 8, oy + 72, 96, 14, P["velvet2"], P["gold2"])
    c.rect_outline(ox + 16, oy + 28, 80, 46, P["wall2"], P["gold2"])
    c.rect(ox + 20, oy + 32, 72, 40, P["night_sky"])
    # Starry LED curtain backdrop
    for sx, sy in [(28, 38), (44, 44), (66, 39), (80, 48), (36, 58), (74, 60)]:
        c.px(ox + sx, oy + sy, P["gold_hi"])
    c.rect(ox + 18, oy + 28, 10, 44, P["velvet2"])
    c.rect(ox + 84, oy + 28, 10, 44, P["velvet2"])
    # Illuminated Gold Ring Arch inside Booth
    c.ellipse(ox + 56, oy + 51, 20, 16, P["gold3"])
    c.ellipse(ox + 56, oy + 52, 17, 13, P["night_sky2"])
    # Top Gold Marquee Arch
    c.rect_outline(ox + 4, oy + 14, 104, 15, P["wall1"], P["gold2"])
    c.rect(ox + 8, oy + 18, 96, 7, P["velvet2"])
    c.rect_outline(ox + 40, oy + 2, 32, 16, P["gold1"], P["gold_hi"])
    c.rect(ox + 43, oy + 5, 26, 10, P["wall1"])
    c.circle(ox + 56, oy + 10, 4, P["crystal2"])
    c.circle(ox + 56, oy + 10, 2, P["white"])
    for lx in range(12, 102, 14):
        c.circle(ox + lx, oy + 28, 3, P["warm_glow"])
        c.px(ox + lx, oy + 28, P["gold_hi"])
    # Ring-Light Studio Camera on Tripod!
    c.line(ox + 84, oy + 86, ox + 90, oy + 66, P["gold1"])
    c.line(ox + 96, oy + 86, ox + 90, oy + 66, P["gold1"])
    c.circle(ox + 90, oy + 60, 7, P["warm_glow"])
    c.rect_outline(ox + 83, oy + 56, 14, 10, P["ink"], P["gold3"])
    c.circle(ox + 90, oy + 61, 3, P["crystal2"])
    # Velvet Props Box
    c.rect_outline(ox + 14, oy + 72, 16, 11, P["gold2"], P["gold1"])
    c.rect(ox + 16, oy + 68, 5, 4, P["velvet3"])
    c.rect(ox + 22, oy + 69, 5, 3, P["gold_hi"])

    c.save_png(os.path.join(OUT_DIR, "props-ballroom.png"))


if __name__ == "__main__":
    build_tileset()
    build_props()
    print("Generated Grand Ballroom pixel-art assets in:", OUT_DIR)
