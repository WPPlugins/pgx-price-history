<?php
/**
 * Installation and schema management.
 *
 * @package PGX Price History
 */

namespace PGXPRH;

defined( 'ABSPATH' ) || exit;

/** Handles activation, deactivation, schema, and schedules. */
final class Installer {
	/** Install defaults and schedule exports. */
	public static function activate(): void {
		self::install_schema();

		$base_country = (string) get_option( 'woocommerce_default_country', 'HR' );
		$country_code = strtok( $base_country, ':' );
		$base_country = strtoupper( false !== $country_code ? $country_code : 'HR' );
		$defaults     = array(
			'enabled'                    => 'yes',
			'store_country'              => $base_country,
			'tracking_days'              => 30,
			'anchor_date'                => '',
			'display_shop'               => 'yes',
			'display_product'            => 'yes',
			'export_formats'             => array( 'csv', 'xml' ),
			'export_retention_days'      => 30,
			'export_time'                => '07:00',
			'preserve_data_on_uninstall' => 'yes',
			'lowest_price_label'         => '',
			'reference_price_label'      => '',
			'alerts_enabled'             => 'no',
			'alert_email'                => get_option( 'admin_email', '' ),
		);

		add_option( 'pgxprh_settings', $defaults, '', false );
		add_option( 'pgxprh_installed_at', time(), '', false );
		update_option( 'pgxprh_version', PGXPRH_VERSION, false );
		if ( ! wp_next_scheduled( 'pgxprh_initial_snapshot' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'pgxprh_initial_snapshot' );
		}

		if ( ! wp_next_scheduled( 'pgxprh_daily_export' ) ) {
			wp_schedule_event( self::next_export_timestamp( '07:00' ), 'daily', 'pgxprh_daily_export' );
		}
	}

	/** Remove recurring jobs without deleting merchant data. */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'pgxprh_daily_snapshot' );
		wp_clear_scheduled_hook( 'pgxprh_daily_export' );
		wp_clear_scheduled_hook( 'pgxprh_initial_snapshot' );
	}

	/** Create or upgrade the price-ledger table. */
	public static function install_schema(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = $wpdb->prefix . 'pgxprh_history';
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
			regular_price decimal(20,6) NULL,
			sale_price decimal(20,6) NULL,
			effective_price decimal(20,6) NOT NULL,
			currency varchar(12) NOT NULL,
			source varchar(32) NOT NULL DEFAULT 'product-save',
			changed_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY product_time (product_id,variation_id,changed_at),
			KEY changed_at (changed_at)
		) {$charset};";

		dbDelta( $sql );
	}

	/** Return the next site-local occurrence of the requested export time. */
	public static function next_export_timestamp( string $time ): int {
		$timezone = wp_timezone();
		$now      = new \DateTimeImmutable( 'now', $timezone );
		$parts    = array_map( 'intval', explode( ':', $time ) );
		$hour     = $parts[0] ?? 7;
		$minute   = $parts[1] ?? 0;
		$next     = $now->setTime( $hour, $minute );
		if ( $next <= $now ) {
			$next = $next->modify( '+1 day' );
		}
		return $next->getTimestamp();
	}
}
