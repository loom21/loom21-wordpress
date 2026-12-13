// The loom21 hexagon mark as SVG. Six chevron bands, alternating orange and black: band i runs along the outer lane
// of edge i, then folds into the inner lane of edge i+1, under band i+1.
// node mark.mjs <out.svg> [lane width w] [gap g] [orange] [black]
import { writeFileSync } from 'node:fs';

export function mark({ w = 18, g = 5, orange = '#F7931A', black = '#000000', R = 100 } = {}) {
  const V = k => {
    const a = (-90 + 60 * k) * Math.PI / 180; // pointy top, clockwise
    return [R * Math.cos(a), R * Math.sin(a)];
  };
  // Edge k from V_k to V_k+1; inward unit normal n_k; the line "d inward from edge k": n_k·p = n_k·V_k + d.
  const line = (k, d) => {
    const [x0, y0] = V(k), [x1, y1] = V(k + 1);
    const mx = (x0 + x1) / 2, my = (y0 + y1) / 2, len = Math.hypot(mx, my);
    const n = [-mx / len, -my / len];
    return { n, c: n[0] * x0 + n[1] * y0 + d };
  };
  const cross = (a, b) => {
    const det = a.n[0] * b.n[1] - a.n[1] * b.n[0];
    return [(a.c * b.n[1] - a.n[1] * b.c) / det, (a.n[0] * b.c - a.c * b.n[0]) / det];
  };
  const quad = ls => ls.map((l, i) => cross(l, ls[(i + 1) % 4]).map(v => v.toFixed(2)).join(',')).join(' ');
  let out = '';
  for (let i = 0; i < 6; i++) {
    const fill = i % 2 ? black : orange;
    const outer = [line(i - 1, 0), line(i, 0), line(i + 1, w + g), line(i, w)];
    const inner = [line(i, 0), line(i + 1, w + g), line(i + 2, 2 * w + 2 * g), line(i + 1, 2 * w + g)];
    out += `<polygon points="${quad(outer)}" fill="${fill}"/><polygon points="${quad(inner)}" fill="${fill}"/>`;
  }
  return out;
}

if (process.argv[1] && process.argv[1].endsWith('mark.mjs')) {
  const [, , file = 'mark.svg', w = '18', g = '5'] = process.argv;
  writeFileSync(file, `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-102 -102 204 204">${mark({ w: +w, g: +g })}</svg>`);
}
