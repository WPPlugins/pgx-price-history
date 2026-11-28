<?php
/**
 * Public-facing compliant price information.
 *
 * @package PGX Price History
 */

namespace PGXPRH;

defined( 'ABSPATH' ) || exit;

/** Renders historical and reference prices on WooCommerce storefronts. */
final class PriceDisplay {
	/** @var PriceHistory */
	private $history;

	/** Constructor. */
	public function __construct( PriceHistory $history ) {
		$this->history = $history;
	}

	/** Register hooks. */
	public function register() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_single' ), 11 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'render_loop' ), 11 );
		add_filter( 'woocommerce_available_variation', array( $this, 'add_variation_html' ), 30, 3 );
	}

	/** Load the small stylesheet and variation listener only where needed. */
	public function enqueue_assets() {
		if ( ! is_product() && ! is_shop() && ! is_product_taxonomy() ) {
			return;
		}

		wp_enqueue_style( 'pgxprh', PGXPRH_URL . 'assets/css/pgxprh.css', array(), PGXPRH_VERSION );
		if ( is_product() ) {
			wp_enqueue_script( 'pgxprh', PGXPRH_URL . 'assets/js/pgxprh.js', array( 'jquery', 'wc-add-to-cart-variation' ), PGXPRH_VERSION, true );
		}
	}

	/** Render information on product pages. */
	public function render_single() {
		$settings = get_option( 'pgxprh_settings', array() );
		if ( 'yes' !== ( $settings['display_product'] ?? 'yes' ) ) {
			return;
		}

		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		if ( $product->is_type( 'variable' ) ) {
			echo '<div class="pgxprh-variable" data-pgxprh-variable aria-live="polite"></div>';
			return;
		}

		echo wp_kses_post( $this->get_html( $product, 'single' ) );
	}

	/** Render compact information in catalog cards. */
	public function render_loop() {
		$settings = get_option( 'pgxprh_settings', array() );
		if ( 'yes' !== ( $settings['display_shop'] ?? 'yes' ) ) {
			return;
		}

		global $product;
		if ( ! $product instanceof \WC_Product || $product->is_type( 'variable' ) ) {
			return;
		}

		echo wp_kses_post( $this->get_html( $product, 'loop' ) );
	}

	/** Include compliant copy in each variation response. */
	public function add_variation_html( $data, $product, $variation ) {
		unset( $product );
		$data['pgxprh_html'] = $this->get_html( $variation, 'single' );
		return $data;
	}

	/** Build the public disclosure markup. */
	public function get_html( $product, $context = 'single' ) {
		if ( ! $product instanceof \WC_Product ) {
			return '';
		}

		$anchor_price = $product->get_meta( '_pgxprh_anchor_price', true );
		$anchor_date  = $product->get_meta( '_pgxprh_anchor_date', true );
		$rows         = array();

		if ( $product->is_on_sale() ) {
			$settings = get_option( 'pgxprh_settings', array() );
			$days     = max( 1, absint( $settings['tracking_days'] ?? 30 ) );
			$lowest   = $this->history->lowest_price( $product, null, $days );
			if ( null !== $lowest ) {
				$label_template = ! empty( $settings['lowest_price_label'] ) ? $settings['lowest_price_label'] : __( 'Lowest price in the previous {days} days', 'pgxprh' );
				$lowest_label   = str_replace( '{days}', number_format_i18n( $days ), $label_template );
				$rows[]         = array(
					'label' => $lowest_label,
					'value' => wc_price( $lowest, array( 'currency' => get_woocommerce_currency() ) ),
				);
			}
		}

		if ( '' !== (string) $anchor_price ) {
			$settings = isset( $settings ) ? $settings : get_option( 'pgxprh_settings', array() );
			$label    = ! empty( $settings['reference_price_label'] ) ? $settings['reference_price_label'] : __( 'Reference price', 'pgxprh' );
			if ( $anchor_date ) {
				$timestamp = strtotime( $anchor_date );
				if ( $timestamp ) {
					$label .= ' (' . wp_date( get_option( 'date_format' ), $timestamp ) . ')';
				}
			}
			$rows[] = array(
				'label' => $label,
				'value' => wc_price( (float) $anchor_price, array( 'currency' => get_woocommerce_currency() ) ),
			);
		}

		$rows = apply_filters( 'pgxprh_display_rows', $rows, $product, $context );
		if ( empty( $rows ) ) {
			return '';
		}

		$classes = 'pgxprh-price-info pgxprh-price-info--' . sanitize_html_class( $context );
		$html    = '<div class="' . esc_attr( $classes ) . '" role="note">';
		foreach ( $rows as $row ) {
			$html .= '<div class="pgxprh-price-info__row"><span class="pgxprh-price-info__label">' . esc_html( $row['label'] ) . ':</span> <span class="pgxprh-price-info__value">' . wp_kses_post( $row['value'] ) . '</span></div>';
		}
		$html .= '</div>';

		return apply_filters( 'pgxprh_display_html', $html, $product, $context );
	}
}
