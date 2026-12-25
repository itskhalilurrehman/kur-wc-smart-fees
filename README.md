# KUR WooCommerce Smart Checkout Fees & Audit Logger

A WordPress Coding Standards (WPCS) compliant WooCommerce plugin demonstrating custom checkout fee hooks, secure AJAX cart recalculation, custom database tables via `dbDelta()`, and prepared SQL queries (`$wpdb->prepare()`).

## Architecture Highlights
- **Conditional Cart Fees (`woocommerce_cart_calculate_fees`):** Applies configurable small-order handling fees and optional Priority Same-Day Dispatch fees.
- **Secure AJAX Checkout Toggle:** Uses `wp_localize_script()`, `check_ajax_referer()`, and WooCommerce session storage to trigger `update_checkout` cleanly.
- **Custom SQL Audit Table (`KUR_WCSF_DB`):** Creates `{$wpdb->prefix}kur_wcsf_fee_logs` on activation and logs order fee snapshots when an order is placed. Only this plugin's fees are logged, once per order, even after payment retries.
- **Classic and Block Checkout:** The priority option works in both, and HPOS support is declared.
- **Included `phpcs.xml` Ruleset:** Ready to validate locally with `PHP_CodeSniffer` and `WordPress-Coding-Standards` before Codeable technical reviews.

## Changelog
### 1.1.0
- Fixed the priority fee being dropped when a shopper retried a declined payment.
- Added Checkout block support, HPOS and block compatibility declarations.
- The small-order threshold now uses the item total after coupons, with tax if the cart shows it. Filter: `kur_wcsf_small_order_total`.
- Fixed duplicate log rows, hard-coded `$` labels and silent errors on the priority checkbox.

## Local WPCS Check Command
```bash
phpcs --standard=phpcs.xml .
```

## Author
**Khalil Ur Rehman** — [khalilurrehman.com](https://khalilurrehman.com/)
