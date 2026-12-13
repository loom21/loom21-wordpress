=== Loom21 Buy Button ===
Contributors: loom21
Tags: bitcoin, lightning, buy button, checkout, invoice
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sell a Loom21 product on any page or post. Buyers pay with Lightning, on-chain Bitcoin or a card; the order, stock and invoice are in Loom21.

== Description ==

Loom21 is invoicing, inventory and payments for small businesses. This plugin puts a Loom21 Buy button on your WordPress site, so you can sell a product from any page or post without a shop plugin.

* **Pay on the page.** Lightning shows a QR code right in the checkout; on-chain Bitcoin and card payments are there too, depending on what your storefront offers.
* **Your money goes to you.** Bitcoin payments settle to your own processor (BTCPay Server, LNbits, Speed or a Lightning address). Loom21 never holds funds.
* **The order is already in your books.** Every sale is a Loom21 order with its invoice number; the stock goes down the moment it's paid, and the buyer gets a receipt by email.
* **A block and a shortcode.** Pick the product in the block editor, or use `[loom21_buy_button product="your-product"]` anywhere shortcodes work.
* **Light on your site.** One small script, loaded only on pages with a button. No cookies, no analytics.

You need a Loom21 account with a storefront: create one at [loom21.com](https://loom21.com). The free plan works.

= Getting started =

1. In Loom21, open **Online store** and create a storefront.
2. Publish the products you want to sell: **Products**, tick them, then **Publish to storefront**.
3. In the storefront's **Developer** tab, add your site's address to **Allowed websites** and copy the **publishable key**.
4. In WordPress, paste the key in **Settings → Loom21 Buy button**. The page checks it, and tells you if your site still needs to be added to Allowed websites.
5. Add the **Loom21 Buy button** block to a page and choose the product.

= The shortcode =

`[loom21_buy_button product="raw-honey-500g"]`

`product` is the product's slug (its Storefront tab in Loom21) or its id. Optional, each overriding the settings for that button:

* `label` – the button's text
* `quantity` – the starting quantity
* `show_price` – `yes` or `no`
* `show_quantity` – `yes` or `no`
* `price_display` – `both`, `fiat` or `sats`
* `theme` – `auto`, `light` or `dark`
* `accent` – a hex colour, e.g. `#0b7a3e`
* `locale` – `en` or `bg` (otherwise the page's language)

== External services ==

This plugin connects to Loom21 (https://loom21.com), the service that runs your storefront, takes the orders and opens the payments. Nothing is sent before you enter a publishable key.

* **On pages with a button,** the visitor's browser calls the Loom21 Storefront API at `https://app.loom21.com/storefront/v1` with your publishable key: to show the product's price and stock, and, when the visitor buys, to price the order, create it and open the payment. The visitor's email address, name, quantity and, when the delivery method needs one, postal address are sent to Loom21 only when they start a checkout. A card payment opens Loom21's payment page, and Lightning and on-chain payments are opened at the Bitcoin processor your storefront uses.
* **In the WordPress admin,** your server calls the same API with your publishable key: to check the key and your site's address on the settings page, and to list your published products in the block editor.

The publishable key can only read your published products and open checkouts; it can't read your orders, customers or anything else in your Loom21 account.

Loom21's [Terms of Service](https://loom21.com/en/terms/) and [Privacy Policy](https://loom21.com/en/privacy-policy/).

== Source code ==

The Buy button script bundled in `assets/buy-button.js` is the released `@loom21/buy-button` 1.0.1, MIT licensed, built from TypeScript. Its source, build and tests are at https://github.com/loom21/loom21-buy-button, and the same file is attached to its GitHub release. This plugin's source is at https://github.com/loom21/loom21-wordpress.

== Frequently Asked Questions ==

= The button says "Checkout is not available on this site". =

Your site's address isn't in the storefront's **Allowed websites** in Loom21 (Online store → your storefront → Developer). Add it exactly as the settings page shows it, `https://` and `www.` included. The settings page checks this for you.

= Do I need WooCommerce? =

No. The button runs its own checkout, and the orders are in Loom21. If you already run WooCommerce, you don't need this plugin to sell the same products.

= Which currencies and payment methods? =

Those of your Loom21 storefront: its price list's currency, and the payment methods you turned on for it.

= Is there a test mode? =

Not yet. Use a real product at a small price.

== Screenshots ==

1. The block, with the product picker.
2. The checkout, paying with Lightning.
3. Settings → Loom21 Buy button.

== Changelog ==

= 1.0.0 =
* First release: the block, the shortcode and the settings page, with the Buy button 1.0.1.
