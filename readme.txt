=== Moje ShipCutoff for WooCommerce ===
Contributors: ordynuss
Tags: woocommerce, shipping, delivery date, countdown, cut-off
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cache-safe live shipping cut-off countdown and estimated delivery date widget for WooCommerce product pages with HPOS support.

== Description ==

**Moje ShipCutoff for WooCommerce** adds a clean, conversion-boosting **Same-Day Shipping Cut-Off Countdown** and **Estimated Delivery Date** card to your WooCommerce product pages — helping shoppers immediately see *"Order within 2h 14m for same-day dispatch! Estimated delivery: Wed, Dec 23 – Thu, Dec 24"*.

Built by [Juszczak Lukasz](https://wp.moje.top) in pure vanilla JavaScript with zero jQuery, full page-cache safety, and native WooCommerce HPOS & Cart/Checkout Blocks compatibility.

= Key Features =

* **100% Cache-Safe Live Countdown:** Calculates remaining time and estimated arrival dates in the browser using your WordPress site timezone — works seamlessly with WP Rocket, LiteSpeed Cache, Cloudflare, and Varnish.
* **Automatic Weekend & Business Day Logic:** Pick your exact weekly shipping days (e.g., Mon–Fri), daily cut-off time (e.g., `14:00`), courier transit range (e.g., `1–2 business days`), and optional Saturday delivery.
* **Smart Product Visibility:** Automatically hides the shipping timer on Out-of-Stock and Virtual / Downloadable products.
* **Flexible Placement:** Display automatically below or above the Add to Cart button, or place manually anywhere using the `[moje_shipcutoff]` shortcode or the native **Moje ShipCutoff Timer** Gutenberg block.
* **Instant Live Preview in WP Admin:** Adjust cut-off time, shipping days, transit time, accent color, and wording while watching the product card update live.
* **WooCommerce HPOS & Blocks Ready:** Declares full compatibility with High-Performance Order Storage and Cart/Checkout Blocks, with clean uninstall cleanup.

== Installation ==

1. Ensure WooCommerce is installed and active.
2. Upload the `moje-shipcutoff-for-woocommerce` folder to `/wp-content/plugins/`, or install the `.zip` via **Plugins > Add New > Upload Plugin**.
3. Activate **Moje ShipCutoff for WooCommerce** through the **Plugins** screen.
4. Go to **WP.moje.top > ShipCutoff** to set your daily cut-off time, shipping days, transit days, and preview the live countdown.

== Frequently Asked Questions ==

= Does the countdown break when page caching (WP Rocket, LiteSpeed, Cloudflare) is enabled? =

No. The initial HTML includes only your store's timezone offset and schedule rules, and the lightweight vanilla JS script calculates the live countdown and dates on the client every second.

= Can I place the timer inside Elementor, Bricks, Divi, or the Block Editor? =

Yes. Set **Product Page Placement** to *Manual only* and insert the `[moje_shipcutoff]` shortcode or the native **Moje ShipCutoff Timer** block wherever you like.

== Screenshots ==

1. Live cache-safe same-day shipping cut-off countdown and estimated delivery date below Add to Cart on a WooCommerce product page.
2. Live ShipCutoff demo showcase with automatic business-day delivery calculation.
3. WP Admin settings panel with daily cut-off time, shipping days, transit range, accent colors, and instant Live Product Preview.

== Changelog ==

= 1.0.0 =
* Initial release with cache-safe live cut-off countdown, automatic business-day delivery date estimator, smart out-of-stock/virtual hiding, 3 accent color swatches, `[moje_shipcutoff]` shortcode, native Gutenberg block, and Live Product Preview in WP Admin.
