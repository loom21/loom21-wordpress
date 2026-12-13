// A mock Storefront API for trying the plugin locally, at http://<host>:5180/storefront/v1.
// It reuses the Buy button repository's mock (checked out next to this one) and adds what a WordPress site needs:
// CORS, GET /products (the block's picker) and the Allowed websites check (ALLOWED_ORIGINS, comma separated).
// The key is l21_pk_test_demo. A checkout is paid after 8 status polls (about 16 seconds).
import { createServer } from 'node:http';
import { readFile } from 'node:fs/promises';
import { createMockApi } from '../../loom21-buy-button/test/mock/mock-api.mjs';

const port = Number(process.env.PORT) || 5180;
const allowed = (process.env.ALLOWED_ORIGINS ?? 'http://localhost:8080').split(',').map(s => s.trim()).filter(Boolean);
const api = createMockApi({ payAfterPolls: 8 });
const demo = new URL('../../loom21-buy-button/demo/', import.meta.url);

const cors = origin => ({
  'Access-Control-Allow-Origin': origin,
  'Access-Control-Allow-Headers': 'Loom21-Publishable-Key, Content-Type, Idempotency-Key, If-None-Match',
  'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
  'Access-Control-Expose-Headers': 'ETag, Retry-After',
  Vary: 'Origin',
});

const products = [
  { id: 7, slug: 'raw-honey-500g', name: 'Raw honey 500 g', price: 10, available: true, img: 'honey' },
  { id: 8, slug: 'beeswax-candle', name: 'Beeswax candle', price: 6.5, available: false, img: 'candle' },
  { id: 9, slug: 'tasting-session', name: 'Honey tasting (1 hour)', price: 25, available: true, img: null },
];

createServer(async (req, res) => {
  const url = new URL(req.url, `http://localhost:${port}`);
  const origin = req.headers.origin;
  const head = origin ? cors(origin) : {};

  if (url.pathname.startsWith('/demo/')) {
    try {
      const file = await readFile(new URL(url.pathname.slice('/demo/'.length), demo));
      return void res.writeHead(200, { 'Content-Type': 'image/svg+xml', ...head }).end(file);
    } catch {
      return void res.writeHead(404).end();
    }
  }
  if (!url.pathname.startsWith('/storefront/v1')) return void res.writeHead(404).end();
  if (req.method === 'OPTIONS') return void res.writeHead(204, head).end();

  const send = (status, body) => res.writeHead(status, { 'Content-Type': 'application/json', ...head }).end(JSON.stringify(body));
  if (origin && !allowed.includes(origin)) {
    return send(403, { status: 403, code: 'origin_not_allowed', detail: `Origin ${origin} isn't allowed for this storefront.` });
  }

  const path = url.pathname.replace('/storefront/v1', '');
  if (req.method === 'GET' && path === '/products') {
    if (req.headers['loom21-publishable-key'] !== 'l21_pk_test_demo') return send(401, { status: 401, code: 'invalid_key' });
    const q = (url.searchParams.get('q') ?? '').toLowerCase();
    const base = `http://${req.headers.host}/demo/`;
    const items = products.filter(p => p.name.toLowerCase().includes(q)).map(p => ({
      id: p.id, slug: p.slug, name: p.name, isService: false, price: p.price, currency: 'EUR',
      image: p.img ? { thumb: `${base}${p.img}.svg`, normal: `${base}${p.img}.svg`, large: `${base}${p.img}.svg` } : null,
      availability: { status: p.available ? 'in_stock' : 'out_of_stock' },
    }));
    return send(200, { items, page: 1, pageSize: 20, totalCount: items.length });
  }

  let body = '';
  for await (const chunk of req) body += chunk;
  const answer = api.handle({ method: req.method, path: url.pathname, headers: req.headers, body: body ? JSON.parse(body) : undefined });
  res.writeHead(answer.status, { ...answer.headers, ...head });
  // The Buy button repository's mock gives its demo pictures as paths; the real API gives full addresses.
  res.end(answer.body == null ? undefined : JSON.stringify(answer.body).replaceAll('"/demo/', `"http://${req.headers.host}/demo/`));
}).listen(port, () => console.log(`Mock Storefront API: http://localhost:${port}/storefront/v1 (allowed: ${allowed.join(', ')})`));
