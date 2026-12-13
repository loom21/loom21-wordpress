// Makes the two logo files used by render.mjs from loom21's Inkscape originals: only the shapes, no editor
// metadata. node dev/art/clean-logos.mjs <mark.svg> <wordmark.svg>
import { readFileSync, writeFileSync } from 'node:fs';

const [, , markFile, wordFile] = process.argv;

const paths = (svg, keepStyle) =>
  [...svg.matchAll(/<path\b([\s\S]*?)\/>/g)].map(([, attrs]) => {
    const d = attrs.match(/\sd="([^"]+)"/)[1].replace(/\s+/g, ' ');
    const style = attrs.match(/style="([^"]+)"/)?.[1] ?? '';
    const keep = style
      .split(';')
      .filter(s => keepStyle.some(k => s.startsWith(k + ':')))
      .join(';');
    return `<path d="${d}" style="${keep}"/>`;
  });

// The mark: six bands, black and #f7931a, drawn rotated 180° in the original.
const mark = readFileSync(markFile, 'utf8');
writeFileSync(
  new URL('./logo-mark.svg', import.meta.url),
  `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 12.7 12.7"><g transform="rotate(180,6.3496304,6.3495988)">${paths(mark, ['fill']).join('')}</g></svg>\n`,
);

// The wordmark: the mark in #585c64 and #f7931a, LOOM in #585c64, "21" outlined; text already turned into paths.
const word = readFileSync(wordFile, 'utf8');
const all = paths(word, ['fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width']);
const markPaths = all.slice(0, 6).join('');
const textPaths = all.slice(6).join('');
writeFileSync(
  new URL('./logo-wordmark.svg', import.meta.url),
  `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 79.375 15.875">${markPaths}<g transform="scale(1.0300339,0.97084183)" style="stroke-width:0.642813;stroke-miterlimit:0">${textPaths}</g></svg>\n`,
);
