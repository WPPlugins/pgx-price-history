<?php

/**
 * Plugin Name: PGX Price History for WooCommerce
 * Description: Tracks WooCommerce prices and displays historical price information with evidence-coverage checks.
 * Version:     1.0.6
 * Author:      PGX Consulting
 * Author URI:  https://pgx-consulting.com/
 * Plugin URI:  https://pgx-consulting.com/pgxprh/
 * Requires Plugins: woocommerce
 * Text Domain: pgx-price-history
 * Domain Path: /languages
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * WC requires at least: 9.0
 * WC tested up to: 11.2
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package PGXPRH
 */
defined( 'ABSPATH' ) || exit;
define( 'PGXPRH_VERSION', '1.0.6' );
define( 'PGXPRH_FILE', __FILE__ );
define( 'PGXPRH_PATH', plugin_dir_path( __FILE__ ) );
define( 'PGXPRH_URL', plugin_dir_url( __FILE__ ) );
require_once PGXPRH_PATH . 'src/class-installer.php';
require_once PGXPRH_PATH . 'src/class-pricehistory.php';
require_once PGXPRH_PATH . 'src/class-pricedisplay.php';
require_once PGXPRH_PATH . 'src/class-plugin.php';
require_once PGXPRH_PATH . 'src/class-freesettings.php';
register_activation_hook( __FILE__, array('PGXPRH\\Installer', 'activate') );
register_deactivation_hook( __FILE__, array('PGXPRH\\Installer', 'deactivate') );
add_action( 'before_woocommerce_init', static function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );
add_action( 'plugins_loaded', static function () {
    PGXPRH\Plugin::instance()->boot();
} );
