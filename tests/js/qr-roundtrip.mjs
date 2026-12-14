#!/usr/bin/env node
// Encode texts with exp_share's QR encoder and decode them with jsQR; PASS when every one round-trips.
// CI: copies the encoder as qr.mjs next to this file first (an ES module needs the .mjs name here).
import { qrSvgPath } from './qr.mjs';
import jsQR from 'jsqr';
const texts = ['https://ezpedia.exponential.earth/en/exp/webhooks', 'a', 'https://example.org/' + 'x'.repeat(120),
  'Ünïcödé — https://ezpedia.exponential.earth/ar/الصفحة', 'https://e.org/' + 'y'.repeat(400), 'z'.repeat(1500)];
let fail = 0;
for (const t of texts) {
  const { size, path, version } = qrSvgPath(t);
  const s = 4, W = size * s, px = new Uint8ClampedArray(W * W * 4).fill(255);
  for (const mm of path.matchAll(/M(\d+) (\d+)/g)) {
    const x = +mm[1], y = +mm[2];
    for (let dy = 0; dy < s; dy++) for (let dx = 0; dx < s; dx++) { const o = ((y * s + dy) * W + x * s + dx) * 4; px[o] = px[o + 1] = px[o + 2] = 0; }
  }
  const r = jsQR(px, W, W);
  const ok = r && r.data === t;
  if (!ok) fail++;
  console.log((ok ? 'ok  ' : 'FAIL') + ' v' + version + ' len=' + t.length);
}
console.log(fail ? 'FAIL' : 'PASS');
process.exit(fail ? 1 : 0);
