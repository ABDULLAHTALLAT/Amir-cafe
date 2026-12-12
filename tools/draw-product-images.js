// Draws a simple illustration for every sample menu item.
// Usage: node tools/draw-product-images.js tools/product-names.json public/img/products (needs Playwright)
const { chromium } = require('playwright');
const fs = require('fs');
const [namesFile, outDir] = process.argv.slice(2);

function page() {
  const W = 480, H = 360;
  const c = document.createElement('canvas'); c.width = W; c.height = H;
  const g = c.getContext('2d');
  let seed = 1;
  const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
  const shade = (hex, p) => { const n = parseInt(hex.slice(1), 16); const f = (v) => Math.max(0, Math.min(255, Math.round(p < 0 ? v * (1 + p) : v + (255 - v) * p)));
    return '#' + [n >> 16, (n >> 8) & 255, n & 255].map((v) => f(v).toString(16).padStart(2, '0')).join(''); };
  const lin = (x0, y0, x1, y1, stops) => { const l = g.createLinearGradient(x0, y0, x1, y1); stops.forEach((s, i) => l.addColorStop(i / (stops.length - 1), s)); return l; };
  const path = (fn, fill, stroke, lw) => { g.beginPath(); fn(); if (fill) { g.fillStyle = fill; g.fill(); } if (stroke) { g.strokeStyle = stroke; g.lineWidth = lw || 2; g.stroke(); } };
  const oval = (x, y, rx, ry, fill, rot = 0) => path(() => g.ellipse(x, y, rx, ry, rot, 0, Math.PI * 2), fill);
  const rr = (x, y, w, h, r, fill) => path(() => g.roundRect(x, y, w, h, r), fill);
  const shadow = (x, y, rx) => { g.save(); g.filter = 'blur(9px)'; oval(x, y, rx, 13, 'rgba(40,20,5,.30)'); g.restore(); };

  // Clean studio look: a tinted backdrop, a soft halo behind the item and a pale table. Mugs and plates are drawn larger.
  let zoomed = false;
  const zoom = () => { if (zoomed) return; zoomed = true; g.save(); g.translate(240, 312); g.scale(1.26, 1.26); g.translate(-240, -312); };
  function background(tint) {
    g.fillStyle = lin(0, 0, 0, H, [shade(tint, .9), shade(tint, .74)]); g.fillRect(0, 0, W, H);
    const halo = g.createRadialGradient(240, 190, 10, 240, 190, 250); halo.addColorStop(0, 'rgba(255,255,255,.92)'); halo.addColorStop(.55, 'rgba(255,255,255,.4)'); halo.addColorStop(1, 'rgba(255,255,255,0)');
    g.fillStyle = halo; g.fillRect(0, 0, W, H);
    g.fillStyle = lin(0, 268, 0, H, ['#faf6f0', '#e9dfd1']); g.fillRect(0, 268, W, H - 268);
    g.fillStyle = 'rgba(80,50,20,.10)'; g.fillRect(0, 268, W, 3);
  }
  const bean = (x, y, a) => { oval(x, y, 11, 8, lin(x - 10, y - 8, x + 10, y + 8, ['#7a4a2b', '#3a1f0f']), a);
    g.save(); g.translate(x, y); g.rotate(a); path(() => { g.moveTo(-8, 1); g.bezierCurveTo(-3, -4, 3, 4, 8, -1); }, null, '#241208', 1.6); g.restore(); };
  const leaf = (x, y, a, s = 1) => { g.save(); g.translate(x, y); g.rotate(a); g.scale(s, s);
    path(() => { g.moveTo(0, 0); g.quadraticCurveTo(14, -15, 34, 0); g.quadraticCurveTo(14, 15, 0, 0); }, lin(0, -10, 30, 10, ['#6fbf4a', '#2f7d32']));
    path(() => { g.moveTo(2, 0); g.lineTo(30, 0); }, null, 'rgba(255,255,255,.5)', 1.2); g.restore(); };
  const steam = (x, y) => { g.save(); g.filter = 'blur(3px)'; for (const d of [-22, 4, 28]) path(() => { g.moveTo(x + d, y);
    g.bezierCurveTo(x + d - 20, y - 22, x + d + 20, y - 38, x + d, y - 66); }, null, 'rgba(255,255,255,.85)', 7); g.restore(); };
  const slice = (x, y, r, rind, flesh) => { oval(x, y, r, r, rind); oval(x, y, r - 5, r - 5, flesh);
    for (let i = 0; i < 8; i++) path(() => { g.moveTo(x, y); g.lineTo(x + Math.cos(i * Math.PI / 4) * (r - 7), y + Math.sin(i * Math.PI / 4) * (r - 7)); }, null, 'rgba(255,255,255,.7)', 2); };
  function garnish(kind, x, y) {
    if (kind === 'orange') slice(x, y, 34, '#f08a1d', '#ffb43a');
    if (kind === 'lemon') slice(x, y, 30, '#e9c915', '#fbe96a');
    if (kind === 'mango') { rr(x - 22, y - 22, 44, 44, 12, lin(x - 20, y - 20, x + 20, y + 20, ['#ffd34d', '#f59e0b'])); leaf(x + 6, y - 22, -.6, .8); }
    if (kind === 'strawberry') { path(() => { g.moveTo(x, y + 28); g.bezierCurveTo(x - 38, y, x - 24, y - 26, x, y - 14); g.bezierCurveTo(x + 24, y - 26, x + 38, y, x, y + 28); }, '#dc2f3c');
      for (let i = 0; i < 12; i++) oval(x - 16 + rnd() * 32, y - 10 + rnd() * 24, 1.6, 2.4, '#ffe08a'); leaf(x, y - 15, -2.4, .55); leaf(x, y - 15, -.7, .55); }
    if (kind === 'guava') { oval(x, y, 29, 29, '#9ccc3c'); oval(x, y, 23, 23, '#f58f9c'); for (let i = 0; i < 14; i++) oval(x - 10 + rnd() * 20, y - 10 + rnd() * 20, 2, 2, '#ffd9b0'); }
    if (kind === 'banana') path(() => { g.moveTo(x - 34, y - 14); g.quadraticCurveTo(x, y + 36, x + 38, y - 8); g.quadraticCurveTo(x, y + 10, x - 34, y - 14); }, lin(x, y - 10, x, y + 24, ['#ffe45c', '#e8b414']), '#a8790c', 1.5);
    if (kind === 'melon') path(() => { g.moveTo(x - 38, y - 8); g.arc(x, y - 8, 38, Math.PI, 0, true); g.closePath(); }, '#e8414f', '#2f7d32', 7);
    if (kind === 'peach') { oval(x, y, 27, 27, lin(x - 25, y - 25, x + 25, y + 25, ['#ffc078', '#ea5f4a'])); leaf(x + 4, y - 26, -.7, .8); }
    if (kind === 'mint') { leaf(x, y, -2.3); leaf(x, y, -1.3); leaf(x, y, -.4); }
    if (kind === 'cinnamon') { for (const d of [0, 16]) { g.save(); g.translate(x + d, y); g.rotate(-.5); rr(-8, -42, 15, 84, 7, lin(-8, 0, 8, 0, ['#c27a3e', '#7c4319'])); g.restore(); } }
    if (kind === 'ginger') { for (const [dx, dy, r] of [[0, 0, 20], [22, -8, 14], [-18, 10, 13]]) oval(x + dx, y + dy, r, r * .75, '#d9b27c', .4); }
    if (kind === 'anise') { for (let i = 0; i < 8; i++) oval(x + Math.cos(i * .785) * 13, y + Math.sin(i * .785) * 13, 13, 5, '#8a5a2b', i * .785); oval(x, y, 6, 6, '#5d3a17'); }
    if (kind === 'hibiscus') { for (let i = 0; i < 5; i++) oval(x + Math.cos(i * 1.256) * 15, y + Math.sin(i * 1.256) * 15, 18, 12, '#b3123f', i * 1.256); oval(x, y, 7, 7, '#ffd34d'); }
    if (kind === 'honey') { rr(x - 22, y - 22, 44, 46, 14, lin(x - 20, y, x + 20, y, ['#ffcc4d', '#d98e04'])); rr(x - 17, y - 32, 34, 12, 4, '#8a5a2b'); }
    if (kind === 'beans') for (const [dx, dy, a] of [[0, 0, .5], [26, 10, -.7], [-20, 14, 1.4], [8, 22, .1]]) bean(x + dx, y + dy, a);
    if (kind === 'choco') for (const [dx, dy, a] of [[0, 0, -.2], [22, 14, .35]]) { g.save(); g.translate(x + dx, y + dy); g.rotate(a); rr(-20, -14, 40, 28, 4, '#5b3016'); rr(-16, -10, 15, 20, 2, '#713d1d'); rr(2, -10, 15, 20, 2, '#713d1d'); g.restore(); }
    if (kind === 'caramel') for (const [dx, dy] of [[0, 0], [24, 12]]) rr(x + dx - 15, y + dy - 13, 30, 26, 6, lin(x, y - 12, x, y + 14, ['#e9a53f', '#a8620f']));
    if (kind === 'nuts') for (const [dx, dy] of [[0, 0], [26, 8], [10, 22]]) { oval(x + dx, y + dy, 13, 14, '#a8672e'); oval(x + dx, y + dy - 8, 10, 6, '#d9b27c'); }
    if (kind === 'cookie') for (const [dx, dy] of [[0, 0], [24, 14]]) { oval(x + dx, y + dy, 22, 20, '#3b2417'); oval(x + dx, y + dy, 17, 15, '#4c3020'); oval(x + dx, y + dy, 6, 5, '#f4ead9'); }
    if (kind === 'biscuit') for (const [dx, dy] of [[0, 0], [22, 14]]) { rr(x + dx - 24, y + dy - 13, 48, 26, 5, '#c98a45'); for (let i = -2; i < 3; i++) oval(x + dx + i * 8, y + dy, 2, 2, '#8c5723'); }
    if (kind === 'dates') for (const [dx, dy, a] of [[0, 0, .4], [22, 12, -.5]]) oval(x + dx, y + dy, 20, 11, lin(x, y - 10, x, y + 16, ['#8a3f14', '#46190a']), a);
  }
  function cream(x, y, w, drizzle) {
    for (const [dx, dy, r] of [[-.34, 0, .24], [0, -.06, .3], [.34, 0, .24], [-.15, -.28, .22], [.15, -.28, .22], [0, -.48, .17]]) oval(x + dx * w, y + dy * w, r * w, r * w * .72, '#fff8ec');
    if (drizzle) path(() => { g.moveTo(x - w * .4, y - w * .08); for (let i = 1; i <= 6; i++) g.lineTo(x - w * .4 + i * w * .133, y - w * (i % 2 ? .42 : .12)); }, null, drizzle, 5);
  }
  const cubes = (x, y, w, h) => { for (let i = 0; i < 6; i++) { g.save(); g.translate(x + (rnd() - .5) * w, y + rnd() * h); g.rotate(rnd() - .5); rr(-17, -17, 34, 34, 7, 'rgba(255,255,255,.30)'); path(() => g.roundRect(-17, -17, 34, 34, 7), null, 'rgba(255,255,255,.65)', 1.5); g.restore(); } };

  function glass(o) {
    const x = o.x || 235, top = 82, bottom = 304, tw = o.wide || 128, bw = tw * .72;
    shadow(x, bottom + 4, tw * .66);
    if (o.straw) { g.save(); g.translate(x + 22, 190); g.rotate(.22); rr(-7, -172, 14, 190, 7, o.straw); g.restore(); }
    const body = () => { g.moveTo(x - tw / 2, top); g.lineTo(x + tw / 2, top); g.lineTo(x + bw / 2, bottom - 12); g.quadraticCurveTo(x + bw / 2, bottom, x + bw / 2 - 12, bottom); g.lineTo(x - bw / 2 + 12, bottom); g.quadraticCurveTo(x - bw / 2, bottom, x - bw / 2, bottom - 12); g.closePath(); };
    path(body, 'rgba(255,255,255,.28)');
    g.save(); g.beginPath(); body(); g.clip();
    const level = top + (o.level || 22);
    g.fillStyle = lin(0, level, 0, bottom, [shade(o.color, .18), o.color, shade(o.color, -.22)]); g.fillRect(x - tw, level, tw * 2, bottom - level - 7);
    if (o.layer) { g.fillStyle = lin(0, 225, 0, bottom, ['rgba(0,0,0,0)', o.layer]); g.fillRect(x - tw, 205, tw * 2, bottom - 212); }
    if (o.foam) { g.fillStyle = o.foam; g.fillRect(x - tw, level, tw * 2, 20); }
    if (o.ice) cubes(x, level + 18, tw * .6, 100);
    if (o.bubbles) for (let i = 0; i < 60; i++) oval(x + (rnd() - .5) * bw, level + 10 + rnd() * (bottom - level - 30), 1 + rnd() * 2.6, 1 + rnd() * 2.6, 'rgba(255,255,255,.65)');
    if (o.leaves) for (let i = 0; i < 6; i++) leaf(x + (rnd() - .6) * tw * .6, level + 30 + rnd() * 120, rnd() * 6, .8);
    g.restore();
    oval(x, top, tw / 2, 11, 'rgba(255,255,255,.22)'); path(() => g.ellipse(x, top, tw / 2, 11, 0, 0, 7), null, 'rgba(255,255,255,.95)', 2.5);
    path(body, null, 'rgba(255,255,255,.9)', 3);
    path(() => { g.moveTo(x - tw / 2 + 17, top + 20); g.lineTo(x - bw / 2 + 14, bottom - 24); }, null, 'rgba(255,255,255,.55)', 9);
    if (o.cream) cream(x, top + 2, tw * .9, o.drizzle);
    if (o.garnish) garnish(o.garnish, x + 112, 292);
    if (o.rim) garnish(o.rim, x - tw / 2 + 4, top + 4);
  }
  function mug(o) {
    zoom();
    const x = o.x || 222, w = o.w || 180, h = o.h || 130, bottom = 292, top = bottom - h;
    shadow(x, bottom + 12, w * .75);
    oval(x, bottom + 4, w * .82, 24, lin(0, bottom - 18, 0, bottom + 28, ['#ffffff', '#d8d2ca'])); oval(x, bottom, w * .5, 12, '#c9c1b7');
    path(() => g.ellipse(x + w / 2 + 8, top + h * .42, 30, h * .27, 0, -1.9, 1.9), null, o.cup || '#f4efe8', 16);
    path(() => { g.moveTo(x - w / 2, top); g.bezierCurveTo(x - w / 2, bottom + 14, x + w / 2, bottom + 14, x + w / 2, top); g.closePath(); }, lin(x - w / 2, 0, x + w / 2, 0, [shade(o.cup || '#f4efe8', .5), o.cup || '#f4efe8', shade(o.cup || '#f4efe8', -.22)]));
    oval(x, top, w / 2, 24, '#fffdf9'); oval(x, top + 2, w / 2 - 9, 18, o.color);
    if (o.foam) { oval(x, top + 2, w / 2 - 16, 14, o.foam);
      if (o.art) for (let i = 0; i < 4; i++) path(() => g.ellipse(x, top + 10 - i * 6, 30 - i * 6, 7 - i, 0, 0, 7), null, o.color, 3);
      else for (let i = 0; i < 40; i++) oval(x + (rnd() - .5) * (w - 60), top + 2 + (rnd() - .5) * 18, 1.4, 1, 'rgba(110,60,25,.6)'); }
    else { oval(x - w * .13, top - 1, w * .17, 4, 'rgba(255,255,255,.28)'); for (let i = 0; i < (o.froth || 0); i++) oval(x + (rnd() - .5) * (w - 44), top + 2 + (rnd() - .5) * 24, 2 + rnd() * 3, 2 + rnd() * 2, 'rgba(222,170,115,.75)'); }
    if (o.cream) cream(x, top - 2, w * .62, o.drizzle);
    if (o.hot !== false && !o.cream) steam(x, top - 24);
    if (o.garnish) garnish(o.garnish, x + w / 2 + 78, 290);
  }
  function bottle(o) {
    const x = 235, w = o.w, top = o.top;
    shadow(x, 308, w * .75);
    path(() => { g.moveTo(x - 17, top + 20); g.lineTo(x + 17, top + 20); g.lineTo(x + 17, top + 48); g.bezierCurveTo(x + w / 2, top + 70, x + w / 2, top + 76, x + w / 2, top + 100); g.lineTo(x + w / 2, 292); g.quadraticCurveTo(x + w / 2, 306, x + w / 2 - 14, 306); g.lineTo(x - w / 2 + 14, 306); g.quadraticCurveTo(x - w / 2, 306, x - w / 2, 292); g.lineTo(x - w / 2, top + 100); g.bezierCurveTo(x - w / 2, top + 76, x - w / 2, top + 70, x - 17, top + 48); g.closePath(); },
      lin(x - w / 2, 0, x + w / 2, 0, ['#d9f3ff', '#a9dcf5', '#6fbbe0']), 'rgba(255,255,255,.9)', 2.5);
    rr(x - 21, top, 42, 24, 5, '#1d78b8'); rr(x - w / 2, 196, w, 52, 0, '#ffffff'); rr(x - w / 2, 214, w, 16, 0, '#39a7dd');
    path(() => { g.moveTo(x - w / 2 + 14, top + 108); g.lineTo(x - w / 2 + 14, 186); }, null, 'rgba(255,255,255,.8)', 8);
  }
  const plate = () => { zoom(); shadow(240, 306, 170); oval(240, 290, 168, 34, lin(0, 258, 0, 324, ['#ffffff', '#d6cfc6'])); oval(240, 287, 128, 24, '#f4efe9'); };
  function cake(o) {
    plate();
    path(() => { g.moveTo(130, 200); g.lineTo(300, 220); g.lineTo(300, 292); g.lineTo(130, 268); g.closePath(); }, o.side);
    path(() => { g.moveTo(300, 220); g.lineTo(356, 180); g.lineTo(356, 248); g.lineTo(300, 292); g.closePath(); }, shade(o.side, -.2));
    for (const dy of o.layers || []) path(() => { g.moveTo(130, 200 + dy); g.lineTo(300, 220 + dy); g.lineTo(356, 180 + dy); }, null, o.filling, 9);
    path(() => { g.moveTo(130, 200); g.lineTo(300, 220); g.lineTo(356, 180); g.closePath(); }, o.topping);
    if (o.crust) path(() => { g.moveTo(130, 262); g.lineTo(300, 286); g.lineTo(356, 243); }, null, o.crust, 12);
    if (o.garnish) garnish(o.garnish, 268, 188);
    leaf(278, 176, -.5, .8);
  }
  const food = {
    brownie() { plate(); for (const [x, y] of [[145, 205], [240, 228], [200, 158]]) { rr(x, y, 108, 62, 9, lin(x, y, x, y + 62, ['#5a2f17', '#2f160a'])); rr(x + 4, y + 3, 100, 20, 8, '#6e3b1e'); for (let i = 0; i < 6; i++) oval(x + 14 + rnd() * 80, y + 7 + rnd() * 12, 5, 3, '#d9b27c'); } },
    cookie() { plate(); for (const [x, y, r] of [[185, 250, 68], [296, 244, 62], [238, 205, 70]]) { oval(x, y, r, r * .66, lin(x - r, y - r, x + r, y + r, ['#e5aa5c', '#a96b2b'])); for (let i = 0; i < 12; i++) oval(x + (rnd() - .5) * r * 1.4, y + (rnd() - .5) * r * .75, 7, 5, '#4a2411', rnd()); } },
    croissant(o) { plate(); const parts = [[140, 262, 30, 20, -.7], [176, 240, 44, 38, -.35], [240, 228, 56, 50, 0], [304, 240, 44, 38, .35], [340, 262, 30, 20, .7]];
      for (const i of [0, 4, 1, 3, 2]) { const [x, y, rx, ry, a] = parts[i]; oval(x, y, rx, ry, lin(x, y - ry, x, y + ry, ['#f8c66b', '#c9781f', '#9a5312']), a); path(() => g.ellipse(x, y, rx * .62, ry, a, 3.5, 5.9), null, 'rgba(110,55,10,.55)', 3); }
      if (o.choco) path(() => { g.moveTo(180, 215); for (let i = 1; i < 9; i++) g.lineTo(180 + i * 15, i % 2 ? 250 : 208); }, null, '#4a2411', 7); },
    donut() { plate(); oval(240, 238, 108, 68, '#c98a45'); oval(240, 226, 104, 60, '#f06a9b'); oval(240, 224, 32, 17, '#8c5723'); oval(240, 229, 29, 13, '#f4efe9');
      for (let i = 0; i < 46; i++) { const a = rnd() * 6.28, d = .45 + rnd() * .45; g.save(); g.translate(240 + Math.cos(a) * 100 * d, 224 + Math.sin(a) * 56 * d); g.rotate(rnd() * 3); rr(-7, -2, 14, 4, 2, ['#fff', '#ffe45c', '#5cd6ff', '#7ee081'][i % 4]); g.restore(); } },
    muffin() { plate(); path(() => { g.moveTo(180, 215); g.lineTo(300, 215); g.lineTo(282, 292); g.lineTo(198, 292); g.closePath(); }, '#c9503f'); for (let i = 1; i < 8; i++) path(() => { g.moveTo(180 + i * 15, 218); g.lineTo(198 + i * 10.5, 290); }, null, 'rgba(0,0,0,.18)', 4);
      for (const [x, y, r] of [[200, 205, 38], [280, 205, 38], [240, 185, 60]]) oval(x, y, r, r * .72, lin(x, y - r, x, y + r, ['#dc9a4b', '#9a5a22'])); for (let i = 0; i < 20; i++) oval(190 + rnd() * 100, 160 + rnd() * 52, 5, 5, '#3d2a63'); },
    chips() { zoom(); shadow(240, 304, 130); for (let i = 0; i < 26; i++) oval(170 + rnd() * 140, 175 + rnd() * 55, 34, 22, lin(0, 160, 0, 250, ['#ffe08a', '#e5a52c']), rnd() * 3);
      path(() => { g.moveTo(118, 220); g.bezierCurveTo(132, 330, 348, 330, 362, 220); g.closePath(); }, lin(118, 0, 362, 0, ['#ee6a52', '#c63d2d', '#95261b'])); },
    biscuits() { plate(); for (const [x, y, a] of [[190, 262, -.15], [292, 258, .2], [238, 232, -.05], [240, 202, .1]]) { g.save(); g.translate(x, y); g.rotate(a); rr(-62, -20, 124, 38, 9, lin(0, -20, 0, 18, ['#efbd72', '#bd7d33'])); for (let i = -3; i < 4; i++) oval(i * 16, -2, 3, 3, '#8c5723'); g.restore(); } },
    bar() { plate(); g.save(); g.translate(240, 225); g.rotate(-.18); rr(-118, -56, 236, 112, 10, '#4a2411'); for (let i = 0; i < 4; i++) for (let j = 0; j < 2; j++) rr(-108 + i * 55, -46 + j * 47, 49, 41, 5, lin(0, -46, 0, 46, ['#7a421f', '#58290f'])); g.restore(); },
  };

  window.draw = (name) => {
    seed = [...name].reduce((a, ch) => (a * 31 + ch.charCodeAt(0)) % 2147483646, 7) + 1;
    const n = name.toLowerCase(), has = (...w) => w.some((s) => n.includes(s)), dbl = n.endsWith('double');
    const topping = () => has('mango') ? 'mango' : has('orange') ? 'orange' : has('strawberry') ? 'strawberry' : has('guava') ? 'guava' : has('banana date') ? 'dates' : has('banana') ? 'banana' : has('watermelon') ? 'melon' : has('peach') ? 'peach' : has('lemon') ? 'lemon' : null;
    const juice = { mango: '#f7a813', orange: '#fb8c12', strawberry: '#e23b52', guava: '#ee8f83', banana: '#f1d98a', dates: '#c99a5b', melon: '#ea4756', peach: '#f58f5c', lemon: '#e3dc55' };
    let tint = '#8a5a34', paint;
    const food_ = (k, o = {}) => () => food[k](o);
    if (has('cheesecake')) paint = () => cake({ side: '#f3dc9a', topping: '#b8233f', crust: '#a86b2b', garnish: 'strawberry' });
    else if (has('chocolate cake')) paint = () => cake({ side: '#5a2f17', topping: '#35180a', layers: [24, 48], filling: '#8a4f2a', garnish: 'choco' });
    else if (has('red velvet')) paint = () => cake({ side: '#a81d2f', topping: '#fff3e6', layers: [24, 48], filling: '#fff3e6', garnish: 'strawberry' });
    else if (has('brownies')) paint = food_('brownie'); else if (n === 'cookie') paint = food_('cookie');
    else if (has('croissant')) paint = food_('croissant', { choco: has('chocolate') }); else if (has('donut')) paint = food_('donut');
    else if (has('muffin')) paint = food_('muffin'); else if (n === 'chips') paint = food_('chips'); else if (n === 'biscuits') paint = food_('biscuits'); else if (n === 'chocolate bar') paint = food_('bar');
    else if (has('water') && !has('watermelon')) { tint = '#3a9bd5'; paint = () => bottle(has('large') ? { w: 108, top: 36 } : { w: 82, top: 82 }); }
    else if (has('pepsi', 'coca', 'sprite', '7up', 'fanta', 'mirinda', 'schweppes', 'birell', 'red bull')) {
      const col = has('diet') ? '#4a2314' : has('pepsi', 'coca') ? '#3b180c' : has('sprite', '7up') ? '#d4eeb8' : has('fanta') ? '#f77f12' : has('mirinda') ? '#fb9d1b' : has('schweppes') ? '#c2244a' : has('birell') ? '#d9931b' : '#e0b21c';
      tint = col === '#d4eeb8' ? '#6aa84f' : col;
      paint = () => glass({ color: col, ice: !has('birell'), bubbles: true, straw: has('birell') ? null : has('coca') ? '#d33a2c' : '#2f6fd0', foam: has('birell') ? '#fff3d6' : null, garnish: has('sprite', '7up', 'diet') ? 'lemon' : has('fanta', 'mirinda') ? 'orange' : null, wide: has('red bull') ? 108 : 128 }); }
    else if (has('mojito', 'lagoon')) { const col = has('blue') ? '#18a8dc' : has('strawberry') ? '#ee5266' : '#cfe874'; tint = col; paint = () => glass({ color: col, ice: true, bubbles: true, leaves: !has('blue'), straw: '#2f7d32', garnish: has('strawberry') ? 'strawberry' : 'lemon', rim: has('blue') ? 'lemon' : 'mint' }); }
    else if (has('milkshake')) { const col = has('chocolate') ? '#8a5433' : has('oreo') ? '#c9bfb4' : has('lotus') ? '#d39a5c' : has('nutella') ? '#9a6038' : '#f6e6bd'; tint = col;
      paint = () => glass({ color: col, straw: '#e0485c', cream: true, drizzle: has('vanilla') ? '#e3b04b' : '#5b3016', garnish: has('oreo') ? 'cookie' : has('lotus') ? 'biscuit' : has('nutella') ? 'nuts' : has('chocolate') ? 'choco' : null }); }
    else if (has('smoothie')) { const k = topping(); tint = juice[k]; paint = () => glass({ color: juice[k], foam: shade(juice[k], .55), straw: '#7b4fd0', garnish: k, wide: 138 }); }
    else if (has('affogato')) paint = () => { glass({ color: '#5a2e14', level: 135, wide: 150 }); oval(235, 208, 55, 46, '#fff0cc'); oval(220, 195, 22, 14, '#fff8e6'); path(() => { g.moveTo(195, 190); g.quadraticCurveTo(235, 160, 262, 200); g.quadraticCurveTo(268, 225, 276, 232); }, null, '#6b3a1c', 9); garnish('beans', 345, 290); };
    else if (/\biced\b|frappe/.test(n)) { const frap = has('frappe'); const col = has('americano') ? '#4a2410' : has('mocha') ? '#7a4526' : has('caramel') ? '#c48a4e' : '#c9996a';
      paint = () => glass({ color: col, layer: has('spanish', 'latte', 'caramel') ? '#fdf0d8' : null, ice: !frap, straw: '#222831', cream: frap, drizzle: has('caramel') ? '#c2761a' : '#5b3016', foam: has('americano') ? null : '#e8cfae', garnish: has('caramel') ? 'caramel' : has('mocha') ? 'choco' : 'beans' }); }
    else if (has('milk with honey', 'hot milk')) paint = () => mug({ color: '#fbf6ea', cup: '#d99a2b', garnish: has('honey') ? 'honey' : null });
    else if (has('with milk') && has('tea', 'anise', 'cinnamon') || has('instant coffee with milk', '3-in-1')) paint = () => mug({ color: has('anise') ? '#e4d3a8' : '#bd8a5c', cup: '#3d6b73', froth: 14, garnish: has('anise') ? 'anise' : has('cinnamon') ? 'cinnamon' : 'beans' });
    else if (has('tea', 'anise', 'mint infusion', 'cinnamon', 'hibiscus', 'ginger')) {
      const col = has('green') ? '#b9c445' : has('anise') ? '#d9bd5a' : has('mint infusion') ? '#a9c65a' : has('cinnamon') ? '#a8481a' : has('hibiscus') ? '#9c0f35' : has('ginger') ? '#dba02e' : has('double') ? '#7c2406' : '#b4480c';
      tint = has('green', 'mint infusion') ? '#6f9a3a' : col;
      paint = () => { path(() => g.ellipse(305, 215, 34, 44, 0, -1.7, 1.7), null, 'rgba(255,255,255,.9)', 13); glass({ color: col, wide: 130, level: 28, garnish: has('honey') ? 'honey' : has('lemon') ? 'lemon' : has('anise') ? 'anise' : has('cinnamon') ? 'cinnamon' : has('hibiscus') ? 'hibiscus' : has('ginger') ? 'ginger' : has('mint', 'green') ? 'mint' : null, leaves: has('mint') }); steam(235, 62); }; }
    else if (topping() || has('cocktail')) { const k = topping() || 'mango'; const col = has('cocktail') ? '#f0663a' : has('date') ? juice.dates : has('with milk') ? shade(juice[k], .35) : juice[k]; tint = col;
      paint = () => glass({ color: col, layer: has('cocktail') ? '#f7b514' : null, foam: shade(juice[k], .45), straw: '#e0485c', ice: has('lemon'), leaves: has('mint'), garnish: k, rim: has('mint') ? 'mint' : has('cocktail') ? 'strawberry' : null }); }
    else if (has('chocolate', 'sahlab', 'matcha')) { const col = has('matcha') ? '#94b44a' : has('sahlab') ? '#f3e2c4' : '#6b351a'; tint = has('matcha') ? col : '#8a5a34';
      paint = () => mug({ color: col, cup: has('matcha') ? '#f4efe8' : '#8f3d3a', foam: has('matcha') ? '#c4d98a' : null, art: has('matcha'), cream: has('with cream', 'nutella'), drizzle: '#4a2411', garnish: has('nutella') ? 'nuts' : has('sahlab') ? 'cinnamon' : has('chocolate') ? 'choco' : null }); }
    else if (has('turkish')) { const cups = { plain: '#f4efe8', spiced: '#a8442c', brazilian: '#1f7a55', colombian: '#24558f', yemeni: '#7a4a86' }; const k = Object.keys(cups).find((s) => n.includes(s));
      paint = () => mug({ color: '#4a2410', cup: cups[k], w: dbl ? 176 : 140, h: dbl ? 122 : 96, froth: 70, garnish: k === 'spiced' ? 'cinnamon' : 'beans' }); }
    else if (has('espresso', 'ristretto', 'macchiato', 'cortado') && !has('caramel')) paint = () => mug({ color: has('ristretto') ? '#2b1206' : '#5a2c10', cup: '#2d2f36', w: dbl ? 160 : 128, h: dbl ? 108 : 86, froth: 45, foam: has('macchiato', 'cortado') ? '#e9cfa6' : null, art: has('cortado'), garnish: 'beans' });
    else if (has('americano', 'instant coffee black')) paint = () => mug({ color: '#35170a', cup: has('instant') ? '#c9503f' : '#2f5d62', h: dbl ? 146 : 130, w: dbl ? 176 : 160, froth: 12, garnish: 'beans' });
    else paint = () => mug({ color: '#9a5a2c', cup: has('cappuccino') ? '#23424a' : has('latte') ? '#f4efe8' : has('mocha') ? '#7b3045' : has('flat') ? '#4d5560' : has('french') ? '#c98a45' : '#e7ded2', w: dbl ? 194 : 168, h: dbl ? 138 : 120,
      foam: '#ecd2ab', art: has('latte', 'flat', 'caramel'), drizzle: '#c2761a', garnish: has('hazelnut') ? 'nuts' : has('caramel') ? 'caramel' : has('mocha') ? 'choco' : has('french') ? 'biscuit' : 'beans' });
    zoomed = false; g.setTransform(1, 0, 0, 1, 0, 0); g.clearRect(0, 0, W, H); background(tint); paint(); if (zoomed) g.restore();
    return c.toDataURL('image/webp', .84).split(',')[1];
  };
}

// Same rule as Laravel's Str::slug for these English names.
const slug = (s) => s.toLowerCase().replace(/[^a-z0-9\s-]/g, ' ').trim().replace(/[\s-]+/g, '-');

(async () => {
  const browser = await chromium.launch();
  const tab = await browser.newPage();
  const errors = [];
  tab.on('pageerror', (e) => errors.push(e.message));
  await tab.evaluate(`(${page.toString()})()`);
  for (const name of JSON.parse(fs.readFileSync(namesFile))) {
    fs.writeFileSync(`${outDir}/${slug(name)}.webp`, Buffer.from(await tab.evaluate((n) => window.draw(n), name), 'base64'));
  }
  fs.writeFileSync(`${outDir}/placeholder.webp`, Buffer.from(await tab.evaluate(() => window.draw('Latte')), 'base64'));
  console.log(errors);
  await browser.close();
})();
