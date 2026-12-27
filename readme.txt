=== Golden Dashboard ===
Contributors: yourwporgusername
Tags: elementor, wallet, ecommerce, woocommerce, gold
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Elementor widgets for a front-end user wallet dashboard, with cash and gold wallets, WooCommerce top-up, withdrawals, and cashback.

== Description ==

Golden Dashboard extends Elementor with a set of widgets for building a front-end user wallet dashboard. It provides two wallet types: a standard cash wallet and a gold-denominated wallet.

**Features**

* Cash wallet: balance, top-up (via WooCommerce checkout), and withdrawal request widgets
* Gold wallet: gold-denominated balance and purchase widgets
* Wallet transaction history with filtering, pagination, and CSV export
* Cashback rules engine
* Admin panel: transaction management, manual credit/debit, fee reports, withdrawal request review
* Security monitoring: rate limiting, IP blocking, suspicious-activity logging

**Requirements**

* [WooCommerce](https://wordpress.org/plugins/woocommerce/) must be installed and active (top-up, gold purchase and cashback run on WooCommerce orders)
* [Elementor](https://wordpress.org/plugins/elementor/) is required to use the front-end widgets

**Privacy**

For every wallet transaction and security event the plugin stores the user's IP address and browser information (user agent) together with the transaction details. This is used to keep wallets secure and to keep accounting records. The plugin registers WordPress personal-data export and erase tools; financial records are retained for accounting purposes and only the IP address and browser information are erased.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/golden-dashboard` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Make sure WooCommerce and Elementor are installed and active.
4. Configure wallet, gold wallet, cashback, and security options under Golden Dashboard → Settings in the admin menu.
5. Add the plugin's widgets to any page from the Elementor editor, under the "Golden Dashboard" widget category.

== Frequently Asked Questions ==

= Does this plugin require Elementor? =

Yes, all front-end widgets are built as Elementor widgets and require Elementor to be installed and active.

= Does this plugin require WooCommerce? =

Yes. Wallet top-up, gold purchase and cashback are built on WooCommerce orders, and amounts are formatted with the WooCommerce currency settings.

= Is this plugin free? =

Yes, Golden Dashboard is free and released under the GPLv2 (or later) license.

== Changelog ==

= 1.0.0 =
* Initial public release.

== Upgrade Notice ==

= 1.0.0 =
Initial public release.
