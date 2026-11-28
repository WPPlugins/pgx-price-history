<?php
/** Basic, fully functional settings shared with the free distribution. */
namespace PGXPRH;
defined( 'ABSPATH' ) || exit;
final class FreeSettings {
	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_pgxprh_save_basic', array( $this, 'save' ) );
	}
	public function menu() {
		add_submenu_page( 'woocommerce', 'PGX Price History', 'PGX Price History', 'manage_woocommerce', 'pgxprh', array( $this, 'render' ) );
	}
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { return; }
		$settings = get_option( 'pgxprh_settings', array() );
		echo '<div class="wrap"><h1>PGX Price History</h1><p>' . esc_html__( 'Price tracking and customer disclosures are active. Pro adds audits, imports, exports and alerts.', 'pgxprh' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pgxprh_save_basic">';
		wp_nonce_field( 'pgxprh_save_basic' );
		foreach ( array( 'enabled' => __( 'Enable price disclosures', 'pgxprh' ), 'display_product' => __( 'Show on product pages', 'pgxprh' ), 'display_shop' => __( 'Show on shop cards', 'pgxprh' ) ) as $key => $label ) {
			echo '<p><label><input type="checkbox" name="' . esc_attr( $key ) . '" value="yes" ' . checked( $settings[$key] ?? 'yes', 'yes', false ) . '> ' . esc_html( $label ) . '</label></p>';
		}
		submit_button();
		echo '</form></div>';
	}
	public function save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) { wp_die( esc_html__( 'Access denied.', 'pgxprh' ) ); }
		check_admin_referer( 'pgxprh_save_basic' );
		$settings = get_option( 'pgxprh_settings', array() );
		foreach ( array( 'enabled', 'display_product', 'display_shop' ) as $key ) {
			$settings[$key] = isset( $_POST[$key] ) ? 'yes' : 'no';
		}
		update_option( 'pgxprh_settings', $settings );
		wp_safe_redirect( admin_url( 'admin.php?page=pgxprh' ) );
		exit;
	}
}
