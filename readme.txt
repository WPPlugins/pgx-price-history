=== PGX Price History for WooCommerce ===
Contributors: pgxconsulting
Tags: woocommerce, price history, omnibus directive, price transparency, csv
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.6
Requires Plugins: woocommerce
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Track WooCommerce prices and display historical price information with evidence-coverage checks.

== Description ==

PGX Price History provides an auditable price-history layer for WooCommerce stores. It records effective price changes for products and variations, calculates the lowest price in a configurable period, displays reference-price information, and automatically publishes dated machine-readable price lists.

Developed and published by PGX Consulting Obrt za usluge, Croatia. Support: guy@pgx-consulting.com.

Free and Pro features are described below. The free edition provides product and variation price recording, daily snapshots, evidence-gated customer disclosures, and basic display controls. Audits, historical imports, exports, archives, dashboards, setup tools and email alerts require the separate paid Pro edition.

Combined feature overview (includes paid Pro tools):

* Three-step guided setup for evidence rules, storefront display, exports, and alerts.
* Downloadable privacy-safe system report for customer support.
* Product and variation price-history ledger.
* Evidence-gated lowest-price calculation using the pre-sale reference window.
* Reference price and reference date fields.
* Customer-facing disclosures on product and catalog pages.
* Variable-product support.
* Automatic CSV and XML exports.
* Public price-list archive block and `[pgxprh_price_lists]` shortcode.
* Verified historical evidence and reference-price import by SKU.
* Per-product coverage verification and downloadable evidence audits.
* Full-catalog compliance dashboard with evidence, sale, SKU, and price filters.
* Downloadable catalog-wide compliance report for audits and merchant review.
* Guided operational checklist for setup, exports, evidence, public archives, and alerts.
* Change-based daily email alerts for risky sales, missing catalog data, and export failures.
* Complete WooCommerce country selection with EU, Croatian, and international presets.
* High-Performance Order Storage and Cart/Checkout Blocks compatibility declarations.
* Local price-history storage; no external account or tracking service is required.

== Important limitations ==

PGX Price History is a technical record-keeping and publishing tool. It does not provide legal advice or guarantee that a store meets every requirement applicable to its products, promotions, jurisdiction, or business model.

== Installation ==

1. Upload the `pgxprh` folder to `/wp-content/plugins/`, or install the ZIP in Plugins > Add New.
2. Activate PGX Price History.
3. Open WooCommerce > PGX Price History.
4. Configure the free disclosure controls and allow price history to accumulate.
5. Review the display in your theme. Additional configuration, imports and public archives require Pro.

== Frequently Asked Questions ==

= Does PGX Price History change product prices? =

No. It observes WooCommerce price data and adds separate compliance metadata and disclosures.

= Does it support variable products? =

Yes. Price histories and reference values are recorded per variation.

= Why is the lowest-price statement not displayed yet? =

PGX Price History only publishes that statement when it can prove the complete configured history window. Until enough time has elapsed, import a verified historical baseline or allow the plugin to continue collecting evidence.

= Will it reconstruct historical prices from before installation? =

No. The ledger begins when the plugin is installed. A merchant can import verified historical evidence by SKU, effective price, and effective date.

= Is this legal advice? =

No. Merchants should confirm the correct interpretation and display requirements with a qualified adviser or regulator.

== Changelog ==

= 1.0.4 =
* Document three query-helper false positives: every private-helper caller prepares SQL and identifiers before execution. No runtime behaviour changed.

= 1.0.3 =
* Reuse identical history reads within a request and invalidate them when appending evidence.
* Document necessary custom-ledger queries and rely on WordPress.org translation loading.

= 1.0.2 =
* Separate free and premium distributions.
* Clarified free functionality and Pro tools.
* Added external-service and privacy information.

= 1.0.0 =
* First commercial release.
* Added evidence-gated pre-sale lowest-price calculations for simple products and variations.
* Added immutable-style audit timelines, verified historical imports, and downloadable evidence reports.
* Added full-catalog evidence diagnostics, operational checks, and change-based email alerts.
* Added public CSV/XML price-list archives, international presets, translated labels, guided setup, and privacy-safe support diagnostics.

= 0.7.0-beta.1 =
* Added an on-screen and downloadable privacy-safe system report for support requests.
* Added WordPress, WooCommerce, PHP, database, theme, plugin, schedule, and PGX Price History diagnostics without exposing credentials or customer data.
* Updated product and customer documentation to identify PGX Consulting as the developer and publisher.

= 0.6.0-beta.1 =
* Added a three-step guided setup wizard for rules, storefront disclosures, evidence exports, and alerts.
* Added a dismissible first-run setup notice and direct Settings and Setup links on the Plugins screen.
* Added responsive administration styling and marketplace-ready privacy, support, screenshot, and submission documentation.

= 0.5.0-beta.2 =
* Added a dedicated recipient field to the test-email action so testing works before automatic alerts are enabled.
* Removed the ambiguous disabled test-email button state.

= 0.5.0-beta.1 =
* Added a guided operational compliance checklist with clear passed and action-needed states.
* Added optional daily email alerts after catalog snapshots and price-list exports.
* Added change-based alert suppression and resolution notifications to prevent repetitive email.
* Added export-attempt and failure tracking, an immediate compliance check, and a test-email action.

= 0.4.0-beta.1 =
* Added a catalog compliance dashboard with complete and incomplete evidence counts.
* Added filters for sale items, missing SKUs, missing prices, and products needing attention.
* Added a fresh downloadable catalog compliance CSV with evidence windows and issue codes.
* Added short-lived dashboard caching and automatic invalidation when products change.

= 0.3.0-beta.2 =
* Fixed evidence-audit searches for numeric SKUs.

= 0.3.0-beta.1 =
* Prevented incomplete history from being presented as a complete lowest-price window.
* Added verified historical evidence import with effective dates.
* Added per-product evidence coverage and immutable audit timelines.
* Added downloadable product audit CSV files.
* Added coverage status and proven lowest prices to CSV/XML catalog exports.

= 0.2.0-beta.1 =
* Added a complete WooCommerce store-country selector.
* Added country-aware EU, Croatian, and international configuration presets.
* Added editable customer-facing labels for immediate use in any language.
* Added the store country to CSV and XML exports.
* Added an initial catalog snapshot and history-coverage diagnostics.

= 0.1.0 =
* Initial private beta.
* Added price-history ledger and lowest-price calculation.
* Added reference-price fields and storefront disclosures.
* Added CSV/XML publishing and archive shortcode.
* Added bulk reference-price importer and diagnostics.
