#!/usr/bin/env python3
"""
Generate authentic 16-bit Harvest Moon-inspired pixel-art PNG assets
for the Qavya Wedding Garden RPG feature.

Uses only Python stdlib (zlib + struct) so it runs cleanly anywhere.
Outputs:
  - public/img/game/tileset-garden.png
  - public/img/game/sprites-characters.png
  - public/img/game/props-venue.png
  - public/img/game/assets-manifest.json
"""

import json
import math
import os
import struct
import zlib

OUT_DIR = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "public", "img", "game")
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
        x = int(x)
        y = int(y)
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
                d = ((xx - cx) / rx) ** 2 + ((yy - cy) / ry) ** 2
                if d <= 1.0:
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
            raw.append(0)  # filter type 0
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


# Cozy Harvest Moon: Friends of Mineral Town sunlit garden palette
P = {
    "grass1": hex_rgba("#76b852"),
    "grass2": hex_rgba("#68a846"),
    "grass3": hex_rgba("#87c761"),
    "grass4": hex_rgba("#589639"),
    "grass_dark": hex_rgba("#43782c"),
    "leaf1": hex_rgba("#3b7330"),
    "leaf2": hex_rgba("#4f8f3a"),
    "leaf3": hex_rgba("#6db048"),
    "leaf4": hex_rgba("#90cc5e"),
    "sakura1": hex_rgba("#d96c8a"),
    "sakura2": hex_rgba("#f095ad"),
    "sakura3": hex_rgba("#fbc4d2"),
    "sakura4": hex_rgba("#ffe7ee"),
    "stone1": hex_rgba("#dfd5c3"),
    "stone2": hex_rgba("#c9bba4"),
    "stone3": hex_rgba("#ab9b84"),
    "stone4": hex_rgba("#8c7c68"),
    "stone_hi": hex_rgba("#f3ece0"),
    "wood1": hex_rgba("#8c5838"),
    "wood2": hex_rgba("#a86e46"),
    "wood3": hex_rgba("#c68c5d"),
    "wood4": hex_rgba("#e0b182"),
    "wood_dark": hex_rgba("#5b3722"),
    "white": hex_rgba("#fffdf8"),
    "cream": hex_rgba("#f5ebd9"),
    "cream2": hex_rgba("#e5d5bc"),
    "cream3": hex_rgba("#cbb79a"),
    "gold1": hex_rgba("#c48b28"),
    "gold2": hex_rgba("#e8b84b"),
    "gold3": hex_rgba("#ffe07d"),
    "rose1": hex_rgba("#b8354e"),
    "rose2": hex_rgba("#e05872"),
    "rose3": hex_rgba("#ff91a7"),
    "carpet1": hex_rgba("#a82c42"),
    "carpet2": hex_rgba("#c43a53"),
    "carpet3": hex_rgba("#e05872"),
    "water1": hex_rgba("#3d92b8"),
    "water2": hex_rgba("#52acd1"),
    "water3": hex_rgba("#7bcbe8"),
    "water_hi": hex_rgba("#c7f0ff"),
    "shadow": (28, 34, 24, 95),
    "shadow_soft": (28, 34, 24, 55),
    "ink": hex_rgba("#2b211c"),
    "skin": hex_rgba("#ffdbbc"),
    "skin_sh": hex_rgba("#e5b590"),
    "hair_dark": hex_rgba("#38261e"),
    "hair_brown": hex_rgba("#6b442b"),
    "hair_hi": hex_rgba("#8f5d3c"),
    "suit_navy": hex_rgba("#2c3c5c"),
    "suit_navy2": hex_rgba("#405680"),
    "sage1": hex_rgba("#527556"),
    "sage2": hex_rgba("#6e9672"),
    "peach1": hex_rgba("#d97e74"),
    "peach2": hex_rgba("#f0a197"),
    "sky1": hex_rgba("#4e84b8"),
    "sky2": hex_rgba("#75a9d9"),
    "yellow": hex_rgba("#ffd84d"),
    "lavender": hex_rgba("#b48ae0"),
    "warm_glow": (255, 232, 140, 120),
}


def draw_grass_base(c, ox, oy, seed=0):
    c.rect(ox, oy, 32, 32, P["grass1"])
    # Subtle dappled Harvest Moon texture
    for y in range(0, 32, 2):
        for x in range(0, 32, 2):
            v = (x * 7 + y * 13 + seed * 19) % 29
            if v in (0, 5, 11):
                c.px(ox + x, oy + y, P["grass2"])
                c.px(ox + x + 1, oy + y, P["grass2"])
            elif v in (3, 17):
                c.px(ox + x, oy + y, P["grass3"])
    # Little grass tufts
    tufts = [((5 + seed * 5) % 26, (7 + seed * 7) % 24), ((18 + seed * 3) % 26, (21 + seed * 9) % 25)]
    for tx, ty in tufts:
        c.px(ox + tx, oy + ty, P["grass4"])
        c.px(ox + tx + 1, oy + ty - 1, P["grass3"])
        c.px(ox + tx + 2, oy + ty, P["grass4"])


def draw_flower(c, x, y, petal, center=None):
    center = center or P["yellow"]
    c.px(x, y + 2, P["grass_dark"])
    c.px(x - 1, y, petal)
    c.px(x + 1, y, petal)
    c.px(x, y - 1, petal)
    c.px(x, y + 1, petal)
    c.px(x, y, center)


def build_tileset():
    c = Canvas(256, 128)

    # (0,0) Grass A
    draw_grass_base(c, 0, 0, seed=1)

    # (1,0) Grass B
    draw_grass_base(c, 32, 0, seed=4)
    for tx, ty in [(8, 12), (22, 9), (14, 24)]:
        c.px(32 + tx, ty, P["grass4"])
        c.px(32 + tx + 1, ty - 1, P["grass3"])
        c.px(32 + tx + 2, ty, P["grass2"])

    # (2,0) Grass with white & yellow daisies
    draw_grass_base(c, 64, 0, seed=2)
    draw_flower(c, 64 + 7, 8, P["white"], P["yellow"])
    draw_flower(c, 64 + 22, 13, P["yellow"], P["white"])
    draw_flower(c, 64 + 13, 24, P["white"], P["gold2"])
    draw_flower(c, 64 + 26, 26, P["white"], P["yellow"])

    # (3,0) Grass with pink & lavender wildflowers
    draw_grass_base(c, 96, 0, seed=7)
    draw_flower(c, 96 + 8, 9, P["rose3"], P["yellow"])
    draw_flower(c, 96 + 21, 7, P["lavender"], P["white"])
    draw_flower(c, 96 + 15, 21, P["sakura2"], P["yellow"])
    draw_flower(c, 96 + 26, 24, P["rose3"], P["white"])

    # (4,0) Warm cobblestone garden path
    ox, oy = 128, 0
    c.rect(ox, oy, 32, 32, P["stone3"])
    stones = [
        (1, 1, 13, 9), (16, 1, 15, 8),
        (1, 12, 9, 9), (12, 11, 12, 10), (25, 11, 6, 10),
        (1, 23, 14, 8), (17, 23, 14, 8),
    ]
    for sx, sy, sw, sh in stones:
        c.rect(ox + sx, oy + sy, sw, sh, P["stone1"])
        c.rect(ox + sx, oy + sy, sw, 2, P["stone_hi"])
        c.rect(ox + sx, oy + sy + sh - 2, sw, 2, P["stone2"])
        c.px(ox + sx, oy + sy, P["stone3"])
        c.px(ox + sx + sw - 1, oy + sy + sh - 1, P["stone3"])

    # (5,0) Cobblestone path alt with tiny moss & petals
    ox, oy = 160, 0
    c.rect(ox, oy, 32, 32, P["stone3"])
    stones2 = [
        (1, 1, 10, 10), (13, 1, 18, 9),
        (1, 13, 15, 8), (18, 12, 13, 9),
        (1, 23, 11, 8), (14, 23, 17, 8),
    ]
    for sx, sy, sw, sh in stones2:
        c.rect(ox + sx, oy + sy, sw, sh, P["stone1"])
        c.rect(ox + sx, oy + sy, sw, 1, P["stone_hi"])
        c.rect(ox + sx, oy + sy + sh - 2, sw, 2, P["stone2"])
    # moss tufts & rose petals
    c.rect(ox + 11, oy + 10, 2, 2, P["grass2"])
    c.rect(ox + 26, oy + 21, 2, 2, P["grass3"])
    c.px(ox + 7, oy + 16, P["rose3"])
    c.px(ox + 8, oy + 17, P["rose2"])
    c.px(ox + 22, oy + 5, P["sakura2"])

    # (6,0) Red/Rose wedding aisle carpet with gold trim & scattered petals
    ox, oy = 192, 0
    c.rect(ox, oy, 32, 32, P["carpet2"])
    c.rect(ox, oy, 3, 32, P["gold2"])
    c.rect(ox + 29, oy, 3, 32, P["gold2"])
    c.rect(ox + 3, oy, 1, 32, P["gold3"])
    c.rect(ox + 28, oy, 1, 32, P["gold3"])
    c.rect(ox + 4, oy, 1, 32, P["carpet1"])
    c.rect(ox + 27, oy, 1, 32, P["carpet1"])
    # Subtle damask pattern
    for yy in range(4, 32, 8):
        c.px(ox + 16, oy + yy, P["carpet3"])
        c.px(ox + 15, oy + yy + 1, P["carpet3"])
        c.px(ox + 17, oy + yy + 1, P["carpet3"])
        c.px(ox + 16, oy + yy + 2, P["carpet3"])
    # Rose petals
    for px_, py_ in [(8, 7), (22, 15), (11, 24), (24, 27)]:
        c.px(ox + px_, oy + py_, P["white"])
        c.px(ox + px_ + 1, oy + py_, P["sakura3"])

    # (7,0) Warm wooden boardwalk / gallery deck
    ox, oy = 224, 0
    c.rect(ox, oy, 32, 32, P["wood3"])
    for py_ in range(0, 32, 8):
        c.rect(ox, oy + py_, 32, 1, P["wood_dark"])
        c.rect(ox, oy + py_ + 1, 32, 1, P["wood4"])
        c.rect(ox, oy + py_ + 6, 32, 2, P["wood2"])
        # Plank joints & nails
        jx = 10 if (py_ // 8) % 2 == 0 else 22
        c.rect(ox + jx, oy + py_, 1, 8, P["wood_dark"])
        c.px(ox + jx - 2, oy + py_ + 3, P["wood1"])
        c.px(ox + jx + 2, oy + py_ + 3, P["wood1"])

    # (0,1) Pond Water frame 0
    ox, oy = 0, 32
    c.rect(ox, oy, 32, 32, P["water1"])
    for y in range(2, 30, 6):
        c.rect(ox + ((y * 3) % 18) + 2, oy + y, 9, 2, P["water2"])
        c.rect(ox + ((y * 3) % 18) + 4, oy + y, 4, 1, P["water3"])
    c.rect(ox + 6, oy + 7, 3, 1, P["water_hi"])
    c.rect(ox + 21, oy + 20, 4, 1, P["water_hi"])

    # (1,1) Pond Water frame 1
    ox, oy = 32, 32
    c.rect(ox, oy, 32, 32, P["water1"])
    for y in range(4, 30, 6):
        c.rect(ox + ((y * 5 + 7) % 18) + 2, oy + y, 9, 2, P["water2"])
        c.rect(ox + ((y * 5 + 7) % 18) + 5, oy + y, 4, 1, P["water3"])
    c.rect(ox + 15, oy + 10, 4, 1, P["water_hi"])
    c.rect(ox + 7, oy + 24, 3, 1, P["water_hi"])

    # (2,1) Water with lilypad & pink lotus
    ox, oy = 64, 32
    c.rect(ox, oy, 32, 32, P["water1"])
    c.rect(ox + 3, oy + 5, 8, 2, P["water2"])
    c.rect(ox + 20, oy + 25, 8, 2, P["water2"])
    c.ellipse(ox + 16, oy + 17, 9, 7, P["leaf1"])
    c.ellipse(ox + 16, oy + 16, 8, 6, P["leaf3"])
    c.ellipse(ox + 14, oy + 15, 4, 3, P["leaf4"])
    c.rect(ox + 21, oy + 16, 5, 2, P["water1"])  # notch
    # Pink lotus flower
    c.ellipse(ox + 15, oy + 14, 4, 3, P["sakura2"])
    c.ellipse(ox + 15, oy + 13, 2, 2, P["sakura4"])
    c.px(ox + 15, oy + 13, P["yellow"])

    # (3,1) Wooden garden bridge tile
    ox, oy = 96, 32
    c.rect(ox, oy, 32, 32, P["wood2"])
    for x in range(0, 32, 6):
        c.rect(ox + x, oy + 4, 5, 24, P["wood3"])
        c.rect(ox + x, oy + 4, 1, 24, P["wood4"])
        c.rect(ox + x + 5, oy + 4, 1, 24, P["wood_dark"])
    # Bridge top & bottom handrails
    c.rect(ox, oy + 1, 32, 4, P["wood1"])
    c.rect(ox, oy + 1, 32, 2, P["wood4"])
    c.rect(ox, oy + 27, 32, 4, P["wood1"])
    c.rect(ox, oy + 27, 32, 2, P["wood4"])

    # (4,1) Stone terrace / pelaminan platform tile
    ox, oy = 128, 32
    c.rect(ox, oy, 32, 32, P["cream2"])
    c.rect_outline(ox + 1, oy + 1, 14, 14, P["cream"], P["cream3"])
    c.rect_outline(ox + 17, oy + 1, 14, 14, P["cream"], P["cream3"])
    c.rect_outline(ox + 1, oy + 17, 14, 14, P["cream"], P["cream3"])
    c.rect_outline(ox + 17, oy + 17, 14, 14, P["cream"], P["cream3"])
    c.px(ox + 2, oy + 2, P["white"])
    c.px(ox + 18, oy + 18, P["white"])

    # (5,1) Lush garden hedge block
    ox, oy = 160, 32
    c.rect(ox, oy, 32, 32, P["grass_dark"])
    c.rect(ox + 1, oy + 2, 30, 26, P["leaf1"])
    c.rect(ox + 2, oy + 2, 28, 18, P["leaf2"])
    for cx, cy, r in [(7, 9, 6), (16, 7, 7), (25, 10, 6), (11, 17, 6), (22, 17, 6)]:
        c.circle(ox + cx, oy + cy, r, P["leaf3"])
        c.circle(ox + cx - 1, oy + cy - 2, max(2, r - 3), P["leaf4"])
    # Tiny hedge blossoms
    draw_flower(c, ox + 9, oy + 10, P["white"], P["yellow"])
    draw_flower(c, ox + 23, oy + 13, P["sakura3"], P["yellow"])

    # (6,1) White wooden garden fence horizontal
    ox, oy = 192, 32
    draw_grass_base(c, ox, oy, seed=3)
    c.rect(ox, oy + 19, 32, 4, P["shadow_soft"])
    c.rect(ox, oy + 11, 32, 3, P["cream2"])
    c.rect(ox, oy + 11, 32, 1, P["white"])
    c.rect(ox, oy + 18, 32, 3, P["cream2"])
    for px_ in (3, 13, 23):
        c.rect_outline(ox + px_, oy + 5, 6, 18, P["white"], P["cream3"])
        c.rect(ox + px_ + 1, oy + 4, 4, 2, P["white"])

    # (7,1) White wooden garden fence vertical
    ox, oy = 224, 32
    draw_grass_base(c, ox, oy, seed=5)
    c.rect(ox + 13, oy, 7, 32, P["cream2"])
    c.rect(ox + 14, oy, 4, 32, P["white"])
    c.rect_outline(ox + 11, oy + 4, 10, 10, P["white"], P["cream3"])
    c.rect_outline(ox + 11, oy + 20, 10, 10, P["white"], P["cream3"])

    # (0,2) Carpet horizontal runner
    ox, oy = 0, 64
    c.rect(ox, oy, 32, 32, P["carpet2"])
    c.rect(ox, oy, 32, 3, P["gold2"])
    c.rect(ox, oy + 29, 32, 3, P["gold2"])
    c.rect(ox, oy + 3, 32, 1, P["gold3"])
    c.rect(ox, oy + 28, 32, 1, P["gold3"])

    # (1,2) Carpet fringe end
    ox, oy = 32, 64
    draw_grass_base(c, ox, oy, seed=9)
    c.rect(ox, oy, 32, 24, P["carpet2"])
    c.rect(ox, oy, 3, 24, P["gold2"])
    c.rect(ox + 29, oy, 3, 24, P["gold2"])
    c.rect(ox, oy + 21, 32, 3, P["gold2"])
    for fx in range(1, 31, 3):
        c.rect(ox + fx, oy + 24, 2, 4, P["gold3"])

    # (2,2) Altar carpet gold heart medallion
    ox, oy = 64, 64
    c.rect(ox, oy, 32, 32, P["carpet2"])
    c.rect_outline(ox + 2, oy + 2, 28, 28, P["carpet1"], P["gold2"])
    c.circle(ox + 13, oy + 13, 4, P["gold3"])
    c.circle(ox + 19, oy + 13, 4, P["gold3"])
    for dy in range(0, 9):
        w_ = max(1, 9 - dy)
        c.rect(ox + 16 - w_ // 2, oy + 14 + dy, w_, 1, P["gold2"])

    # (3,2) Flowerbed box (roses)
    ox, oy = 96, 64
    draw_grass_base(c, ox, oy, seed=6)
    c.rect_outline(ox + 2, oy + 4, 28, 24, P["wood1"], P["wood_dark"])
    c.rect(ox + 4, oy + 6, 24, 20, P["leaf1"])
    for cx, cy in [(9, 12), (16, 10), (23, 13), (11, 20), (20, 20)]:
        c.circle(ox + cx, oy + cy, 4, P["leaf3"])
        draw_flower(c, ox + cx, oy + cy - 1, P["rose2"], P["rose3"])

    # (4,2) Flowerbed box (white & gold)
    ox, oy = 128, 64
    draw_grass_base(c, ox, oy, seed=8)
    c.rect_outline(ox + 2, oy + 4, 28, 24, P["cream2"], P["cream3"])
    c.rect(ox + 4, oy + 6, 24, 20, P["leaf2"])
    for cx, cy in [(9, 12), (16, 11), (23, 12), (12, 20), (21, 20)]:
        c.circle(ox + cx, oy + cy, 4, P["leaf3"])
        draw_flower(c, ox + cx, oy + cy - 1, P["white"], P["gold2"])

    # (5,2) Stepping stone on grass
    ox, oy = 160, 64
    draw_grass_base(c, ox, oy, seed=10)
    c.ellipse(ox + 16, oy + 17, 10, 7, P["stone3"])
    c.ellipse(ox + 16, oy + 15, 9, 6, P["stone1"])
    c.ellipse(ox + 14, oy + 13, 4, 2, P["stone_hi"])

    # (6,2) Sunlit warm wooden floor tile (indoor/gazebo)
    ox, oy = 192, 64
    c.rect(ox, oy, 32, 32, P["cream"])
    c.rect(ox + 2, oy + 2, 28, 28, P["white"])
    c.rect_outline(ox + 4, oy + 4, 24, 24, P["cream"], P["gold2"])

    # (7,2) Soft shadow ellipse
    ox, oy = 224, 64
    c.ellipse(ox + 16, oy + 18, 12, 6, P["shadow"])

    # Row 3: Particles & Icons (32x32)
    # (0,3) Sakura petal A
    c.ellipse(16, 96 + 16, 4, 2, P["sakura2"])
    c.px(15, 96 + 15, P["sakura4"])
    # (1,3) Rose petal B
    c.ellipse(32 + 16, 96 + 16, 3, 4, P["rose3"])
    c.px(32 + 16, 96 + 14, P["white"])
    # (2,3) Butterfly open
    ox, oy = 64, 96
    c.ellipse(ox + 11, oy + 14, 5, 4, P["gold2"])
    c.ellipse(ox + 21, oy + 14, 5, 4, P["gold2"])
    c.ellipse(ox + 12, oy + 19, 3, 3, P["gold3"])
    c.ellipse(ox + 20, oy + 19, 3, 3, P["gold3"])
    c.rect(ox + 15, oy + 12, 2, 10, P["ink"])
    # (3,3) Butterfly closed
    ox, oy = 96, 96
    c.ellipse(ox + 14, oy + 15, 2, 5, P["gold2"])
    c.ellipse(ox + 18, oy + 15, 2, 5, P["gold3"])
    c.rect(ox + 15, oy + 12, 2, 10, P["ink"])
    # (4,3) Pixel Heart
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
                c.rect(ox + 6 + rx * 2, oy + 8 + ry * 2, 2, 2, P["rose2"])
    c.rect(ox + 10, oy + 10, 2, 2, P["white"])
    # (5,3) Golden Sparkle
    ox, oy = 160, 96
    c.rect(ox + 15, oy + 6, 2, 20, P["gold3"])
    c.rect(ox + 6, oy + 15, 20, 2, P["gold3"])
    c.rect(ox + 13, oy + 13, 6, 6, P["white"])
    # (6,3) Exclamation prompt bubble
    ox, oy = 192, 96
    c.ellipse(ox + 16, oy + 14, 11, 10, P["ink"])
    c.ellipse(ox + 16, oy + 14, 9, 8, P["cream"])
    c.rect(ox + 14, oy + 22, 4, 4, P["cream"])
    c.rect(ox + 15, oy + 8, 2, 7, P["rose1"])
    c.rect(ox + 15, oy + 17, 2, 2, P["rose1"])
    # (7,3) Warm fairy orb
    ox, oy = 224, 96
    c.circle(ox + 16, oy + 16, 10, (255, 224, 125, 55))
    c.circle(ox + 16, oy + 16, 5, (255, 232, 150, 140))
    c.circle(ox + 16, oy + 16, 2, P["white"])

    c.save_png(os.path.join(OUT_DIR, "tileset-garden.png"))


def draw_chibi_char(c, ox, oy, direction, frame, hair, outfit1, outfit2, accent, is_female=False, is_bride=False, is_groom=False, sitting=False):
    """Draw a charming 16-bit Harvest Moon chibi sprite inside 32x32 cell."""
    bob = -1 if frame in (1, 3) else 0
    step = 1 if frame == 1 else (-1 if frame == 3 else 0)
    if sitting:
        bob = -1 if frame == 1 else 0
        step = 0

    # Ground shadow
    if not sitting:
        c.ellipse(ox + 16, oy + 28, 8, 3, P["shadow"])

    # Legs / shoes
    if not sitting:
        ly = oy + 24 + (0 if step == 0 else (1 if step > 0 else -1))
        ry = oy + 24 + (0 if step == 0 else (-1 if step > 0 else 1))
        if is_bride or is_female:
            c.rect(ox + 12, ly, 3, 4, P["wood_dark"])
            c.rect(ox + 17, ry, 3, 4, P["wood_dark"])
        else:
            c.rect(ox + 12, ly, 3, 4, P["ink"])
            c.rect(ox + 17, ry, 3, 4, P["ink"])

    # Body / Dress / Suit
    by = oy + 16 + bob
    if is_bride:
        # Flowing ivory wedding gown
        c.ellipse(ox + 16, by + 7, 8, 5, P["cream2"])
        c.ellipse(ox + 16, by + 6, 7, 4, P["white"])
        c.rect_outline(ox + 11, by, 10, 7, P["white"], P["cream3"])
        c.rect(ox + 12, by + 4, 8, 1, P["gold2"])
        # Bouquet in front
        if direction == "down":
            c.circle(ox + 16, by + 5, 3, P["leaf3"])
            c.px(ox + 15, by + 4, P["rose2"])
            c.px(ox + 17, by + 4, P["sakura3"])
            c.px(ox + 16, by + 5, P["white"])
    elif is_female:
        # Kebaya / garden dress
        c.rect_outline(ox + 10, by + 5, 12, 5, outfit1, P["ink"])
        c.rect(ox + 11, by + 5, 10, 4, outfit2)
        c.rect_outline(ox + 11, by, 10, 6, outfit1, P["ink"])
        c.rect(ox + 13, by + 1, 6, 4, outfit2)
        c.rect(ox + 12, by + 5, 8, 1, accent)
    else:
        # Suit / Batik
        c.rect_outline(ox + 11, by, 10, 9, outfit1, P["ink"])
        c.rect(ox + 12, by + 1, 8, 7, outfit2)
        if direction == "down":
            c.rect(ox + 15, by + 1, 2, 5, P["white"])
            c.rect(ox + 15, by + 2, 2, 2, accent)
        if is_groom:
            c.px(ox + 13, by + 3, P["rose2"])  # boutonniere

    # Arms
    ay = by + 1
    if direction == "left":
        c.rect(ox + 14 + step, ay + 1, 3, 5, outfit1)
        c.rect(ox + 14 + step, ay + 5, 3, 2, P["skin"])
    elif direction == "right":
        c.rect(ox + 15 - step, ay + 1, 3, 5, outfit1)
        c.rect(ox + 15 - step, ay + 5, 3, 2, P["skin"])
    else:
        c.rect(ox + 9, ay + (1 if step > 0 else 0), 2, 5, outfit1)
        c.rect(ox + 9, ay + 5 + (1 if step > 0 else 0), 2, 2, P["skin"])
        c.rect(ox + 21, ay + (1 if step < 0 else 0), 2, 5, outfit1)
        c.rect(ox + 21, ay + 5 + (1 if step < 0 else 0), 2, 2, P["skin"])

    # Head (classic Harvest Moon rounded cute chibi head)
    hy = oy + 5 + bob
    # Bride veil behind head
    if is_bride:
        c.ellipse(ox + 16, hy + 8, 9, 8, (255, 253, 248, 225))
        c.ellipse(ox + 16, hy + 9, 8, 7, P["cream"])
        c.ellipse(ox + 16, hy + 8, 7, 6, P["white"])

    c.rect_outline(ox + 10, hy + 2, 12, 10, P["skin"], P["ink"])
    # Round bottom chin corners
    c.px(ox + 10, hy + 11, (0, 0, 0, 0))
    c.px(ox + 21, hy + 11, (0, 0, 0, 0))
    c.px(ox + 11, hy + 11, P["ink"])
    c.px(ox + 20, hy + 11, P["ink"])
    c.rect(ox + 11, hy + 10, 10, 1, P["skin_sh"])

    # Rounded Hair cap
    c.rect_outline(ox + 10, hy, 12, 5, hair, P["ink"])
    c.rect(ox + 9, hy + 1, 14, 4, hair)
    c.px(ox + 9, hy + 1, P["ink"])
    c.px(ox + 22, hy + 1, P["ink"])
    c.rect(ox + 11, hy + 1, 8, 2, P["hair_hi"] if hair == P["hair_brown"] else hair)

    if direction == "up":
        c.rect(ox + 10, hy + 3, 12, 8, hair)
        if is_female or is_bride:
            c.rect(ox + 9, hy + 5, 14, 8, hair)
    elif direction == "left":
        c.rect(ox + 14, hy + 3, 8, 8, hair)
        c.rect(ox + 12, hy + 6, 2, 3, P["ink"])  # eye
        c.px(ox + 12, hy + 6, P["white"])
        c.px(ox + 11, hy + 9, P["sakura2"])  # blush
    elif direction == "right":
        c.rect(ox + 10, hy + 3, 8, 8, hair)
        c.rect(ox + 18, hy + 6, 2, 3, P["ink"])  # eye
        c.px(ox + 19, hy + 6, P["white"])
        c.px(ox + 20, hy + 9, P["sakura2"])  # blush
    else:
        # Facing down
        c.rect(ox + 10, hy + 3, 2, 5, hair)
        c.rect(ox + 20, hy + 3, 2, 5, hair)
        if is_female or is_bride:
            c.rect(ox + 9, hy + 5, 2, 8, hair)
            c.rect(ox + 21, hy + 5, 2, 8, hair)
        # Sparkling Harvest Moon eyes
        c.rect(ox + 12, hy + 6, 2, 3, P["ink"])
        c.rect(ox + 18, hy + 6, 2, 3, P["ink"])
        c.px(ox + 12, hy + 6, P["white"])
        c.px(ox + 18, hy + 6, P["white"])
        # Rosy cheeks
        c.px(ox + 11, hy + 9, P["sakura2"])
        c.px(ox + 20, hy + 9, P["sakura2"])

    # Tiara / crown for bride, flower hairpin for female guest
    if is_bride:
        c.rect(ox + 12, hy - 1, 8, 2, P["gold3"])
        c.px(ox + 15, hy - 2, P["white"])
        c.px(ox + 16, hy - 2, P["rose2"])
    elif is_female:
        c.px(ox + 20, hy + 2, P["sakura3"])
        c.px(ox + 21, hy + 2, P["yellow"])
    elif is_groom:
        # Sleek hair shine
        c.rect(ox + 12, hy + 1, 6, 1, P["wood3"])


def build_characters():
    c = Canvas(256, 256)

    # Row 0-1: Player Male (Warm Batik/Sage Suit)
    for f in range(4):
        draw_chibi_char(c, f * 32, 0, "down", f, P["hair_dark"], P["sage1"], P["sage2"], P["gold2"])
        draw_chibi_char(c, (4 + f) * 32, 0, "up", f, P["hair_dark"], P["sage1"], P["sage2"], P["gold2"])
        draw_chibi_char(c, f * 32, 32, "left", f, P["hair_dark"], P["sage1"], P["sage2"], P["gold2"])
        draw_chibi_char(c, (4 + f) * 32, 32, "right", f, P["hair_dark"], P["sage1"], P["sage2"], P["gold2"])

    # Row 2-3: Player Female (Warm Peach/Blush Kebaya)
    for f in range(4):
        draw_chibi_char(c, f * 32, 64, "down", f, P["hair_brown"], P["peach1"], P["peach2"], P["gold3"], is_female=True)
        draw_chibi_char(c, (4 + f) * 32, 64, "up", f, P["hair_brown"], P["peach1"], P["peach2"], P["gold3"], is_female=True)
        draw_chibi_char(c, f * 32, 96, "left", f, P["hair_brown"], P["peach1"], P["peach2"], P["gold3"], is_female=True)
        draw_chibi_char(c, (4 + f) * 32, 96, "right", f, P["hair_brown"], P["peach1"], P["peach2"], P["gold3"], is_female=True)

    # Row 4: Groom (cols 0..3) & Bride (cols 4..7)
    for f in range(4):
        draw_chibi_char(c, f * 32, 128, "down", f % 2, P["hair_dark"], P["cream3"], P["cream"], P["gold2"], is_groom=True)
        draw_chibi_char(c, (4 + f) * 32, 128, "down", f % 2, P["hair_brown"], P["cream2"], P["white"], P["gold3"], is_female=True, is_bride=True)

    # Row 5: Standing NPCs (Greeter, Guest A, Guest B, Guest C)
    for f in range(2):
        draw_chibi_char(c, f * 32, 160, "down", f, P["hair_brown"], P["wood1"], P["wood3"], P["gold3"], is_female=True)
        draw_chibi_char(c, (2 + f) * 32, 160, "down", f, P["hair_dark"], P["sage1"], P["sage2"], P["cream"])
        draw_chibi_char(c, (4 + f) * 32, 160, "down", f, P["hair_dark"], P["sakura1"], P["sakura2"], P["gold3"], is_female=True)
        draw_chibi_char(c, (6 + f) * 32, 160, "down", f, P["hair_brown"], P["suit_navy"], P["suit_navy2"], P["gold2"])

    # Row 6: Seated NPCs (facing up toward Pelaminan!)
    for f in range(2):
        draw_chibi_char(c, f * 32, 192, "up", f, P["hair_dark"], P["sage1"], P["sage2"], P["gold2"], sitting=True)
        draw_chibi_char(c, (2 + f) * 32, 192, "up", f, P["hair_brown"], P["peach1"], P["peach2"], P["gold3"], is_female=True, sitting=True)
        draw_chibi_char(c, (4 + f) * 32, 192, "up", f, P["hair_dark"], P["gold1"], P["gold2"], P["cream"], sitting=True)
        draw_chibi_char(c, (6 + f) * 32, 192, "up", f, P["hair_brown"], P["sky1"], P["sky2"], P["white"], is_female=True, sitting=True)

    # Row 7: Receptionist, Photographer, Gift Host, Cute Garden Shiba/Cat Mascot
    for f in range(2):
        draw_chibi_char(c, f * 32, 224, "down", f, P["hair_dark"], P["rose1"], P["rose2"], P["gold3"], is_female=True)
        draw_chibi_char(c, (2 + f) * 32, 224, "down", f, P["hair_dark"], P["suit_navy"], P["suit_navy2"], P["white"])
        # Camera on photographer
        c.rect_outline((2 + f) * 32 + 12, 224 + 19, 8, 5, P["ink"], P["cream"])
        c.rect((2 + f) * 32 + 15, 224 + 20, 2, 2, P["water3"])
        draw_chibi_char(c, (4 + f) * 32, 224, "down", f, P["hair_brown"], P["gold1"], P["gold2"], P["rose2"], is_female=True)

    # Cute Harvest Moon Puppy/Cat mascot (cols 6..7)
    for f in range(2):
        ox, oy = (6 + f) * 32, 224
        c.ellipse(ox + 16, oy + 26, 7, 3, P["shadow"])
        # Body
        c.ellipse(ox + 16, oy + 21, 6, 4, P["wood4"])
        c.ellipse(ox + 16, oy + 22, 4, 3, P["white"])
        # Tail wag
        c.rect(ox + 21, oy + (17 if f == 0 else 19), 3, 2, P["wood3"])
        # Head
        c.circle(ox + 14, oy + 15, 5, P["wood4"])
        c.rect(ox + 10, oy + 9, 3, 4, P["wood2"])  # ear L
        c.rect(ox + 16, oy + 9, 3, 4, P["wood2"])  # ear R
        c.px(ox + 12, oy + 15, P["ink"])
        c.px(ox + 16, oy + 15, P["ink"])
        c.px(ox + 14, oy + 17, P["ink"])
        # Red wedding bow tie!
        c.rect(ox + 12, oy + 19, 5, 2, P["rose2"])

    c.save_png(os.path.join(OUT_DIR, "sprites-characters.png"))


def draw_flower_cluster(c, cx, cy, r=7):
    c.circle(cx, cy, r, P["leaf2"])
    c.circle(cx - 2, cy - 1, max(2, r - 2), P["leaf3"])
    for dx, dy, col in [(-3, -2, P["rose2"]), (2, -2, P["sakura3"]), (0, 1, P["white"]), (3, 2, P["rose3"]), (-2, 2, P["gold3"])]:
        if abs(dx) <= r and abs(dy) <= r:
            c.circle(cx + dx, cy + dy, 2, col)


def build_props():
    c = Canvas(512, 384)
    manifest = {}

    # 1. pelaminan_gazebo (0, 0, 160, 128)
    ox, oy = 0, 0
    manifest["pelaminan_gazebo"] = [ox, oy, 160, 128]
    # Raised terrace shadow & steps
    c.rect(ox + 6, oy + 102, 148, 22, P["shadow"])
    c.rect_outline(ox + 8, oy + 84, 144, 34, P["cream"], P["cream3"])
    c.rect(ox + 10, oy + 86, 140, 28, P["white"])
    c.rect_outline(ox + 44, oy + 114, 72, 10, P["cream2"], P["cream3"])
    c.rect(ox + 56, oy + 86, 48, 36, P["carpet2"])
    c.rect(ox + 56, oy + 86, 3, 36, P["gold2"])
    c.rect(ox + 101, oy + 86, 3, 36, P["gold2"])
    # Back floral hedge backdrop
    c.rect_outline(ox + 22, oy + 42, 116, 44, P["leaf1"], P["grass_dark"])
    for x in range(28, 134, 12):
        c.circle(ox + x, oy + 52, 8, P["leaf2"])
        c.circle(ox + x, oy + 66, 8, P["leaf3"])
    # Draped sheer white wedding curtains on sides
    c.rect_outline(ox + 18, oy + 32, 18, 56, P["white"], P["cream3"])
    c.rect_outline(ox + 124, oy + 32, 18, 56, P["white"], P["cream3"])
    c.rect(ox + 22, oy + 58, 10, 4, P["rose2"])  # curtain tieback
    c.rect(ox + 128, oy + 58, 10, 4, P["rose2"])
    # Wooden white pillars
    for px_ in (14, 36, 116, 138):
        c.rect_outline(ox + px_, oy + 26, 8, 68, P["white"], P["cream3"])
        c.rect(ox + px_ + 1, oy + 26, 2, 66, P["cream"])
    # Ornamental Gazebo Roof (Harvest Moon cozy gabled floral canopy)
    for i in range(26):
        w_ = 152 - i * 4
        x_ = ox + 4 + i * 2
        col = P["cream"] if i % 4 < 2 else P["white"]
        c.rect(x_, oy + 28 - i, w_, 2, col)
        c.px(x_, oy + 28 - i, P["gold1"])
        c.px(x_ + w_ - 1, oy + 28 - i, P["gold1"])
    c.rect_outline(ox + 8, oy + 26, 144, 8, P["white"], P["gold1"])
    c.rect(ox + 10, oy + 29, 140, 2, P["gold2"])
    # Gold finial heart at roof peak
    c.circle(ox + 80, oy + 4, 4, P["gold2"])
    c.circle(ox + 80, oy + 3, 2, P["gold3"])
    # Luxurious floral garlands along roof beam & arch
    for fx in range(20, 145, 14):
        draw_flower_cluster(c, ox + fx, oy + 33, 6)
    # Center golden arch behind couple
    c.ellipse(ox + 80, oy + 64, 28, 22, P["gold2"])
    c.ellipse(ox + 80, oy + 65, 25, 19, P["cream"])
    # Warm fairy lights strung across canopy
    for lx in range(22, 140, 12):
        ly = oy + 39 + int(math.sin((lx - 22) * 0.08) * 3)
        c.circle(ox + lx, ly, 3, P["warm_glow"])
        c.px(ox + lx, ly, P["gold3"])
    # Cute loveseat bench for bride & groom
    c.rect_outline(ox + 58, oy + 72, 44, 14, P["cream"], P["gold1"])
    c.rect(ox + 60, oy + 74, 40, 8, P["white"])

    # 2. entrance_arch (160, 0, 96, 96)
    ox, oy = 160, 0
    manifest["entrance_arch"] = [ox, oy, 96, 96]
    c.ellipse(ox + 14, oy + 88, 10, 4, P["shadow"])
    c.ellipse(ox + 82, oy + 88, 10, 4, P["shadow"])
    # Left & right white lattice pillars
    c.rect_outline(ox + 8, oy + 24, 12, 66, P["white"], P["cream3"])
    c.rect_outline(ox + 76, oy + 24, 12, 66, P["white"], P["cream3"])
    # Curved top arch
    for ang in range(0, 181, 3):
        rad = math.radians(ang)
        ax = ox + 48 + math.cos(rad) * 36
        ay = oy + 34 - math.sin(rad) * 24
        c.circle(ax, ay, 5, P["white"])
        c.circle(ax, ay - 1, 3, P["cream"])
    for ang in range(10, 175, 22):
        rad = math.radians(ang)
        ax = ox + 48 + math.cos(rad) * 36
        ay = oy + 34 - math.sin(rad) * 24
        draw_flower_cluster(c, int(ax), int(ay), 6)
    # Hanging welcome lanterns
    c.rect_outline(ox + 19, oy + 38, 6, 8, P["gold3"], P["gold1"])
    c.rect_outline(ox + 71, oy + 38, 6, 8, P["gold3"], P["gold1"])
    c.circle(ox + 22, oy + 42, 6, P["warm_glow"])
    c.circle(ox + 74, oy + 42, 6, P["warm_glow"])

    # 3. gallery_board (256, 0, 128, 96)
    ox, oy = 256, 0
    manifest["gallery_board"] = [ox, oy, 128, 96]
    c.rect(ox + 6, oy + 82, 116, 10, P["shadow"])
    # Wooden posts & awning roof
    c.rect_outline(ox + 8, oy + 16, 8, 72, P["wood2"], P["wood_dark"])
    c.rect_outline(ox + 112, oy + 16, 8, 72, P["wood2"], P["wood_dark"])
    # Slanted cozy wooden roof
    c.rect_outline(ox + 2, oy + 4, 124, 16, P["wood1"], P["wood_dark"])
    for rx in range(6, 122, 12):
        c.rect(ox + rx, oy + 6, 6, 12, P["wood2"])
    c.rect(ox + 4, oy + 18, 120, 3, P["gold2"])
    # Display board backing
    c.rect_outline(ox + 14, oy + 24, 100, 50, P["wood3"], P["wood_dark"])
    c.rect(ox + 16, oy + 26, 96, 46, P["cream2"])
    # 3 Framed Photo Slots (gold/wood frames!)
    for idx, fx in enumerate((21, 51, 81)):
        c.rect_outline(ox + fx, oy + 32, 26, 32, P["white"], P["wood1"])
        c.rect(ox + fx + 2, oy + 34, 22, 24, P["sky2"] if idx % 2 == 0 else P["sakura3"])
        # Cute mini mountain/sunset silhouette default inside frame
        c.circle(ox + fx + 18, oy + 40, 3, P["gold3"])
        c.rect(ox + fx + 2, oy + 50, 22, 8, P["grass2"])
        c.rect(ox + fx + 9, oy + 44, 3, 7, P["ink"])
        c.rect(ox + fx + 13, oy + 44, 3, 7, P["white"])
    # Fairy lights & floral corners
    for lx in range(18, 114, 16):
        c.circle(ox + lx, oy + 23, 3, P["warm_glow"])
        c.px(ox + lx, oy + 23, P["gold3"])
    draw_flower_cluster(c, ox + 12, oy + 20, 5)
    draw_flower_cluster(c, ox + 116, oy + 20, 5)

    # 4. gift_pavilion (384, 0, 128, 96) — Tempat Donasi & Kado!
    ox, oy = 384, 0
    manifest["gift_pavilion"] = [ox, oy, 128, 96]
    c.rect(ox + 8, oy + 82, 112, 10, P["shadow"])
    # Festive striped pavilion canopy (cream & rose-gold!)
    for i in range(18):
        x_ = ox + 4 + i // 2
        w_ = 120 - i
        c.rect(x_, oy + 24 - i, w_, 2, P["cream"] if (i // 3) % 2 == 0 else P["rose2"])
    c.rect_outline(ox + 4, oy + 22, 120, 10, P["cream"], P["rose1"])
    for sx in range(8, 120, 16):
        c.rect(ox + sx, oy + 23, 8, 8, P["rose2"])
    # Pillars
    c.rect_outline(ox + 10, oy + 32, 7, 54, P["white"], P["cream3"])
    c.rect_outline(ox + 111, oy + 32, 7, 54, P["white"], P["cream3"])
    # Gift Table with draped white & gold cloth
    c.rect_outline(ox + 18, oy + 54, 92, 32, P["white"], P["cream3"])
    c.rect(ox + 20, oy + 56, 88, 6, P["gold2"])
    c.rect(ox + 20, oy + 62, 88, 22, P["cream"])
    # Ornate Amplop / Donation Chest in center
    c.rect_outline(ox + 48, oy + 40, 32, 20, P["wood2"], P["wood_dark"])
    c.rect(ox + 50, oy + 42, 28, 6, P["wood3"])
    c.rect(ox + 48, oy + 48, 32, 2, P["gold2"])
    c.rect(ox + 61, oy + 46, 6, 6, P["gold3"])  # gold lock/heart
    c.rect(ox + 56, oy + 42, 16, 2, P["ink"])    # envelope slot!
    # Wrapped Gift Boxes on Left & Right
    c.rect_outline(ox + 24, oy + 44, 16, 14, P["rose2"], P["rose1"])
    c.rect(ox + 31, oy + 44, 2, 14, P["gold3"])
    c.rect(ox + 24, oy + 50, 16, 2, P["gold3"])
    c.rect_outline(ox + 88, oy + 46, 16, 12, P["sage2"], P["sage1"])
    c.rect(ox + 95, oy + 46, 2, 12, P["gold3"])
    c.rect(ox + 88, oy + 51, 16, 2, P["gold3"])
    # QR plaque mini stand on table
    c.rect_outline(ox + 84, oy + 65, 14, 14, P["white"], P["gold1"])
    c.rect(ox + 87, oy + 68, 8, 8, P["ink"])
    c.rect(ox + 89, oy + 70, 4, 4, P["white"])

    # 5. tree_oak (0, 128, 64, 96)
    ox, oy = 0, 128
    manifest["tree_oak"] = [ox, oy, 64, 96]
    c.ellipse(ox + 32, oy + 86, 22, 8, P["shadow"])
    # Trunk
    c.rect_outline(ox + 24, oy + 52, 16, 36, P["wood2"], P["wood_dark"])
    c.rect(ox + 26, oy + 54, 4, 32, P["wood3"])
    c.rect(ox + 21, oy + 82, 22, 6, P["wood1"])
    # Layered Harvest Moon leafy crown
    c.circle(ox + 32, oy + 44, 26, P["grass_dark"])
    for cx, cy, r in [(20, 44, 16), (44, 44, 16), (32, 30, 20), (22, 28, 14), (42, 28, 14)]:
        c.circle(ox + cx, oy + cy, r, P["leaf1"])
    for cx, cy, r in [(20, 40, 13), (44, 40, 13), (32, 27, 17), (24, 25, 11), (40, 25, 11)]:
        c.circle(ox + cx, oy + cy, r, P["leaf2"])
    for cx, cy, r in [(24, 22, 9), (38, 23, 9), (31, 32, 11)]:
        c.circle(ox + cx, oy + cy, r, P["leaf3"])
    for cx, cy, r in [(26, 19, 5), (36, 20, 4)]:
        c.circle(ox + cx, oy + cy, r, P["leaf4"])

    # 6. tree_sakura (64, 128, 64, 96)
    ox, oy = 64, 128
    manifest["tree_sakura"] = [ox, oy, 64, 96]
    c.ellipse(ox + 32, oy + 86, 22, 8, P["shadow"])
    c.rect_outline(ox + 25, oy + 52, 14, 36, P["wood1"], P["wood_dark"])
    c.rect(ox + 27, oy + 54, 4, 32, P["wood2"])
    c.circle(ox + 32, oy + 44, 25, P["rose1"])
    for cx, cy, r in [(20, 42, 16), (44, 42, 16), (32, 28, 20), (22, 26, 14), (42, 26, 14)]:
        c.circle(ox + cx, oy + cy, r, P["sakura1"])
    for cx, cy, r in [(21, 38, 13), (43, 38, 13), (32, 25, 16), (25, 22, 10), (39, 23, 10)]:
        c.circle(ox + cx, oy + cy, r, P["sakura2"])
    for cx, cy, r in [(25, 20, 8), (37, 21, 8), (31, 30, 9)]:
        c.circle(ox + cx, oy + cy, r, P["sakura3"])
    for cx, cy, r in [(27, 17, 4), (36, 18, 4)]:
        c.circle(ox + cx, oy + cy, r, P["sakura4"])

    # 7. fountain (128, 128, 64, 64)
    ox, oy = 128, 128
    manifest["fountain"] = [ox, oy, 64, 64]
    c.ellipse(ox + 32, oy + 52, 28, 10, P["shadow"])
    c.ellipse(ox + 32, oy + 44, 26, 14, P["stone3"])
    c.ellipse(ox + 32, oy + 41, 25, 13, P["stone1"])
    c.ellipse(ox + 32, oy + 41, 21, 10, P["water1"])
    c.ellipse(ox + 32, oy + 40, 17, 7, P["water2"])
    # Center stone pedestal
    c.rect_outline(ox + 27, oy + 20, 10, 22, P["stone1"], P["stone3"])
    c.ellipse(ox + 32, oy + 24, 12, 5, P["stone_hi"])
    c.ellipse(ox + 32, oy + 23, 9, 3, P["water3"])
    # Water jet sparkles
    c.rect(ox + 31, oy + 10, 2, 12, P["water_hi"])
    c.line(ox + 31, oy + 12, ox + 24, oy + 22, P["water3"])
    c.line(ox + 32, oy + 12, ox + 40, oy + 22, P["water3"])
    c.circle(ox + 32, oy + 10, 3, P["white"])

    # 8. rsvp_desk (192, 128, 96, 64)
    ox, oy = 192, 128
    manifest["rsvp_desk"] = [ox, oy, 96, 64]
    c.rect(ox + 6, oy + 52, 84, 10, P["shadow"])
    # White table with floral skirt
    c.rect_outline(ox + 8, oy + 26, 80, 30, P["white"], P["cream3"])
    c.rect(ox + 10, oy + 32, 76, 22, P["cream"])
    c.rect(ox + 10, oy + 28, 76, 4, P["sage2"])
    # Open Guestbook Ledger
    c.rect_outline(ox + 32, oy + 18, 28, 16, P["white"], P["wood2"])
    c.rect(ox + 45, oy + 19, 2, 14, P["cream3"])
    for ly in (22, 25, 28):
        c.rect(ox + 35, oy + ly, 8, 1, P["stone3"])
        c.rect(ox + 49, oy + ly, 8, 1, P["stone3"])
    # Feather quill pen
    c.line(ox + 58, oy + 24, ox + 64, oy + 12, P["gold2"])
    c.circle(ox + 64, oy + 12, 3, P["white"])
    # Flower vases on both ends
    draw_flower_cluster(c, ox + 18, oy + 22, 6)
    draw_flower_cluster(c, ox + 78, oy + 22, 6)

    # 9. cinema_screen (288, 128, 112, 80) — Outdoor Garden Video Screen!
    ox, oy = 288, 128
    manifest["cinema_screen"] = [ox, oy, 112, 80]
    c.rect(ox + 8, oy + 70, 96, 8, P["shadow"])
    # Wooden support posts
    c.rect_outline(ox + 10, oy + 14, 7, 60, P["wood2"], P["wood_dark"])
    c.rect_outline(ox + 95, oy + 14, 7, 60, P["wood2"], P["wood_dark"])
    # Top beam & fairy lights
    c.rect_outline(ox + 6, oy + 10, 100, 6, P["wood1"], P["wood_dark"])
    # White screen framed with dark border & red side curtains
    c.rect_outline(ox + 17, oy + 16, 78, 46, P["ink"], P["wood_dark"])
    c.rect(ox + 21, oy + 20, 70, 38, P["suit_navy"])
    # Curtains
    c.rect(ox + 17, oy + 16, 7, 46, P["carpet2"])
    c.rect(ox + 88, oy + 16, 7, 46, P["carpet2"])
    # Play triangle icon glowing in center!
    c.circle(ox + 56, oy + 39, 11, (255, 255, 255, 50))
    for i in range(9):
        c.rect(ox + 52 + i, oy + 33 + i // 2, 1, max(1, 13 - i), P["gold3"])
    # Fairy lights along top
    for lx in range(14, 100, 12):
        c.circle(ox + lx, oy + 12, 3, P["warm_glow"])
        c.px(ox + lx, oy + 12, P["white"])

    # 10. spiritual_gazebo (400, 128, 112, 96) — Gazebo Doa & Ayat Suci
    ox, oy = 400, 128
    manifest["spiritual_gazebo"] = [ox, oy, 112, 96]
    c.ellipse(ox + 56, oy + 86, 48, 10, P["shadow"])
    c.rect_outline(ox + 12, oy + 68, 88, 20, P["cream"], P["cream3"])
    # Moorish/garden arch pillars
    c.rect_outline(ox + 16, oy + 34, 8, 46, P["white"], P["cream3"])
    c.rect_outline(ox + 88, oy + 34, 8, 46, P["white"], P["cream3"])
    # Emerald & Gold dome roof
    c.ellipse(ox + 56, oy + 30, 44, 22, P["sage1"])
    c.ellipse(ox + 56, oy + 28, 38, 18, P["sage2"])
    c.rect_outline(ox + 10, oy + 28, 92, 8, P["gold2"], P["gold1"])
    c.circle(ox + 56, oy + 6, 4, P["gold3"])
    # Warm glowing lantern hanging in center
    c.line(ox + 56, oy + 36, ox + 56, oy + 46, P["gold1"])
    c.rect_outline(ox + 51, oy + 46, 10, 12, P["gold3"], P["gold1"])
    c.circle(ox + 56, oy + 52, 10, P["warm_glow"])
    # Reading stand inside
    c.rect_outline(ox + 46, oy + 62, 20, 14, P["wood2"], P["wood_dark"])
    c.rect(ox + 48, oy + 60, 16, 6, P["white"])

    # 11. story_pedestal (0, 224, 64, 64)
    ox, oy = 0, 224
    manifest["story_pedestal"] = [ox, oy, 64, 64]
    c.ellipse(ox + 32, oy + 54, 18, 6, P["shadow"])
    # Rose arch behind book stand
    for ang in range(0, 181, 6):
        rad = math.radians(ang)
        ax = ox + 32 + math.cos(rad) * 22
        ay = oy + 36 - math.sin(rad) * 24
        c.circle(ax, ay, 3, P["leaf2"])
        if ang % 30 == 0:
            c.circle(ax, ay, 2, P["rose2"])
    c.rect_outline(ox + 26, oy + 32, 12, 24, P["wood2"], P["wood_dark"])
    c.rect_outline(ox + 18, oy + 24, 28, 12, P["rose1"], P["wood_dark"])
    c.rect(ox + 20, oy + 26, 24, 8, P["cream"])
    c.rect(ox + 31, oy + 26, 2, 8, P["gold2"])

    # 12. dresscode_stand (64, 224, 64, 64)
    ox, oy = 64, 224
    manifest["dresscode_stand"] = [ox, oy, 64, 64]
    c.ellipse(ox + 32, oy + 56, 20, 6, P["shadow"])
    # Wooden A-frame swatch board
    c.line(ox + 16, oy + 54, ox + 26, oy + 14, P["wood1"])
    c.line(ox + 48, oy + 54, ox + 38, oy + 14, P["wood1"])
    c.rect_outline(ox + 16, oy + 16, 32, 30, P["white"], P["wood2"])
    # Color swatches circles!
    for i, col in enumerate([P["cream2"], P["wood3"], P["rose2"], P["sage2"]]):
        c.circle(ox + 22 + i * 7, oy + 26, 3, col)
    c.rect(ox + 20, oy + 34, 24, 2, P["gold2"])
    c.rect(ox + 22, oy + 39, 20, 2, P["stone3"])
    draw_flower_cluster(c, ox + 46, oy + 18, 4)

    # 13. chair_white (128, 224, 32, 32) — Guest Wedding Chair facing North
    ox, oy = 128, 224
    manifest["chair_white"] = [ox, oy, 32, 32]
    c.ellipse(ox + 16, oy + 27, 9, 3, P["shadow"])
    # Seat & legs
    c.rect(ox + 9, oy + 20, 2, 8, P["cream3"])
    c.rect(ox + 21, oy + 20, 2, 8, P["cream3"])
    c.rect_outline(ox + 8, oy + 14, 16, 8, P["cream"], P["cream3"])
    # White ornate chair back (visible from behind/south)
    c.rect_outline(ox + 8, oy + 6, 16, 14, P["white"], P["cream3"])
    c.rect(ox + 11, oy + 9, 10, 8, P["cream"])
    # Pink/rose satin wedding bow tied on back!
    c.rect(ox + 9, oy + 11, 14, 3, P["sakura2"])
    c.rect(ox + 14, oy + 10, 4, 5, P["rose2"])
    c.rect(ox + 13, oy + 15, 2, 4, P["sakura2"])
    c.rect(ox + 17, oy + 15, 2, 4, P["sakura2"])

    # 14. chair_white_east (160, 224, 32, 32)
    ox, oy = 160, 224
    manifest["chair_white_east"] = [ox, oy, 32, 32]
    c.ellipse(ox + 16, oy + 27, 8, 3, P["shadow"])
    c.rect(ox + 10, oy + 8, 4, 20, P["white"])
    c.rect_outline(ox + 10, oy + 18, 12, 4, P["cream"], P["cream3"])
    c.rect(ox + 20, oy + 20, 2, 7, P["cream3"])
    c.rect(ox + 9, oy + 12, 4, 4, P["rose2"])

    # 15. chair_white_west (192, 224, 32, 32)
    ox, oy = 192, 224
    manifest["chair_white_west"] = [ox, oy, 32, 32]
    c.ellipse(ox + 16, oy + 27, 8, 3, P["shadow"])
    c.rect(ox + 18, oy + 8, 4, 20, P["white"])
    c.rect_outline(ox + 10, oy + 18, 12, 4, P["cream"], P["cream3"])
    c.rect(ox + 10, oy + 20, 2, 7, P["cream3"])
    c.rect(ox + 19, oy + 12, 4, 4, P["rose2"])

    # 16. flower_pillar (224, 224, 32, 48)
    ox, oy = 224, 224
    manifest["flower_pillar"] = [ox, oy, 32, 48]
    c.ellipse(ox + 16, oy + 43, 10, 4, P["shadow"])
    c.rect_outline(ox + 9, oy + 38, 14, 6, P["cream2"], P["cream3"])
    c.rect_outline(ox + 11, oy + 18, 10, 20, P["white"], P["cream3"])
    c.rect_outline(ox + 8, oy + 15, 16, 4, P["cream"], P["cream3"])
    draw_flower_cluster(c, ox + 16, oy + 11, 8)

    # 17. lantern_post (256, 224, 32, 64)
    ox, oy = 256, 224
    manifest["lantern_post"] = [ox, oy, 32, 64]
    c.ellipse(ox + 16, oy + 58, 7, 3, P["shadow"])
    c.rect(ox + 14, oy + 16, 4, 43, P["ink"])
    c.rect(ox + 12, oy + 54, 8, 4, P["ink"])
    c.circle(ox + 16, oy + 12, 11, P["warm_glow"])
    c.rect_outline(ox + 11, oy + 6, 10, 12, P["gold3"], P["ink"])
    c.rect(ox + 13, oy + 8, 6, 8, P["white"])
    c.rect(ox + 10, oy + 4, 12, 3, P["ink"])

    # 18. signpost (288, 224, 32, 48)
    ox, oy = 288, 224
    manifest["signpost"] = [ox, oy, 32, 48]
    c.ellipse(ox + 16, oy + 42, 8, 3, P["shadow"])
    c.rect_outline(ox + 14, oy + 20, 4, 23, P["wood1"], P["wood_dark"])
    c.rect_outline(ox + 4, oy + 8, 24, 14, P["wood3"], P["wood_dark"])
    c.rect(ox + 7, oy + 12, 18, 2, P["cream"])
    c.rect(ox + 7, oy + 16, 14, 2, P["cream2"])

    # 19. cake_table (320, 224, 64, 64)
    ox, oy = 320, 224
    manifest["cake_table"] = [ox, oy, 64, 64]
    c.ellipse(ox + 32, oy + 54, 22, 8, P["shadow"])
    c.ellipse(ox + 32, oy + 44, 20, 12, P["cream2"])
    c.ellipse(ox + 32, oy + 36, 20, 11, P["white"])
    # 3-tier Wedding Cake!
    c.rect_outline(ox + 20, oy + 26, 24, 10, P["white"], P["sakura2"])
    c.rect_outline(ox + 23, oy + 18, 18, 9, P["white"], P["sakura2"])
    c.rect_outline(ox + 26, oy + 11, 12, 8, P["white"], P["gold2"])
    c.px(ox + 31, oy + 9, P["rose2"])
    c.px(ox + 32, oy + 9, P["rose2"])
    c.px(ox + 24, oy + 29, P["rose3"])
    c.px(ox + 38, oy + 29, P["rose3"])

    # 20. schedule_board (384, 224, 64, 64)
    ox, oy = 384, 224
    manifest["schedule_board"] = [ox, oy, 64, 64]
    c.ellipse(ox + 32, oy + 56, 20, 6, P["shadow"])
    c.rect_outline(ox + 12, oy + 14, 40, 34, P["wood2"], P["wood_dark"])
    c.rect(ox + 15, oy + 17, 34, 28, P["cream"])
    c.rect(ox + 18, oy + 21, 28, 3, P["rose2"])
    c.rect(ox + 18, oy + 27, 22, 2, P["wood1"])
    c.rect(ox + 18, oy + 32, 26, 2, P["wood1"])
    c.rect(ox + 18, oy + 37, 18, 2, P["sage1"])
    c.rect(ox + 18, oy + 48, 4, 10, P["wood_dark"])
    c.rect(ox + 42, oy + 48, 4, 10, P["wood_dark"])
    draw_flower_cluster(c, ox + 15, oy + 15, 5)
    draw_flower_cluster(c, ox + 49, oy + 15, 5)

    # 21. bush_rose (448, 224, 32, 32)
    ox, oy = 448, 224
    manifest["bush_rose"] = [ox, oy, 32, 32]
    c.ellipse(ox + 16, oy + 26, 12, 5, P["shadow"])
    c.circle(ox + 16, oy + 18, 11, P["leaf1"])
    c.circle(ox + 13, oy + 15, 8, P["leaf2"])
    c.circle(ox + 20, oy + 16, 7, P["leaf3"])
    draw_flower(c, ox + 11, oy + 15, P["rose2"], P["rose3"])
    draw_flower(c, ox + 20, oy + 13, P["sakura3"], P["yellow"])
    draw_flower(c, ox + 16, oy + 21, P["white"], P["gold2"])

    # 22. bench_garden (480, 224, 32, 32)
    ox, oy = 480, 224
    manifest["bench_garden"] = [ox, oy, 32, 32]
    c.ellipse(ox + 16, oy + 26, 13, 4, P["shadow"])
    c.rect_outline(ox + 3, oy + 10, 26, 8, P["wood3"], P["wood_dark"])
    c.rect_outline(ox + 3, oy + 18, 26, 6, P["wood2"], P["wood_dark"])
    c.rect(ox + 5, oy + 24, 3, 4, P["ink"])
    c.rect(ox + 24, oy + 24, 3, 4, P["ink"])

    # 23. photo_easel (128, 256, 32, 48)
    ox, oy = 128, 256
    manifest["photo_easel"] = [ox, oy, 32, 48]
    c.ellipse(ox + 16, oy + 43, 10, 4, P["shadow"])
    c.line(ox + 9, oy + 42, ox + 16, oy + 8, P["wood1"])
    c.line(ox + 23, oy + 42, ox + 16, oy + 8, P["wood1"])
    c.rect_outline(ox + 6, oy + 12, 20, 22, P["white"], P["gold1"])
    c.rect(ox + 8, oy + 14, 16, 16, P["sakura3"])
    c.circle(ox + 16, oy + 21, 3, P["rose2"])

    # 24. gift_chest (160, 256, 32, 32)
    ox, oy = 160, 256
    manifest["gift_chest"] = [ox, oy, 32, 32]
    c.ellipse(ox + 16, oy + 27, 12, 4, P["shadow"])
    c.rect_outline(ox + 5, oy + 10, 22, 16, P["wood2"], P["wood_dark"])
    c.rect(ox + 6, oy + 11, 20, 5, P["wood3"])
    c.rect(ox + 5, oy + 16, 22, 2, P["gold2"])
    c.rect(ox + 13, oy + 14, 6, 5, P["gold3"])

    # 25. table_buffet (192, 256, 64, 48)
    ox, oy = 192, 256
    manifest["table_buffet"] = [ox, oy, 64, 48]
    c.rect(ox + 4, oy + 38, 56, 8, P["shadow"])
    c.rect_outline(ox + 6, oy + 16, 52, 26, P["white"], P["cream3"])
    c.rect(ox + 8, oy + 22, 48, 18, P["cream"])
    c.rect(ox + 8, oy + 18, 48, 3, P["rose2"])
    # Dishes & teacups
    c.ellipse(ox + 18, oy + 15, 6, 3, P["gold3"])
    c.ellipse(ox + 32, oy + 14, 7, 4, P["sakura2"])
    c.ellipse(ox + 46, oy + 15, 6, 3, P["gold3"])

    # 26. photobooth_tent (272, 288, 112, 96) — Festive Wedding Photobooth Studio!
    ox, oy = 272, 288
    manifest["photobooth_tent"] = [ox, oy, 112, 96]
    # Ground shadow & wooden booth platform
    c.rect(ox + 6, oy + 82, 100, 10, P["shadow"])
    c.rect_outline(ox + 8, oy + 72, 96, 14, P["wood3"], P["wood_dark"])
    # Floral photo backdrop wall inside booth
    c.rect_outline(ox + 16, oy + 28, 80, 46, P["sakura3"], P["wood_dark"])
    c.rect(ox + 20, oy + 32, 72, 40, P["cream"])
    # Draped blush curtains on left & right of backdrop
    c.rect(ox + 18, oy + 28, 11, 44, P["rose2"])
    c.rect(ox + 83, oy + 28, 11, 44, P["rose2"])
    c.rect(ox + 20, oy + 28, 3, 44, P["rose3"])
    c.rect(ox + 85, oy + 28, 3, 44, P["rose3"])
    # Golden heart floral arch inside photobooth backdrop
    c.ellipse(ox + 56, oy + 51, 20, 16, P["gold2"])
    c.ellipse(ox + 56, oy + 52, 17, 13, P["white"])
    draw_flower_cluster(c, ox + 40, oy + 39, 4)
    draw_flower_cluster(c, ox + 72, oy + 39, 4)
    # Booth side wooden pillars
    c.rect_outline(ox + 10, oy + 24, 7, 56, P["white"], P["cream3"])
    c.rect_outline(ox + 95, oy + 24, 7, 56, P["white"], P["cream3"])
    # Striped Photobooth Canopy (sky-blue / cream / gold camera sign!)
    for i in range(16):
        x_ = ox + 4 + i // 2
        w_ = 104 - i
        c.rect(x_, oy + 22 - i, w_, 2, P["sky2"] if (i // 3) % 2 == 0 else P["cream"])
    c.rect_outline(ox + 4, oy + 20, 104, 9, P["white"], P["suit_navy"])
    for sx in range(8, 104, 14):
        c.rect(ox + sx, oy + 21, 7, 7, P["sky1"])
    # Glowing Camera Roof Sign on Top
    c.rect_outline(ox + 40, oy + 2, 32, 16, P["wood_dark"], P["gold2"])
    c.rect(ox + 43, oy + 5, 26, 10, P["suit_navy"])
    c.circle(ox + 56, oy + 10, 4, P["water3"])
    c.circle(ox + 56, oy + 10, 2, P["white"])
    c.circle(ox + 64, oy + 7, 2, P["gold3"])
    # Fairy lights along canopy beam
    for lx in range(14, 100, 14):
        c.circle(ox + lx, oy + 28, 3, P["warm_glow"])
        c.px(ox + lx, oy + 28, P["gold3"])
    # Vintage Camera on Tripod right in front-right!
    c.line(ox + 84, oy + 86, ox + 90, oy + 66, P["ink"])
    c.line(ox + 96, oy + 86, ox + 90, oy + 66, P["ink"])
    c.line(ox + 90, oy + 87, ox + 90, oy + 66, P["wood_dark"])
    c.rect_outline(ox + 83, oy + 57, 14, 10, P["ink"], P["cream"])
    c.circle(ox + 90, oy + 62, 3, P["water3"])
    c.px(ox + 90, oy + 61, P["white"])
    c.circle(ox + 86, oy + 55, 3, P["warm_glow"])
    c.px(ox + 86, oy + 55, P["gold3"])
    # Cute Props Basket on front-left!
    c.rect_outline(ox + 14, oy + 72, 16, 11, P["wood2"], P["wood_dark"])
    c.rect(ox + 16, oy + 68, 4, 4, P["rose2"])
    c.rect(ox + 22, oy + 69, 5, 3, P["gold3"])

    c.save_png(os.path.join(OUT_DIR, "props-venue.png"))

    with open(os.path.join(OUT_DIR, "assets-manifest.json"), "w", encoding="utf-8") as f:
        json.dump(
            {
                "tileSize": 32,
                "tileset": "img/game/tileset-garden.png",
                "characters": "img/game/sprites-characters.png",
                "props": "img/game/props-venue.png",
                "propRects": manifest,
            },
            f,
            indent=2,
        )


if __name__ == "__main__":
    build_tileset()
    build_characters()
    build_props()
    print("Generated Harvest Moon wedding garden assets in:", OUT_DIR)
