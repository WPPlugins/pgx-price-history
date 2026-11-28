<?php

/**
 * Main plugin coordinator.
 *
 * @package PGX Price History
 */
namespace PGXPRH;

defined( 'ABSPATH' ) || exit;
/** Coordinates the plugin services. */
final class Plugin {
    /**
     * Singleton instance.
     *
     * @var Plugin|null
     */
    private static $instance;

    /**
     * Price ledger service.
     *
     * @var PriceHistory
     */
    private $history;

    /**
     * Public export service.
     *
     * @var Exporter
     */
    private $exporter;

    /**
     * Automated compliance monitor.
     *
     * @var ComplianceMonitor
     */
    private $monitor;

    /** Return the singleton instance. */
    public static function instance() : Plugin {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /** Boot the plugin after all plugins are loaded. */
    public function boot() : void {
        if ( !class_exists( 'WooCommerce' ) ) {
            add_action( 'admin_notices', array($this, 'woocommerce_required_notice') );
            return;
        }
        $this->history = new PriceHistory();
        ( new PriceDisplay($this->history) )->register();
        if ( is_admin() ) {
            ( new FreeSettings() )->register();
        }
        $this->history->register();
        add_filter( 'plugin_action_links_' . plugin_basename( PGXPRH_FILE ), array($this, 'plugin_action_links') );
        add_action( 'init', array($this, 'maybe_upgrade') );
    }

    /** Add direct setup and settings links on the Plugins screen. */
    public function plugin_action_links( array $links ) : array {
        $custom = array('<a href="' . esc_url( admin_url( 'admin.php?page=pgxprh' ) ) . '">' . esc_html__( 'Settings', 'pgxprh' ) . '</a>');
        return array_merge( $custom, $links );
    }

    /** Upgrade the database and restore missing schedules. */
    public function maybe_upgrade() : void {
        if ( !wp_next_scheduled( 'pgxprh_daily_snapshot' ) ) {
            wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'pgxprh_daily_snapshot' );
        }
        if ( !get_option( 'pgxprh_installed_at' ) ) {
            add_option(
                'pgxprh_installed_at',
                time(),
                '',
                false
            );
        }
        if ( PGXPRH_VERSION !== get_option( 'pgxprh_version' ) ) {
            Installer::install_schema();
            update_option( 'pgxprh_version', PGXPRH_VERSION, false );
        }
        if ( !wp_next_scheduled( 'pgxprh_daily_export' ) ) {
            $settings = get_option( 'pgxprh_settings', array() );
            $time = ( isset( $settings['export_time'] ) ? (string) $settings['export_time'] : '07:00' );
            wp_schedule_event( Installer::next_export_timestamp( $time ), 'daily', 'pgxprh_daily_export' );
        }
    }

    /** Display the missing WooCommerce dependency notice. */
    public function woocommerce_required_notice() : void {
        if ( !current_user_can( 'activate_plugins' ) ) {
            return;
        }
        echo '<div class="notice notice-error"><p>';
        echo esc_html__( 'PGX Price History requires WooCommerce to be installed and active.', 'pgxprh' );
        echo '</p></div>';
    }

}
