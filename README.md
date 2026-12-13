# Loom21 Buy Button for WordPress

A WordPress plugin around the [Loom21 Buy button](https://github.com/loom21/loom21-buy-button): sell a Loom21 product on any page or post, with a block (and a product picker) or a shortcode. The plugin itself is the `loom21-buy-button/` folder; its user-facing description is [`loom21-buy-button/readme.txt`](loom21-buy-button/readme.txt).

It is for WordPress sites without a shop. A WooCommerce shop already has a cart, and the Buy button has its own checkout; reaching WooCommerce shops is a payment gateway, after Loom21's write API.

## What's in it

| File | What |
|---|---|
| `loom21-buy-button.php` | Plugin header; registers the script and the block |
| `includes/class-loom21-bb-settings.php` | The one option (`loom21_buy_button`), its checks |
| `includes/class-loom21-bb-admin.php` | Settings → Loom21 Buy button, with the live key check |
| `includes/class-loom21-bb-api.php` | Server-side calls to the Storefront API (settings page, editor only) |
| `includes/class-loom21-bb-rest.php` | `loom21-buy-button/v1` routes for the editor (`edit_posts` only) |
| `includes/class-loom21-bb-render.php` | The shortcode and the block's front end: a `<loom21-buy-button>` element |
| `blocks/buy-button/` | The block: `block.json`, plain-JS editor (no build step), editor CSS |
| `assets/buy-button.js` | The released Buy button script, byte for byte |

How it works:

- **The key is in the settings only.** Blocks and shortcodes name the product; the key is added when the page is rendered. Only a publishable key (`l21_pk_…`) is accepted.
- **The visitor's browser calls Loom21**, through the bundled script, which is loaded only on pages with a button. WordPress.org doesn't allow loading a plugin's code from another server, so the script ships inside the plugin.
- **The admin calls go through the server.** The settings page checks the key by calling `GET /store` with this site's `Origin`, so a site missing from Allowed websites shows up there, not as a broken button. The editor's product picker calls `GET /products` without an `Origin` (server to server), so it works before the site is allowed.
- **A misconfigured button prints nothing for visitors.** People who can edit posts see a dashed notice in its place.
- **`http://` API addresses** are accepted only when `WP_ENVIRONMENT_TYPE` is `local` or `development`.

## Try it locally

Needs Docker, Node and the [buy-button repository](https://github.com/loom21/loom21-buy-button) checked out next to this one (the mock API reuses its test mock).

```powershell
cd dev; docker compose up -d
```

```powershell
node dev/mock-server.mjs
```

Then install WordPress and point the plugin at the mock (Git Bash; `MSYS_NO_PATHCONV=1` stops it rewriting container paths):

```bash
cd dev && export MSYS_NO_PATHCONV=1
docker compose run --rm cli wp core install --url=http://localhost:8080 --title="Loom21 dev" --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
docker compose run --rm cli wp plugin activate loom21-buy-button
docker compose run --rm cli wp option update loom21_buy_button '{"key":"l21_pk_test_demo","api_base":"http://host.docker.internal:5180/storefront/v1","theme":"auto","price_display":"both","show_price":true,"show_quantity":true,"label":"","accent":""}' --format=json
```

WordPress is at http://localhost:8080 (`admin` / `admin`, local only). The mock's key is `l21_pk_test_demo`, it allows the origin `http://localhost:8080` (`ALLOWED_ORIGINS` to change), and a checkout is paid after about 16 seconds. `host.docker.internal` must resolve on the host too (Docker Desktop adds it to the hosts file), because the same address is used by WordPress and by the browser.

Against a real Loom21 (a local one too): leave the API address empty (or set your dev API's `/storefront/v1`), paste a real publishable key, and add `http://localhost:8080` to the storefront's Allowed websites.

To stop: `docker compose down` (add `-v` to delete the site).

## Updating the Buy button

1. Copy `buy-button.js` from the [GitHub release](https://github.com/loom21/loom21-buy-button/releases) (not a local build) to `loom21-buy-button/assets/buy-button.js`.
2. Set `LOOM21_BB_SCRIPT_VERSION` in `loom21-buy-button.php` and the version in `readme.txt`'s Source code section.
3. Bump the plugin version (below).

## Releasing to WordPress.org

1. Set the version in three places: the plugin header and `LOOM21_BB_VERSION` (`loom21-buy-button.php`), `Stable tag` in `readme.txt`; add a Changelog entry. Check `Tested up to` against the current WordPress.
2. Run [Plugin Check](https://wordpress.org/plugins/plugin-check/) on the local site and fix what it reports.
3. Zip the plugin folder:

   ```powershell
   Compress-Archive -Path loom21-buy-button -DestinationPath loom21-buy-button.zip -Force
   ```

4. **First release only:** submit the zip at https://wordpress.org/plugins/developers/add/ from the `loom21` wordpress.org account. Review takes from days to a few weeks; reply to the reviewers' email from the same account.
5. **After approval**, releases go through the plugin's SVN repository: `trunk/` gets the folder's contents, `tags/<version>/` a copy, and `assets/` the contents of `.wordpress-org/` (never inside the plugin zip).

## The directory's pictures (`.wordpress-org/`)

The icon (`icon.svg`, `icon-128x128.png`, `icon-256x256.png`), the banner (`banner-772x250.png`, `banner-1544x500.png`) and `screenshot-1.png` … `screenshot-3.png`, in the order and with the captions of `readme.txt`'s Screenshots section. All are made by `dev/art/render.mjs` (Playwright from the buy-button repository next to this one):

```powershell
node dev/art/render.mjs art
```

```powershell
node dev/art/render.mjs screenshots
```

- **The logos** are loom21's own: `dev/art/logo-mark.svg` (the black and `#f7931a` mark, the icon) and `dev/art/logo-wordmark.svg` (the mark and LOOM21, on the banner), made by `dev/art/clean-logos.mjs` from the Inkscape originals with the editor's metadata left out. The banner's purple is loom21.com's `--brand` (`#673ab7`).
- **The screenshots** come from the local site above with the mock API. They expect the site named "Honey & Co" and the page "Our honey" (`WP_PAGE`, default 9) with the paragraph and the Buy button block; the test pages hidden; Plugin Check deactivated, so the Settings menu is the usual one. The editor's picker and the settings page are signed in; the checkout is signed out, as a visitor sees it.

## License

GPL-2.0-or-later. The bundled `assets/buy-button.js` is MIT (`assets/buy-button-LICENSE.txt`), which is compatible.
