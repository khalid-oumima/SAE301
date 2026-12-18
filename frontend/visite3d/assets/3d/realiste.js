// Giverny – rendu réaliste (SAÉ 301)
// Tout est procédural : textures dessinées au chargement (0 octet téléchargé), ciel physique,
// eau réfléchissante, feuillages et fleurs en cartes instanciées, herbe autour du visiteur.
import * as THREE from 'three';
import {Sky} from 'three/addons/objects/Sky.js';
import {Water} from 'three/addons/objects/Water.js';

// ------------------------------------------------------------------ bruit périodique (textures raccordables)
function rng(seed) { let s = (seed * 2654435761) >>> 0 || 1; return () => { s ^= s << 13; s >>>= 0; s ^= s >>> 17; s ^= s << 5; s >>>= 0; return s / 4294967296; }; }
function vnoise(N, fx, fy, seed) {
  const r = rng(seed), L = new Float32Array(fx * fy); for (let i = 0; i < L.length; i++) L[i] = r();
  const out = new Float32Array(N * N), sm = t => t * t * (3 - 2 * t);
  for (let y = 0; y < N; y++) {
    const gy = y * fy / N, y0 = Math.floor(gy), ty = sm(gy - y0), y1 = (y0 + 1) % fy;
    for (let x = 0; x < N; x++) {
      const gx = x * fx / N, x0 = Math.floor(gx), tx = sm(gx - x0), x1 = (x0 + 1) % fx;
      const a = L[y0 * fx + x0], b = L[y0 * fx + x1], c = L[y1 * fx + x0], d = L[y1 * fx + x1];
      out[y * N + x] = (a + (b - a) * tx) + ((c + (d - c) * tx) - (a + (b - a) * tx)) * ty;
    }
  }
  return out;
}
function fbm(N, f, oct, seed, ay = 1, gain = 0.5) {
  const out = new Float32Array(N * N); let amp = 1, tot = 0;
  for (let o = 0; o < oct; o++) {
    const fx = f << o, n = vnoise(N, fx, Math.max(1, Math.round(fx * ay)), seed + o * 17);
    for (let i = 0; i < out.length; i++) out[i] += n[i] * amp;
    tot += amp; amp *= gain;
  }
  for (let i = 0; i < out.length; i++) out[i] /= tot;
  return out;
}
const clamp01 = v => v < 0 ? 0 : v > 1 ? 1 : v;

// ------------------------------------------------------------------ fabrique de textures
function toTex(N, col, h, strength, srgb = true) {
  const mk = (fill, cs) => {
    const cv = document.createElement('canvas'); cv.width = cv.height = N;
    const cx = cv.getContext('2d'), im = cx.createImageData(N, N); fill(im.data); cx.putImageData(im, 0, 0);
    const t = new THREE.CanvasTexture(cv); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.colorSpace = cs; t.anisotropy = 8; return t;
  };
  const map = mk(d => { for (let i = 0; i < N * N; i++) { d[i * 4] = 255 * clamp01(col[i * 3]); d[i * 4 + 1] = 255 * clamp01(col[i * 3 + 1]); d[i * 4 + 2] = 255 * clamp01(col[i * 3 + 2]); d[i * 4 + 3] = 255; } }, srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace);
  const normal = h ? mk(d => {
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) {
      const i = y * N + x, l = h[y * N + (x + N - 1) % N], r = h[y * N + (x + 1) % N], u = h[((y + N - 1) % N) * N + x], dn = h[((y + 1) % N) * N + x];
      let nx = (l - r) * strength, ny = (dn - u) * strength, nz = 1; const k = 1 / Math.hypot(nx, ny, nz);
      d[i * 4] = (nx * k * 0.5 + 0.5) * 255; d[i * 4 + 1] = (ny * k * 0.5 + 0.5) * 255; d[i * 4 + 2] = (nz * k * 0.5 + 0.5) * 255; d[i * 4 + 3] = 255;
    }
  }, THREE.NoColorSpace) : null;
  return {map, normal};
}
// motifs en grille (briques, ardoises, dalles) : renvoie pour chaque pixel l'identifiant de bloc et la distance au joint
function grid(N, rows, cols, stagger, jitterRows = null) {
  const id = new Int32Array(N * N), edge = new Float32Array(N * N), ry = new Float32Array(N * N);
  const bounds = []; let acc = 0;
  for (let r = 0; r < rows; r++) { const hgt = jitterRows ? jitterRows[r] : 1 / rows; bounds.push([acc, acc + hgt]); acc += hgt; }
  for (let y = 0; y < N; y++) {
    const v = y / N * acc; let r = 0; while (r < rows - 1 && v >= bounds[r][1]) r++;
    const [b0, b1] = bounds[r], fy = (v - b0) / (b1 - b0);
    for (let x = 0; x < N; x++) {
      const cw = Array.isArray(cols) ? cols[r] : cols;
      const u = (x / N * cw + (stagger ? (r % 2) * 0.5 : 0) + (jitterRows ? r * 0.37 : 0)) % cw, c = Math.floor(u), fx = u - c;
      const i = y * N + x; id[i] = r * 97 + c; ry[i] = fy;
      edge[i] = Math.min(fx * N / cw, (1 - fx) * N / cw, fy * (b1 - b0) * N / acc, (1 - fy) * (b1 - b0) * N / acc);
    }
  }
  return {id, edge, ry};
}
const hashI = i => { let x = (i * 374761393 + 668265263) >>> 0; x = ((x ^ (x >>> 13)) * 1274126177) >>> 0; return (x ^ (x >>> 16)) / 4294967296; };

const GEN = {
  stucco(N) { const h = fbm(N, 16, 5, 11), m = fbm(N, 3, 3, 12), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const v = 0.86 + 0.1 * m[i] + 0.06 * h[i]; col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; } return [col, h, 2.2]; },
  plaster(N) { const h = fbm(N, 8, 4, 21), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const v = 0.93 + 0.07 * h[i]; col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; } return [col, h, 0.8]; },
  stone(N) { const h = fbm(N, 24, 4, 31), m = fbm(N, 4, 3, 32), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const v = 0.8 + 0.12 * m[i] + 0.1 * h[i]; col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; } return [col, h, 1.6]; },
  slate(N) { // ardoises 30 x 20 cm, tuile de 1,2 m
    const g = grid(N, 6, 4, true), n = fbm(N, 32, 3, 41), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const b = 0.78 + 0.3 * hashI(g.id[i]), gap = g.edge[i] < 1.6 ? 0.35 : 1;
      const v = b * (0.9 + 0.1 * n[i]) * gap * (0.82 + 0.18 * g.ry[i]); col[i * 3] = v * 0.96; col[i * 3 + 1] = v * 0.99; col[i * 3 + 2] = v;
      h[i] = (g.edge[i] < 1.6 ? 0 : 0.4 + 0.6 * g.ry[i]) + 0.1 * n[i]; } return [col, h, 5]; },
  brick(N) { // briques colorées (couleur portée par la texture)
    const g = grid(N, 13, 4, true), n = fbm(N, 32, 3, 51), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const j = g.edge[i] < 2.2, t = hashI(g.id[i]);
      if (j) { col[i * 3] = 0.78; col[i * 3 + 1] = 0.74; col[i * 3 + 2] = 0.66; h[i] = 0; }
      else { const v = 0.85 + 0.3 * n[i]; col[i * 3] = (0.55 + 0.2 * t) * v; col[i * 3 + 1] = (0.24 + 0.1 * t) * v; col[i * 3 + 2] = (0.16 + 0.06 * t) * v; h[i] = 0.7 + 0.3 * n[i]; } }
    return [col, h, 4]; },
  masonry(N) { // mur du Clos : moellons irréguliers, tuile de 3 m
    const r = rng(61), rows = 11, jr = []; for (let k = 0; k < rows; k++) jr.push(0.6 + r() * 0.8);
    const g = grid(N, rows, 6, false, jr), n = fbm(N, 24, 4, 62), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const j = g.edge[i] < 2.5, t = hashI(g.id[i]);
      const v = j ? 0.98 : (0.66 + 0.26 * t) * (0.85 + 0.2 * n[i]); col[i * 3] = v; col[i * 3 + 1] = v * 0.97; col[i * 3 + 2] = v * 0.92;
      h[i] = j ? 0 : 0.5 + 0.5 * Math.min(1, g.edge[i] / 8) * (0.7 + 0.3 * n[i]); } return [col, h, 3.5]; },
  gravel(N) {
    const r = rng(71), col = new Float32Array(N * N * 3).fill(0.72), h = fbm(N, 64, 2, 72).map(v => v * 0.2);
    for (let k = 0; k < N * N / 55; k++) { const cx = r() * N, cy = r() * N, rad = 1.5 + r() * 3.5, v = 0.6 + r() * 0.5, tint = r() * 0.08;
      for (let dy = -Math.ceil(rad); dy <= rad; dy++) for (let dx = -Math.ceil(rad); dx <= rad; dx++) {
        const d = Math.hypot(dx, dy) / rad; if (d > 1) continue; const x = (Math.floor(cx + dx) + N) % N, y = (Math.floor(cy + dy) + N) % N, i = y * N + x;
        const sh = Math.sqrt(1 - d * d); col[i * 3] = v * (0.85 + 0.15 * sh) + tint; col[i * 3 + 1] = v * (0.85 + 0.15 * sh); col[i * 3 + 2] = v * (0.85 + 0.15 * sh) - tint; h[i] = Math.max(h[i], 0.2 + 0.8 * sh); } }
    return [col, h, 3]; },
  soil(N) { const h = fbm(N, 12, 5, 81), s = fbm(N, 96, 1, 82), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const v = 0.7 + 0.35 * h[i] + (s[i] > 0.8 ? 0.15 : 0); col[i * 3] = v; col[i * 3 + 1] = v * 0.96; col[i * 3 + 2] = v * 0.92; } return [col, h, 3]; },
  asphalt(N) { const h = fbm(N, 64, 3, 91), m = fbm(N, 6, 3, 92), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const v = 0.75 + 0.2 * m[i] + 0.25 * (h[i] - 0.5) + (h[i] > 0.78 ? 0.25 : 0); col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; } return [col, h, 1.5]; },
  paving(N) { const g = grid(N, 5, 5, true), n = fbm(N, 32, 3, 101), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const j = g.edge[i] < 1.8, v = j ? 0.6 : (0.82 + 0.16 * hashI(g.id[i])) * (0.9 + 0.15 * n[i]); col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; h[i] = j ? 0 : 0.8 + 0.2 * n[i]; } return [col, h, 3]; },
  concrete(N) { const h = fbm(N, 16, 5, 111), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const y = Math.floor(i / N), line = (y % (N / 4)) < 2 ? 0.88 : 1, v = (0.82 + 0.16 * h[i]) * line; col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; } return [col, h, 1.2]; },
  wood(N) { const g = fbm(N, 4, 4, 121, 16), p = grid(N, 6, 1, false), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    // planches le long de u : on transpose (grain horizontal)
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) { const i = y * N + x, t = x * N + y, j = p.edge[t] < 1.5, s = hashI(p.id[t]);
      const v = j ? 0.45 : (0.75 + 0.25 * s) * (0.75 + 0.35 * g[t]); col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; h[i] = j ? 0 : 0.6 + 0.4 * g[t]; }
    return [col, h, 3]; },
  paint(N) { const g = fbm(N, 2, 4, 131, 24), col = new Float32Array(N * N * 3);
    for (let i = 0; i < N * N; i++) { const v = 0.92 + 0.08 * g[i]; col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; } return [col, g, 0.8]; },
  parquet(N) { const g = fbm(N, 4, 3, 141, 20), p = grid(N, 10, 3, true), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let y = 0; y < N; y++) for (let x = 0; x < N; x++) { const i = y * N + x, t = x * N + y, j = p.edge[t] < 1.2, s = hashI(p.id[t]);
      const v = j ? 0.5 : (0.78 + 0.22 * s) * (0.8 + 0.3 * g[t]); col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = v; h[i] = j ? 0 : 1; } return [col, h, 2]; },
  tomettes(N) { const g = grid(N, 6, 6, true), n = fbm(N, 24, 3, 151), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const j = g.edge[i] < 2, v = j ? 1.25 : (0.8 + 0.3 * hashI(g.id[i])) * (0.85 + 0.2 * n[i]); col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = Math.min(1, v); h[i] = j ? 0 : 1; } return [col, h, 3]; },
  faience(N) { // carreaux bleus de Rouen 15 cm, joints blancs (couleur portée par la texture)
    const g = grid(N, 4, 4, false), n = fbm(N, 16, 2, 161), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const j = g.edge[i] < 2.5, t = hashI(g.id[i]);
      if (j) { col[i * 3] = 0.92; col[i * 3 + 1] = 0.92; col[i * 3 + 2] = 0.9; h[i] = 0; }
      else { const v = 0.85 + 0.15 * n[i]; col[i * 3] = (0.1 + 0.05 * t) * v; col[i * 3 + 1] = (0.27 + 0.08 * t) * v; col[i * 3 + 2] = (0.62 + 0.1 * t) * v; h[i] = 1; } }
    return [col, h, 3]; },
  grass(N) { // gazon vu de près : brins clairs et sombres sur un fond marbré
    const m = fbm(N, 6, 4, 171), col = new Float32Array(N * N * 3), h = new Float32Array(N * N);
    for (let i = 0; i < N * N; i++) { const v = 0.62 + 0.3 * m[i]; col[i * 3] = v * 0.97; col[i * 3 + 1] = v; col[i * 3 + 2] = v * 0.9; h[i] = 0.3 * m[i]; }
    const r = rng(172);
    for (let k = 0; k < N * N / 9; k++) { const x0 = r() * N, y0 = r() * N, a = r() * 6.283, len = 3 + r() * 7, v = 0.45 + r() * 0.6;
      for (let s = 0; s < len; s++) { const x = (Math.floor(x0 + Math.cos(a) * s) + N) % N, y = (Math.floor(y0 + Math.sin(a) * s) + N) % N, i = y * N + x;
        col[i * 3] = v * 0.95; col[i * 3 + 1] = v; col[i * 3 + 2] = v * 0.85; h[i] = 0.4 + 0.6 * v; } }
    return [col, h, 2.5]; },
  leafy(N) { // haies, ifs, massifs : petites feuilles serrées
    const col = new Float32Array(N * N * 3).fill(0.32), h = new Float32Array(N * N), r = rng(181);
    for (let k = 0; k < N * N / 70; k++) { const cx = r() * N, cy = r() * N, L = 4 + r() * 6, W = L * 0.45, a = r() * 6.283, v = 0.5 + r() * 0.55, ca = Math.cos(a), sa = Math.sin(a);
      for (let dy = -L; dy <= L; dy++) for (let dx = -L; dx <= L; dx++) { const u = (dx * ca + dy * sa) / L, w = (-dx * sa + dy * ca) / W, d = u * u + w * w; if (d > 1) continue;
        const x = (Math.floor(cx + dx) + N) % N, y = (Math.floor(cy + dy) + N) % N, i = y * N + x, sh = v * (0.8 + 0.2 * (1 - d)) * (Math.abs(w) < 0.12 ? 0.85 : 1);
        col[i * 3] = sh * 0.95; col[i * 3 + 1] = sh; col[i * 3 + 2] = sh * 0.88; h[i] = Math.max(h[i] * 0.6, 0.4 + 0.6 * (1 - d)); } }
    return [col, h, 3.5]; },
  water(N) { const h = fbm(N, 4, 5, 191, 1, 0.55), col = new Float32Array(N * N * 3).fill(1); return [col, h, 6]; },
};

// cartes à canal alpha (feuillage, touffes d'herbe, fleurs)
function cardTex(N, draw) {
  const cv = document.createElement('canvas'); cv.width = cv.height = N; const c = cv.getContext('2d'); draw(c, N, rng(N + draw.length));
  const t = new THREE.CanvasTexture(cv); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
}
const leafCard = (c, N, r) => {
  for (let k = 0; k < 340; k++) {
    const a = r() * 6.283, d = Math.sqrt(r()) * N * 0.42, x = N / 2 + Math.cos(a) * d, y = N / 2 + Math.sin(a) * d, L = N * (0.035 + r() * 0.03), v = Math.floor(95 + r() * 150 - d / N * 70);
    c.save(); c.translate(x, y); c.rotate(r() * 6.283); c.fillStyle = `rgb(${v},${v},${Math.floor(v * 0.9)})`;
    c.beginPath(); c.ellipse(0, 0, L, L * 0.45, 0, 0, 6.283); c.fill();
    c.strokeStyle = `rgba(0,0,0,.18)`; c.lineWidth = 1; c.beginPath(); c.moveTo(-L, 0); c.lineTo(L, 0); c.stroke(); c.restore();
  }
};
const grassCard = (c, N, r) => {
  for (let k = 0; k < 70; k++) {
    const x0 = N / 2 + (r() - 0.5) * N * 0.55, hgt = N * (0.45 + r() * 0.53), lean = (r() - 0.5) * N * 0.45, w = N * (0.008 + r() * 0.012), v = Math.floor(140 + r() * 115);
    c.fillStyle = `rgb(${v},${v},${Math.floor(v * 0.88)})`; c.beginPath(); c.moveTo(x0 - w, N); c.quadraticCurveTo(x0 + lean * 0.3, N - hgt * 0.6, x0 + lean, N - hgt); c.quadraticCurveTo(x0 + lean * 0.3 + w, N - hgt * 0.6, x0 + w, N); c.fill();
  }
};
const flowerCard = (c, N, r) => { // feuilles vertes (non teintées) + corolles claires (teintées par la couleur du massif)
  for (let k = 0; k < 16; k++) { const x0 = N * (0.2 + r() * 0.6), top = N * (0.15 + r() * 0.35); c.strokeStyle = `rgb(${50 + r() * 30},${95 + r() * 40},${35 + r() * 20})`; c.lineWidth = 2; c.beginPath(); c.moveTo(N / 2 + (x0 - N / 2) * 0.4, N); c.quadraticCurveTo(x0, N * 0.7, x0, top); c.stroke(); }
  for (let k = 0; k < 40; k++) { const x = N * (0.15 + r() * 0.7), y = N * (0.45 + r() * 0.55), L = N * (0.04 + r() * 0.05), g = Math.floor(90 + r() * 70);
    c.save(); c.translate(x, y); c.rotate(r() * 6.283); c.fillStyle = `rgb(${Math.floor(g * 0.55)},${g},${Math.floor(g * 0.4)})`; c.beginPath(); c.ellipse(0, 0, L, L * 0.4, 0, 0, 6.283); c.fill(); c.restore(); }
  for (let k = 0; k < 22; k++) { const x = N * (0.15 + r() * 0.7), y = N * (0.1 + r() * 0.5), R = N * (0.025 + r() * 0.03), v = Math.floor(200 + r() * 55);
    for (let p = 0; p < 6; p++) { const a = p / 6 * 6.283 + r(); c.fillStyle = `rgb(${v},${v},${v})`; c.beginPath(); c.ellipse(x + Math.cos(a) * R, y + Math.sin(a) * R, R * 0.9, R * 0.55, a, 0, 6.283); c.fill(); }
    c.fillStyle = 'rgb(120,120,120)'; c.beginPath(); c.arc(x, y, R * 0.45, 0, 6.283); c.fill(); }
};

// ------------------------------------------------------------------ correspondance matériaux -> rendu
// [type de texture, taille de la tuile en m, rugosité, options]
const LOOK = {
  M_Mur_Rose: ['stucco', 1.6, 0.95], M_Atelier_Nympheas: ['stucco', 2, 0.95], M_Pierre_Creme: ['stone', 1, 0.85], M_Socle: ['stone', 1.2, 0.9],
  M_Toit_Ardoise: ['slate', 1.2, 0.55], M_Brique: ['brick', 1, 0.9, {white: true}], M_Mur_Clos: ['masonry', 3, 0.95],
  M_Vert_Monet: ['paint', 1.5, 0.45], M_Bois: ['wood', 1.6, 0.8], M_Bois_Pont: ['wood', 1.6, 0.75],
  M_Gravier: ['gravel', 1.2, 0.95], M_Herbe: ['grass', 2.2, 0.95], M_Pelouse: ['grass', 1.8, 0.95], M_Terre: ['soil', 1, 1], M_Berge: ['soil', 1.6, 1],
  M_Route: ['asphalt', 3, 0.9], M_Trottoir: ['paving', 1.6, 0.9], M_Tunnel: ['concrete', 2, 0.9],
  M_Haie: ['leafy', 1.1, 0.85], M_If: ['leafy', 0.8, 0.85], M_Feuillage: ['leafy', 1, 0.85], M_Arbre: ['leafy', 1.4, 0.85], M_Arbre_Clair: ['leafy', 1.4, 0.85], M_Saule: ['leafy', 1.2, 0.85], M_Bambou: ['paint', 1, 0.6],
  M_Nenuphar_Feuille: ['leafy', 0.7, 0.6],
  M_Int_Parquet: ['parquet', 1.6, 0.55], M_Int_Sol_Tomettes: ['tomettes', 1, 0.75], M_Int_Cuisine_Faience: ['faience', 0.6, 0.25, {white: true}],
};
const PLATRE = ['plaster', 1.5, 0.9];
const FEUILLES = {M_Arbre: [2.0, 1.1, 1.7], M_Arbre_Clair: [2.0, 1.1, 1.7], M_Saule: [2.0, 1.0, 1.6], M_Feuillage: [7, 0.45, 0.85], M_Haie: [2.6, 0.55, 0.85], M_If: [3, 0.35, 0.55]};
const SANS_FLEURS = new Set(['M_Fleur_Nympha_Rose', 'M_Fleur_Nympha_Blanc', 'M_Fleur_Glycine']);

const EXPO = 0.6;
export function rendreRealiste({renderer, scene, cam, sun, hemi, amb, SUNOFF, root, mats, sol, murs, eau = [], bounds, onProgress = () => {}, photo = null, photoBase = 'tex/', resaison = () => {}, oeuvres = []}) {
  // ---------- ciel physique et lumière d'environnement
  renderer.toneMapping = THREE.NeutralToneMapping; renderer.toneMappingExposure = EXPO;
  renderer.shadowMap.type = THREE.PCFShadowMap;
  const sunDir = new THREE.Vector3().setFromSphericalCoords(1, THREE.MathUtils.degToRad(90 - 42), THREE.MathUtils.degToRad(-35));
  SUNOFF.copy(sunDir).multiplyScalar(140);
  const sky = new Sky(); sky.scale.setScalar(850); scene.add(sky);
  const setSky = (s, t = 3.2, ray = 1.1, cov = 0.35) => { const U = s.material.uniforms; U.turbidity.value = t; U.rayleigh.value = ray; U.mieCoefficient.value = 0.004; U.mieDirectionalG.value = 0.8; U.sunPosition.value.copy(sunDir); if (U.cloudCoverage) U.cloudCoverage.value = cov; };
  setSky(sky);
  const pmrem = new THREE.PMREMGenerator(renderer);
  let envRT = null;
  const bakeEnv = () => { const es = new THREE.Scene(), s2 = new Sky(); s2.scale.setScalar(100); es.add(s2); const gp = new THREE.Mesh(new THREE.CircleGeometry(90, 24).rotateX(-Math.PI / 2), new THREE.MeshBasicMaterial({color: '#7d7866'})); gp.position.y = -1.5; es.add(gp); s2.material.uniforms = THREE.UniformsUtils.clone(sky.material.uniforms); if (s2.material.uniforms.showSunDisc) s2.material.uniforms.showSunDisc.value = 0;
    if (envRT) envRT.dispose(); envRT = pmrem.fromScene(es, 0, 0.1, 200); scene.environment = envRT.texture; scene.environmentIntensity = 0.45; };
  bakeEnv();
  hemi.intensity = 0.15; hemi.groundColor.set('#8a8070'); amb.intensity = 0.0; sun.intensity = 3.6; sun.color.set('#fff1d6');
  sun.shadow.mapSize.set(4096, 4096); Object.assign(sun.shadow.camera, {left: -55, right: 55, top: 55, bottom: -55}); sun.shadow.camera.updateProjectionMatrix();
  const FOG = new THREE.Color('#c4d3dc');
  scene.fog = new THREE.FogExp2(FOG, 0.0042);

  // ---------- textures procédurales et matériaux
  const cache = {}, tiled = {};
  const getTex = (type, N) => cache[type] ??= (() => { const [col, h, s] = GEN[type](N); return toTex(N, col, h, s); })();
  const getTiled = (type, N, tile) => tiled[type + '|' + tile] ??= (() => { const t = getTex(type, N), map = t.map.clone(), normal = t.normal.clone();
    for (const x of [map, normal]) { x.repeat.set(1 / tile, 1 / tile); x.needsUpdate = true; } return {map, normal}; })();
  let leger = false, modeCur = 'visite';
  const managed = []; // {m, map, normalMap}
  // ---------- textures photo (Poly Haven, CC0) : chargées en arrière-plan, remplacent les textures dessinées
  const PH = (photo && photo.materiaux) || {}, photoQueue = [], loader = new THREE.TextureLoader(), texCache = {};
  const loadTex = (file, srgb, tile) => { const k = file + '|' + tile; if (texCache[k]) return texCache[k];
    const t = loader.load(photoBase + file); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace; t.anisotropy = 8; t.repeat.set(1 / tile, 1 / tile); return texCache[k] = t; };
  for (const [name, set] of Object.entries(mats)) {
    const look = LOOK[name] || (name.startsWith('M_Int_') && !/Cuivre|Fonte|Cadre/.test(name) ? PLATRE : name.startsWith('M_Fleur_') ? ['leafy', 0.8, 0.8] : null);
    for (const m of set) {
      if (name === 'M_Vitre' || name === 'M_Serre') { m.roughness = 0.05; m.metalness = 0.1; m.envMapIntensity = 1.6; m.color.set(name === 'M_Vitre' ? '#3b4f55' : '#9fb9b4'); m.userData.base = m.color.getHex(); continue; }
      if (name === 'M_Int_Cuivre') { m.metalness = 0.85; m.roughness = 0.35; continue; }
      if (name === 'M_Cadre_Dore') { m.metalness = 0.9; m.roughness = 0.4; continue; }
      if (name === 'M_Eau') continue;
      if (name.startsWith('M_Int_')) m.envMapIntensity = 0.8;
      if (!look && !PH[name]) { m.roughness = 0.85; continue; }
      if (PH[name]) { m.roughness = (look && look[2]) || 0.85; m.metalness = 0; const e = {m, map: null, normalMap: null}; managed.push(e); photoQueue.push([name, m, e]); continue; }
      const [type, tile, rough, opt = {}] = look, N = ['grass', 'gravel', 'leafy', 'masonry', 'slate'].includes(type) ? 1024 : 512;
      const t = getTiled(type, N, tile), map = t.map, nor = t.normal;
      m.map = map; m.normalMap = nor; m.roughness = rough; m.metalness = 0;
      if (opt.white) { m.color.set('#ffffff'); m.userData.base = 0xffffff; }
      managed.push({m, map, normalMap: nor}); m.needsUpdate = true;
    }
    onProgress();
  }
  for (const [name, m, e] of photoQueue) {
    const P = PH[name]; e.map = loadTex(P.tex + '_d.webp', true, P.tile); e.normalMap = loadTex(P.tex + '_n.webp', false, P.tile);
    m.userData.photo = P;
    if (!leger) { m.map = e.map; m.normalMap = e.normalMap; m.needsUpdate = true; }
  }
  // eau : sombre, lisse, reflète le ciel, ondule
  const wt = getTex('water', 512), wn = wt.normal; wn.repeat.set(1 / 9, 1 / 9);
  const wn2 = wn.clone(); wn2.repeat.set(1 / 4, 1 / 4); wn2.needsUpdate = true;
  for (const m of mats.M_Eau || []) {
    m.color.set('#1d3b36'); m.userData.base = m.color.getHex(); m.roughness = 0.04; m.metalness = 0.0; m.envMapIntensity = 1.4; m.opacity = 0.94;
    m.normalMap = wn; m.normalScale.set(0.35, 0.35); m.needsUpdate = true;
  }

  // ---------- échantillonnage de surfaces (pour poser feuilles et fleurs)
  const vA = new THREE.Vector3(), vB = new THREE.Vector3(), vC = new THREE.Vector3(), nT = new THREE.Vector3(), e1 = new THREE.Vector3(), e2 = new THREE.Vector3();
  function sample(mesh, density, filter, cb, r) {
    const g = mesh.geometry, P = g.attributes.position, I = g.index, n = I ? I.count / 3 : P.count / 3, mw = mesh.matrixWorld;
    for (let t = 0; t < n; t++) {
      const a = I ? I.getX(t * 3) : t * 3, b = I ? I.getX(t * 3 + 1) : t * 3 + 1, c = I ? I.getX(t * 3 + 2) : t * 3 + 2;
      vA.fromBufferAttribute(P, a).applyMatrix4(mw); vB.fromBufferAttribute(P, b).applyMatrix4(mw); vC.fromBufferAttribute(P, c).applyMatrix4(mw);
      e1.subVectors(vB, vA); e2.subVectors(vC, vA); nT.crossVectors(e1, e2); const area = nT.length() / 2; if (area < 1e-6) continue; nT.normalize();
      if (!filter(nT)) continue;
      let k = area * density; k = Math.floor(k) + (r() < k % 1 ? 1 : 0);
      for (let i = 0; i < k; i++) { let u = r(), v = r(); if (u + v > 1) { u = 1 - u; v = 1 - v; }
        cb(new THREE.Vector3().copy(vA).addScaledVector(e1, u).addScaledVector(e2, v), nT.clone()); }
    }
  }
  const meshesByMat = {};
  root.traverse(o => { if (o.isMesh) (meshesByMat[o.material.name] ??= []).push(o); });
  const extra = [], dummy = new THREE.Object3D(), Z = new THREE.Vector3(0, 0, 1), q = new THREE.Quaternion(), qa = new THREE.Quaternion();

  // ---------- feuillages : cartes de feuilles autour des houppiers, haies et massifs
  const hidden = new THREE.MeshBasicMaterial({visible: false}); hidden.name = 'cache';
  const photoCard = (name, fallback) => { if (!photo || !photo.cartes || !photo.cartes[name]) return fallback; const t = loader.load(photoBase + photo.cartes[name]); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t; };
  const LEAF_INV = photo && photo.cartes ? [4.2, 4.5, 23] : null;   // 1 / couleur moyenne (linéaire) des feuilles photo
  const leafTex = photoCard('feuilles', cardTex(512, leafCard)), cardGeo = new THREE.PlaneGeometry(1, 1);
  const links = []; // {card material, source material, factor}
  for (const [name, [dens, s0, s1]] of Object.entries(FEUILLES)) {
    const list = meshesByMat[name]; if (!list) continue;
    const pts = [], r = rng(name.length * 31 + 7);
    for (const mesh of list) sample(mesh, dens, () => true, (p, n) => pts.push([p, n]), r);
    if (!pts.length) continue;
    const mat = new THREE.MeshStandardMaterial({map: leafTex, alphaTest: 0.5, side: THREE.DoubleSide, roughness: 0.8, alphaToCoverage: true});
    const im = new THREE.InstancedMesh(cardGeo, mat, pts.length);
    pts.forEach(([p, n], i) => {
      const d = n.clone().add(new THREE.Vector3(r() - 0.5, r() - 0.3, r() - 0.5).multiplyScalar(1.2)).normalize();
      q.setFromUnitVectors(Z, d); qa.setFromAxisAngle(d, r() * 6.283); dummy.quaternion.multiplyQuaternions(qa, q);
      dummy.position.copy(p).addScaledVector(n, (r() * 0.9 - 0.15) * s1 * 0.4); dummy.scale.setScalar(s0 + r() * (s1 - s0)); dummy.updateMatrix(); im.setMatrixAt(i, dummy.matrix);
    });
    im.castShadow = name !== 'M_Feuillage'; im.receiveShadow = true; im.computeBoundingSphere(); scene.add(im); extra.push(im);
    links.push({card: mat, src: name, k: 2.3, core: 0.6});
    if (name === 'M_Feuillage') for (const mesh of list) mesh.material = hidden;
    onProgress();
  }
  // ---------- fleurs : touffes croisées sur le dessus des massifs, corolles teintées par la couleur du massif
  const flowerTex = photoCard('fleurs', cardTex(256, flowerCard)), cross = crossGeo();
  for (const [name, list] of Object.entries(meshesByMat)) {
    if (!name.startsWith('M_Fleur_') || SANS_FLEURS.has(name)) continue;
    const pts = [], r = rng(name.length * 13 + 3), small = /Geranium|Capucine|Rose/.test(name);
    const bb = new THREE.Box3(), cc = new THREE.Vector3();
    for (const mesh of list) {
      const eauZ = bb.setFromObject(mesh).getCenter(cc).z > 12;   // jardin d'eau : iris en touffes, sans le volume d'origine
      if (eauZ) { mesh.material = hidden; sample(mesh, 16, n => n.y > -0.3, p => pts.push(p), r); }
      else sample(mesh, small ? 10 : 7, n => n.y > 0.6, p => pts.push(p), r);
    }
    if (!pts.length) continue;
    const mat = new THREE.MeshStandardMaterial({map: flowerTex, alphaTest: 0.5, side: THREE.DoubleSide, roughness: 0.75, alphaToCoverage: true});
    const uFlower = {value: new THREE.Color()};
    mat.onBeforeCompile = sh => { sh.uniforms.uFlower = uFlower;
      sh.fragmentShader = 'uniform vec3 uFlower;\n' + sh.fragmentShader.replace('#include <map_fragment>',
        'vec4 texelColor = texture2D( map, vMapUv );\nfloat leaf = step( 0.05, texelColor.g - texelColor.r );\ndiffuseColor *= vec4( mix( uFlower * dot( texelColor.rgb, vec3( 0.3, 0.59, 0.11 ) ) * 2.2, texelColor.rgb, leaf ), texelColor.a );'); };
    const im = new THREE.InstancedMesh(cross, mat, pts.length);
    pts.forEach((p, i) => { dummy.position.copy(p); dummy.position.y -= 0.05; dummy.rotation.set(0, r() * 6.283, 0); const s = small ? 0.3 + r() * 0.2 : 0.4 + r() * 0.35; dummy.scale.set(s, s * (0.9 + r() * 0.5), s); dummy.updateMatrix(); im.setMatrixAt(i, dummy.matrix); });
    im.receiveShadow = true; im.computeBoundingSphere(); scene.add(im); extra.push(im);
    links.push({flower: uFlower, src: name, k: 1, mix: small ? 0 : 0.6});
    onProgress();
  }

  // ---------- herbe : touffes autour du visiteur, posées d'après une carte des pelouses
  const GR = 1, [gx0, gx1, gz0, gz1] = bounds, GW = Math.ceil((gx1 - gx0) / GR), GH = Math.ceil((gz1 - gz0) / GR);
  const gy = new Float32Array(GW * GH).fill(NaN), ray = new THREE.Raycaster(); ray.firstHitOnly = true;
  const flowerMeshes = Object.entries(meshesByMat).filter(([n]) => n.startsWith('M_Fleur_') || n === 'M_Terre').flatMap(([, l]) => l);
  for (const m of flowerMeshes) if (!m.geometry.boundsTree) m.geometry.computeBoundsTree();
  const targets = sol.concat(murs, eau, flowerMeshes), DOWN = new THREE.Vector3(0, -1, 0), o = new THREE.Vector3();
  for (let j = 0; j < GH; j++) for (let i = 0; i < GW; i++) {
    ray.set(o.set(gx0 + (i + 0.5) * GR, 12, gz0 + (j + 0.5) * GR), DOWN); ray.far = 20;
    const h = ray.intersectObjects(targets, false)[0];
    if (h && (h.object.material.name === 'M_Herbe' || h.object.material.name === 'M_Pelouse') && h.point.y < 0.3) gy[j * GW + i] = h.point.y;
  }
  const grassMat = new THREE.MeshStandardMaterial({map: cardTex(256, grassCard), alphaTest: 0.5, side: THREE.DoubleSide, roughness: 0.9, alphaToCoverage: true});
  let GRASS_R = 17, PER = 6; const MAXG = Math.ceil(Math.PI * 25 ** 2 * 7);
  const grass = new THREE.InstancedMesh(cross, grassMat, MAXG); grass.receiveShadow = true; grass.frustumCulled = false; grass.count = 0; scene.add(grass); extra.push(grass);
  links.push({card: grassMat, src: 'M_Pelouse', k: 1.25});
  let gLast = new THREE.Vector3(1e9, 0, 0);
  function layoutGrass(p) {
    let c = 0; const ci = Math.floor((p.x - gx0) / GR), cj = Math.floor((p.z - gz0) / GR), R = Math.ceil(GRASS_R / GR);
    for (let j = cj - R; j <= cj + R; j++) for (let i = ci - R; i <= ci + R; i++) {
      if (i < 0 || j < 0 || i >= GW || j >= GH) continue; const y = gy[j * GW + i]; if (Number.isNaN(y)) continue;
      for (let k = 0; k < PER; k++) {
        const s = (j * GW + i) * PER + k, x = gx0 + (i + hashI(s * 3)) * GR, z = gz0 + (j + hashI(s * 3 + 1)) * GR, d = Math.hypot(x - p.x, z - p.z);
        if (d > GRASS_R) continue; const f = Math.min(1, (GRASS_R - d) / 5);
        dummy.position.set(x, y - 0.02, z); dummy.rotation.set(0, hashI(s * 3 + 2) * 6.283, 0); const sc = (0.35 + 0.25 * hashI(s * 7)) * f; dummy.scale.set(sc * 1.3, sc, sc * 1.3);
        dummy.updateMatrix(); grass.setMatrixAt(c++, dummy.matrix); if (c >= MAXG) break;
      }
    }
    grass.count = c; grass.instanceMatrix.needsUpdate = true;
  }

  // ---------- couleurs liées aux saisons
  const GREEN = new THREE.Color('#3d5a2a'), tmpC = new THREE.Color();
  function afterSaison(s) {
    for (const L of links) {
      const src = [...(mats[L.src] || [])][0]; if (!src) continue; tmpC.copy(src.color);
      if (L.card) { L.card.color.copy(tmpC).multiplyScalar(L.k); if (LEAF_INV && L.core) { L.card.color.copy(tmpC).multiply(new THREE.Color(LEAF_INV[0] * 0.55, LEAF_INV[1] * 0.55, LEAF_INV[2] * 0.55)); } }
      if (L.flower) L.flower.value.copy(tmpC);
      for (const m of mats[L.src]) { if (L.core) m.color.multiplyScalar(L.core); if (L.mix) m.color.lerp(GREEN, L.mix); }
      if (L.flower && !L.mix) L.flower.value.multiplyScalar(1.15);
    }
    for (const set of Object.values(mats)) for (const m of set) { const P = m.userData.photo; if (!P || leger) continue;
      if (P.tint === 'base') m.color.multiply(tmpC.setRGB(P.inv[0], P.inv[1], P.inv[2]));
      else if (Array.isArray(P.tint)) m.color.setRGB(P.tint[0] * P.inv[0], P.tint[1] * P.inv[1], P.tint[2] * P.inv[2]);
      else m.color.set('#ffffff'); }
    setSky(sky, s === 'hiver' ? 6 : s === 'automne' ? 4.5 : 3.2, s === 'hiver' ? 0.8 : 1.1, s === 'hiver' ? 0.7 : s === 'automne' ? 0.5 : 0.35);
    bakeEnv(); scene.fog.color.copy(FOG); if (s === 'hiver') scene.fog.color.set('#cfd6da');
  }
  // ---------- grille du Clos : barreaux ajourés (au lieu d'un panneau plein)
  root.traverse(o => {
    const nom = /^(Clos_Grille|Eau_Cloture)/.exec(o.name) || /^(Clos_Grille|Eau_Cloture)/.exec(o.parent?.name || ''); if (!o.isMesh || !nom) return;
    const cloture = nom[1] === 'Eau_Cloture';
    const m = o.material.clone(); m.name = cloture ? 'M_Cloture' : 'M_Grille'; m.customProgramCacheKey = () => nom[1]; m.side = THREE.DoubleSide; m.color.set('#1f4a2c'); m.roughness = 0.45; m.metalness = 0.5; m.map = null; m.normalMap = null;
    m.onBeforeCompile = sh => {
      sh.vertexShader = 'varying vec3 vWp;\n' + sh.vertexShader.replace('#include <worldpos_vertex>', '#include <worldpos_vertex>\nvWp = (modelMatrix * vec4(transformed, 1.0)).xyz;');
      sh.fragmentShader = 'varying vec3 vWp;\n' + sh.fragmentShader.replace('#include <clipping_planes_fragment>', `#include <clipping_planes_fragment>
        ${cloture ? `float bar = max(1.0 - step(0.16, fract(vWp.x / 0.13)), 1.0 - step(0.16, fract(vWp.z / 0.13)));
        float rail = max(step(1.33, vWp.y), step(vWp.y, 0.07)); rail = max(rail, step(abs(vWp.y - 1.18), 0.015));`
        : `float u = vWp.x * 0.9942 - vWp.z * 0.1079; float bar = 1.0 - step(0.17, fract(u / 0.12));
        float rail = max(step(2.04, vWp.y), step(vWp.y, 1.47)); rail = max(rail, step(abs(vWp.y - 1.92), 0.015));`}
        if (max(bar, rail) < 0.5) discard;`);
    };
    o.material = m; o.castShadow = false; // l’ombre d’un panneau plein serait fausse
  });
  // ---------- toiles de Monet accrochées dans l'atelier (atlas dessiné au chargement)
  if (oeuvres && oeuvres.length) {
    const toiles = []; root.traverse(o => { if (o.isMesh && (o.name === 'Atelier_Toiles' || o.parent?.name === 'Atelier_Toiles')) toiles.push(o); });
    for (const o of toiles) {
      const g = o.geometry.index ? o.geometry.toNonIndexed() : o.geometry.clone(); const P = g.attributes.position, n = P.count, uv = new Float32Array(n * 2);
      const W = new THREE.Vector3(), mw = o.matrixWorld;
      // regroupe les triangles en toiles (composantes connexes par sommets partagés)
      const par = [...Array(n / 3).keys()], find = i => { while (par[i] !== i) i = par[i] = par[par[i]]; return i; }, seen = new Map();
      for (let v = 0; v < n; v++) { const k = `${P.getX(v).toFixed(3)},${P.getY(v).toFixed(3)},${P.getZ(v).toFixed(3)}`, t = Math.floor(v / 3);
        if (seen.has(k)) par[find(t)] = find(seen.get(k)); else seen.set(k, t); }
      const gm = new Map(); for (let t = 0; t < n / 3; t++) { const r = find(t); if (!gm.has(r)) gm.set(r, {ts: []}); gm.get(r).ts.push(t); }
      const groups = [...gm.values()];
      const COLS = 4, ROWS = Math.ceil(oeuvres.length / COLS), CW = 256, CH = 256;
      const cv = document.createElement('canvas'); cv.width = COLS * CW; cv.height = ROWS * CH; const cx = cv.getContext('2d'); cx.fillStyle = '#e9e2cf'; cx.fillRect(0, 0, cv.width, cv.height);
      const tex = new THREE.CanvasTexture(cv); tex.colorSpace = THREE.SRGBColorSpace; tex.anisotropy = 8;
      oeuvres.forEach((src, i) => { const im = new Image(); im.onload = () => { cx.drawImage(im, (i % COLS) * CW, Math.floor(i / COLS) * CH, CW, CH); tex.needsUpdate = true; }; im.src = src; });
      groups.forEach((gr, gi) => {
        let x0 = 1e9, x1 = -1e9, y0 = 1e9, y1 = -1e9, z0 = 1e9, z1 = -1e9; for (const t of gr.ts) for (let k = 0; k < 3; k++) { W.fromBufferAttribute(P, t * 3 + k).applyMatrix4(mw); x0 = Math.min(x0, W.x); x1 = Math.max(x1, W.x); y0 = Math.min(y0, W.y); y1 = Math.max(y1, W.y); z0 = Math.min(z0, W.z); z1 = Math.max(z1, W.z); }
        const AX = x1 - x0 >= z1 - z0 ? 'x' : 'z'; if (AX === 'z') { x0 = z0; x1 = z1; }
        const cell = gi % oeuvres.length, cu = (cell % COLS) / COLS, cvv = 1 - (Math.floor(cell / COLS) + 1) / ROWS;
        for (const t of gr.ts) for (let k = 0; k < 3; k++) { const v = t * 3 + k; W.fromBufferAttribute(P, v).applyMatrix4(mw);
          uv[v * 2] = cu + (0.01 + 0.98 * (W[AX] - x0) / Math.max(x1 - x0, 1e-3)) / COLS; uv[v * 2 + 1] = cvv + (0.01 + 0.98 * (W.y - y0) / Math.max(y1 - y0, 1e-3)) / ROWS; }
      });
      g.setAttribute('uv', new THREE.BufferAttribute(uv, 2)); o.geometry = g;
      o.material = new THREE.MeshStandardMaterial({map: tex, roughness: 0.6}); o.material.name = 'M_Toiles';
    }
  }
  // ---------- eau qui reflète la scène (niveau Haut seulement)
  let water = null; const eauMeshes = []; root.traverse(o => { if (o.isMesh && o.material && o.material.name === 'M_Eau') eauMeshes.push(o); });
  function makeWater() {
    if (water || !eauMeshes.length) return water;
    const grp = new THREE.Group();
    for (const src of eauMeshes) {
      const g = src.geometry.clone().applyMatrix4(src.matrixWorld); g.computeBoundingBox(); const y = g.boundingBox.max.y + 0.012;
      g.translate(0, -y, 0).rotateX(Math.PI / 2); // plan local XY attendu par Water
      const w = new Water(g, {textureWidth: 512, textureHeight: 512, waterNormals: wn, sunDirection: sunDir.clone(), sunColor: 0xfff1d6, waterColor: 0x1c3a33, distortionScale: 1.2, fog: true, alpha: 0.96});
      w.rotation.x = -Math.PI / 2; w.position.y = y; w.material.uniforms.size.value = 0.6; w.userData.src = src; grp.add(w);
    }
    water = grp; scene.add(grp); return grp;
  }
  // ---------- qualité : bas (léger, éco) · moyen (PC portable, GPU intégré) · haut (carte graphique)
  modeCur = 'visite';
  let qualite = 'moyen';
  const Q = {
    bas: {pr: 1, ombre: 0, herbe: 0, per: 0, eau: false, feuilles: false},
    moyen: {pr: 1, ombre: 2048, herbe: 15, per: 5, eau: false, feuilles: true},
    haut: {pr: 1.75, ombre: 4096, herbe: 24, per: 7, eau: true, feuilles: true},
  };
  function setQualite(nv) {
    qualite = Q[nv] ? nv : 'moyen'; const c = Q[qualite], b = qualite === 'bas';
    leger = b; setTimeout(resaison, 0);
    for (const x of managed) { x.m.map = b ? null : x.map; x.m.normalMap = b ? null : x.normalMap; x.m.needsUpdate = true; }
    extra.forEach(e => e.visible = c.feuilles && !(e === grass && (modeCur !== 'visite' || !c.herbe)));
    GRASS_R = c.herbe || 1; PER = c.per || 1; gLast.set(1e9, 0, 0);
    sun.castShadow = !!c.ombre;
    if (c.ombre && sun.shadow.mapSize.x !== c.ombre) { sun.shadow.mapSize.set(c.ombre, c.ombre); sun.shadow.map?.dispose(); sun.shadow.map = null; }
    sun.shadow.radius = c.ombre >= 4096 ? 3 : 2;
    const ext = c.ombre >= 4096 ? 55 : 40; Object.assign(sun.shadow.camera, {left: -ext, right: ext, top: ext, bottom: -ext}); sun.shadow.camera.updateProjectionMatrix();
    renderer.setPixelRatio(Math.min(devicePixelRatio, c.pr)); renderer.shadowMap.needsUpdate = true;
    if (c.eau) makeWater();
    if (water) water.visible = c.eau;
    for (const m of eauMeshes) m.visible = !c.eau;
  }
  const setLeger = b => setQualite(b ? 'bas' : 'moyen');
  function setMode(m) { modeCur = m; scene.fog.density = m === 'visite' ? 0.0042 : 0.0011; grass.visible = Q[qualite].herbe > 0 && m === 'visite'; }
  let t = 0, inside = 0, insideT = 0;
  const HS = new THREE.Color('#f4f1e6'), HG = new THREE.Color('#8a8070'), IS = new THREE.Color('#fff1dc'), IG = new THREE.Color('#d6b48c');
  function setInterieur(b) { insideT = b ? 1 : 0; }
  function update(dt, p) {
    if (inside !== insideT) { inside += Math.sign(insideT - inside) * Math.min(Math.abs(insideT - inside), dt * 2);
      hemi.intensity = 0.15 + inside * 0.9; hemi.color.copy(HS).lerp(IS, inside); hemi.groundColor.copy(HG).lerp(IG, inside); renderer.toneMappingExposure = EXPO + inside * 0.2; }
    t += dt; sky.position.copy(cam.position);
    wn.offset.set(t * 0.006, t * 0.004); wn2.offset.set(-t * 0.01, t * 0.007);
    if (sky.material.uniforms.time) sky.material.uniforms.time.value = t;
    if (!leger && Q[qualite].herbe && modeCur === 'visite' && p.distanceToSquared(gLast) > 4) { gLast.copy(p); layoutGrass(p); }
    if (water && water.visible) for (const w of water.children) w.material.uniforms.time.value = t * 0.35;
  }
  return {afterSaison, setLeger, setQualite, get qualite() { return qualite; }, get leger() { return leger; }, setMode, update, setInterieur, sunDir};
}
function crossGeo() { // deux plans croisés, origine au pied
  const a = new THREE.PlaneGeometry(1, 1).translate(0, 0.5, 0), b = a.clone().rotateY(Math.PI / 2);
  const g = new THREE.BufferGeometry(), pa = [...a.attributes.position.array, ...b.attributes.position.array], na = [...a.attributes.normal.array, ...b.attributes.normal.array], ua = [...a.attributes.uv.array, ...b.attributes.uv.array];
  const ia = [...a.index.array, ...b.index.array.map(i => i + 4)];
  g.setAttribute('position', new THREE.Float32BufferAttribute(pa, 3)); g.setAttribute('normal', new THREE.Float32BufferAttribute(na, 3)); g.setAttribute('uv', new THREE.Float32BufferAttribute(ua, 2)); g.setIndex(ia);
  return g;
}
