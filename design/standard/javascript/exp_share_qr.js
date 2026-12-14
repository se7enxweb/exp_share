/* exp_share QR code: a small QR Code Model 2 encoder (byte mode, error correction level M, versions 1 to 40)
   that returns an SVG path. Written for exp_share after the algorithm of the ISO/IEC 18004 standard; loaded only
   when the QR action is opened. No network request, no library. GNU GPL v2.0 or later, like the extension. */

const ECC_M = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28,
    28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28];
const BLOCKS_M = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26,
    28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49];
const FORMAT_M = 0;

function rawModules(ver) {
    let r = (16 * ver + 128) * ver + 64;
    if (ver >= 2) {
        const n = Math.floor(ver / 7) + 2;
        r -= (25 * n - 10) * n - 55;
        if (ver >= 7) { r -= 36; }
    }
    return r;
}
function dataCodewords(ver) { return Math.floor(rawModules(ver) / 8) - ECC_M[ver] * BLOCKS_M[ver]; }

function gfMul(x, y) {
    let z = 0;
    for (let i = 7; i >= 0; i--) {
        z = (z << 1) ^ ((z >>> 7) * 0x11D);
        z ^= ((y >>> i) & 1) * x;
    }
    return z;
}
function rsDivisor(degree) {
    const r = new Array(degree).fill(0);
    r[degree - 1] = 1;
    let root = 1;
    for (let i = 0; i < degree; i++) {
        for (let j = 0; j < degree; j++) {
            r[j] = gfMul(r[j], root);
            if (j + 1 < degree) { r[j] ^= r[j + 1]; }
        }
        root = gfMul(root, 0x02);
    }
    return r;
}
function rsRemainder(data, div) {
    const r = new Array(div.length).fill(0);
    for (const b of data) {
        const f = b ^ r.shift();
        r.push(0);
        div.forEach((c, i) => { r[i] ^= gfMul(c, f); });
    }
    return r;
}

function encodeData(bytes) {
    let ver = 1;
    for (; ver <= 40; ver++) {
        const need = 4 + (ver <= 9 ? 8 : 16) + bytes.length * 8;
        if (need <= dataCodewords(ver) * 8) { break; }
    }
    if (ver > 40) { throw new RangeError('Too long for a QR code'); }
    const bits = [];
    const put = (v, n) => { for (let i = n - 1; i >= 0; i--) { bits.push((v >>> i) & 1); } };
    put(4, 4);
    put(bytes.length, ver <= 9 ? 8 : 16);
    bytes.forEach((b) => put(b, 8));
    const cap = dataCodewords(ver) * 8;
    put(0, Math.min(4, cap - bits.length));
    put(0, (8 - bits.length % 8) % 8);
    for (let pad = 0xEC; bits.length < cap; pad ^= 0xEC ^ 0x11) { put(pad, 8); }
    const data = [];
    for (let i = 0; i < bits.length; i += 8) {
        let v = 0;
        for (let j = 0; j < 8; j++) { v = (v << 1) | bits[i + j]; }
        data.push(v);
    }
    return { ver, data };
}

function interleave(ver, data) {
    const nBlocks = BLOCKS_M[ver], eccLen = ECC_M[ver], raw = Math.floor(rawModules(ver) / 8);
    const nShort = nBlocks - raw % nBlocks, shortLen = Math.floor(raw / nBlocks);
    const div = rsDivisor(eccLen), blocks = [];
    for (let i = 0, k = 0; i < nBlocks; i++) {
        const dat = data.slice(k, k + shortLen - eccLen + (i < nShort ? 0 : 1));
        k += dat.length;
        const ecc = rsRemainder(dat, div);
        if (i < nShort) { dat.push(0); }
        blocks.push(dat.concat(ecc));
    }
    const out = [];
    for (let i = 0; i < blocks[0].length; i++) {
        blocks.forEach((b, j) => { if (i !== shortLen - eccLen || j >= nShort) { out.push(b[i]); } });
    }
    return out;
}

function alignPositions(ver) {
    if (ver === 1) { return []; }
    const n = Math.floor(ver / 7) + 2, size = ver * 4 + 17;
    const step = Math.floor((ver * 8 + n * 3 + 5) / (n * 4 - 4)) * 2;
    const r = [6];
    for (let pos = size - 7; r.length < n; pos -= step) { r.splice(1, 0, pos); }
    return r;
}

function build(ver, codewords) {
    const size = ver * 4 + 17;
    const m = Array.from({ length: size }, () => new Array(size).fill(false));
    const fn = Array.from({ length: size }, () => new Array(size).fill(false));
    const setF = (x, y, dark) => { m[y][x] = dark; fn[y][x] = true; };
    for (let i = 0; i < size; i++) { setF(6, i, i % 2 === 0); setF(i, 6, i % 2 === 0); }
    [[3, 3], [size - 4, 3], [3, size - 4]].forEach(([cx, cy]) => {
        for (let dy = -4; dy <= 4; dy++) {
            for (let dx = -4; dx <= 4; dx++) {
                const d = Math.max(Math.abs(dx), Math.abs(dy)), x = cx + dx, y = cy + dy;
                if (x >= 0 && x < size && y >= 0 && y < size) { setF(x, y, d !== 2 && d !== 4); }
            }
        }
    });
    const al = alignPositions(ver), n = al.length;
    for (let i = 0; i < n; i++) {
        for (let j = 0; j < n; j++) {
            if ((i === 0 && j === 0) || (i === 0 && j === n - 1) || (i === n - 1 && j === 0)) { continue; }
            for (let dy = -2; dy <= 2; dy++) {
                for (let dx = -2; dx <= 2; dx++) { setF(al[i] + dx, al[j] + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1); }
            }
        }
    }
    const formatBits = (mask) => {
        const d = (FORMAT_M << 3) | mask;
        let rem = d;
        for (let i = 0; i < 10; i++) { rem = (rem << 1) ^ ((rem >>> 9) * 0x537); }
        const b = ((d << 10) | rem) ^ 0x5412, bit = (i) => ((b >>> i) & 1) !== 0;
        for (let i = 0; i <= 5; i++) { setF(8, i, bit(i)); }
        setF(8, 7, bit(6)); setF(8, 8, bit(7)); setF(7, 8, bit(8));
        for (let i = 9; i < 15; i++) { setF(14 - i, 8, bit(i)); }
        for (let i = 0; i < 8; i++) { setF(size - 1 - i, 8, bit(i)); }
        for (let i = 8; i < 15; i++) { setF(8, size - 15 + i, bit(i)); }
        setF(8, size - 8, true);
    };
    formatBits(0);
    if (ver >= 7) {
        let rem = ver;
        for (let i = 0; i < 12; i++) { rem = (rem << 1) ^ ((rem >>> 11) * 0x1F25); }
        const b = (ver << 12) | rem;
        for (let i = 0; i < 18; i++) {
            const dark = ((b >>> i) & 1) !== 0, a = size - 11 + i % 3, c = Math.floor(i / 3);
            setF(a, c, dark); setF(c, a, dark);
        }
    }
    let i = 0;
    for (let right = size - 1; right >= 1; right -= 2) {
        if (right === 6) { right = 5; }
        for (let v = 0; v < size; v++) {
            for (let j = 0; j < 2; j++) {
                const x = right - j, up = ((right + 1) & 2) === 0, y = up ? size - 1 - v : v;
                if (!fn[y][x] && i < codewords.length * 8) {
                    m[y][x] = ((codewords[i >>> 3] >>> (7 - (i & 7))) & 1) !== 0;
                    i++;
                }
            }
        }
    }
    const masks = [
        (x, y) => (x + y) % 2 === 0, (x, y) => y % 2 === 0, (x) => x % 3 === 0, (x, y) => (x + y) % 3 === 0,
        (x, y) => (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0, (x, y) => x * y % 2 + x * y % 3 === 0,
        (x, y) => (x * y % 2 + x * y % 3) % 2 === 0, (x, y) => ((x + y) % 2 + x * y % 3) % 2 === 0];
    const apply = (k) => {
        for (let y = 0; y < size; y++) {
            for (let x = 0; x < size; x++) { if (!fn[y][x] && masks[k](x, y)) { m[y][x] = !m[y][x]; } }
        }
    };
    /* penalty rules 1 (runs), 2 (2x2 blocks) and 4 (balance); rule 3 only refines the choice and is left out */
    const penalty = () => {
        let p = 0, dark = 0;
        for (let a = 0; a < size; a++) {
            let rr = 1, rc = 1;
            for (let b = 1; b < size; b++) {
                if (m[a][b] === m[a][b - 1]) { rr++; } else { if (rr >= 5) { p += rr - 2; } rr = 1; }
                if (m[b][a] === m[b - 1][a]) { rc++; } else { if (rc >= 5) { p += rc - 2; } rc = 1; }
            }
            if (rr >= 5) { p += rr - 2; }
            if (rc >= 5) { p += rc - 2; }
        }
        for (let y = 0; y < size; y++) {
            for (let x = 0; x < size; x++) {
                if (m[y][x]) { dark++; }
                if (x < size - 1 && y < size - 1) {
                    const c = m[y][x];
                    if (c === m[y][x + 1] && c === m[y + 1][x] && c === m[y + 1][x + 1]) { p += 3; }
                }
            }
        }
        const total = size * size;
        return p + (Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1) * 10;
    };
    let best = 0, bestP = Infinity;
    for (let k = 0; k < 8; k++) {
        apply(k); formatBits(k);
        const p = penalty();
        if (p < bestP) { bestP = p; best = k; }
        apply(k);
    }
    apply(best); formatBits(best);
    return m;
}

/** The QR code of a text: { size, path } with a quiet zone of four modules, for an SVG viewBox "0 0 size size". */
export function qrSvgPath(text) {
    const bytes = Array.from(new TextEncoder().encode(text));
    const { ver, data } = encodeData(bytes);
    const m = build(ver, interleave(ver, data));
    const q = 4, size = m.length + q * 2;
    let path = '';
    m.forEach((row, y) => row.forEach((dark, x) => { if (dark) { path += 'M' + (x + q) + ' ' + (y + q) + 'h1v1h-1z'; } }));
    return { size, path, version: ver };
}
