=== Duntala Shop ===
Contributors: duntala
Tags: shop, coffee, rtl, persian
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0

Serve the Duntala coffee shop page from WordPress. Prices, shipping and orders are saved in the WordPress database. Admin is inside wp-admin.

== Install ==

1. In wp-admin, go to Plugins > Add New > Upload Plugin.
2. Upload duntala-wordpress-plugin.zip and click Install Now, then Activate.
3. Make sure Settings > Permalinks uses any option other than "Plain". Click Save Changes once if the shop link does not open.
4. Open https://YOUR-SITE/duntala-shop/ to see the shop.
5. Open wp-admin menu "دون طلا" to change prices, shipping and to see orders.

== What it does ==

* Serves the shop page at /duntala-shop/ (single page, hash links like #blends still work).
* Sends settings from the server. Visitors cannot change prices in the browser.
* Checkout sends the order to the server. The server recalculates prices and shipping with its own settings, then saves the order as a private post.
* Admin uses the normal WordPress login and the manage_options right. There is no password inside the page.
* Orders are limited to 15 per IP per hour.
* The page response has security headers: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, Referrer-Policy.

== Notes ==

* The front-end admin panel in the page is turned off when WordPress serves the page. The footer link goes to wp-admin.
* The God Mode bucket price is still chosen in the browser, but the server clamps it between the cheapest and the most expensive silo bean, like the page does.
* Payment is not connected yet. Add a Persian gateway (for example Zarinpal) in a later step.
* If the site is behind a proxy or CDN, check that REMOTE_ADDR is the real visitor IP for the order limit.

== Changelog ==

= 1.0.0 =
* First WordPress version.
