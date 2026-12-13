// Renders the WordPress.org directory assets into ../../.wordpress-org/: the icon, the banner and the screenshots.
// Uses Playwright from the Buy button repository checked out next to this one (no install here).
//   node dev/art/render.mjs art          the icon and the banner
//   node dev/art/render.mjs screenshots  the screenshots, from the local WordPress (dev/README) and the mock API
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { mark } from './mark.mjs';

const require = createRequire(new URL('../../../loom21-buy-button/package.json', import.meta.url));
const { chromium } = require('playwright');

const out = name => fileURLToPath(new URL(`../../.wordpress-org/${name}`, import.meta.url));
const honey = readFileSync(new URL('./honey.svg', import.meta.url), 'utf8');
const markSvg = (size, extra = '') =>
  `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-102 -102 204 204" width="${size}" height="${size}" ${extra}>${mark({ w: 18, g: 5 })}</svg>`;

const PURPLE = '#673ab7';
const PURPLE_DARK = '#4527a0';

const iconHtml = `<!doctype html><html><body style="margin:0">
<div style="width:256px;height:256px;display:grid;place-items:center;background:#fff">${markSvg(200)}</div>
</body></html>`;

// WordPress.org lays the plugin's name over the banner's lower left, so that corner stays plain.
const bannerHtml = `<!doctype html><html><head><style>
  * { box-sizing: border-box; }
  body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; }
  .b { position: relative; width: 772px; height: 250px; overflow: hidden; color: #fff;
       background: radial-gradient(120% 140% at 0% 0%, ${PURPLE} 0%, ${PURPLE_DARK} 70%, #311b92 100%); }
  .ghost { position: absolute; right: -60px; top: -90px; opacity: .10; }
  .brand { position: absolute; left: 32px; top: 28px; display: flex; align-items: center; gap: 12px; }
  .tile { width: 46px; height: 46px; border-radius: 12px; background: #fff; display: grid; place-items: center; }
  .word { font-size: 26px; font-weight: 800; letter-spacing: 3px; }
  .word span { color: transparent; -webkit-text-stroke: 1.4px #fff; }
  .head { position: absolute; left: 32px; top: 92px; width: 420px; font-size: 24px; line-height: 1.2; font-weight: 700; }
  .sub { position: absolute; left: 32px; top: 160px; font-size: 14px; opacity: .85; }
  .card { position: absolute; right: 36px; top: 34px; width: 250px; background: #fff; color: #1f1f1f; border-radius: 14px;
          box-shadow: 0 18px 40px rgba(20, 0, 60, .35); padding: 14px; }
  .row { display: flex; gap: 12px; align-items: center; }
  .pic { width: 58px; height: 58px; border-radius: 10px; overflow: hidden; flex: none; }
  .pic svg { width: 100%; height: 100%; display: block; }
  .name { font-weight: 700; font-size: 15px; }
  .price { font-size: 12.5px; color: #555; margin-top: 3px; }
  .btn { margin-top: 12px; background: #6d28d9; color: #fff; text-align: center; font-weight: 700; border-radius: 10px;
         padding: 10px 0; font-size: 15px; }
  .pay { display: flex; gap: 6px; margin-top: 10px; }
  .chip { flex: 1; text-align: center; font-size: 11px; font-weight: 600; border: 1px solid #e4defa; border-radius: 8px; padding: 5px 0; color: #4527a0; }
  .chip.on { background: #f3effb; border-color: #b39ddb; }
  .paid { position: absolute; right: 300px; top: 198px; background: #fff; color: #1b5e20; font-size: 12.5px; font-weight: 700;
          border-radius: 999px; padding: 6px 12px; box-shadow: 0 8px 20px rgba(20, 0, 60, .3); }
</style></head><body>
<div class="b">
  ${markSvg(420, 'class="ghost"').replace(/#000000/g, '#ffffff').replace(/#F7931A/g, '#ffffff')}
  <div class="brand"><div class="tile">${markSvg(36)}</div><div class="word">LOOM<span>21</span></div></div>
  <div class="head">Sell from any page<br>with a Buy button</div>
  <div class="sub">Lightning, Bitcoin or card. Order, stock and invoice in Loom21.</div>
  <div class="card">
    <div class="row"><div class="pic">${honey}</div><div><div class="name">Raw honey 500 g</div><div class="price">€12.00 · 13,200 sats</div></div></div>
    <div class="btn">Buy now</div>
    <div class="pay"><div class="chip on">⚡ Lightning</div><div class="chip">₿ On-chain</div><div class="chip">Card</div></div>
  </div>
  <div class="paid">✓ Paid · order 0000000042</div>
</div></body></html>`;

async function art(browser) {
  for (const [scale, size] of [[1, 128], [2, 256]]) {
    const page = await browser.newPage({ viewport: { width: 128, height: 128 }, deviceScaleFactor: scale });
    await page.setContent(iconHtml.replace('width:256px;height:256px', 'width:128px;height:128px').replace(markSvg(200), markSvg(100)));
    await page.screenshot({ path: out(`icon-${size}x${size}.png`) });
    await page.close();
  }
  for (const [scale, name] of [[1, 'banner-772x250.png'], [2, 'banner-1544x500.png']]) {
    const page = await browser.newPage({ viewport: { width: 772, height: 250 }, deviceScaleFactor: scale });
    await page.setContent(bannerHtml);
    await page.screenshot({ path: out(name) });
    await page.close();
  }
  // An SVG icon too: WordPress.org prefers it where it can.
  const { writeFileSync } = await import('node:fs');
  writeFileSync(out('icon.svg'), `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-128 -128 256 256"><rect x="-128" y="-128" width="256" height="256" fill="#fff"/><g transform="scale(0.98)">${mark({ w: 18, g: 5 })}</g></svg>`);
}

const WP = process.env.WP_URL ?? 'http://localhost:8080';
const USER = process.env.WP_USER ?? 'admin';
const PASS = process.env.WP_PASS ?? 'admin';

async function screenshots(browser) {
  const context = await browser.newContext({ viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1 });
  const page = await context.newPage();
  await page.goto(`${WP}/wp-login.php`);
  await page.fill('#user_login', USER);
  await page.fill('#user_pass', PASS);
  await Promise.all([page.waitForNavigation(), page.click('#wp-submit')]);

  // 1. The block, with the product picker open.
  // The product page, with its button block emptied (not saved), so the block shows the picker.
  // An existing page: a new one opens WordPress's "Choose a pattern" dialog.
  const productPage = process.env.WP_PAGE ?? 9;
  await page.goto(`${WP}/wp-admin/post.php?post=${productPage}&action=edit`);
  await page.waitForFunction(() => window.wp?.blocks?.getBlockType('loom21/buy-button') && document.querySelector('iframe[name="editor-canvas"]'));
  await page.evaluate(() => {
    for (const scope of ['core/edit-post', 'core']) wp.data.dispatch('core/preferences').set(scope, 'welcomeGuide', false);
    // The block toolbar in the top bar, so it doesn't cover the text above the block.
    wp.data.dispatch('core/preferences').set('core', 'fixedToolbar', true);
  });
  await page.keyboard.press('Escape');
  await page.evaluate(() => {
    const editor = wp.data.select('core/block-editor');
    const block = editor.getBlocks().find(b => b.name === 'loom21/buy-button');
    wp.data.dispatch('core/block-editor').replaceBlock(block.clientId, wp.blocks.createBlock('loom21/buy-button'));
  });
  const canvas = page.frameLocator('iframe[name="editor-canvas"]');
  const combo = canvas.locator('.loom21-bb-editor input[type="text"]').first();
  await combo.waitFor({ timeout: 15000 }).catch(async e => {
    await page.screenshot({ path: out('debug.png') });
    throw e;
  });
  await combo.click();
  await page.waitForTimeout(800);
  await page.screenshot({ path: out('screenshot-1.png') });

  // 3. The settings page.
  await page.goto(`${WP}/wp-admin/options-general.php?page=loom21-buy-button`);
  await page.screenshot({ path: out('screenshot-3.png') });
  await context.close();

  // 2. The checkout, paying with Lightning, as a visitor sees it (signed out: no admin bar).
  const visitor = await browser.newContext({ viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1 });
  const shop = await visitor.newPage();
  await shop.goto(`${WP}/?page_id=${productPage}`);
  await screenshotCheckout(shop);
  await visitor.close();
}

async function screenshotCheckout(page) {
  const button = page.locator('loom21-buy-button').first();
  await button.locator('button[part="button"]').click();
  await button.locator('input[type="email"]').fill('maria@example.com');
  await button.locator('input[autocomplete="name"]').fill('Maria Petrova');
  const ship = button.locator('select[name="ship"]');
  if (await ship.count()) await ship.selectOption('1');
  await page.waitForTimeout(600);
  await button.locator('button[part="pay"]').click();
  await button.locator('svg, canvas, img[alt*="QR" i]').last().waitFor({ timeout: 10000 }).catch(() => {});
  await page.waitForTimeout(1200);
  await page.screenshot({ path: out('screenshot-2.png') });
}

const what = process.argv[2] ?? 'art';
const browser = await chromium.launch();
try {
  if (what === 'art' || what === 'all') await art(browser);
  if (what === 'screenshots' || what === 'all') await screenshots(browser);
} finally {
  await browser.close();
}
