=== WooCommerce Currency Converter ===
Contributors: faridmia
Requires at least: 5.6
Tested up to: 6.x
Requires PHP: 7.4
License: GPLv2 or later
Tags: currency, converter, woocommerce, yahoo finance

A simple currency converter widget powered by Yahoo Finance Spark API.
Use the shortcode [wccc_converter] on any page (including WooCommerce pages).

== Installation ==
1. Upload the ZIP via Plugins -> Add New -> Upload Plugin.
2. Activate the plugin.
3. Add the shortcode [wccc_converter] to a page or use the Shortcode block.

== Notes ==
- Rates are fetched server-side to avoid CORS issues.
- Currency list can be extended in `includes/currencies.php`.
- This plugin does not change store prices; it is a converter widget.
