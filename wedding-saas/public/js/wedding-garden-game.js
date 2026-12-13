/* =====================================================================
   Qavya Harvest Moon Wedding Garden RPG Engine
   Top-down 16-bit pixel-art wedding venue explorer synced with live
   Laravel Invitation sections (Mempelai, Kursi Tamu & Info, Kisah Cinta,
   Galeri Foto, Video, RSVP & Buku Tamu, Kado/Donasi, Doa & Penutup).
   ===================================================================== */
(function (w, d) {
  'use strict';

  const TILE = 32;
  const MAP_W = 36;
  const MAP_H = 28;
  const WORLD_W = MAP_W * TILE;
  const WORLD_H = MAP_H * TILE;

  // Prop rects matching public/img/game/assets-manifest.json
  const PROP_RECTS = {
    pelaminan_gazebo: [0, 0, 160, 128],
    entrance_arch: [160, 0, 96, 96],
    gallery_board: [256, 0, 128, 96],
    gift_pavilion: [384, 0, 128, 96],
    tree_oak: [0, 128, 64, 96],
    tree_sakura: [64, 128, 64, 96],
    fountain: [128, 128, 64, 64],
    rsvp_desk: [192, 128, 96, 64],
    cinema_screen: [288, 128, 112, 80],
    spiritual_gazebo: [400, 128, 112, 96],
    story_pedestal: [0, 224, 64, 64],
    dresscode_stand: [64, 224, 64, 64],
    chair_white: [128, 224, 32, 32],
    chair_white_east: [160, 224, 32, 32],
    chair_white_west: [192, 224, 32, 32],
    flower_pillar: [224, 224, 32, 48],
    lantern_post: [256, 224, 32, 64],
    signpost: [288, 224, 32, 48],
    cake_table: [320, 224, 64, 64],
    schedule_board: [384, 224, 64, 64],
    bush_rose: [448, 224, 32, 32],
    bench_garden: [480, 224, 32, 32],
    photo_easel: [128, 256, 32, 48],
    gift_chest: [160, 256, 32, 32],
    table_buffet: [192, 256, 64, 48],
    photobooth_tent: [272, 288, 112, 96],
  };

  // Ground tile codes -> [col, row] in tileset-garden.png
  const T = {
    GRASS_A: 0,
    GRASS_B: 1,
    DAISY: 2,
    WILDFLOWER: 3,
    COBBLE_A: 4,
    COBBLE_B: 5,
    CARPET_V: 6,
    DECK: 7,
    WATER: 8,
    LILY: 9,
    BRIDGE: 10,
    TERRACE: 11,
    HEDGE: 12,
    FENCE_H: 13,
    FENCE_V: 14,
    CARPET_H: 15,
    CARPET_END: 16,
    CARPET_HEART: 17,
    FLOWER_ROSE: 18,
    FLOWER_WHITE: 19,
    STEP_STONE: 20,
    GAZEBO_FLOOR: 21,
  };

  function escHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  /* ---------- Gentle Cozy Retro Chime Synthesizer (Web Audio) ---------- */
  function createSfx() {
    let ctx = null;
    let enabled = true;

    function ensure() {
      if (!enabled) return null;
      const AC = w.AudioContext || w.webkitAudioContext;
      if (!AC) return null;
      if (!ctx) ctx = new AC();
      if (ctx.state === 'suspended') ctx.resume().catch(() => {});
      return ctx;
    }

    function tone(freq, dur, type, vol, delay) {
      const ac = ensure();
      if (!ac) return;
      try {
        const t0 = ac.currentTime + (delay || 0);
        const osc = ac.createOscillator();
        const gain = ac.createGain();
        osc.type = type || 'triangle';
        osc.frequency.setValueAtTime(freq, t0);
        gain.gain.setValueAtTime(0.0001, t0);
        gain.gain.exponentialRampToValueAtTime(vol || 0.06, t0 + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, t0 + dur);
        osc.connect(gain);
        gain.connect(ac.destination);
        osc.start(t0);
        osc.stop(t0 + dur + 0.02);
      } catch (e) { /* noop */ }
    }

    return {
      setEnabled(v) { enabled = !!v; },
      isEnabled() { return enabled; },
      blip() { tone(620, 0.07, 'triangle', 0.045, 0); },
      open() {
        tone(523.25, 0.09, 'triangle', 0.055, 0);
        tone(659.25, 0.11, 'triangle', 0.055, 0.06);
      },
      stamp() {
        tone(587.33, 0.09, 'triangle', 0.06, 0);
        tone(783.99, 0.09, 'triangle', 0.06, 0.08);
        tone(1046.5, 0.18, 'triangle', 0.07, 0.16);
      },
      celebrate() {
        [523.25, 659.25, 783.99, 1046.5, 1318.5].forEach((f, i) => {
          tone(f, 0.18, 'triangle', 0.065, i * 0.075);
        });
      },
      shutter() {
        tone(980, 0.04, 'square', 0.05, 0);
        tone(420, 0.07, 'triangle', 0.06, 0.035);
        tone(1280, 0.09, 'sine', 0.045, 0.09);
      },
      notify() {
        tone(740, 0.09, 'triangle', 0.055, 0);
        tone(987.77, 0.14, 'triangle', 0.06, 0.08);
      },
    };
  }

  /* ---------- Build the 36x28 Sunlit Wedding Garden World ---------- */
  function buildWorld(data) {
    const grid = [];
    const solidTiles = new Set();

    function key(tx, ty) { return tx + ',' + ty; }
    function setTile(tx, ty, tile, solid) {
      if (tx < 0 || ty < 0 || tx >= MAP_W || ty >= MAP_H) return;
      grid[ty][tx] = tile;
      if (solid) solidTiles.add(key(tx, ty));
      else solidTiles.delete(key(tx, ty));
    }

    // 1. Base meadow grass with deterministic daisies & wildflowers
    for (let y = 0; y < MAP_H; y++) {
      const row = [];
      for (let x = 0; x < MAP_W; x++) {
        const h = (x * 37 + y * 53 + x * y * 7) % 23;
        if (h === 0 || h === 11) row.push(T.DAISY);
        else if (h === 5 || h === 17) row.push(T.WILDFLOWER);
        else if ((x + y) % 3 === 0) row.push(T.GRASS_B);
        else row.push(T.GRASS_A);
      }
      grid.push(row);
    }

    // 2. Perimeter Hedges & White Garden Fence
    for (let x = 0; x < MAP_W; x++) {
      setTile(x, 0, T.HEDGE, true);
      setTile(x, 1, T.HEDGE, true);
      if (x < 16 || x > 19) {
        setTile(x, MAP_H - 1, T.HEDGE, true);
        setTile(x, MAP_H - 2, T.FENCE_H, true);
      }
    }
    for (let y = 1; y < MAP_H - 1; y++) {
      setTile(0, y, T.HEDGE, true);
      setTile(1, y, T.HEDGE, true);
      setTile(MAP_W - 1, y, T.HEDGE, true);
      setTile(MAP_W - 2, y, T.HEDGE, true);
    }

    // 3. Cobblestone Main Walkways (smooth full loop around venue!)
    const fillRect = (x0, y0, x1, y1, tile, solid) => {
      for (let y = y0; y <= y1; y++) {
        for (let x = x0; x <= x1; x++) {
          const t = tile === T.COBBLE_A && (x + y) % 3 === 0 ? T.COBBLE_B : tile;
          setTile(x, y, t, !!solid);
        }
      }
    };

    // North Promenade (y=7..8)
    fillRect(5, 7, 30, 8, T.COBBLE_A, false);
    // Main South-Center Boulevard (y=17..18)
    fillRect(4, 17, 31, 18, T.COBBLE_A, false);
    // West Avenue (x=9..10) & East Avenue (x=25..26)
    fillRect(9, 7, 10, 23, T.COBBLE_A, false);
    fillRect(25, 7, 26, 23, T.COBBLE_A, false);
    // Entrance Plaza (x=15..20, y=22..27)
    fillRect(15, 21, 20, 27, T.COBBLE_A, false);
    // Pelaminan Stone Terrace (x=14..21, y=3..6)
    fillRect(14, 3, 21, 6, T.TERRACE, false);
    // Central Rose-Petal Wedding Aisle Carpet (x=17..18, y=6..24)
    for (let y = 6; y <= 24; y++) {
      setTile(17, y, T.CARPET_V, false);
      setTile(18, y, T.CARPET_V, false);
    }
    setTile(17, 25, T.CARPET_END, false);
    setTile(18, 25, T.CARPET_END, false);
    setTile(17, 6, T.CARPET_HEART, false);
    setTile(18, 6, T.CARPET_HEART, false);

    // 4. Zone Flooring
    // West Mid: Photo Gallery Wooden Boardwalk Deck (x=3..8, y=11..16)
    fillRect(3, 11, 8, 16, T.DECK, false);
    // West North: Taman Kisah Cinta Stone Plaza (x=4..8, y=4..7)
    fillRect(4, 4, 8, 7, T.TERRACE, false);
    // North-Center Left: Photobooth Taman Terrace (x=10..13, y=3..6)
    fillRect(10, 3, 13, 6, T.TERRACE, false);
    // West South: Gazebo Doa Stone Pad + Koi Pond (x=2..4, y=22..24)
    fillRect(5, 20, 9, 23, T.TERRACE, false);
    fillRect(2, 21, 4, 24, T.WATER, true);
    setTile(3, 22, T.LILY, true);
    setTile(3, 24, T.LILY, true);
    // East North: Garden Cinema / Cake Terrace (x=27..32, y=4..7)
    fillRect(27, 4, 32, 7, T.TERRACE, false);
    // East Mid: Gift & Donation Pavilion Terrace (x=27..32, y=11..16)
    fillRect(27, 11, 32, 16, T.TERRACE, false);
    // East South: RSVP Guestbook Plaza (x=27..32, y=19..23)
    fillRect(27, 19, 32, 23, T.TERRACE, false);
    // South-Center Left: Wishing Fountain Plaza (x=11..14, y=19..22)
    fillRect(11, 19, 14, 22, T.TERRACE, false);
    // South-Center Right: Koi Garden Pond with Bridge (x=21..24, y=20..23)
    fillRect(21, 20, 24, 23, T.WATER, true);
    setTile(22, 21, T.LILY, true);
    setTile(23, 22, T.LILY, true);
    setTile(21, 21, T.BRIDGE, false);
    setTile(22, 21, T.BRIDGE, false);
    setTile(23, 21, T.BRIDGE, false);
    setTile(24, 21, T.BRIDGE, false);

    // Decorative Flowerbeds flanking the venue
    [[14, 23], [21, 23], [22, 5], [23, 5], [15, 24], [20, 24]].forEach(([fx, fy], i) => {
      setTile(fx, fy, i % 2 === 0 ? T.FLOWER_ROSE : T.FLOWER_WHITE, true);
    });

    // 5. Props & Colliders (solid boxes in world pixels: {x, y, w, h})
    const props = [];
    const colliders = [];

    function addProp(name, tileX, tileY, opts) {
      const o = opts || {};
      const r = PROP_RECTS[name];
      if (!r) return;
      const w_ = r[2];
      const h_ = r[3];
      const px = Math.round(tileX * TILE);
      const py = Math.round(tileY * TILE);
      const prop = {
        name,
        x: px,
        y: py,
        w: w_,
        h: h_,
        sortY: o.sortY != null ? o.sortY : py + h_ - 6,
        gallerySlot: o.gallerySlot != null ? o.gallerySlot : null,
      };
      props.push(prop);
      if (o.collider) {
        const [cx, cy, cw, ch] = o.collider;
        colliders.push({ x: px + cx, y: py + cy, w: cw, h: ch });
      }
      return prop;
    }

    // --- Pelaminan & Altar Mempelai (North Center) ---
    addProp('pelaminan_gazebo', 15.5, 2.0, {
      sortY: 2.0 * TILE + 82, // couple & player stand nicely in front of backdrop
      collider: [14, 26, 132, 62],
    });

    // --- Entrance Arch (South) ---
    addProp('entrance_arch', 16.5, 22.8, {
      sortY: 22.8 * TILE + 88,
    });
    // Only pillar bases collide so player walks cleanly through the arch!
    colliders.push({ x: 16.5 * TILE + 8, y: 22.8 * TILE + 70, w: 14, h: 20 });
    colliders.push({ x: 16.5 * TILE + 74, y: 22.8 * TILE + 70, w: 14, h: 20 });

    // --- Guest Wedding Chairs (Kursi Tamu) Left & Right of Aisle ---
    const chairCoords = [];
    const seatedGuestSpots = [];
    const seatRows = [10, 12, 14];
    const leftCols = [12, 13, 14, 15];
    const rightCols = [20, 21, 22, 23];

    seatRows.forEach((ry, rIdx) => {
      leftCols.forEach((cx, cIdx) => {
        addProp('chair_white', cx, ry, {
          sortY: ry * TILE + 24,
          collider: [6, 12, 20, 14],
        });
        chairCoords.push({ x: cx, y: ry });
        if ((rIdx + cIdx) % 3 !== 2) {
          seatedGuestSpots.push({ x: cx, y: ry - 0.15, variant: (rIdx * 4 + cIdx) % 4 });
        }
      });
      rightCols.forEach((cx, cIdx) => {
        addProp('chair_white', cx, ry, {
          sortY: ry * TILE + 24,
          collider: [6, 12, 20, 14],
        });
        chairCoords.push({ x: cx, y: ry });
        if ((rIdx + cIdx) % 3 !== 1) {
          seatedGuestSpots.push({ x: cx, y: ry - 0.15, variant: (rIdx * 4 + cIdx + 1) % 4 });
        }
      });
    });

    // Flower Pillars lining the red carpet aisle
    [[16, 8.5], [19, 8.5], [16, 12.5], [19, 12.5], [16, 15.8], [19, 15.8]].forEach(([fx, fy]) => {
      addProp('flower_pillar', fx, fy, { collider: [8, 28, 16, 16] });
    });

    // Schedule Board & Dresscode Stand right beside front guest seats
    addProp('schedule_board', 11.4, 7.2, { collider: [12, 34, 40, 20] });
    addProp('dresscode_stand', 22.6, 7.2, { collider: [14, 34, 36, 20] });

    // --- West Wing: Taman Kisah Cinta (NW) ---
    addProp('story_pedestal', 5.4, 3.8, { collider: [16, 36, 32, 20] });
    addProp('bench_garden', 4.2, 6.2, { collider: [4, 14, 24, 14] });
    addProp('bush_rose', 7.6, 4.2, { collider: [6, 14, 20, 14] });

    // --- Photobooth Taman (North-Center Left, right beside Pelaminan!) ---
    addProp('photobooth_tent', 10.35, 3.2, {
      sortY: 3.2 * TILE + 82,
      collider: [10, 44, 92, 38],
    });

    // --- West Wing: Pojok Galeri Foto (Mid-West) ---
    addProp('gallery_board', 3.8, 10.6, {
      collider: [10, 48, 108, 36],
      gallerySlot: 'board', // renders 3 live thumbnails!
    });
    addProp('photo_easel', 3.4, 14.3, { collider: [8, 28, 16, 14], gallerySlot: 3 });
    addProp('photo_easel', 5.4, 14.8, { collider: [8, 28, 16, 14], gallerySlot: 4 });
    addProp('photo_easel', 7.4, 14.3, { collider: [8, 28, 16, 14], gallerySlot: 5 });

    // --- West Wing: Gazebo Doa & Ayat Suci (SW) ---
    addProp('spiritual_gazebo', 5.2, 19.3, { collider: [14, 54, 84, 32] });

    // --- East Wing: Bioskop Taman / Cake Courtyard (NE) ---
    if (data.hasVideo) {
      addProp('cinema_screen', 27.6, 3.5, { collider: [12, 46, 88, 26] });
      addProp('bench_garden', 28.0, 6.6, { collider: [4, 14, 24, 14] });
      addProp('bench_garden', 30.2, 6.6, { collider: [4, 14, 24, 14] });
    } else {
      addProp('table_buffet', 28.4, 4.2, { collider: [8, 20, 48, 22] });
      addProp('bench_garden', 28.0, 6.4, { collider: [4, 14, 24, 14] });
      addProp('bench_garden', 30.4, 6.4, { collider: [4, 14, 24, 14] });
    }
    // Wedding Cake table always in the lovely sunlit north-east terrace!
    addProp('cake_table', 23.2, 3.6, { collider: [14, 34, 36, 22] });

    // --- East Wing: Paviliun Kado & Donasi (Mid-East) ---
    addProp('gift_pavilion', 27.6, 10.7, { collider: [14, 52, 100, 34] });
    addProp('gift_chest', 31.2, 14.6, { collider: [6, 12, 20, 14] });

    // --- East Wing: Meja Buku Tamu & RSVP (SE) ---
    addProp('rsvp_desk', 28.0, 19.8, { collider: [10, 28, 76, 28] });

    // --- Center South: Wishing Fountain (Penutup) & Welcome Signpost ---
    addProp('fountain', 11.8, 19.4, { collider: [8, 30, 48, 24] });
    addProp('signpost', 20.1, 21.8, { collider: [12, 28, 8, 14] });

    // --- Lush Garden Trees, Sakura Trees & Fairy-Light Lantern Posts ---
    const trees = [
      ['tree_sakura', 2.0, 1.5],
      ['tree_oak', 8.5, 1.1],
      ['tree_sakura', 21.6, 1.4],
      ['tree_oak', 25.0, 1.2],
      ['tree_sakura', 31.8, 1.5],
      ['tree_oak', 2.0, 7.6],
      ['tree_sakura', 32.0, 7.6],
      ['tree_sakura', 2.0, 16.5],
      ['tree_oak', 32.0, 16.5],
      ['tree_oak', 2.0, 23.5],
      ['tree_sakura', 32.0, 23.5],
    ];
    trees.forEach(([type, tx, ty]) => {
      addProp(type, tx, ty, { collider: [20, 62, 24, 24] });
    });

    // Warm Glowing Lantern Posts around pathways
    [
      [10.2, 6.2], [24.8, 6.2],
      [10.2, 16.0], [24.8, 16.0],
      [15.0, 20.4], [20.0, 20.4],
      [8.2, 10.6], [26.8, 10.6],
    ].forEach(([lx, ly]) => {
      addProp('lantern_post', lx, ly, { collider: [12, 44, 8, 14] });
    });

    const isBallroom = data.venue === 'ballroom';
    const venueLabel = isBallroom ? 'Grand Ballroom' : 'Taman Pernikahan';

    // 6. NPCs (Couple + Staff + Seated Guests + Cute Mascot)
    const npcs = [
      // Groom & Bride at Pelaminan!
      {
        id: 'groom',
        name: data.groomNick,
        x: 17.35 * TILE,
        y: 4.55 * TILE,
        spriteRow: 4,
        spriteCol: 0,
        frames: 2,
        hearts: true,
        zoneId: 'couple',
      },
      {
        id: 'bride',
        name: data.brideNick,
        x: 18.65 * TILE,
        y: 4.55 * TILE,
        spriteRow: 4,
        spriteCol: 4,
        frames: 2,
        hearts: true,
        zoneId: 'couple',
      },
      // Greeter Host at Entrance
      {
        id: 'greeter',
        name: isBallroom ? 'Resepsionis Ballroom' : 'Pemandu Acara',
        x: 15.7 * TILE,
        y: 22.0 * TILE,
        spriteRow: 5,
        spriteCol: 0,
        frames: 2,
        chatter: `Selamat datang ${data.guestShort}! Silakan berkeliling ${venueLabel} ${data.groomNick} & ${data.brideNick}. Kunjungi semua area untuk mengumpulkan stempel kenangan!`,
      },
      // Photographer at Gallery
      {
        id: 'photographer',
        name: 'Fotografer',
        x: 8.1 * TILE,
        y: 13.4 * TILE,
        spriteRow: 7,
        spriteCol: 2,
        frames: 2,
        zoneId: 'gallery',
      },
      // Gift Host at Pavilion
      {
        id: 'gift_host',
        name: isBallroom ? 'Penjaga Meja Angpao' : 'Penjaga Meja Kado',
        x: 27.1 * TILE,
        y: 14.0 * TILE,
        spriteRow: 7,
        spriteCol: 4,
        frames: 2,
        zoneId: 'gifts',
      },
      // Receptionist at RSVP Desk
      {
        id: 'receptionist',
        name: 'Penerima Tamu',
        x: 29.4 * TILE,
        y: 19.4 * TILE,
        spriteRow: 7,
        spriteCol: 0,
        frames: 2,
        zoneId: 'rsvp',
      },
      // Cute Mascot near Pond/Pool Bridge
      {
        id: 'puppy',
        name: isBallroom ? 'Mochi si Maskot VIP' : 'Mochi si Anjing Taman',
        x: 21.5 * TILE,
        y: 18.7 * TILE,
        spriteRow: 7,
        spriteCol: 6,
        frames: 2,
        isPet: true,
        chatter: `Guk! Guk! 🐾 Mochi ikut senang melihat ${data.guestShort} datang ke ${venueLabel} ${data.groomNick} & ${data.brideNick}!`,
      },
    ];

    // Add cute seated guests on wedding chairs
    const guestQuotes = isBallroom
      ? [
          `Wah, chandelier kristal & lantai marmer Grand Ballroom ${data.groomNick} & ${data.brideNick} megah banget ya!`,
          `Jangan lupa cek Papan Jadwal & Stand Dresscode di depan deretan kursi VIP ya!`,
          `Aku baru saja melihat Galeri Foto di sayap barat—bingkai emas & lampu sorotnya estetik sekali!`,
          `Sudah isi Buku Tamu & kirim doa di Meja Resepsionis RSVP sebelah tenggara belum?`,
          `Semoga ${data.groomNick} & ${data.brideNick} menjadi keluarga sakinah, mawaddah, warahmah!`,
          `Yuk foto bareng di VIP Starlight Photobooth sebelah kiri panggung pelaminan!`,
        ]
      : [
          `Wah, dekorasi taman pernikahan ${data.groomNick} & ${data.brideNick} hangat sekali ya!`,
          `Jangan lupa cek Papan Jadwal & Dresscode di depan deretan kursi tamu ya!`,
          `Aku baru saja melihat Pojok Galeri Foto di sebelah barat—foto pre-wed-nya romantis banget!`,
          `Sudah isi Buku Tamu & kirim doa di Meja RSVP sebelah tenggara belum?`,
          `Semoga ${data.groomNick} & ${data.brideNick} menjadi keluarga sakinah, mawaddah, warahmah!`,
          `Di sebelah timur ada Paviliun Kado & Donasi, dan di utara ada kue pernikahan!`,
        ];

    seatedGuestSpots.forEach((s, i) => {
      npcs.push({
        id: 'seated_' + i,
        name: 'Tamu Undangan',
        x: (s.x + 0.5) * TILE,
        y: (s.y + 0.5) * TILE,
        spriteRow: 6,
        spriteCol: s.variant * 2,
        frames: 2,
        seated: true,
        chatter: guestQuotes[i % guestQuotes.length],
      });
    });

    // 7. Interactive Venue Zones mapped 1:1 to Invitation Sections!
    const zones = [
      {
        id: 'couple',
        label: 'Pelaminan Mempelai',
        short: 'Mempelai',
        icon: 'bi-heart-fill',
        x: 18.0 * TILE,
        y: 6.4 * TILE,
        radius: 68,
        hitBox: { x: 15.5 * TILE, y: 2.0 * TILE, w: 160, h: 138 },
        stampable: true,
        intro: `Halo ${data.guestShort}! Terima kasih sudah datang ke pelaminan kami. Kenalan lebih dekat dengan ${data.groomNick} & ${data.brideNick}, yuk!`,
        speaker: `${data.groomNick} & ${data.brideNick}`,
        portrait: data.groomPhoto,
      },
      {
        id: 'info',
        label: 'Kursi Tamu, Jadwal & Dresscode',
        short: 'Info & Jadwal',
        icon: 'bi-calendar2-heart',
        x: 13.0 * TILE,
        y: 8.6 * TILE,
        radius: 64,
        hitBox: { x: 11.2 * TILE, y: 7.0 * TILE, w: 72, h: 72 },
        altPoints: [
          { x: 23.6 * TILE, y: 8.6 * TILE, radius: 58 }, // dresscode stand!
        ],
        stampable: true,
        intro: 'Di sini terdapat informasi lengkap jadwal Akad Nikah, Resepsi, peta lokasi acara, serta panduan Dresscode tamu undangan.',
        speaker: 'Papan Informasi Acara',
        emoji: '📅',
      },
      {
        id: 'gallery',
        label: 'Pojok Galeri Foto',
        short: 'Galeri Foto',
        icon: 'bi-images',
        x: 6.0 * TILE,
        y: 13.8 * TILE,
        radius: 78,
        hitBox: { x: 3.4 * TILE, y: 10.6 * TILE, w: 150, h: 155 },
        stampable: data.hasGallery,
        intro: 'Cekrek! 📸 Selamat datang di Pojok Galeri Foto! Lihat koleksi potret hangat pre-wedding mereka di papan kayu ini.',
        speaker: 'Fotografer Pernikahan',
        emoji: '📸',
      },
      {
        id: 'gifts',
        label: 'Paviliun Kado & Donasi',
        short: 'Kado & Donasi',
        icon: 'bi-gift-fill',
        x: 29.6 * TILE,
        y: 14.3 * TILE,
        radius: 76,
        hitBox: { x: 27.4 * TILE, y: 10.6 * TILE, w: 140, h: 110 },
        stampable: data.hasGifts,
        intro: 'Doa restu Anda adalah hadiah terindah. Bila berkenan menitipkan tanda kasih atau amplop digital, silakan lihat detail rekening & QR di sini.',
        speaker: 'Paviliun Tanda Kasih',
        emoji: '🎁',
      },
      {
        id: 'rsvp',
        label: 'Meja Buku Tamu & RSVP',
        short: 'RSVP & Doa',
        icon: 'bi-chat-heart-fill',
        x: 29.5 * TILE,
        y: 22.0 * TILE,
        radius: 72,
        hitBox: { x: 27.8 * TILE, y: 19.6 * TILE, w: 106, h: 72 },
        stampable: data.hasRsvp,
        intro: 'Selamat datang di Meja Buku Tamu! Silakan konfirmasi kehadiran serta tuliskan ucapan & doa terbaik untuk kedua mempelai.',
        speaker: 'Penerima Tamu',
        emoji: '💌',
      },
      {
        id: 'story',
        label: 'Taman Kisah Cinta',
        short: 'Kisah Cinta',
        icon: 'bi-book-half',
        x: 6.4 * TILE,
        y: 6.5 * TILE,
        radius: 66,
        hitBox: { x: 5.0 * TILE, y: 3.6 * TILE, w: 76, h: 74 },
        stampable: data.hasStory,
        intro: 'Sebuah buku kenangan terbuka di bawah lengkung mawar... Mari baca perjalanan kisah cinta mereka dari pertemuan pertama hingga hari bahagia!',
        speaker: 'Buku Kisah Cinta',
        emoji: '📖',
      },
      {
        id: 'spiritual',
        label: 'Gazebo Doa & Ayat Suci',
        short: 'Doa & Ayat',
        icon: 'bi-moon-stars-fill',
        x: 7.0 * TILE,
        y: 22.7 * TILE,
        radius: 68,
        hitBox: { x: 5.0 * TILE, y: 19.2 * TILE, w: 118, h: 98 },
        stampable: data.hasSpiritual,
        intro: 'Di gazebo teduh berhias lentera hangat ini terukir untaian doa dan ayat suci yang menyertai langkah suci kedua mempelai.',
        speaker: 'Gazebo Doa',
        emoji: '✨',
      },
      {
        id: 'closing',
        label: isBallroom ? 'Menara Sampanye & Penutup' : 'Air Mancur Harapan & Penutup',
        short: 'Terima Kasih',
        icon: 'bi-stars',
        x: 12.8 * TILE,
        y: 21.8 * TILE,
        radius: 62,
        hitBox: { x: 11.6 * TILE, y: 19.2 * TILE, w: 70, h: 72 },
        stampable: true,
        intro: isBallroom
          ? 'Menara sampanye kristal berkilau indah di tengah ballroom! Baca ucapan terima kasih keluarga besar dan kirim toast harapan untuk kedua mempelai.'
          : 'Air mancur taman berkilau indah! Baca pesan terima kasih keluarga besar dan lempar koin harapan untuk kebahagiaan mempelai.',
        speaker: isBallroom ? 'Menara Sampanye Ballroom' : 'Air Mancur Harapan',
        emoji: isBallroom ? '🥂' : '⛲',
      },
      {
        id: 'photobooth',
        label: isBallroom ? 'VIP Starlight Photobooth' : 'Photobooth Taman (Foto Bareng!)',
        short: 'Photobooth',
        icon: 'bi-camera-fill',
        x: 12.1 * TILE,
        y: 6.5 * TILE,
        radius: 68,
        hitBox: { x: 10.35 * TILE, y: 3.2 * TILE, w: 112, h: 98 },
        stampable: true,
        intro: isBallroom
          ? 'Cekrek! 📸 Selamat datang di VIP Starlight Photobooth Ballroom! Ajak tamu online secara live atau undang teman yang belum online untuk berpose bersama!'
          : 'Cekrek! 📸 Yuk foto bareng di Photobooth Taman! Kamu bisa mengajak tamu yang sedang online secara live, atau mengundang teman yang belum online untuk berpose bersama!',
        speaker: isBallroom ? 'VIP Ballroom Photobooth' : 'Studio Photobooth Taman',
        emoji: '📷',
      },
    ];

    if (data.hasVideo) {
      zones.push({
        id: 'video',
        label: isBallroom ? 'Layar LED Ballroom (Video)' : 'Bioskop Taman (Video Film)',
        short: 'Video Film',
        icon: 'bi-film',
        x: 29.4 * TILE,
        y: 6.4 * TILE,
        radius: 70,
        hitBox: { x: 27.4 * TILE, y: 3.4 * TILE, w: 118, h: 86 },
        stampable: true,
        intro: isBallroom
          ? 'Layar videotron raksasa ballroom menyala! Duduk di sofa velvet dan saksikan film pre-wedding kedua mempelai.'
          : 'Lampu-lampu taman menyala hangat! Duduk santai dan saksikan cuplikan film pre-wedding mereka di layar bioskop taman.',
        speaker: isBallroom ? 'Layar LED Ballroom' : 'Bioskop Taman',
        emoji: '🎬',
      });
    } else {
      zones.push({
        id: 'cake',
        label: isBallroom ? 'Meja Kue 5 Tingkat & Banquet' : 'Meja Kue & Jamuan Taman',
        short: 'Kue & Jamuan',
        icon: 'bi-cake2-fill',
        x: 24.2 * TILE,
        y: 5.8 * TILE,
        radius: 60,
        hitBox: { x: 23.0 * TILE, y: 3.4 * TILE, w: 70, h: 70 },
        stampable: false,
        intro: isBallroom
          ? 'Kue pernikahan 5 tingkat & hidangan gala banquet sudah siap! Ambil sepotong kue virtual untuk merayakan malam penuh kebahagiaan!'
          : 'Mmm, aroma kue pernikahan yang manis! Ambil sepotong kue virtual dan nikmati jamuan taman bersama para tamu!',
        speaker: isBallroom ? 'Royal Ballroom Cake' : 'Meja Kue Pernikahan',
        emoji: '🎂',
      });
    }

    // Filter out disabled feature zones gracefully while keeping core ones
    const activeZones = zones.filter((z) => {
      if (z.id === 'story' && !data.hasStory) return false;
      if (z.id === 'gallery' && !data.hasGallery) return false;
      if (z.id === 'gifts' && !data.hasGifts) return false;
      if (z.id === 'rsvp' && !data.hasRsvp) return false;
      if (z.id === 'spiritual' && !data.hasSpiritual) return false;
      return true;
    });

    return { grid, solidTiles, props, colliders, npcs, zones: activeZones };
  }

  /* ---------- Mount Game Instance ---------- */
  function mount(containerEl, payload, opts) {
    const options = Object.assign(
      {
        mode: 'theme', // 'theme' | 'overlay'
        avatar: 'male', // 'male' | 'female'
        onClose: null,
        onToggleClassic: null,
        onPauseMusic: null,
        onResumeMusic: null,
      },
      opts || {}
    );

    const isBallroom = payload.venue === 'ballroom';
    const venueTitle = isBallroom ? 'Grand Ballroom' : 'Taman Pernikahan';
    containerEl.classList.toggle('hm-venue-ballroom', isBallroom);

    const sfx = createSfx();
    const world = buildWorld(payload);
    const stampableZones = world.zones.filter((z) => z.stampable);
    const visitedSet = new Set();

    // Build Game DOM inside containerEl
    containerEl.innerHTML = `
      <canvas class="hm-canvas" aria-label="Taman Pernikahan Interaktif ala Harvest Moon"></canvas>

      <div class="hm-hud-top">
        <div class="hm-hud-left">
          <div class="hm-wood-pill hm-couple-badge">
            <span class="hm-heart-ico"><i class="bi bi-heart-fill"></i></span>
            <div>
              <div class="hm-couple-title">${escHtml(payload.groomNick)} &amp; ${escHtml(payload.brideNick)}</div>
              <div class="hm-couple-sub" data-hm-countdown>${escHtml(payload.eventDateShort || '')}</div>
            </div>
          </div>
          <div class="hm-wood-pill hm-stamp-pill" title="Kunjungi setiap area di taman pernikahan!">
            <i class="bi bi-patch-check-fill" style="color:var(--hm-rose)"></i>
            <span>Stempel <strong data-hm-stamps>0/${stampableZones.length}</strong></span>
            <span class="hm-stamp-bar"><span class="hm-stamp-fill" data-hm-stamp-fill></span></span>
          </div>
          <button type="button" class="hm-wood-pill hm-online-pill" data-hm-online-btn title="Lihat & temui sesama tamu yang sedang online!">
            <span class="hm-online-dot" aria-hidden="true"></span>
            <span><strong data-hm-online-count>1</strong> Online</span>
          </button>
        </div>

        <div class="hm-hud-right">
          <button type="button" class="hm-hud-btn" data-hm-booth-quick title="Buka Photobooth Taman & Ajak Foto Bareng">
            <i class="bi bi-camera-fill" style="color:var(--hm-rose)"></i>
            <span class="hm-hide-xs">Photobooth</span>
          </button>
          <button type="button" class="hm-hud-btn is-sage" data-hm-map>
            <i class="bi bi-map-fill"></i>
            <span class="hm-hide-xs">Peta Taman</span>
          </button>
          <button type="button" class="hm-hud-btn" data-hm-avatar title="Ganti Karakter Tamu">
            <i class="bi bi-person-hearts"></i>
            <span class="hm-hide-xs">Avatar</span>
          </button>
          <button type="button" class="hm-hud-btn" data-hm-sfx title="Efek Suara Game">
            <i class="bi bi-volume-up-fill"></i>
          </button>
          ${
            options.mode === 'overlay'
              ? `<button type="button" class="hm-hud-btn is-accent" data-hm-exit>
                   <i class="bi bi-x-lg"></i>
                   <span>Kembali</span>
                 </button>`
              : `<button type="button" class="hm-hud-btn is-accent" data-hm-classic>
                   <i class="bi bi-journal-text"></i>
                   <span class="hm-hide-xs">Mode Klasik</span>
                 </button>`
          }
        </div>
      </div>

      <div class="hm-zone-toast" data-hm-zone-toast>
        <i class="bi bi-geo-alt-fill" style="color:var(--hm-gold-bright)"></i>
        <span data-hm-zone-toast-text>Taman Pernikahan</span>
      </div>

      <div class="hm-toast" data-hm-toast role="status"></div>

      <div class="hm-invite-banner is-hidden" data-hm-invite-banner role="alert">
        <div style="font-size:1.75rem; flex-shrink:0;">📸</div>
        <div class="flex-grow-1 min-w-0">
          <div class="small fw-bold" style="color:var(--hm-wood-dark);" data-hm-invite-title>Undangan Photobooth!</div>
          <div style="font-size:.73rem; color:var(--hm-muted);" data-hm-invite-desc>Temanmu mengajak foto bareng di Photobooth Taman!</div>
          <div class="d-flex gap-2 mt-2">
            <button type="button" class="hm-mini-btn is-green" data-hm-invite-accept><i class="bi bi-camera-fill me-1"></i>Ikut Foto!</button>
            <button type="button" class="hm-mini-btn" data-hm-invite-decline>Nanti</button>
          </div>
        </div>
      </div>

      <div class="hm-social-bar" aria-label="Sapa Tamu Online">
        <button type="button" class="hm-emote-btn" data-hm-emote="👋" title="Lambaikan Tangan">👋</button>
        <button type="button" class="hm-emote-btn" data-hm-emote="❤️" title="Kirim Hati">❤️</button>
        <button type="button" class="hm-emote-btn" data-hm-emote="🎉" title="Selamat!">🎉</button>
        <button type="button" class="hm-emote-btn" data-hm-emote="📸" title="Yuk Photobooth!">📸</button>
        <form class="hm-chat-form" data-hm-chat-form>
          <input type="text" class="hm-chat-input" data-hm-chat-input maxlength="55" placeholder="Sapa tamu..." autocomplete="off" />
        </form>
      </div>

      <div class="hm-bottom-hint">
        <button type="button" class="hm-interact-cta is-hidden" data-hm-interact-btn>
          <i class="bi bi-hand-index-thumb-fill"></i>
          <span data-hm-interact-label>Periksa Area</span>
        </button>
        <div class="hm-controls-tip">
          <i class="bi bi-arrows-move me-1"></i> WASD / Panah / Klik Taman untuk berjalan · <strong>Spasi / E</strong> untuk interaksi · <strong>M</strong> Peta
        </div>
      </div>

      <div class="hm-dpad-wrap" aria-label="Kontrol Arah">
        <div class="hm-dpad">
          <button type="button" class="hm-dpad-btn hm-dpad-up" data-dir="up" aria-label="Atas"><i class="bi bi-caret-up-fill"></i></button>
          <button type="button" class="hm-dpad-btn hm-dpad-down" data-dir="down" aria-label="Bawah"><i class="bi bi-caret-down-fill"></i></button>
          <button type="button" class="hm-dpad-btn hm-dpad-left" data-dir="left" aria-label="Kiri"><i class="bi bi-caret-left-fill"></i></button>
          <button type="button" class="hm-dpad-btn hm-dpad-right" data-dir="right" aria-label="Kanan"><i class="bi bi-caret-right-fill"></i></button>
          <div class="hm-dpad-center"></div>
        </div>
      </div>

      <div class="hm-action-pad">
        <button type="button" class="hm-a-btn" data-hm-mobile-action>
          <i class="bi bi-sparkles fs-5"></i>
          <span>CEK</span>
        </button>
      </div>

      <div class="hm-dialogue-box is-hidden" data-hm-dialogue>
        <div class="hm-dialogue-portrait" data-hm-dlg-portrait>💐</div>
        <div class="flex-grow-1 min-w-0">
          <div class="hm-dialogue-speaker" data-hm-dlg-speaker>Pemandu Taman</div>
          <p class="hm-dialogue-text" data-hm-dlg-text></p>
          <div class="hm-dialogue-actions" data-hm-dlg-actions></div>
        </div>
      </div>

      <div class="hm-modal-backdrop is-hidden" data-hm-modal>
        <div class="hm-modal-card" role="dialog" aria-modal="true">
          <div class="hm-modal-header">
            <div class="hm-modal-title-wrap">
              <span class="hm-modal-icon" data-hm-modal-icon><i class="bi bi-heart-fill"></i></span>
              <div>
                <div class="hm-modal-eyebrow" data-hm-modal-eyebrow>Taman Pernikahan</div>
                <h3 class="hm-modal-title" data-hm-modal-title>Section</h3>
              </div>
            </div>
            <button type="button" class="hm-modal-close" data-hm-modal-close aria-label="Tutup">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
          <div class="hm-modal-body" data-hm-modal-body></div>
        </div>
      </div>
    `;

    const canvas = containerEl.querySelector('.hm-canvas');
    const ctx = canvas.getContext('2d');
    const stampsEl = containerEl.querySelector('[data-hm-stamps]');
    const stampFillEl = containerEl.querySelector('[data-hm-stamp-fill]');
    const zoneToastEl = containerEl.querySelector('[data-hm-zone-toast]');
    const zoneToastTextEl = containerEl.querySelector('[data-hm-zone-toast-text]');
    const toastEl = containerEl.querySelector('[data-hm-toast]');
    const interactBtn = containerEl.querySelector('[data-hm-interact-btn]');
    const interactLabel = containerEl.querySelector('[data-hm-interact-label]');
    const dialogueEl = containerEl.querySelector('[data-hm-dialogue]');
    const dlgPortrait = containerEl.querySelector('[data-hm-dlg-portrait]');
    const dlgSpeaker = containerEl.querySelector('[data-hm-dlg-speaker]');
    const dlgText = containerEl.querySelector('[data-hm-dlg-text]');
    const dlgActions = containerEl.querySelector('[data-hm-dlg-actions]');
    const modalBackdrop = containerEl.querySelector('[data-hm-modal]');
    const modalCard = containerEl.querySelector('.hm-modal-card');
    const modalIcon = containerEl.querySelector('[data-hm-modal-icon]');
    const modalEyebrow = containerEl.querySelector('[data-hm-modal-eyebrow]');
    const modalTitle = containerEl.querySelector('[data-hm-modal-title]');
    const modalBody = containerEl.querySelector('[data-hm-modal-body]');
    const countdownEl = containerEl.querySelector('[data-hm-countdown]');
    const onlineCountEl = containerEl.querySelector('[data-hm-online-count]');
    const inviteBanner = containerEl.querySelector('[data-hm-invite-banner]');
    const inviteTitle = containerEl.querySelector('[data-hm-invite-title]');
    const inviteDesc = containerEl.querySelector('[data-hm-invite-desc]');
    const inviteAcceptBtn = containerEl.querySelector('[data-hm-invite-accept]');
    const inviteDeclineBtn = containerEl.querySelector('[data-hm-invite-decline]');

    // Live countdown in HUD
    let cdTimer = null;
    if (payload.eventTimestampMs && countdownEl) {
      const updateCd = () => {
        const diff = Math.max(0, payload.eventTimestampMs - Date.now());
        if (diff <= 0) {
          countdownEl.textContent = 'Hari Bahagia Telah Tiba!';
          return;
        }
        const days = Math.floor(diff / 86400000);
        const hrs = Math.floor((diff % 86400000) / 3600000);
        const mins = Math.floor((diff % 3600000) / 60000);
        countdownEl.textContent = `${days}h ${hrs}j ${mins}m menuju hari H`;
      };
      updateCd();
      cdTimer = setInterval(updateCd, 30000);
    }

    // Load PNG Sprite Sheets + Real Gallery Thumbnails!
    const assets = {
      tiles: new Image(),
      chars: new Image(),
      props: new Image(),
      loaded: { tiles: false, chars: false, props: false },
      galleryImgs: [],
    };
    const base = payload.gameAssetsBase || '/img/game/';
    assets.tiles.onload = () => { assets.loaded.tiles = true; };
    assets.chars.onload = () => { assets.loaded.chars = true; };
    assets.props.onload = () => { assets.loaded.props = true; };
    assets.tiles.src = payload.tilesetUrl || (base + 'tileset-garden.png?v=3');
    assets.chars.src = payload.charactersUrl || (base + 'sprites-characters.png?v=3');
    assets.props.src = payload.propsUrl || (base + 'props-venue.png?v=3');

    // Load up to 6 gallery photos for live canvas display on the wooden gallery boards & easels!
    (payload.galleries || []).slice(0, 6).forEach((g, idx) => {
      const img = new Image();
      img.onload = () => { assets.galleryImgs[idx] = img; };
      img.src = g.url;
    });

    // Persistent per-tab session ID so multiple tabs or devices appear as distinct live guests!
    let mySessionId = '';
    try {
      const storeKey = 'qavya_hm_sid_' + (payload.slug || 'demo');
      mySessionId = w.sessionStorage.getItem(storeKey) || '';
      if (!mySessionId) {
        mySessionId = 'g_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36).slice(-4);
        w.sessionStorage.setItem(storeKey, mySessionId);
      }
    } catch (e) {
      mySessionId = 'g_' + Math.random().toString(36).slice(2, 12);
    }

    // Game State
    const player = {
      x: 18.0 * TILE,
      y: 23.2 * TILE,
      dir: 'up',
      frame: 0,
      animTimer: 0,
      speed: 145,
      avatar: options.avatar || 'male',
      name: payload.guestShort || 'Tamu Undangan',
      moving: false,
      target: null, // { x, y, onArrive }
      chat: '',
      chatUntil: 0,
      emote: '',
      emoteUntil: 0,
    };

    // Online Multiplayer State
    const remotePlayers = new Map(); // session_id -> { session_id, name, avatar, x, y, tx, ty, dir, moving, frame, animTimer, chat, emote }
    let onlineCount = 1;
    let pendingChatOut = '';
    let pendingEmoteOut = '';
    let syncTimer = null;
    let syncInFlight = false;
    let currentInvite = null;
    const seenInviteIds = new Set();

    // Shared Photobooth Studio State
    let boothState = {
      code: '',
      frameStyle: 'polaroid', // 'polaroid' | 'strip'
      scene: isBallroom ? 'ballroom' : 'garden', // 'garden' | 'ballroom' | 'twilight' | 'cream'
      includeCouple: true,
      participants: [
        { key: mySessionId, name: player.name, avatar: player.avatar, status: 'online', sticker: 'none' },
      ],
      activeTab: 'online', // 'online' | 'offline'
    };
    let boothRefreshUi = null;

    const camera = { x: 0, y: 0, zoom: 1.6 };
    const keys = { up: false, down: false, left: false, right: false, shift: false };
    let activeTarget = null; // nearest zone or NPC
    let modalOpen = false;
    let dialogueOpen = false;
    let paused = false;
    let rafId = null;
    let lastTime = performance.now();
    let elapsed = 0;
    let lastAnnouncedZone = '';
    let allStampsCelebrated = false;

    // Ambient living particles (petals, butterflies, celebration bursts)
    const petals = Array.from({ length: 28 }, (_, i) => ({
      x: (i * 97) % WORLD_W,
      y: (i * 61) % WORLD_H,
      vx: 10 + (i % 4) * 5,
      vy: 14 + (i % 5) * 4,
      phase: i * 0.9,
      alt: i % 2,
    }));

    const butterflies = Array.from({ length: 6 }, (_, i) => ({
      x: 160 + i * 160,
      y: 180 + (i % 3) * 210,
      homeX: 160 + i * 160,
      homeY: 180 + (i % 3) * 210,
      angle: i * 1.1,
    }));

    const bursts = []; // { x, y, vx, vy, life, maxLife, kind: 'heart'|'sparkle'|'petal' }

    function spawnBurst(wx, wy, count, kind) {
      for (let i = 0; i < (count || 14); i++) {
        const ang = (Math.PI * 2 * i) / (count || 14) + (Math.random() - 0.5) * 0.4;
        const spd = 28 + Math.random() * 58;
        bursts.push({
          x: wx,
          y: wy,
          vx: Math.cos(ang) * spd,
          vy: Math.sin(ang) * spd - 24,
          life: 0,
          maxLife: 0.9 + Math.random() * 0.6,
          kind: kind || (i % 2 === 0 ? 'heart' : 'sparkle'),
        });
      }
    }

    function showGameToast(msg) {
      toastEl.textContent = msg;
      toastEl.classList.add('is-visible');
      clearTimeout(toastEl._t);
      toastEl._t = setTimeout(() => toastEl.classList.remove('is-visible'), 2700);
    }

    function announceZone(label) {
      if (!label || label === lastAnnouncedZone) return;
      lastAnnouncedZone = label;
      zoneToastTextEl.textContent = label;
      zoneToastEl.classList.add('is-visible');
      clearTimeout(zoneToastEl._t);
      zoneToastEl._t = setTimeout(() => zoneToastEl.classList.remove('is-visible'), 2400);
    }

    function awardStamp(zoneId) {
      const z = stampableZones.find((s) => s.id === zoneId);
      if (!z || visitedSet.has(zoneId)) return;
      visitedSet.add(zoneId);
      sfx.stamp();
      stampsEl.textContent = `${visitedSet.size}/${stampableZones.length}`;
      const pct = stampableZones.length ? Math.round((visitedSet.size / stampableZones.length) * 100) : 100;
      stampFillEl.style.width = pct + '%';
      spawnBurst(player.x, player.y - 16, 12, 'sparkle');
      showGameToast(`✨ Stempel "${z.short}" terkumpul! (${visitedSet.size}/${stampableZones.length})`);

      if (!allStampsCelebrated && visitedSet.size === stampableZones.length && stampableZones.length > 0) {
        allStampsCelebrated = true;
        setTimeout(() => {
          sfx.celebrate();
          spawnBurst(player.x, player.y - 14, 26, 'heart');
          showGameToast(`🎉 Semua area Taman Pernikahan telah dijelajahi!`);
        }, 600);
      }
    }

    /* ---------- Collision Check ---------- */
    function isBlocked(nx, ny) {
      const hw = 9;
      const hh = 7;
      const left = nx - hw;
      const right = nx + hw;
      const top = ny - hh;
      const bottom = ny + hh;

      if (left < TILE * 2 || right > WORLD_W - TILE * 2 || top < TILE * 2 || bottom > WORLD_H - TILE) {
        return true;
      }

      const corners = [
        [Math.floor(left / TILE), Math.floor(top / TILE)],
        [Math.floor(right / TILE), Math.floor(top / TILE)],
        [Math.floor(left / TILE), Math.floor(bottom / TILE)],
        [Math.floor(right / TILE), Math.floor(bottom / TILE)],
      ];
      for (const [tx, ty] of corners) {
        if (world.solidTiles.has(tx + ',' + ty)) return true;
      }

      for (const b of world.colliders) {
        if (right > b.x && left < b.x + b.w && bottom > b.y && top < b.y + b.h) {
          return true;
        }
      }
      return false;
    }

    /* ---------- Dialogue Box (Harvest Moon style!) ---------- */
    let typeTimer = null;
    function showDialogue(cfg) {
      dialogueOpen = true;
      dialogueEl.classList.remove('is-hidden');
      dlgSpeaker.textContent = cfg.speaker || 'Taman Pernikahan';
      if (cfg.portrait) {
        dlgPortrait.innerHTML = `<img src="${escHtml(cfg.portrait)}" alt="" />`;
      } else {
        dlgPortrait.textContent = cfg.emoji || '💐';
      }

      clearInterval(typeTimer);
      const full = cfg.text || '';
      dlgText.textContent = '';
      let idx = 0;
      sfx.blip();
      typeTimer = setInterval(() => {
        idx += 2;
        dlgText.textContent = full.slice(0, idx);
        if (idx >= full.length) {
          clearInterval(typeTimer);
        }
      }, 16);

      dlgActions.innerHTML = '';
      (cfg.buttons || []).forEach((btnCfg) => {
        const b = d.createElement('button');
        b.type = 'button';
        b.className = 'hm-hud-btn ' + (btnCfg.cls || '');
        b.innerHTML = btnCfg.html;
        b.addEventListener('click', () => {
          clearInterval(typeTimer);
          dlgText.textContent = full;
          btnCfg.onClick && btnCfg.onClick();
        });
        dlgActions.appendChild(b);
      });
    }

    function closeDialogue() {
      clearInterval(typeTimer);
      dialogueOpen = false;
      dialogueEl.classList.add('is-hidden');
    }

    /* ---------- Interactive Invitation Section Modals ---------- */
    function openModal(eyebrow, title, iconClass, htmlContent, onMounted, wide) {
      closeDialogue();
      modalOpen = true;
      if (modalCard) modalCard.classList.toggle('is-wide', !!wide);
      modalEyebrow.textContent = eyebrow;
      modalTitle.textContent = title;
      modalIcon.innerHTML = `<i class="bi ${escHtml(iconClass || 'bi-heart-fill')}"></i>`;
      modalBody.innerHTML = htmlContent;
      modalBackdrop.classList.remove('is-hidden');
      modalBody.scrollTop = 0;
      sfx.open();
      if (onMounted) onMounted(modalBody);
    }

    function closeModal() {
      if (!modalOpen) return;
      modalOpen = false;
      boothRefreshUi = null;
      if (modalCard) modalCard.classList.remove('is-wide');
      modalBackdrop.classList.add('is-hidden');
      // Stop any embedded YouTube iframe
      const ytFrame = modalBody.querySelector('iframe[data-hm-yt]');
      if (ytFrame) {
        ytFrame.src = '';
        if (options.onResumeMusic) options.onResumeMusic();
      }
      modalBody.innerHTML = '';
    }

    /* ---------- Online Presence & Live Photobooth API Helpers ---------- */
    function csrfToken() {
      const m = d.querySelector('meta[name="csrf-token"]');
      return m ? m.content : '';
    }

    async function postJson(url, bodyObj) {
      if (!url) return null;
      try {
        const res = await fetch(url, {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
          },
          body: JSON.stringify(bodyObj || {}),
        });
        if (!res.ok) return null;
        return await res.json();
      } catch (e) {
        return null;
      }
    }

    function sendEmote(emoji) {
      player.emote = emoji;
      player.emoteUntil = elapsed + 4.5;
      pendingEmoteOut = emoji;
      sfx.blip();
      spawnBurst(player.x, player.y - 20, 8, emoji === '❤️' ? 'heart' : 'sparkle');
      syncOnlineNow();
    }

    function sendChat(msg) {
      const clean = String(msg || '').trim().slice(0, 55);
      if (!clean) return;
      player.chat = clean;
      player.chatUntil = elapsed + 6.5;
      pendingChatOut = clean;
      sfx.blip();
      syncOnlineNow();
    }

    function showIncomingInvite(inv) {
      if (!inv || !inv.id || seenInviteIds.has(inv.id)) return;
      seenInviteIds.add(inv.id);
      currentInvite = inv;
      inviteTitle.textContent = `${inv.from_name} mengajak Photobooth!`;
      inviteDesc.textContent = `Yuk berpose bareng di Photobooth Taman (Kode: ${inv.booth_code})`;
      inviteBanner.classList.remove('is-hidden');
      sfx.notify();
    }

    function hideIncomingInvite(dismissOnServer) {
      if (dismissOnServer && currentInvite && payload.onlineUrls && payload.onlineUrls.boothDismiss) {
        postJson(payload.onlineUrls.boothDismiss, {
          session_id: mySessionId,
          invite_id: currentInvite.id,
        });
      }
      currentInvite = null;
      inviteBanner.classList.add('is-hidden');
    }

    async function syncOnlineNow() {
      const urls = payload.onlineUrls;
      if (!urls || !urls.sync || paused || syncInFlight) return;
      syncInFlight = true;
      const outChat = pendingChatOut;
      const outEmote = pendingEmoteOut;
      pendingChatOut = '';
      pendingEmoteOut = '';

      try {
        const res = await postJson(urls.sync, {
          session_id: mySessionId,
          name: player.name,
          avatar: player.avatar,
          x: Math.round(player.x),
          y: Math.round(player.y),
          dir: player.dir,
          moving: player.moving,
          chat: outChat || undefined,
          emote: outEmote || undefined,
          booth_code: boothState.code || undefined,
        });

        if (res && res.ok) {
          onlineCount = Math.max(1, Number(res.online_count || 1));
          if (onlineCountEl) onlineCountEl.textContent = String(onlineCount);

          const activeIds = new Set();
          (res.players || []).forEach((rp) => {
            activeIds.add(rp.session_id);
            const ex = remotePlayers.get(rp.session_id);
            if (ex) {
              ex.name = rp.name;
              ex.avatar = rp.avatar;
              ex.tx = rp.x;
              ex.ty = rp.y;
              ex.dir = rp.dir;
              ex.moving = !!rp.moving;
              ex.chat = rp.chat || '';
              ex.emote = rp.emote || '';
            } else {
              remotePlayers.set(rp.session_id, {
                session_id: rp.session_id,
                name: rp.name,
                avatar: rp.avatar,
                x: rp.x,
                y: rp.y,
                tx: rp.x,
                ty: rp.y,
                dir: rp.dir || 'down',
                moving: !!rp.moving,
                frame: 0,
                animTimer: 0,
                chat: rp.chat || '',
                emote: rp.emote || '',
              });
              showGameToast(`🟢 ${rp.name} baru bergabung di Taman Pernikahan!`);
            }
          });
          for (const id of Array.from(remotePlayers.keys())) {
            if (!activeIds.has(id)) remotePlayers.delete(id);
          }

          if (Array.isArray(res.invites) && res.invites.length > 0 && !currentInvite) {
            showIncomingInvite(res.invites[0]);
          }

          // Live-update Photobooth participants if another guest just joined our booth!
          if (res.active_booth && boothState.code && res.active_booth.code === boothState.code) {
            const incomingP = res.active_booth.participants || [];
            if (incomingP.length > boothState.participants.length) {
              const prevNames = new Set(boothState.participants.map((p) => p.name));
              const newcomer = incomingP.find((p) => !prevNames.has(p.name));
              boothState.participants = incomingP;
              if (newcomer) {
                sfx.stamp();
                showGameToast(`📸 ${newcomer.name} bergabung ke Photobooth bersamamu!`);
              }
              if (boothRefreshUi) boothRefreshUi();
            } else {
              // Sync joined status updates (e.g. invited_offline -> joined)
              let changed = false;
              incomingP.forEach((ip) => {
                const match = boothState.participants.find((p) => p.key === ip.key || p.name === ip.name);
                if (match && match.status !== ip.status) {
                  match.status = ip.status;
                  match.avatar = ip.avatar;
                  changed = true;
                }
              });
              if (changed && boothRefreshUi) boothRefreshUi();
            }
          }
        }
      } finally {
        syncInFlight = false;
      }
    }

    function sendLeaveBeacon() {
      const urls = payload.onlineUrls;
      if (!urls || !urls.leave) return;
      try {
        const fd = new FormData();
        fd.append('_token', csrfToken());
        fd.append('session_id', mySessionId);
        if (navigator.sendBeacon) {
          navigator.sendBeacon(urls.leave, fd);
        }
      } catch (e) { /* noop */ }
    }

    /* ---------- Online Guests Directory Modal ---------- */
    function openOnlineGuestsModal() {
      const peers = Array.from(remotePlayers.values());
      openModal(
        'Tamu Online Bersamaan',
        `Tamu di Taman (${peers.length + 1} Online)`,
        'bi-people-fill',
        `
          <div class="hm-card-box mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div>
                <div class="small fw-bold" style="color:var(--hm-sage);">Karakter Anda</div>
                <div class="small text-secondary">Nama ini tampil di atas karakter Anda untuk tamu lain.</div>
              </div>
              <form class="d-flex gap-2" data-hm-rename-form>
                <input type="text" class="hm-input" style="max-width:170px; padding:5px 9px;" name="my_name" value="${escHtml(player.name)}" maxlength="32" required />
                <button type="submit" class="hm-mini-btn is-green">Simpan</button>
              </form>
            </div>
          </div>

          <div class="hm-card-box">
            <div class="small fw-bold mb-2">
              <i class="bi bi-broadcast me-1" style="color:#22c55e;"></i>
              Sesama Tamu yang Sedang Online (${peers.length})
            </div>
            ${
              peers.length === 0
                ? `<div class="text-center py-3 small" style="color:var(--hm-muted);">
                     Belum ada tamu lain yang sedang membuka undangan saat ini.<br/>
                     <span class="d-inline-block mt-1">Tips: Bagikan link undangan atau buka Photobooth untuk mengajak teman yang belum online!</span>
                     <div class="mt-3">
                       <button type="button" class="hm-hud-btn is-accent" data-hm-open-booth-from-online>
                         <i class="bi bi-camera-fill"></i> Buka Photobooth &amp; Undang Teman
                       </button>
                     </div>
                   </div>`
                : `<div class="hm-guest-scroll" style="max-height:260px;">
                     ${peers
                       .map(
                         (rp) => `
                           <div class="hm-guest-row">
                             <div class="d-flex align-items-center gap-2 min-w-0">
                               <span class="hm-online-dot"></span>
                               <span class="small fw-bold text-truncate">${escHtml(rp.name)}</span>
                               <span style="font-size:.68rem; color:var(--hm-muted);">${rp.avatar === 'female' ? '👗' : '🤵'}</span>
                             </div>
                             <div class="d-flex gap-1">
                               <button type="button" class="hm-mini-btn" data-hm-visit-peer="${escHtml(rp.session_id)}">Hampiri</button>
                               <button type="button" class="hm-mini-btn is-rose" data-hm-invite-peer="${escHtml(rp.session_id)}"><i class="bi bi-camera-fill me-1"></i>Ajak Foto</button>
                             </div>
                           </div>
                         `
                       )
                       .join('')}
                   </div>`
            }
          </div>
        `,
        (body) => {
          const rf = body.querySelector('[data-hm-rename-form]');
          if (rf) {
            rf.addEventListener('submit', (e) => {
              e.preventDefault();
              const nm = String(new FormData(rf).get('my_name') || '').trim().slice(0, 32);
              if (nm) {
                player.name = nm;
                const me = boothState.participants.find((p) => p.key === mySessionId);
                if (me) me.name = nm;
                syncOnlineNow();
                showGameToast(`Nama karakter diperbarui menjadi "${nm}"`);
              }
            });
          }
          const ob = body.querySelector('[data-hm-open-booth-from-online]');
          if (ob) ob.addEventListener('click', () => openPhotoboothModal());

          body.querySelectorAll('[data-hm-visit-peer]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const rp = remotePlayers.get(btn.dataset.hmVisitPeer);
              closeModal();
              if (!rp) return;
              player.x = Math.max(TILE * 2.5, Math.min(WORLD_W - TILE * 2.5, rp.x));
              player.y = Math.max(TILE * 2.5, Math.min(WORLD_H - TILE * 2, rp.y + 26));
              player.dir = 'up';
              player.target = null;
              sendEmote('👋');
              showGameToast(`Menghampiri ${rp.name}!`);
            });
          });

          body.querySelectorAll('[data-hm-invite-peer]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const rp = remotePlayers.get(btn.dataset.hmInvitePeer);
              if (!rp) return;
              invitePeerToPhotobooth(rp);
            });
          });
        }
      );
    }

    async function saveBoothOnServer(inviteTargetSid) {
      const urls = payload.onlineUrls;
      if (!urls || !urls.boothUpsert) {
        if (!boothState.code) boothState.code = Math.random().toString(36).slice(2, 8).toUpperCase();
        return boothState;
      }
      const res = await postJson(urls.boothUpsert, {
        session_id: mySessionId,
        code: boothState.code || undefined,
        host_name: player.name,
        host_avatar: player.avatar,
        frame_style: boothState.frameStyle,
        scene: boothState.scene,
        include_couple: boothState.includeCouple,
        participants: boothState.participants,
        invite_target_sid: inviteTargetSid || undefined,
      });
      if (res && res.ok && res.booth) {
        boothState.code = res.booth.code;
        return res.booth;
      }
      if (!boothState.code) boothState.code = Math.random().toString(36).slice(2, 8).toUpperCase();
      return boothState;
    }

    async function invitePeerToPhotobooth(rp) {
      // Ensure self is in participants
      if (!boothState.participants.some((p) => p.key === mySessionId)) {
        boothState.participants.unshift({
          key: mySessionId,
          name: player.name,
          avatar: player.avatar,
          status: 'online',
          sticker: 'none',
        });
      }
      if (!boothState.participants.some((p) => p.key === rp.session_id) && boothState.participants.length < 4) {
        boothState.participants.push({
          key: rp.session_id,
          name: rp.name,
          avatar: rp.avatar,
          status: 'online',
          sticker: 'none',
        });
      }
      await saveBoothOnServer(rp.session_id);
      sfx.notify();
      showGameToast(`📸 Undangan Photobooth dikirim ke ${rp.name}!`);
      openPhotoboothModal();
    }

    async function joinBoothByCode(code) {
      const urls = payload.onlineUrls;
      if (!urls || !urls.boothShowBase || !code) return;
      const res = await postJson(`${urls.boothShowBase}/${encodeURIComponent(code)}/join`, {
        session_id: mySessionId,
        name: player.name,
        avatar: player.avatar,
      });
      if (res && res.ok && res.booth) {
        boothState.code = res.booth.code;
        boothState.frameStyle = res.booth.frame_style || 'polaroid';
        boothState.scene = res.booth.scene || 'garden';
        boothState.includeCouple = res.booth.include_couple !== false;
        boothState.participants = res.booth.participants || boothState.participants;
        // Teleport right in front of Photobooth Taman!
        player.x = 12.1 * TILE;
        player.y = 6.7 * TILE;
        player.dir = 'up';
        player.target = null;
        hideIncomingInvite(false);
        spawnBurst(player.x, player.y - 16, 18, 'sparkle');
        showGameToast(`📸 Bergabung di Photobooth bersama ${res.booth.host_name}!`);
        openPhotoboothModal();
      } else {
        showGameToast('Sesi photobooth tidak ditemukan atau sudah berakhir.');
      }
    }

    /* ---------- Interactive Wedding Photobooth Studio ---------- */
    function drawPhotoboothCanvas(cv, poseOverride) {
      if (!cv) return;
      const isStrip = boothState.frameStyle === 'strip';
      const W = isStrip ? 600 : 760;
      const H = isStrip ? 1320 : 940;
      if (cv.width !== W || cv.height !== H) {
        cv.width = W;
        cv.height = H;
      }
      const g = cv.getContext('2d');
      g.imageSmoothingEnabled = false;

      // Outer Polaroid / Strip Paper Frame
      g.fillStyle = boothState.scene === 'twilight' || boothState.scene === 'ballroom' ? '#1c1526' : '#fffdf7';
      g.fillRect(0, 0, W, H);
      g.strokeStyle = '#d9b568';
      g.lineWidth = 8;
      g.strokeRect(12, 12, W - 24, H - 24);

      const drawSingleFrame = (fx, fy, fw, fh, poseIdx) => {
        g.save();
        g.beginPath();
        g.rect(fx, fy, fw, fh);
        g.clip();

        // Scene Backdrop
        if (boothState.scene === 'ballroom') {
          const sk = g.createLinearGradient(fx, fy, fx, fy + fh);
          sk.addColorStop(0, '#2a1d38');
          sk.addColorStop(0.54, '#592038');
          sk.addColorStop(0.55, '#ede3d2');
          sk.addColorStop(1, '#d8c8ae');
          g.fillStyle = sk;
          g.fillRect(fx, fy, fw, fh);
          // Arched ballroom windows & chandelier glow
          g.fillStyle = '#182142';
          for (let i = 0; i < 3; i++) {
            const wx = fx + 44 + i * Math.floor((fw - 88) / 2.2);
            g.fillRect(wx, fy + 24, 68, 120);
            g.strokeStyle = '#e5b852';
            g.lineWidth = 3;
            g.strokeRect(wx, fy + 24, 68, 120);
          }
          g.fillStyle = 'rgba(255, 232, 145, 0.22)';
          g.beginPath();
          g.arc(fx + fw / 2, fy + fh * 0.34, fw * 0.34, 0, Math.PI * 2);
          g.fill();
        } else if (boothState.scene === 'twilight') {
          const sk = g.createLinearGradient(fx, fy, fx, fy + fh);
          sk.addColorStop(0, '#182345');
          sk.addColorStop(0.62, '#3d3463');
          sk.addColorStop(1, '#345c38');
          g.fillStyle = sk;
          g.fillRect(fx, fy, fw, fh);
          // Twinkling stars & fairy lights
          g.fillStyle = '#ffe58f';
          for (let i = 0; i < 24; i++) {
            const sx = fx + ((i * 73) % fw);
            const sy = fy + 14 + ((i * 41) % Math.floor(fh * 0.48));
            g.fillRect(sx, sy, 4, 4);
          }
        } else if (boothState.scene === 'cream') {
          const sk = g.createLinearGradient(fx, fy, fx, fy + fh);
          sk.addColorStop(0, '#fdf2de');
          sk.addColorStop(0.68, '#f5e2c1');
          sk.addColorStop(1, '#79b359');
          g.fillStyle = sk;
          g.fillRect(fx, fy, fw, fh);
        } else {
          // Classic Sunlit Harvest Moon Garden
          const sk = g.createLinearGradient(fx, fy, fx, fy + fh);
          sk.addColorStop(0, '#8dd5f7');
          sk.addColorStop(0.55, '#dff6e8');
          sk.addColorStop(0.56, '#76b852');
          sk.addColorStop(1, '#5d9e3d');
          g.fillStyle = sk;
          g.fillRect(fx, fy, fw, fh);
        }

        // Draw crisp pixel-art Pelaminan Gazebo & Sakura Trees in background!
        if (assets.loaded.props) {
          const pr = PROP_RECTS.pelaminan_gazebo;
          const tr = PROP_RECTS.tree_sakura;
          const gzW = Math.round(fw * 0.68);
          const gzH = Math.round((gzW * pr[3]) / pr[2]);
          const trW = Math.round(fw * 0.28);
          const trH = Math.round((trW * tr[3]) / tr[2]);
          g.drawImage(assets.props, tr[0], tr[1], tr[2], tr[3], fx - 18, fy + fh - trH - 26, trW, trH);
          g.drawImage(assets.props, tr[0], tr[1], tr[2], tr[3], fx + fw - trW + 18, fy + fh - trH - 26, trW, trH);
          g.drawImage(assets.props, pr[0], pr[1], pr[2], pr[3], fx + (fw - gzW) / 2, fy + fh - gzH - 24, gzW, gzH);
        }

        // Warm Fairy Lights Arc across top of frame
        g.strokeStyle = 'rgba(255, 224, 130, 0.55)';
        g.lineWidth = 3;
        g.beginPath();
        g.moveTo(fx, fy + 28);
        g.quadraticCurveTo(fx + fw / 2, fy + 64, fx + fw, fy + 28);
        g.stroke();
        for (let i = 1; i < 9; i++) {
          const t = i / 9;
          const lx = fx + t * fw;
          const ly = fy + 28 + Math.sin(t * Math.PI) * 20;
          g.fillStyle = 'rgba(255, 232, 138, 0.35)';
          g.beginPath();
          g.arc(lx, ly, 12, 0, Math.PI * 2);
          g.fill();
          g.fillStyle = '#fff5bd';
          g.beginPath();
          g.arc(lx, ly, 4.5, 0, Math.PI * 2);
          g.fill();
        }

        // Build Cast List (Guests + Optional Couple in Center!)
        const cast = [];
        const guests = boothState.participants.slice(0, 4);
        const leftHalf = guests.slice(0, Math.ceil(guests.length / 2));
        const rightHalf = guests.slice(Math.ceil(guests.length / 2));

        leftHalf.forEach((p) => cast.push({ kind: 'guest', ...p }));
        if (boothState.includeCouple) {
          cast.push({ kind: 'groom', name: payload.groomNick, sticker: 'none' });
          cast.push({ kind: 'bride', name: payload.brideNick, sticker: 'none' });
        }
        rightHalf.forEach((p) => cast.push({ kind: 'guest', ...p }));

        // Draw crisp pixel-art characters posing together!
        const spriteDrawSize = isStrip ? 102 : 126;
        const stepX = Math.min(spriteDrawSize * 0.84, (fw - 70) / Math.max(1, cast.length));
        const totalRowW = (cast.length - 1) * stepX;
        const startX = fx + fw / 2 - totalRowW / 2;
        const baseY = fy + fh - (isStrip ? 126 : 156);

        cast.forEach((c, idx) => {
          const cx = startX + idx * stepX;
          // Fun pose variation for 3-pose strip!
          const jump = poseIdx === 1 ? -14 : 0;
          const walkFrame = poseIdx === 1 ? 1 : poseIdx === 2 ? 3 : 0;
          const cy = baseY + jump;

          if (assets.loaded.chars) {
            let row = 0;
            let col = walkFrame;
            if (c.kind === 'groom') {
              row = 4;
              col = poseIdx % 2;
            } else if (c.kind === 'bride') {
              row = 4;
              col = 4 + (poseIdx % 2);
            } else {
              row = c.avatar === 'female' ? 2 : 0;
              col = walkFrame;
            }
            g.drawImage(
              assets.chars,
              col * 32,
              row * 32,
              32,
              32,
              Math.round(cx - spriteDrawSize / 2),
              Math.round(cy),
              spriteDrawSize,
              spriteDrawSize
            );
          }

          // Cute Sticker / Prop Accessory!
          g.save();
          g.textAlign = 'center';
          g.font = `${isStrip ? 26 : 32}px serif`;
          if (c.sticker === 'crown') g.fillText('👑', cx, cy + 12);
          else if (c.sticker === 'glasses') g.fillText('🕶️', cx, cy + spriteDrawSize * 0.42);
          else if (c.sticker === 'heart' || poseIdx === 2) g.fillText('💖', cx + 18, cy + 8);
          else if (c.sticker === 'sparkle') g.fillText('✨', cx, cy + 6);
          g.restore();

          // Name Pill below each character
          g.save();
          g.font = `700 ${isStrip ? 14 : 16}px "Plus Jakarta Sans", sans-serif`;
          const label = c.name || 'Tamu';
          const tw = g.measureText(label).width + 18;
          const bx = cx - tw / 2;
          const by = baseY + spriteDrawSize - 2;
          g.fillStyle = c.kind === 'groom' || c.kind === 'bride' ? 'rgba(217, 82, 107, 0.92)' : 'rgba(54, 33, 20, 0.88)';
          g.beginPath();
          g.roundRect(bx, by, tw, 24, 12);
          g.fill();
          g.strokeStyle = '#ffe184';
          g.lineWidth = 1.5;
          g.stroke();
          g.fillStyle = '#fffdf8';
          g.textAlign = 'center';
          g.textBaseline = 'middle';
          g.fillText(label, cx, by + 12.5);
          g.restore();
        });

        // Pose tag on Strip
        if (isStrip) {
          const poseLabels = ['POSE 01 · SENYUM 🌸', 'POSE 02 · LOMPAT BAHAGIA 🎉', 'POSE 03 · TEBAR HATI 💕'];
          g.fillStyle = 'rgba(44, 28, 18, 0.72)';
          g.beginPath();
          g.roundRect(fx + 14, fy + 14, 210, 26, 13);
          g.fill();
          g.fillStyle = '#ffe184';
          g.font = '700 12px "Plus Jakarta Sans", sans-serif';
          g.textAlign = 'left';
          g.textBaseline = 'middle';
          g.fillText(poseLabels[poseIdx % 3], fx + 26, fy + 27);
        }

        // Frame border
        g.strokeStyle = '#4a2c1a';
        g.lineWidth = 4;
        g.strokeRect(fx, fy, fw, fh);
        g.restore();
      };

      if (isStrip) {
        drawSingleFrame(38, 36, W - 76, 355, 0);
        drawSingleFrame(38, 412, W - 76, 355, 1);
        drawSingleFrame(38, 788, W - 76, 355, 2);
      } else {
        drawSingleFrame(42, 42, W - 84, 660, poseOverride || 0);
      }

      // Cozy Wedding Souvenir Footer Caption
      const footY = isStrip ? 1192 : 760;
      const isDark = boothState.scene === 'twilight' || boothState.scene === 'ballroom';
      g.fillStyle = isDark ? '#ffe184' : '#4a2c1a';
      g.textAlign = 'center';
      g.font = `700 ${isStrip ? 42 : 52}px "Cormorant Garamond", Georgia, serif`;
      g.fillText(`${payload.groomNick} & ${payload.brideNick}`, W / 2, footY + 34);

      g.fillStyle = isDark ? '#e6daf5' : '#6c5749';
      g.font = `700 ${isStrip ? 16 : 18}px "Plus Jakarta Sans", sans-serif`;
      g.fillText(`${isBallroom ? 'GRAND BALLROOM' : 'WEDDING GARDEN'} PHOTOBOOTH · ${payload.eventDateShort || ''} · ${payload.eventCity || ''}`, W / 2, footY + 68);

      const namesLine = boothState.participants.map((p) => p.name).join(' · ');
      g.fillStyle = isDark ? '#ffb5c5' : '#b83b54';
      g.font = `600 ${isStrip ? 15 : 17}px "Plus Jakarta Sans", sans-serif`;
      g.fillText(`Bersama: ${namesLine}`, W / 2, footY + 98);
    }

    function openPhotoboothModal() {
      awardStamp('photobooth');
      // Keep self synced with current name & avatar
      const me = boothState.participants.find((p) => p.key === mySessionId);
      if (me) {
        me.name = player.name;
        me.avatar = player.avatar;
      } else if (boothState.participants.length < 4) {
        boothState.participants.unshift({
          key: mySessionId,
          name: player.name,
          avatar: player.avatar,
          status: 'online',
          sticker: 'none',
        });
      }

      const renderBoothHtml = () => {
        const onlinePeers = Array.from(remotePlayers.values());
        const onlineNamesLower = new Set([player.name.toLowerCase(), ...onlinePeers.map((p) => p.name.toLowerCase())]);
        const offlineGuests = (payload.invitedGuests || []).filter(
          (g) => !onlineNamesLower.has(String(g.name || '').toLowerCase())
        );

        const stickers = [
          { id: 'none', label: 'Polos' },
          { id: 'crown', label: '👑 Mahkota' },
          { id: 'glasses', label: '🕶️ Kacamata' },
          { id: 'heart', label: '💖 Hati' },
          { id: 'sparkle', label: '✨ Bintang' },
        ];

        return `
          <div class="hm-booth-layout">
            <div>
              <div class="hm-booth-stage">
                <canvas class="hm-booth-canvas" data-hm-booth-cv></canvas>
                <div class="hm-booth-countdown is-hidden" data-hm-booth-cd>3</div>
                <div class="hm-booth-flash" data-hm-booth-flash></div>
              </div>

              <div class="d-flex flex-wrap gap-2 mt-2 justify-content-center">
                <button type="button" class="hm-hud-btn is-accent" data-hm-snap>
                  <i class="bi bi-camera-fill"></i> Jepret &amp; Simpan Foto!
                </button>
                <button type="button" class="hm-hud-btn is-sage" data-hm-download-direct>
                  <i class="bi bi-download"></i> Unduh PNG
                </button>
              </div>
              <div class="text-center mt-2" style="font-size:.72rem; color:var(--hm-muted);">
                ${boothState.code ? `Kode Ruang Photobooth: <strong>#${escHtml(boothState.code)}</strong>` : 'Sesi Photobooth siap dibagikan ke teman online maupun belum online!'}
              </div>
            </div>

            <div class="d-flex flex-column gap-2">
              <!-- Style & Scene Controls -->
              <div class="hm-card-box p-3">
                <div class="row g-2 align-items-center">
                  <div class="col-6">
                    <label class="small fw-bold d-block mb-1" style="font-size:.72rem;">Format Cetak</label>
                    <select class="hm-input" style="padding:5px 8px; font-size:.78rem;" data-hm-booth-format>
                      <option value="polaroid" ${boothState.frameStyle === 'polaroid' ? 'selected' : ''}>Kartu Polaroid</option>
                      <option value="strip" ${boothState.frameStyle === 'strip' ? 'selected' : ''}>Photo Strip (3 Pose)</option>
                    </select>
                  </div>
                  <div class="col-6">
                    <label class="small fw-bold d-block mb-1" style="font-size:.72rem;">Suasana Latar</label>
                    <select class="hm-input" style="padding:5px 8px; font-size:.78rem;" data-hm-booth-scene>
                      <option value="ballroom" ${boothState.scene === 'ballroom' ? 'selected' : ''}>Grand Ballroom Crystal</option>
                      <option value="garden" ${boothState.scene === 'garden' ? 'selected' : ''}>Taman Pelaminan</option>
                      <option value="twilight" ${boothState.scene === 'twilight' ? 'selected' : ''}>Sakura Twilight</option>
                      <option value="cream" ${boothState.scene === 'cream' ? 'selected' : ''}>Polaroid Cream</option>
                    </select>
                  </div>
                  <div class="col-12 mt-2 d-flex align-items-center justify-content-between">
                    <label class="d-inline-flex align-items-center gap-2 small fw-bold" style="cursor:pointer;">
                      <input type="checkbox" data-hm-booth-couple ${boothState.includeCouple ? 'checked' : ''} />
                      <span>💍 Foto Bareng Mempelai (${escHtml(payload.groomNick)} &amp; ${escHtml(payload.brideNick)})</span>
                    </label>
                  </div>
                </div>
              </div>

              <!-- Current Participants in Frame -->
              <div class="hm-card-box p-3">
                <div class="small fw-bold mb-2">Peserta di Dalam Frame (${boothState.participants.length}/4)</div>
                <div class="hm-booth-chip-list">
                  ${boothState.participants
                    .map(
                      (p, idx) => `
                        <div class="hm-participant-chip ${p.status === 'invited_offline' ? 'is-offline' : 'is-online'}">
                          <span>${p.avatar === 'female' ? '👗' : '🤵'} ${escHtml(p.name)}</span>
                          <select data-hm-p-sticker="${idx}" style="border:1px solid #d5be98; border-radius:6px; font-size:.66rem; padding:1px 3px; background:#fff;">
                            ${stickers.map((s) => `<option value="${s.id}" ${p.sticker === s.id ? 'selected' : ''}>${s.label}</option>`).join('')}
                          </select>
                          ${
                            p.key !== mySessionId
                              ? `<button type="button" data-hm-p-remove="${idx}" style="border:0; background:none; color:#b8334d; font-weight:900; padding:0 2px; cursor:pointer;" title="Keluarkan">&times;</button>`
                              : ''
                          }
                        </div>
                      `
                    )
                    .join('')}
                </div>
              </div>

              <!-- Invite Online OR Offline Guests Tabs -->
              <div class="hm-card-box p-3">
                <div class="hm-booth-tabs">
                  <button type="button" class="hm-booth-tab ${boothState.activeTab === 'online' ? 'is-active' : ''}" data-hm-booth-tab="online">
                    🟢 Tamu Online (${onlinePeers.length})
                  </button>
                  <button type="button" class="hm-booth-tab ${boothState.activeTab === 'offline' ? 'is-active' : ''}" data-hm-booth-tab="offline">
                    ⚪ Belum Online / Undang
                  </button>
                </div>

                ${
                  boothState.activeTab === 'online'
                    ? `
                      <div class="hm-guest-scroll">
                        ${
                          onlinePeers.length === 0
                            ? `<div class="text-center small py-2" style="color:var(--hm-muted);">
                                 Belum ada tamu lain yang sedang online sekarang.<br/>
                                 Pindah ke tab <strong>"Belum Online / Undang"</strong> untuk mengajak teman via link WA atau langsung pose dengan avatarnya!
                               </div>`
                            : onlinePeers
                                .map((rp) => {
                                  const inFrame = boothState.participants.some((p) => p.key === rp.session_id);
                                  return `
                                    <div class="hm-guest-row">
                                      <div class="d-flex align-items-center gap-2 min-w-0">
                                        <span class="hm-online-dot"></span>
                                        <span class="small fw-bold text-truncate">${escHtml(rp.name)}</span>
                                      </div>
                                      <div class="d-flex gap-1">
                                        <button type="button" class="hm-mini-btn is-rose" data-hm-live-invite="${escHtml(rp.session_id)}">
                                          ${inFrame ? 'Kirim Ulang' : '📸 Ajak Live!'}
                                        </button>
                                      </div>
                                    </div>
                                  `;
                                })
                                .join('')
                        }
                      </div>
                    `
                    : `
                      <form class="d-flex gap-1 mb-2" data-hm-add-offline-form>
                        <input type="text" name="friend_name" class="hm-input" style="padding:5px 8px; font-size:.76rem;" maxlength="30" placeholder="Ketik nama teman..." required />
                        <select name="friend_avatar" class="hm-input" style="width:82px; padding:5px 6px; font-size:.74rem;">
                          <option value="male">Pria</option>
                          <option value="female">Wanita</option>
                        </select>
                        <button type="submit" class="hm-mini-btn is-green">+ Tambah</button>
                      </form>

                      ${
                        offlineGuests.length
                          ? `<div class="hm-guest-scroll mb-2">
                               ${offlineGuests
                                 .slice(0, 14)
                                 .map((og) => {
                                   const inFrame = boothState.participants.some((p) => p.name.toLowerCase() === og.name.toLowerCase());
                                   return `
                                     <div class="hm-guest-row">
                                       <div class="small fw-semibold text-truncate">${og.avatar === 'female' ? '👗' : '🤵'} ${escHtml(og.name)}</div>
                                       <button type="button" class="hm-mini-btn ${inFrame ? '' : 'is-green'}" data-hm-pick-offline="${escHtml(og.name)}" data-hm-pick-av="${escHtml(og.avatar)}" ${inFrame ? 'disabled' : ''}>
                                         ${inFrame ? '✓ Di Frame' : '+ Masuk Frame'}
                                       </button>
                                     </div>
                                   `;
                                 })
                                 .join('')}
                             </div>`
                          : ''
                      }

                      <div class="pt-2 border-top d-flex flex-wrap gap-2">
                        <button type="button" class="hm-mini-btn is-wa flex-grow-1 py-1.5" data-hm-share-wa>
                          <i class="bi bi-whatsapp me-1"></i> Undang via WhatsApp
                        </button>
                        <button type="button" class="hm-mini-btn flex-grow-1 py-1.5" data-hm-copy-booth-link>
                          <i class="bi bi-link-45deg me-1"></i> Salin Link Photobooth
                        </button>
                      </div>
                      <div class="mt-1" style="font-size:.67rem; color:var(--hm-muted);">
                        Teman yang belum online bisa membuka link undangan ini kapan saja dan langsung masuk ke sesi Photobooth bersama karaktermu!
                      </div>
                    `
                }
              </div>
            </div>
          </div>
        `;
      };

      const bindBooth = (body) => {
        const cv = body.querySelector('[data-hm-booth-cv]');
        drawPhotoboothCanvas(cv, 0);

        const refresh = () => {
          body.innerHTML = renderBoothHtml();
          bindBooth(body);
        };
        boothRefreshUi = refresh;

        body.querySelector('[data-hm-booth-format]').addEventListener('change', (e) => {
          boothState.frameStyle = e.target.value;
          sfx.blip();
          drawPhotoboothCanvas(cv, 0);
        });
        body.querySelector('[data-hm-booth-scene]').addEventListener('change', (e) => {
          boothState.scene = e.target.value;
          sfx.blip();
          drawPhotoboothCanvas(cv, 0);
        });
        body.querySelector('[data-hm-booth-couple]').addEventListener('change', (e) => {
          boothState.includeCouple = !!e.target.checked;
          sfx.blip();
          drawPhotoboothCanvas(cv, 0);
        });

        body.querySelectorAll('[data-hm-p-sticker]').forEach((sel) => {
          sel.addEventListener('change', () => {
            const idx = Number(sel.dataset.hmPSticker);
            if (boothState.participants[idx]) {
              boothState.participants[idx].sticker = sel.value;
              sfx.blip();
              drawPhotoboothCanvas(cv, 0);
            }
          });
        });

        body.querySelectorAll('[data-hm-p-remove]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const idx = Number(btn.dataset.hmPRemove);
            boothState.participants.splice(idx, 1);
            sfx.blip();
            refresh();
          });
        });

        body.querySelectorAll('[data-hm-booth-tab]').forEach((t) => {
          t.addEventListener('click', () => {
            boothState.activeTab = t.dataset.hmBoothTab;
            sfx.blip();
            refresh();
          });
        });

        // Live invite an online peer!
        body.querySelectorAll('[data-hm-live-invite]').forEach((btn) => {
          btn.addEventListener('click', async () => {
            const rp = remotePlayers.get(btn.dataset.hmLiveInvite);
            if (!rp) return;
            if (!boothState.participants.some((p) => p.key === rp.session_id)) {
              if (boothState.participants.length >= 4) {
                showGameToast('Maksimal 4 tamu dalam satu frame!');
                return;
              }
              boothState.participants.push({
                key: rp.session_id,
                name: rp.name,
                avatar: rp.avatar,
                status: 'online',
                sticker: 'none',
              });
            }
            await saveBoothOnServer(rp.session_id);
            sfx.notify();
            showGameToast(`📸 Undangan live terkirim ke ${rp.name}!`);
            refresh();
          });
        });

        // Pick an offline guest from wedding guest list
        body.querySelectorAll('[data-hm-pick-offline]').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (boothState.participants.length >= 4) {
              showGameToast('Maksimal 4 tamu dalam satu frame!');
              return;
            }
            boothState.participants.push({
              key: 'off_' + Math.random().toString(36).slice(2, 8),
              name: btn.dataset.hmPickOffline,
              avatar: btn.dataset.hmPickAv === 'female' ? 'female' : 'male',
              status: 'invited_offline',
              sticker: 'none',
            });
            sfx.blip();
            refresh();
          });
        });

        // Add custom offline friend by name
        const addOffForm = body.querySelector('[data-hm-add-offline-form]');
        if (addOffForm) {
          addOffForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (boothState.participants.length >= 4) {
              showGameToast('Maksimal 4 tamu dalam satu frame!');
              return;
            }
            const fd = new FormData(addOffForm);
            const nm = String(fd.get('friend_name') || '').trim().slice(0, 30);
            const av = fd.get('friend_avatar') === 'female' ? 'female' : 'male';
            if (!nm) return;
            boothState.participants.push({
              key: 'off_' + Math.random().toString(36).slice(2, 8),
              name: nm,
              avatar: av,
              status: 'invited_offline',
              sticker: 'none',
            });
            sfx.blip();
            refresh();
          });
        }

        // Build persistent share link for offline friends (?booth=CODE)
        async function buildShareLink() {
          await saveBoothOnServer(null);
          const baseHref = payload.shareBaseUrl || (w.location.origin + w.location.pathname);
          const sep = baseHref.includes('?') ? '&' : '?';
          return `${baseHref}${sep}booth=${encodeURIComponent(boothState.code)}`;
        }

        const copyLinkBtn = body.querySelector('[data-hm-copy-booth-link]');
        if (copyLinkBtn) {
          copyLinkBtn.addEventListener('click', async () => {
            const url = await buildShareLink();
            if (navigator.clipboard && navigator.clipboard.writeText) {
              navigator.clipboard.writeText(url).catch(() => {});
            }
            sfx.stamp();
            showGameToast(`🔗 Link Photobooth (#${boothState.code}) disalin! Kirim ke temanmu!`);
            refresh();
          });
        }

        const waBtn = body.querySelector('[data-hm-share-wa]');
        if (waBtn) {
          waBtn.addEventListener('click', async () => {
            const url = await buildShareLink();
            const txt = `Halo! Aku (${player.name}) lagi di Taman Pernikahan ${payload.groomNick} & ${payload.brideNick} nih 🌸\nYuk foto bareng aku di Photobooth Taman!\n\nKlik link ini untuk langsung masuk ke frame Photobooth bareng aku:\n${url}`;
            w.open(`https://wa.me/?text=${encodeURIComponent(txt)}`, '_blank', 'noopener');
            sfx.stamp();
            showGameToast(`💌 Undangan Photobooth (#${boothState.code}) siap dikirim via WhatsApp!`);
            refresh();
          });
        }

        function triggerDownload() {
          const link = d.createElement('a');
          const slugSafe = (payload.slug || 'wedding').replace(/[^a-z0-9\-]/gi, '');
          link.download = `photobooth-${slugSafe}-${Date.now()}.png`;
          link.href = cv.toDataURL('image/png');
          link.click();
          showGameToast('📥 Foto Photobooth berhasil diunduh!');
        }

        body.querySelector('[data-hm-download-direct]').addEventListener('click', () => {
          sfx.shutter();
          triggerDownload();
        });

        // 3-2-1 Camera Flash Countdown & Snap!
        body.querySelector('[data-hm-snap]').addEventListener('click', () => {
          const cdEl = body.querySelector('[data-hm-booth-cd]');
          const flEl = body.querySelector('[data-hm-booth-flash]');
          let count = 3;
          cdEl.textContent = String(count);
          cdEl.classList.remove('is-hidden');
          sfx.blip();

          const timer = setInterval(() => {
            count -= 1;
            if (count > 0) {
              cdEl.textContent = String(count);
              sfx.blip();
            } else {
              clearInterval(timer);
              cdEl.classList.add('is-hidden');
              flEl.classList.add('is-flash');
              sfx.shutter();
              drawPhotoboothCanvas(cv, 2);
              setTimeout(() => flEl.classList.remove('is-flash'), 120);
              setTimeout(() => {
                triggerDownload();
                spawnBurst(12.1 * TILE, 5.5 * TILE, 22, 'heart');
              }, 350);
            }
          }, 680);
        });
      };

      openModal(
        'Studio Photobooth Taman',
        'Foto Bareng Tamu Online & Offline',
        'bi-camera-fill',
        renderBoothHtml(),
        bindBooth,
        true
      );
    }

    function openSection(zoneId) {
      awardStamp(zoneId);

      if (zoneId === 'photobooth') {
        openPhotoboothModal();
        return;
      }

      if (zoneId === 'couple') {
        const prewedHtml = (payload.prewedPhotos || []).length
          ? `<div class="mt-3">
               <div class="small fw-bold text-uppercase mb-2" style="color:var(--hm-muted); letter-spacing:.1em;">Potret Mempelai</div>
               <div class="hm-gallery-grid" style="grid-template-columns:repeat(auto-fit, minmax(120px, 1fr));">
                 ${payload.prewedPhotos
                   .map(
                     (ph) => `<div class="hm-gallery-item" style="aspect-ratio:4/3;">
                                <img src="${escHtml(ph.url)}" alt="${escHtml(ph.caption || 'Prewed')}" />
                                ${ph.caption ? `<div class="hm-gallery-cap">${escHtml(ph.caption)}</div>` : ''}
                              </div>`
                   )
                   .join('')}
               </div>
             </div>`
          : '';

        openModal(
          'Pelaminan Mempelai',
          `${payload.groomNick} & ${payload.brideNick}`,
          'bi-heart-fill',
          `
            <div class="text-center mb-3">
              <p class="small mb-2" style="color:var(--hm-muted);">${escHtml(payload.openingQuote || '')}</p>
              <button type="button" class="hm-hud-btn is-accent" data-hm-cheer>
                <i class="bi bi-stars"></i> Beri Selamat &amp; Tebar Bunga!
              </button>
            </div>
            <div class="hm-couple-grid">
              <div class="hm-card-box text-center">
                <div class="hm-portrait-frame"><img src="${escHtml(payload.groomPhoto)}" alt="${escHtml(payload.groomFull)}" /></div>
                <div class="small fw-bold text-uppercase" style="color:var(--hm-sage); font-size:.68rem; letter-spacing:.12em;">Mempelai Pria</div>
                <h4 class="mt-1 mb-1" style="font-family:'Cormorant Garamond',serif; font-weight:700;">${escHtml(payload.groomFull)}</h4>
                ${payload.groomParents ? `<div class="small fw-semibold mb-2" style="color:var(--hm-wood-mid);">Putra ${escHtml(payload.groomParents)}</div>` : ''}
                <p class="small mb-0" style="color:var(--hm-muted);">${escHtml(payload.groomBio || '')}</p>
              </div>
              <div class="hm-card-box text-center">
                <div class="hm-portrait-frame"><img src="${escHtml(payload.bridePhoto)}" alt="${escHtml(payload.brideFull)}" /></div>
                <div class="small fw-bold text-uppercase" style="color:var(--hm-rose); font-size:.68rem; letter-spacing:.12em;">Mempelai Wanita</div>
                <h4 class="mt-1 mb-1" style="font-family:'Cormorant Garamond',serif; font-weight:700;">${escHtml(payload.brideFull)}</h4>
                ${payload.brideParents ? `<div class="small fw-semibold mb-2" style="color:var(--hm-wood-mid);">Putri ${escHtml(payload.brideParents)}</div>` : ''}
                <p class="small mb-0" style="color:var(--hm-muted);">${escHtml(payload.brideBio || '')}</p>
              </div>
            </div>
            ${prewedHtml}
          `,
          (body) => {
            const cheer = body.querySelector('[data-hm-cheer]');
            if (cheer) {
              cheer.addEventListener('click', () => {
                sfx.celebrate();
                spawnBurst(18 * TILE, 4.6 * TILE, 26, 'heart');
                showGameToast(`🎉 Selamat menempuh hidup baru, ${payload.groomNick} & ${payload.brideNick}!`);
                cheer.innerHTML = '<i class="bi bi-heart-fill"></i> Selamat Terkirim! 💕';
              });
            }
          }
        );
        return;
      }

      if (zoneId === 'info') {
        const dc = payload.dresscode || {};
        const hasDc = dc.enabled && ((dc.colors && dc.colors.length) || (dc.photos && dc.photos.length) || dc.note);
        const dcHtml = hasDc
          ? `<div class="hm-card-box mt-3 text-center">
               <div class="small fw-bold text-uppercase mb-1" style="color:var(--hm-rose); letter-spacing:.12em;">Dress Code Acara</div>
               <h5 class="fw-bold mb-1">${escHtml(dc.title || 'Dress Code')}</h5>
               ${dc.note ? `<p class="small mb-3" style="color:var(--hm-muted);">${escHtml(dc.note)}</p>` : ''}
               ${
                 dc.colors && dc.colors.length
                   ? `<div class="hm-swatch-row mb-3">
                        ${dc.colors
                          .map(
                            (c) => `<span class="hm-swatch-chip">
                                      <span class="hm-swatch-dot" style="background:${escHtml(c.hex || '#e8dccb')}"></span>
                                      ${escHtml(c.name || c.hex || '')}
                                    </span>`
                          )
                          .join('')}
                      </div>`
                   : ''
               }
               ${
                 dc.photos && dc.photos.length
                   ? `<div class="hm-gallery-grid" style="grid-template-columns:repeat(auto-fit, minmax(115px, 1fr));">
                        ${dc.photos
                          .map(
                            (ph) => `<div class="hm-gallery-item" style="aspect-ratio:1/1;">
                                       <img src="${escHtml(ph.url)}" alt="${escHtml(ph.caption || 'Dresscode')}" />
                                       ${ph.caption ? `<div class="hm-gallery-cap">${escHtml(ph.caption)}</div>` : ''}
                                     </div>`
                          )
                          .join('')}
                      </div>`
                   : ''
               }
             </div>`
          : '';

        const mapHtml =
          payload.hasMaps && (payload.mapsEmbedUrl || payload.mapsUrl)
            ? `<div class="hm-card-box mt-3">
                 <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                   <div>
                     <div class="small fw-bold text-uppercase" style="color:var(--hm-sage); letter-spacing:.1em;">Lokasi Acara</div>
                     <div class="small" style="color:var(--hm-muted);">${escHtml(payload.venueAddress || '')}</div>
                   </div>
                   ${
                     payload.mapsUrl
                       ? `<a href="${escHtml(payload.mapsUrl)}" target="_blank" rel="noopener" class="hm-hud-btn is-sage text-decoration-none">
                            <i class="bi bi-geo-alt-fill"></i> Buka Google Maps
                          </a>`
                       : ''
                   }
                 </div>
                 ${
                   payload.mapsEmbedUrl
                     ? `<iframe src="${escHtml(payload.mapsEmbedUrl)}" width="100%" height="220" style="border:0; border-radius:12px;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta Lokasi"></iframe>`
                     : ''
                 }
               </div>`
            : '';

        openModal(
          'Kursi Tamu & Papan Jadwal',
          'Informasi Acara',
          'bi-calendar2-heart',
          `
            <div class="hm-couple-grid">
              <div class="hm-card-box text-center">
                <span class="hm-bank-badge">01 · SAKRAL</span>
                <h4 class="mb-2" style="font-family:'Cormorant Garamond',serif; font-weight:700;">${escHtml(payload.akadTitle || 'Akad Nikah')}</h4>
                <div class="small fw-semibold mb-1"><i class="bi bi-calendar-heart me-1" style="color:var(--hm-rose)"></i>${escHtml(payload.akadDate || '')}</div>
                <div class="small fw-semibold mb-2"><i class="bi bi-clock me-1" style="color:var(--hm-sage)"></i>${escHtml(payload.akadTime || '')}</div>
                <p class="small mb-0" style="color:var(--hm-muted);">${escHtml(payload.akadNote || '')}</p>
              </div>
              <div class="hm-card-box text-center">
                <span class="hm-bank-badge" style="background:var(--hm-sage);">02 · PERAYAAN</span>
                <h4 class="mb-2" style="font-family:'Cormorant Garamond',serif; font-weight:700;">${escHtml(payload.resepsiTitle || 'Resepsi')}</h4>
                <div class="small fw-semibold mb-1"><i class="bi bi-calendar-heart me-1" style="color:var(--hm-rose)"></i>${escHtml(payload.resepsiDate || '')}</div>
                <div class="small fw-semibold mb-2"><i class="bi bi-clock me-1" style="color:var(--hm-sage)"></i>${escHtml(payload.resepsiTime || '')}</div>
                <p class="small mb-0" style="color:var(--hm-muted);">${escHtml(payload.resepsiNote || '')}</p>
              </div>
            </div>
            ${mapHtml}
            ${dcHtml}
          `
        );
        return;
      }

      if (zoneId === 'story') {
        const stories = payload.stories || [];
        let cur = 0;
        const renderStory = () => {
          if (!stories.length) {
            return '<div class="hm-card-box text-center small">Kisah cinta akan segera ditambahkan.</div>';
          }
          const st = stories[cur];
          return `
            <div class="hm-card-box">
              <div class="row g-3 align-items-center">
                <div class="col-md-5 text-center">
                  <img src="${escHtml(st.photo)}" alt="${escHtml(st.title)}" style="width:100%; max-height:260px; object-fit:cover; border-radius:14px; border:3px solid var(--hm-gold);" />
                </div>
                <div class="col-md-7">
                  <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <span class="hm-bank-badge mb-0">Chapter ${String(cur + 1).padStart(2, '0')} / ${String(stories.length).padStart(2, '0')}</span>
                    ${st.date ? `<span class="small fw-bold" style="color:var(--hm-rose);">${escHtml(st.date)}</span>` : ''}
                  </div>
                  <h4 style="font-family:'Cormorant Garamond',serif; font-weight:700; font-size:1.65rem;">${escHtml(st.title)}</h4>
                  <p class="small mb-3" style="line-height:1.7; color:var(--hm-muted);">${escHtml(st.body)}</p>
                  <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                    <button type="button" class="hm-hud-btn" data-st-prev><i class="bi bi-arrow-left"></i> Sebelumnya</button>
                    <button type="button" class="hm-hud-btn is-sage" data-st-next>Berikutnya <i class="bi bi-arrow-right"></i></button>
                  </div>
                </div>
              </div>
            </div>
          `;
        };

        const bindStory = (body) => {
          const prev = body.querySelector('[data-st-prev]');
          const next = body.querySelector('[data-st-next]');
          if (prev) {
            prev.addEventListener('click', () => {
              cur = (cur - 1 + stories.length) % stories.length;
              sfx.blip();
              body.innerHTML = renderStory();
              bindStory(body);
            });
          }
          if (next) {
            next.addEventListener('click', () => {
              cur = (cur + 1) % stories.length;
              sfx.blip();
              body.innerHTML = renderStory();
              bindStory(body);
            });
          }
        };

        openModal('Taman Kisah Cinta', 'Our Love Story', 'bi-book-half', renderStory(), bindStory);
        return;
      }

      if (zoneId === 'gallery') {
        const items = payload.galleries || [];
        let lightboxIdx = -1;

        const renderGallery = () => {
          if (!items.length) {
            return '<div class="hm-card-box text-center small">Belum ada foto galeri.</div>';
          }
          if (lightboxIdx >= 0) {
            const it = items[lightboxIdx];
            return `
              <div class="hm-lightbox-stage">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <button type="button" class="hm-hud-btn" data-gl-back><i class="bi bi-grid-fill"></i> Semua Foto</button>
                  <span class="small fw-bold" style="color:var(--hm-muted);">${lightboxIdx + 1} / ${items.length}</span>
                </div>
                <img src="${escHtml(it.url)}" alt="${escHtml(it.caption || 'Gallery')}" />
                <div class="fw-bold mt-2">${escHtml(it.caption || 'Momen Pre-Wedding')}</div>
                <div class="d-flex justify-content-center gap-2 mt-3">
                  <button type="button" class="hm-hud-btn" data-gl-prev><i class="bi bi-chevron-left"></i> Foto Sebelumnya</button>
                  <button type="button" class="hm-hud-btn is-sage" data-gl-next>Foto Berikutnya <i class="bi bi-chevron-right"></i></button>
                </div>
              </div>
            `;
          }
          return `
            <p class="small text-center mb-3" style="color:var(--hm-muted);">Klik salah satu foto di papan galeri taman untuk memperbesar.</p>
            <div class="hm-gallery-grid">
              ${items
                .map(
                  (it, i) => `
                    <div class="hm-gallery-item" data-gl-open="${i}">
                      <img src="${escHtml(it.url)}" alt="${escHtml(it.caption || 'Gallery')}" loading="lazy" />
                      ${it.caption ? `<div class="hm-gallery-cap">${escHtml(it.caption)}</div>` : ''}
                    </div>
                  `
                )
                .join('')}
            </div>
          `;
        };

        const bindGallery = (body) => {
          body.querySelectorAll('[data-gl-open]').forEach((el) => {
            el.addEventListener('click', () => {
              lightboxIdx = Number(el.dataset.glOpen);
              sfx.blip();
              body.innerHTML = renderGallery();
              bindGallery(body);
            });
          });
          const back = body.querySelector('[data-gl-back]');
          const prev = body.querySelector('[data-gl-prev]');
          const next = body.querySelector('[data-gl-next]');
          if (back) back.addEventListener('click', () => { lightboxIdx = -1; body.innerHTML = renderGallery(); bindGallery(body); });
          if (prev) prev.addEventListener('click', () => { lightboxIdx = (lightboxIdx - 1 + items.length) % items.length; sfx.blip(); body.innerHTML = renderGallery(); bindGallery(body); });
          if (next) next.addEventListener('click', () => { lightboxIdx = (lightboxIdx + 1) % items.length; sfx.blip(); body.innerHTML = renderGallery(); bindGallery(body); });
        };

        openModal('Pojok Galeri Foto', 'Gallery Pre-Wedding', 'bi-images', renderGallery(), bindGallery);
        return;
      }

      if (zoneId === 'gifts') {
        const gifts = payload.gifts || [];
        openModal(
          'Paviliun Kado & Donasi',
          'Kirim Hadiah / Tanda Kasih',
          'bi-gift-fill',
          `
            <p class="small text-center mb-3" style="color:var(--hm-muted);">
              Doa restu Anda adalah karunia terindah bagi kami. Namun jika berkenan memberikan tanda kasih digital, berikut rekening &amp; QR kami:
            </p>
            <div class="hm-gift-grid">
              ${gifts
                .map(
                  (g) => `
                    <div class="hm-gift-card">
                      <div class="hm-bank-badge">${escHtml(g.bank_name)}</div>
                      ${
                        g.qr_url
                          ? `<div><img src="${escHtml(g.qr_url)}" alt="${escHtml(g.bank_name)}" style="max-width:170px; width:100%; border-radius:12px; border:2px solid #e2cfa9;" class="my-2" /></div>
                             <div class="small fw-semibold" style="color:var(--hm-muted);">${escHtml(g.account_holder || 'Scan QR untuk mengirim hadiah')}</div>`
                          : `<div class="hm-acc-num my-1">${escHtml(g.account_number || '')}</div>
                             <div class="small mb-3" style="color:var(--hm-muted);">a.n. ${escHtml(g.account_holder || '')}</div>
                             <button type="button" class="hm-hud-btn is-sage w-100 justify-content-center" data-hm-copy="${escHtml(g.account_number || '')}" data-hm-bank="${escHtml(g.bank_name || '')}">
                               <i class="bi bi-copy"></i> Salin No. Rekening
                             </button>`
                      }
                    </div>
                  `
                )
                .join('')}
            </div>
          `,
          (body) => {
            body.querySelectorAll('[data-hm-copy]').forEach((btn) => {
              btn.addEventListener('click', () => {
                const txt = btn.dataset.hmCopy || '';
                if (navigator.clipboard && navigator.clipboard.writeText) {
                  navigator.clipboard.writeText(txt).catch(() => {});
                } else {
                  const ta = d.createElement('textarea');
                  ta.value = txt;
                  d.body.appendChild(ta);
                  ta.select();
                  try { d.execCommand('copy'); } catch (e) { /* noop */ }
                  ta.remove();
                }
                sfx.stamp();
                spawnBurst(29.5 * TILE, 13.5 * TILE, 14, 'sparkle');
                showGameToast(`📋 No. Rekening ${btn.dataset.hmBank} berhasil disalin!`);
                btn.innerHTML = '<i class="bi bi-check2-circle"></i> Tersalin!';
                setTimeout(() => {
                  btn.innerHTML = '<i class="bi bi-copy"></i> Salin No. Rekening';
                }, 1800);
              });
            });
          }
        );
        return;
      }

      if (zoneId === 'rsvp') {
        const wishes = payload.rsvps || [];
        const renderWishes = () => {
          if (!wishes.length) {
            return '<div class="text-center small py-3" style="color:var(--hm-muted);">Belum ada ucapan. Jadilah yang pertama mendoakan kedua mempelai!</div>';
          }
          return wishes
            .map((r) => {
              const badgeStyle =
                r.attendance === 'hadir'
                  ? 'background:#4c8244;color:#fff;'
                  : r.attendance === 'ragu'
                  ? 'background:#d99a26;color:#fff;'
                  : 'background:#7a6f67;color:#fff;';
              const label =
                r.attendance === 'hadir'
                  ? `Hadir (${r.guest_count || 1})`
                  : r.attendance === 'ragu'
                  ? 'Ragu'
                  : 'Tidak Hadir';
              return `
                <div class="hm-wish-item">
                  <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <strong class="small">${escHtml(r.guest_name)}</strong>
                    <span style="${badgeStyle} font-size:.66rem; font-weight:700; padding:2px 8px; border-radius:999px;">${label}</span>
                  </div>
                  ${r.message ? `<p class="small mb-1" style="color:var(--hm-muted);">${escHtml(r.message)}</p>` : ''}
                  ${r.created_at ? `<div style="font-size:.68rem; color:#9a887a;">${escHtml(r.created_at)}</div>` : ''}
                </div>
              `;
            })
            .join('');
        };

        openModal(
          'Meja Buku Tamu & RSVP',
          'Konfirmasi Kehadiran & Doa',
          'bi-chat-heart-fill',
          `
            <form class="hm-card-box mb-3" data-hm-rsvp-form>
              <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                <input type="text" name="website" tabindex="-1" autocomplete="off" />
              </div>
              <input type="hidden" name="guest_token" value="${escHtml(payload.guestToken || '')}" />
              <div class="row g-2">
                <div class="col-md-5">
                  <label class="small fw-bold mb-1">Nama Lengkap</label>
                  <input type="text" name="guest_name" class="hm-input" value="${escHtml(payload.guestName || '')}" maxlength="100" placeholder="Nama Anda" required />
                </div>
                <div class="col-md-3 col-5">
                  <label class="small fw-bold mb-1">Jumlah</label>
                  <input type="number" name="guest_count" class="hm-input" min="1" max="10" value="1" required />
                </div>
                <div class="col-md-4 col-7">
                  <label class="small fw-bold mb-1">Kehadiran</label>
                  <select name="attendance" class="hm-input" required>
                    <option value="hadir">Hadir</option>
                    <option value="tidak_hadir">Tidak Hadir</option>
                    <option value="ragu">Masih Ragu</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="small fw-bold mb-1">Ucapan &amp; Doa Terbaik</label>
                  <textarea name="message" class="hm-input" rows="2" maxlength="400" placeholder="Tuliskan doa hangat untuk kedua mempelai..."></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end">
                  <button type="submit" class="hm-hud-btn is-accent">
                    <i class="bi bi-send-fill"></i> Kirim Konfirmasi &amp; Doa
                  </button>
                </div>
              </div>
            </form>
            <div class="hm-card-box">
              <div class="small fw-bold mb-2">
                <i class="bi bi-chat-heart-fill me-1" style="color:var(--hm-rose)"></i>
                Buku Tamu &amp; Ucapan (<span data-hm-wish-count>${wishes.length}</span>)
              </div>
              <div class="hm-wishes-list" data-hm-wish-list>${renderWishes()}</div>
            </div>
          `,
          (body) => {
            const form = body.querySelector('[data-hm-rsvp-form]');
            const list = body.querySelector('[data-hm-wish-list]');
            const countEl = body.querySelector('[data-hm-wish-count]');

            form.addEventListener('submit', async (e) => {
              e.preventDefault();
              const btn = form.querySelector('[type="submit"]');
              const fd = new FormData(form);
              const entry = {
                guest_name: fd.get('guest_name'),
                guest_count: Number(fd.get('guest_count') || 1),
                attendance: fd.get('attendance'),
                message: fd.get('message'),
                created_at: 'baru saja',
              };

              if (payload.isDemo || !payload.rsvpAction) {
                wishes.unshift(entry);
                list.innerHTML = renderWishes();
                countEl.textContent = wishes.length;
                form.reset();
                sfx.celebrate();
                spawnBurst(29.5 * TILE, 21.5 * TILE, 20, 'heart');
                showGameToast('💌 Mode Demo: Ucapan & konfirmasi tercatat!');
                return;
              }

              const prevHtml = btn.innerHTML;
              btn.disabled = true;
              btn.textContent = 'Mengirim...';
              try {
                const tokenMeta = d.querySelector('meta[name="csrf-token"]');
                const res = await fetch(payload.rsvpAction, {
                  method: 'POST',
                  headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : '',
                  },
                  body: fd,
                });
                const resJson = await res.json();
                if (res.ok && resJson.ok) {
                  wishes.unshift(resJson.rsvp || entry);
                  list.innerHTML = renderWishes();
                  countEl.textContent = wishes.length;
                  form.reset();
                  sfx.celebrate();
                  spawnBurst(29.5 * TILE, 21.5 * TILE, 20, 'heart');
                  showGameToast(resJson.message || '💌 Terima kasih atas doa & konfirmasinya!');
                } else {
                  showGameToast(resJson.message || 'Mohon periksa kembali isian formulir.');
                }
              } catch (err) {
                showGameToast('Terjadi kesalahan jaringan.');
              } finally {
                btn.disabled = false;
                btn.innerHTML = prevHtml;
              }
            });
          }
        );
        return;
      }

      if (zoneId === 'spiritual') {
        const sp = payload.spiritual || {};
        openModal(
          'Gazebo Doa & Harapan',
          sp.source || 'Ayat Suci & Doa Pernikahan',
          'bi-moon-stars-fill',
          `
            <div class="hm-card-box text-center py-4 px-3">
              ${sp.title ? `<div class="fs-5 fw-bold mb-2" style="font-family:'Amiri',serif; color:var(--hm-sage);">${escHtml(sp.title)}</div>` : ''}
              ${
                sp.script
                  ? `<p class="fs-4 my-3" dir="${sp.isRtl ? 'rtl' : 'ltr'}" style="font-family:'Amiri',serif; line-height:2.1; color:var(--hm-ink);">${escHtml(sp.script)}</p>`
                  : ''
              }
              ${sp.translation ? `<p class="small fst-italic mb-3" style="line-height:1.8; color:var(--hm-muted);">“${escHtml(sp.translation)}”</p>` : ''}
              ${sp.source ? `<div class="hm-bank-badge mb-0">— ${escHtml(sp.source)} —</div>` : ''}
            </div>
          `
        );
        return;
      }

      if (zoneId === 'video') {
        if (options.onPauseMusic) options.onPauseMusic();
        openModal(
          'Bioskop Taman',
          payload.videoTitle || 'Pre-Wedding Film',
          'bi-film',
          `
            <p class="small text-center mb-3" style="color:var(--hm-muted);">${escHtml(payload.videoCaption || '')}</p>
            <div style="position:relative; padding-bottom:56.25%; height:0; border-radius:14px; overflow:hidden; border:3px solid var(--hm-gold); background:#111;">
              <iframe data-hm-yt="1" src="https://www.youtube.com/embed/${encodeURIComponent(payload.videoYoutubeId || '')}?autoplay=1&rel=0" style="position:absolute;inset:0;width:100%;height:100%;border:0;" allow="autoplay; encrypted-media" allowfullscreen title="Pre-Wedding Video"></iframe>
            </div>
          `
        );
        return;
      }

      if (zoneId === 'cake') {
        openModal(
          'Taman Jamuan & Kue',
          'Kue Pernikahan Taman',
          'bi-cake2-fill',
          `
            <div class="hm-card-box text-center py-4">
              <div style="font-size:3.2rem;">🎂🍰🥂</div>
              <h4 class="mt-2" style="font-family:'Cormorant Garamond',serif; font-weight:700;">Selamat Menikmati Jamuan Taman!</h4>
              <p class="small mx-auto mb-3" style="max-width:440px; color:var(--hm-muted);">
                Kue pernikahan 3 tingkat spesial untuk para tamu tersayang ${escHtml(payload.groomNick)} &amp; ${escHtml(payload.brideNick)}. Ambil sepotong kue virtual untuk menambah energi berkeliling taman!
              </p>
              <button type="button" class="hm-hud-btn is-accent" data-hm-eat-cake>
                <i class="bi bi-heart-fill"></i> Ambil Sepotong Kue! (+100 Bahagia)
              </button>
            </div>
          `,
          (body) => {
            const btn = body.querySelector('[data-hm-eat-cake]');
            btn.addEventListener('click', () => {
              sfx.celebrate();
              spawnBurst(player.x, player.y - 16, 20, 'heart');
              showGameToast('🍰 Nyam! Stamina & kebahagiaan penuh!');
              btn.innerHTML = '✨ Enak sekali! Terima kasih!';
            });
          }
        );
        return;
      }

      if (zoneId === 'closing') {
        const cl = payload.closing || {};
        openModal(
          'Air Mancur Harapan',
          cl.heading || 'Terima Kasih',
          'bi-stars',
          `
            <div class="hm-card-box text-center mb-3">
              <p class="small mb-2" style="line-height:1.75; color:var(--hm-muted);">${escHtml(cl.body || '')}</p>
              ${cl.subheading ? `<div class="small fw-bold mb-1" style="color:var(--hm-rose);">${escHtml(cl.subheading)}</div>` : ''}
              <h3 class="mb-3" style="font-family:'Cormorant Garamond',serif; font-weight:700; font-style:italic; font-size:2rem;">${escHtml(cl.couple_label || `${payload.groomNick} & ${payload.brideNick}`)}</h3>
              <button type="button" class="hm-hud-btn is-sage" data-hm-toss-coin>
                <i class="bi bi-stars"></i> Lempar Koin Harapan ke Air Mancur ✨
              </button>
            </div>
            <div class="hm-couple-grid">
              ${
                cl.groom_family
                  ? `<div class="hm-card-box text-center">
                       <div class="small text-uppercase fw-bold mb-1" style="font-size:.66rem; color:var(--hm-muted); letter-spacing:.12em;">Keluarga Besar Mempelai Pria</div>
                       <div class="fw-bold small">${escHtml(cl.groom_family)}</div>
                     </div>`
                  : ''
              }
              ${
                cl.bride_family
                  ? `<div class="hm-card-box text-center">
                       <div class="small text-uppercase fw-bold mb-1" style="font-size:.66rem; color:var(--hm-muted); letter-spacing:.12em;">Keluarga Besar Mempelai Wanita</div>
                       <div class="fw-bold small">${escHtml(cl.bride_family)}</div>
                     </div>`
                  : ''
              }
            </div>
            ${
              cl.cohosts_lines && cl.cohosts_lines.length
                ? `<div class="hm-card-box text-center mt-3">
                     <div class="small text-uppercase fw-bold mb-1" style="font-size:.68rem; color:var(--hm-rose); letter-spacing:.14em;">${escHtml(cl.cohosts_title || 'Turut Mengundang')}</div>
                     ${cl.cohosts_lines.map((l) => `<div class="small">${escHtml(l)}</div>`).join('')}
                   </div>`
                : ''
            }
          `,
          (body) => {
            const btn = body.querySelector('[data-hm-toss-coin]');
            btn.addEventListener('click', () => {
              sfx.celebrate();
              spawnBurst(12.8 * TILE, 20.5 * TILE, 24, 'sparkle');
              showGameToast('⛲ Koin harapan terlempar! Semoga mempelai bahagia selamanya!');
              btn.innerHTML = '✨ Harapan Terkirim ke Air Mancur!';
            });
          }
        );
      }
    }

    /* ---------- Quick-Jump Venue Map Modal ---------- */
    function openVenueMap() {
      openModal(
        'Peta Lokasi Taman',
        'Jelajahi Area Pernikahan',
        'bi-map-fill',
        `
          <p class="small mb-3" style="color:var(--hm-muted);">
            Pilih salah satu area di bawah untuk langsung menuju ke sana atau membuka informasinya!
          </p>
          <div class="hm-map-grid">
            ${world.zones
              .map((z) => {
                const done = visitedSet.has(z.id);
                return `
                  <button type="button" class="hm-map-spot-btn ${done ? 'is-visited' : ''}" data-hm-jump="${escHtml(z.id)}">
                    <span class="hm-map-spot-ico"><i class="bi ${escHtml(z.icon)}"></i></span>
                    <div class="min-w-0">
                      <div class="fw-bold small text-truncate">${escHtml(z.short)}</div>
                      <div style="font-size:.68rem; color:var(--hm-muted);">${done ? '✓ Sudah dikunjungi' : 'Klik untuk menuju'}</div>
                    </div>
                  </button>
                `;
              })
              .join('')}
          </div>
        `,
        (body) => {
          body.querySelectorAll('[data-hm-jump]').forEach((btn) => {
            btn.addEventListener('click', () => {
              const z = world.zones.find((item) => item.id === btn.dataset.hmJump);
              closeModal();
              if (!z) return;
              // Teleport safely right in front of the zone & open dialogue!
              player.x = z.x;
              player.y = z.y + 8;
              player.target = null;
              player.dir = 'up';
              spawnBurst(player.x, player.y - 12, 10, 'sparkle');
              announceZone(z.label);
              triggerZone(z);
            });
          });
        }
      );
    }

    function triggerZone(z) {
      showDialogue({
        speaker: z.speaker,
        portrait: z.portrait,
        emoji: z.emoji,
        text: z.intro,
        buttons: [
          {
            html: `<i class="bi ${escHtml(z.icon)}"></i> Buka ${escHtml(z.short)}`,
            cls: 'is-sage',
            onClick: () => openSection(z.id),
          },
          {
            html: 'Nanti Saja',
            cls: '',
            onClick: () => closeDialogue(),
          },
        ],
      });
    }

    function triggerNpc(npc) {
      if (npc.zoneId) {
        const z = world.zones.find((item) => item.id === npc.zoneId);
        if (z) {
          triggerZone(z);
          return;
        }
      }
      if (npc.isPet) {
        sfx.stamp();
        spawnBurst(npc.x, npc.y - 14, 14, 'heart');
      }
      showDialogue({
        speaker: npc.name,
        emoji: npc.isPet ? '🐶' : '💐',
        text: npc.chatter || 'Selamat datang di pesta pernikahan taman!',
        buttons: [
          {
            html: npc.isPet ? 'Elus Mochi 💕' : 'Tutup',
            cls: npc.isPet ? 'is-accent' : '',
            onClick: () => {
              if (npc.isPet) {
                sfx.stamp();
                spawnBurst(npc.x, npc.y - 16, 16, 'heart');
                showGameToast('🐾 Mochi mengibaskan ekornya dengan senang!');
              }
              closeDialogue();
            },
          },
        ],
      });
    }

    function triggerPeer(rp) {
      showDialogue({
        speaker: `${rp.name} (Sedang Online 🟢)`,
        emoji: rp.avatar === 'female' ? '👗' : '🤵',
        text: rp.chat
          ? `"${rp.chat}" — ${rp.name} sedang ikut merayakan pernikahan ${payload.groomNick} & ${payload.brideNick} bersama kamu!`
          : `Kamu bertemu ${rp.name} di Taman Pernikahan! Mau menyapa atau mengajaknya foto bareng di Photobooth Taman?`,
        buttons: [
          {
            html: '<i class="bi bi-camera-fill"></i> Ajak ke Photobooth!',
            cls: 'is-accent',
            onClick: () => {
              closeDialogue();
              invitePeerToPhotobooth(rp);
            },
          },
          {
            html: '👋 Lambaikan Tangan',
            cls: 'is-sage',
            onClick: () => {
              sendEmote('👋');
              sendChat(`Halo ${rp.name}! 👋`);
              closeDialogue();
            },
          },
          {
            html: 'Tutup',
            cls: '',
            onClick: () => closeDialogue(),
          },
        ],
      });
    }

    function interactNearest() {
      if (modalOpen) return;
      if (dialogueOpen) {
        // Click primary button in dialogue if available
        const primary = dlgActions.querySelector('button');
        if (primary) primary.click();
        return;
      }
      if (!activeTarget) return;
      if (activeTarget.type === 'zone') triggerZone(activeTarget.ref);
      else if (activeTarget.type === 'peer') triggerPeer(activeTarget.ref);
      else if (activeTarget.type === 'npc') triggerNpc(activeTarget.ref);
    }

    /* ---------- Wire HUD & Modal Events ---------- */
    containerEl.querySelector('[data-hm-online-btn]').addEventListener('click', openOnlineGuestsModal);
    containerEl.querySelector('[data-hm-booth-quick]').addEventListener('click', () => {
      player.x = 12.1 * TILE;
      player.y = 6.7 * TILE;
      player.dir = 'up';
      player.target = null;
      openPhotoboothModal();
    });
    containerEl.querySelectorAll('[data-hm-emote]').forEach((b) => {
      b.addEventListener('click', () => sendEmote(b.dataset.hmEmote));
    });
    const chatForm = containerEl.querySelector('[data-hm-chat-form]');
    const chatInput = containerEl.querySelector('[data-hm-chat-input]');
    if (chatForm && chatInput) {
      chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        sendChat(chatInput.value);
        chatInput.value = '';
        chatInput.blur();
      });
    }
    inviteAcceptBtn.addEventListener('click', () => {
      if (currentInvite && currentInvite.booth_code) {
        joinBoothByCode(currentInvite.booth_code);
      } else {
        hideIncomingInvite(true);
      }
    });
    inviteDeclineBtn.addEventListener('click', () => hideIncomingInvite(true));

    containerEl.querySelector('[data-hm-map]').addEventListener('click', openVenueMap);
    containerEl.querySelector('[data-hm-avatar]').addEventListener('click', () => {
      player.avatar = player.avatar === 'male' ? 'female' : 'male';
      const me = boothState.participants.find((p) => p.key === mySessionId);
      if (me) me.avatar = player.avatar;
      sfx.blip();
      spawnBurst(player.x, player.y - 14, 10, 'sparkle');
      syncOnlineNow();
      showGameToast(`Karakter diganti: ${player.avatar === 'male' ? 'Tamu Pria 🤵' : 'Tamu Wanita 👗'}`);
    });
    const sfxBtn = containerEl.querySelector('[data-hm-sfx]');
    sfxBtn.addEventListener('click', () => {
      const next = !sfx.isEnabled();
      sfx.setEnabled(next);
      sfxBtn.innerHTML = next ? '<i class="bi bi-volume-up-fill"></i>' : '<i class="bi bi-volume-mute-fill"></i>';
      showGameToast(next ? '🔊 Efek suara game aktif' : '🔇 Efek suara game dimatikan');
    });
    const exitBtn = containerEl.querySelector('[data-hm-exit]');
    if (exitBtn) exitBtn.addEventListener('click', () => { options.onClose && options.onClose(); });
    const classicBtn = containerEl.querySelector('[data-hm-classic]');
    if (classicBtn) classicBtn.addEventListener('click', () => { options.onToggleClassic && options.onToggleClassic(); });

    containerEl.querySelector('[data-hm-modal-close]').addEventListener('click', closeModal);
    modalBackdrop.addEventListener('click', (e) => {
      if (e.target === modalBackdrop) closeModal();
    });

    interactBtn.addEventListener('click', interactNearest);
    containerEl.querySelector('[data-hm-mobile-action]').addEventListener('click', interactNearest);

    // Virtual D-Pad hold handling (touch & pointer)
    containerEl.querySelectorAll('.hm-dpad-btn').forEach((btn) => {
      const dir = btn.dataset.dir;
      const press = (e) => {
        e.preventDefault();
        player.target = null;
        keys[dir] = true;
        btn.classList.add('is-pressed');
      };
      const release = (e) => {
        e.preventDefault();
        keys[dir] = false;
        btn.classList.remove('is-pressed');
      };
      btn.addEventListener('pointerdown', press);
      btn.addEventListener('pointerup', release);
      btn.addEventListener('pointerleave', release);
      btn.addEventListener('pointercancel', release);
    });

    // Click / Tap on Canvas to walk (or tap directly on a landmark to walk & open!)
    canvas.addEventListener('pointerdown', (e) => {
      if (modalOpen) return;
      if (dialogueOpen) {
        closeDialogue();
        return;
      }
      const rect = canvas.getBoundingClientRect();
      const sx = e.clientX - rect.left;
      const sy = e.clientY - rect.top;
      const wx = camera.x + sx / camera.zoom;
      const wy = camera.y + sy / camera.zoom;

      // Did user tap directly on an interactive zone landmark?
      const tappedZone = world.zones.find((z) => {
        if (z.hitBox && wx >= z.hitBox.x && wx <= z.hitBox.x + z.hitBox.w && wy >= z.hitBox.y && wy <= z.hitBox.y + z.hitBox.h) {
          return true;
        }
        return Math.hypot(wx - z.x, wy - z.y) <= 44;
      });

      if (tappedZone) {
        if (Math.hypot(player.x - tappedZone.x, player.y - tappedZone.y) <= tappedZone.radius + 20) {
          triggerZone(tappedZone);
        } else {
          player.target = {
            x: tappedZone.x,
            y: tappedZone.y + 6,
            onArrive: () => triggerZone(tappedZone),
          };
          spawnBurst(tappedZone.x, tappedZone.y, 6, 'sparkle');
        }
        return;
      }

      // Did user tap an Online Guest peer?
      let tappedPeer = null;
      for (const rp of remotePlayers.values()) {
        if (Math.hypot(wx - rp.x, wy - rp.y) <= 28) {
          tappedPeer = rp;
          break;
        }
      }
      if (tappedPeer) {
        if (Math.hypot(player.x - tappedPeer.x, player.y - tappedPeer.y) <= 72) {
          triggerPeer(tappedPeer);
        } else {
          player.target = {
            x: tappedPeer.x,
            y: tappedPeer.y + 24,
            onArrive: () => triggerPeer(tappedPeer),
          };
        }
        return;
      }

      // Did user tap an NPC?
      const tappedNpc = world.npcs.find((n) => Math.hypot(wx - n.x, wy - n.y) <= 28);
      if (tappedNpc) {
        if (Math.hypot(player.x - tappedNpc.x, player.y - tappedNpc.y) <= 64) {
          triggerNpc(tappedNpc);
        } else {
          player.target = {
            x: tappedNpc.x,
            y: tappedNpc.y + 24,
            onArrive: () => triggerNpc(tappedNpc),
          };
        }
        return;
      }

      // Otherwise walk smoothly toward tapped garden coordinate
      player.target = {
        x: Math.max(TILE * 2.5, Math.min(WORLD_W - TILE * 2.5, wx)),
        y: Math.max(TILE * 2.5, Math.min(WORLD_H - TILE * 1.5, wy)),
        onArrive: null,
      };
    });

    // Keyboard controls
    const onKeyDown = (e) => {
      if (paused) return;
      if (containerEl.classList.contains('is-hidden')) return;
      const tag = e.target && e.target.tagName;
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

      if (e.key === 'Escape') {
        if (modalOpen) closeModal();
        else if (dialogueOpen) closeDialogue();
        return;
      }
      if (modalOpen) return;

      const k = e.key.toLowerCase();
      if (k === 'w' || e.key === 'ArrowUp') { keys.up = true; player.target = null; e.preventDefault(); }
      if (k === 's' || e.key === 'ArrowDown') { keys.down = true; player.target = null; e.preventDefault(); }
      if (k === 'a' || e.key === 'ArrowLeft') { keys.left = true; player.target = null; e.preventDefault(); }
      if (k === 'd' || e.key === 'ArrowRight') { keys.right = true; player.target = null; e.preventDefault(); }
      if (e.key === 'Shift') keys.shift = true;
      if (k === 'e' || e.key === ' ' || e.key === 'Enter') {
        e.preventDefault();
        interactNearest();
      }
      if (k === 'm') {
        e.preventDefault();
        openVenueMap();
      }
    };

    const onKeyUp = (e) => {
      const k = e.key.toLowerCase();
      if (k === 'w' || e.key === 'ArrowUp') keys.up = false;
      if (k === 's' || e.key === 'ArrowDown') keys.down = false;
      if (k === 'a' || e.key === 'ArrowLeft') keys.left = false;
      if (k === 'd' || e.key === 'ArrowRight') keys.right = false;
      if (e.key === 'Shift') keys.shift = false;
    };

    w.addEventListener('keydown', onKeyDown);
    w.addEventListener('keyup', onKeyUp);

    /* ---------- Resize Canvas ---------- */
    let viewW = 1;
    let viewH = 1;
    function resize() {
      const rect = containerEl.getBoundingClientRect();
      viewW = Math.max(1, rect.width || w.innerWidth);
      viewH = Math.max(1, rect.height || w.innerHeight);
      const dpr = Math.min(w.devicePixelRatio || 1, 2);
      canvas.width = Math.round(viewW * dpr);
      canvas.height = Math.round(viewH * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.imageSmoothingEnabled = false;
      camera.zoom = viewW < 640 ? 1.35 : viewW < 1024 ? 1.55 : 1.75;
    }
    w.addEventListener('resize', resize);
    resize();

    /* ---------- Update Step ---------- */
    function update(dt) {
      elapsed += dt;

      // Update ambient petals
      for (const p of petals) {
        p.x += (p.vx + Math.sin(elapsed * 1.4 + p.phase) * 10) * dt;
        p.y += p.vy * dt;
        if (p.x > WORLD_W) p.x -= WORLD_W;
        if (p.y > WORLD_H) p.y -= WORLD_H;
      }

      // Update fluttering butterflies
      for (const b of butterflies) {
        b.angle += dt * 1.1;
        b.x = b.homeX + Math.cos(b.angle) * 44;
        b.y = b.homeY + Math.sin(b.angle * 1.7) * 26;
      }

      // Update burst particles
      for (let i = bursts.length - 1; i >= 0; i--) {
        const pt = bursts[i];
        pt.life += dt;
        pt.x += pt.vx * dt;
        pt.y += pt.vy * dt;
        pt.vy += 22 * dt;
        if (pt.life >= pt.maxLife) bursts.splice(i, 1);
      }

      // Player Movement (paused while modal/dialogue open)
      let vx = 0;
      let vy = 0;
      if (!modalOpen && !dialogueOpen) {
        if (keys.up) vy -= 1;
        if (keys.down) vy += 1;
        if (keys.left) vx -= 1;
        if (keys.right) vx += 1;

        if (vx === 0 && vy === 0 && player.target) {
          const dx = player.target.x - player.x;
          const dy = player.target.y - player.y;
          const dist = Math.hypot(dx, dy);
          if (dist < 10) {
            const cb = player.target.onArrive;
            player.target = null;
            if (cb) cb();
          } else {
            vx = dx / dist;
            vy = dy / dist;
          }
        }
      }

      const mag = Math.hypot(vx, vy);
      if (mag > 0.01) {
        vx /= mag;
        vy /= mag;
        const spd = player.speed * (keys.shift ? 1.45 : 1);
        const nx = player.x + vx * spd * dt;
        const ny = player.y + vy * spd * dt;

        let moved = false;
        if (!isBlocked(nx, player.y)) {
          player.x = nx;
          moved = true;
        }
        if (!isBlocked(player.x, ny)) {
          player.y = ny;
          moved = true;
        }
        if (!moved && player.target) {
          // Gently stop tap-to-walk if blocked by hedge/pond
          const cb = player.target.onArrive;
          player.target = null;
          if (cb && activeTarget && activeTarget.type === 'zone') cb();
        }

        if (Math.abs(vx) > Math.abs(vy)) {
          player.dir = vx < 0 ? 'left' : 'right';
        } else {
          player.dir = vy < 0 ? 'up' : 'down';
        }
        player.moving = true;
        player.animTimer += dt * (keys.shift ? 11 : 8);
        player.frame = Math.floor(player.animTimer) % 4;
      } else {
        player.moving = false;
        player.frame = 0;
      }

      // Smoothly interpolate Online Guests (remotePlayers)
      for (const rp of remotePlayers.values()) {
        const dx = rp.tx - rp.x;
        const dy = rp.ty - rp.y;
        const dist = Math.hypot(dx, dy);
        if (dist > 1.5) {
          const step = Math.min(1, dt * 7.5);
          rp.x += dx * step;
          rp.y += dy * step;
          rp.animTimer += dt * 8;
          rp.frame = Math.floor(rp.animTimer) % 4;
        } else {
          rp.frame = rp.moving ? Math.floor(elapsed * 6) % 4 : 0;
        }
      }

      // Smooth Camera Follow clamped to world boundaries
      const halfW = viewW / (2 * camera.zoom);
      const halfH = viewH / (2 * camera.zoom);
      const desiredX = Math.max(0, Math.min(Math.max(0, WORLD_W - halfW * 2), player.x - halfW));
      const desiredY = Math.max(0, Math.min(Math.max(0, WORLD_H - halfH * 2), player.y - halfH));
      camera.x += (desiredX - camera.x) * Math.min(1, dt * 8);
      camera.y += (desiredY - camera.y) * Math.min(1, dt * 8);

      // Detect nearest interactive Zone or NPC
      let best = null;
      let bestDist = Infinity;

      for (const z of world.zones) {
        let d0 = Math.hypot(player.x - z.x, player.y - z.y);
        if (z.altPoints) {
          for (const ap of z.altPoints) {
            const da = Math.hypot(player.x - ap.x, player.y - ap.y);
            if (da < d0) d0 = da;
          }
        }
        if (d0 <= z.radius && d0 < bestDist) {
          bestDist = d0;
          best = { type: 'zone', ref: z, label: `Periksa: ${z.label}` };
        }
      }

      if (!best) {
        for (const rp of remotePlayers.values()) {
          const dp = Math.hypot(player.x - rp.x, player.y - rp.y);
          if (dp <= 56 && dp < bestDist) {
            bestDist = dp;
            best = { type: 'peer', ref: rp, label: `Temui Tamu Online: ${rp.name}` };
          }
        }
      }

      if (!best) {
        for (const n of world.npcs) {
          const dn = Math.hypot(player.x - n.x, player.y - n.y);
          if (dn <= 48 && dn < bestDist) {
            bestDist = dn;
            best = { type: 'npc', ref: n, label: `Sapa: ${n.name}` };
          }
        }
      }

      activeTarget = best;
      if (best && !modalOpen && !dialogueOpen) {
        interactLabel.textContent = best.label;
        interactBtn.classList.remove('is-hidden');
        if (best.type === 'zone') announceZone(best.ref.label);
      } else {
        interactBtn.classList.add('is-hidden');
      }
    }

    /* ---------- Crisp Pixel-Art Renderer ---------- */
    function drawTile(code, tx, ty) {
      if (!assets.loaded.tiles) return;
      let col = 0;
      let row = 0;
      switch (code) {
        case T.GRASS_A: col = 0; row = 0; break;
        case T.GRASS_B: col = 1; row = 0; break;
        case T.DAISY: col = 2; row = 0; break;
        case T.WILDFLOWER: col = 3; row = 0; break;
        case T.COBBLE_A: col = 4; row = 0; break;
        case T.COBBLE_B: col = 5; row = 0; break;
        case T.CARPET_V: col = 6; row = 0; break;
        case T.DECK: col = 7; row = 0; break;
        case T.WATER: col = Math.floor(elapsed * 2) % 2; row = 1; break;
        case T.LILY: col = 2; row = 1; break;
        case T.BRIDGE: col = 3; row = 1; break;
        case T.TERRACE: col = 4; row = 1; break;
        case T.HEDGE: col = 5; row = 1; break;
        case T.FENCE_H: col = 6; row = 1; break;
        case T.FENCE_V: col = 7; row = 1; break;
        case T.CARPET_H: col = 0; row = 2; break;
        case T.CARPET_END: col = 1; row = 2; break;
        case T.CARPET_HEART: col = 2; row = 2; break;
        case T.FLOWER_ROSE: col = 3; row = 2; break;
        case T.FLOWER_WHITE: col = 4; row = 2; break;
        case T.STEP_STONE: col = 5; row = 2; break;
        case T.GAZEBO_FLOOR: col = 6; row = 2; break;
      }
      ctx.drawImage(assets.tiles, col * 32, row * 32, 32, 32, tx * TILE, ty * TILE, TILE, TILE);
    }

    function drawCharSprite(row, col, wx, wy) {
      if (!assets.loaded.chars) return;
      ctx.drawImage(assets.chars, col * 32, row * 32, 32, 32, Math.round(wx - 16), Math.round(wy - 26), 32, 32);
    }

    function drawProp(prop) {
      if (!assets.loaded.props) return;
      const r = PROP_RECTS[prop.name];
      if (!r) return;
      ctx.drawImage(assets.props, r[0], r[1], r[2], r[3], prop.x, prop.y, prop.w, prop.h);

      // Composite REAL wedding gallery photo thumbnails right onto the wooden frames!
      if (prop.gallerySlot === 'board') {
        const frameXs = [23, 53, 83];
        frameXs.forEach((fx, i) => {
          const img = assets.galleryImgs[i];
          if (img && img.complete && img.naturalWidth > 0) {
            ctx.drawImage(img, prop.x + fx, prop.y + 34, 22, 24);
          }
        });
      } else if (typeof prop.gallerySlot === 'number') {
        const img = assets.galleryImgs[prop.gallerySlot % Math.max(1, assets.galleryImgs.length)];
        if (img && img.complete && img.naturalWidth > 0) {
          ctx.drawImage(img, prop.x + 8, prop.y + 14, 16, 16);
        }
      }
    }

    function drawNameTag(text, x, y, bg, border, fg) {
      ctx.save();
      ctx.font = '700 9px "Plus Jakarta Sans", sans-serif';
      const w_ = ctx.measureText(text).width + 12;
      const h_ = 15;
      const rx = Math.round(x - w_ / 2);
      const ry = Math.round(y - h_ / 2);
      ctx.fillStyle = bg || 'rgba(44, 28, 18, 0.86)';
      ctx.beginPath();
      ctx.roundRect(rx, ry, w_, h_, 7);
      ctx.fill();
      if (border) {
        ctx.strokeStyle = border;
        ctx.lineWidth = 1;
        ctx.stroke();
      }
      ctx.fillStyle = fg || '#fff8e8';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(text, Math.round(x), Math.round(y + 0.5));
      ctx.restore();
    }

    function drawSpeechBubble(text, x, y) {
      if (!text) return;
      ctx.save();
      ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
      const w_ = Math.min(156, ctx.measureText(text).width + 14);
      const h_ = 18;
      const rx = Math.round(x - w_ / 2);
      const ry = Math.round(y - h_);
      ctx.fillStyle = '#fffdf8';
      ctx.strokeStyle = '#4a2c1a';
      ctx.lineWidth = 1.4;
      ctx.beginPath();
      ctx.roundRect(rx, ry, w_, h_, 8);
      ctx.fill();
      ctx.stroke();
      ctx.fillStyle = '#2c1e16';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      const clipped = text.length > 26 ? text.slice(0, 25) + '…' : text;
      ctx.fillText(clipped, Math.round(x), Math.round(ry + h_ / 2 + 0.5));
      ctx.restore();
    }

    function render() {
      ctx.fillStyle = isBallroom ? '#1c1424' : '#3c6e2f';
      ctx.fillRect(0, 0, viewW, viewH);

      ctx.save();
      ctx.scale(camera.zoom, camera.zoom);
      ctx.translate(-Math.round(camera.x), -Math.round(camera.y));

      // 1. Visible Ground Tiles
      const minX = Math.max(0, Math.floor(camera.x / TILE) - 1);
      const maxX = Math.min(MAP_W - 1, Math.ceil((camera.x + viewW / camera.zoom) / TILE) + 1);
      const minY = Math.max(0, Math.floor(camera.y / TILE) - 1);
      const maxY = Math.min(MAP_H - 1, Math.ceil((camera.y + viewH / camera.zoom) / TILE) + 1);

      for (let ty = minY; ty <= maxY; ty++) {
        for (let tx = minX; tx <= maxX; tx++) {
          drawTile(world.grid[ty][tx], tx, ty);
        }
      }

      // 2. Tap-to-walk destination indicator
      if (player.target) {
        const pulse = 5 + Math.sin(elapsed * 8) * 2;
        ctx.strokeStyle = 'rgba(255, 232, 132, 0.9)';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.ellipse(player.target.x, player.target.y, pulse, pulse * 0.55, 0, 0, Math.PI * 2);
        ctx.stroke();
      }

      // 3. Y-Sorted Renderables (Props, NPCs, Player)
      const drawables = [];

      for (const p of world.props) {
        drawables.push({ sortY: p.sortY, draw: () => drawProp(p) });
      }

      for (const n of world.npcs) {
        const f = Math.floor(elapsed * 2 + n.x * 0.03) % (n.frames || 2);
        drawables.push({
          sortY: n.seated ? n.y + 4 : n.y,
          draw: () => {
            drawCharSprite(n.spriteRow, n.spriteCol + f, n.x, n.y);
            // Floating pixel heart above bride & groom!
            if (n.hearts && assets.loaded.tiles) {
              const bob = Math.sin(elapsed * 3.2 + (n.id === 'bride' ? 1.4 : 0)) * 3;
              ctx.drawImage(assets.tiles, 4 * 32, 3 * 32, 32, 32, n.x - 8, n.y - 44 + bob, 16, 16);
            }
          },
        });
      }

      // Remote Online Guests!
      for (const rp of remotePlayers.values()) {
        drawables.push({
          sortY: rp.y,
          draw: () => {
            let rRow = rp.avatar === 'female' ? 2 : 0;
            let rCol = rp.frame || 0;
            if (rp.dir === 'up') rCol = 4 + (rp.frame || 0);
            else if (rp.dir === 'left') { rRow += 1; rCol = rp.frame || 0; }
            else if (rp.dir === 'right') { rRow += 1; rCol = 4 + (rp.frame || 0); }
            drawCharSprite(rRow, rCol, rp.x, rp.y);
            drawNameTag('● ' + rp.name, rp.x, rp.y - 31, 'rgba(26, 86, 138, 0.92)', '#93e6b3', '#fff');
            const bubble = rp.chat || rp.emote;
            if (bubble) drawSpeechBubble(bubble, rp.x, rp.y - 42);
          },
        });
      }

      // Player sprite row/col calculation
      let pRow = player.avatar === 'female' ? 2 : 0;
      let pCol = player.frame;
      if (player.dir === 'up') pCol = 4 + player.frame;
      else if (player.dir === 'left') { pRow += 1; pCol = player.frame; }
      else if (player.dir === 'right') { pRow += 1; pCol = 4 + player.frame; }

      drawables.push({
        sortY: player.y,
        draw: () => {
          drawCharSprite(pRow, pCol, player.x, player.y);
          drawNameTag(player.name || 'Tamu', player.x, player.y - 31, 'rgba(56, 98, 46, 0.92)', '#ffe184', '#fff');
          const myBubble = elapsed < player.chatUntil ? player.chat : (elapsed < player.emoteUntil ? player.emote : '');
          if (myBubble) {
            drawSpeechBubble(myBubble, player.x, player.y - 42);
          } else if (activeTarget && !modalOpen && !dialogueOpen && assets.loaded.tiles) {
            const b = Math.sin(elapsed * 7) * 2.5;
            ctx.drawImage(assets.tiles, 6 * 32, 3 * 32, 32, 32, player.x - 10, player.y - 58 + b, 20, 20);
          }
        },
      });

      drawables.sort((a, b) => a.sortY - b.sortY);
      for (const item of drawables) item.draw();

      // 4. Floating Landmark Labels (so guests effortlessly recognize every section!)
      for (const z of world.zones) {
        const done = visitedSet.has(z.id);
        const bob = Math.sin(elapsed * 2.2 + z.x * 0.02) * 1.6;
        const lbl = (done ? '✓ ' : '★ ') + z.short;
        const ly = z.hitBox ? z.hitBox.y - 6 : z.y - 38;
        const lx = z.hitBox ? z.hitBox.x + z.hitBox.w / 2 : z.x;
        drawNameTag(
          lbl,
          lx,
          ly + bob,
          done ? 'rgba(72, 118, 56, 0.9)' : 'rgba(66, 38, 20, 0.86)',
          done ? '#a8eb8d' : '#f2c96b',
          '#fff9ec'
        );
      }

      // 5. Butterflies, Falling Petals & Celebration Particles
      if (assets.loaded.tiles) {
        for (const b of butterflies) {
          const bf = Math.floor(elapsed * 9 + b.homeX) % 2;
          ctx.drawImage(assets.tiles, (2 + bf) * 32, 3 * 32, 32, 32, b.x - 10, b.y - 10, 20, 20);
        }
        for (const p of petals) {
          ctx.drawImage(assets.tiles, p.alt * 32, 3 * 32, 32, 32, p.x, p.y, 14, 14);
        }
        for (const pt of bursts) {
          const alpha = Math.max(0, 1 - pt.life / pt.maxLife);
          ctx.save();
          ctx.globalAlpha = alpha;
          const col = pt.kind === 'heart' ? 4 : pt.kind === 'sparkle' ? 5 : 0;
          ctx.drawImage(assets.tiles, col * 32, 3 * 32, 32, 32, pt.x - 9, pt.y - 9, 18, 18);
          ctx.restore();
        }
      }

      ctx.restore();

      // 6. Subtle warm golden-hour sunlit vignette across screen edges
      const grad = ctx.createRadialGradient(viewW * 0.5, viewH * 0.42, viewW * 0.22, viewW * 0.5, viewH * 0.5, viewW * 0.72);
      grad.addColorStop(0, 'rgba(255, 240, 195, 0.05)');
      grad.addColorStop(1, 'rgba(34, 24, 14, 0.22)');
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, viewW, viewH);
    }

    function loop(now) {
      if (paused) return;
      const dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
      lastTime = now;
      update(dt);
      render();
      rafId = requestAnimationFrame(loop);
    }

    let initialBoothHandled = false;
    function start() {
      paused = false;
      resize();
      lastTime = performance.now();
      if (rafId) cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(loop);
      announceZone(`${venueTitle} ${payload.groomNick} & ${payload.brideNick}`);

      // Start live online guest sync!
      syncOnlineNow();
      clearInterval(syncTimer);
      syncTimer = setInterval(syncOnlineNow, 1400);

      // If guest arrived via a shared Photobooth invite link (?booth=CODE), join automatically!
      if (!initialBoothHandled && payload.initialBoothCode) {
        initialBoothHandled = true;
        setTimeout(() => joinBoothByCode(payload.initialBoothCode), 450);
      }
    }

    function pause() {
      paused = true;
      if (rafId) cancelAnimationFrame(rafId);
      rafId = null;
      clearInterval(syncTimer);
      syncTimer = null;
      sendLeaveBeacon();
    }

    function setAvatar(av) {
      player.avatar = av === 'female' ? 'female' : 'male';
      const me = boothState.participants.find((p) => p.key === mySessionId);
      if (me) me.avatar = player.avatar;
    }

    const onPageHide = () => sendLeaveBeacon();
    w.addEventListener('pagehide', onPageHide);

    function destroy() {
      pause();
      clearInterval(cdTimer);
      clearInterval(typeTimer);
      w.removeEventListener('keydown', onKeyDown);
      w.removeEventListener('keyup', onKeyUp);
      w.removeEventListener('resize', resize);
      w.removeEventListener('pagehide', onPageHide);
    }

    // Welcome greeting on first mount (skipped if arriving directly via ?booth=CODE invite link!)
    if (!payload.initialBoothCode) {
      setTimeout(() => {
        if (!paused && !modalOpen) {
          showDialogue({
            speaker: `Selamat Datang di ${venueTitle}`,
            emoji: isBallroom ? '🥂' : '🌸',
            text: `Halo ${player.name}! Jelajahi ${venueTitle} ${payload.groomNick} & ${payload.brideNick}, temui sesama tamu yang sedang online, dan abadikan momen di ${isBallroom ? 'VIP Starlight Photobooth' : 'Photobooth Taman'}!`,
            buttons: [
              {
                html: '<i class="bi bi-compass-fill"></i> Mulai Jelajahi!',
                cls: 'is-sage',
                onClick: () => closeDialogue(),
              },
              {
                html: '<i class="bi bi-camera-fill"></i> Ke Photobooth',
                cls: 'is-accent',
                onClick: () => {
                  closeDialogue();
                  player.x = 12.1 * TILE;
                  player.y = 6.7 * TILE;
                  player.dir = 'up';
                  openPhotoboothModal();
                },
              },
            ],
          });
        }
      }, 350);
    }

    return { start, pause, setAvatar, openSection, openVenueMap, openPhotoboothModal, destroy };
  }

  w.WeddingGardenGame = { mount };
})(window, document);
