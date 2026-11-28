<?php
/**
 * Product price history recorder and calculator.
 *
 * @package PGX Price History
 */

namespace PGXPRH;

defined( 'ABSPATH' ) || exit;

/** Stores immutable price states and calculates historical minimums. */
final class PriceHistory {
	/** Request-local results; never persist evidence reads across requests. */
	private static $read_cache = array();

	/** Reuse identical prepared reads within this request only. */
	private function read_history( string $query, string $mode = 'row' ) {
		global $wpdb;
		$key = $mode . ':' . $query;
		if ( array_key_exists( $key, self::$read_cache ) ) {
			return self::$read_cache[ $key ];
		}
		// Custom ledger has no core query API. SQL is prepared by each caller.
		// Request-local caching avoids stale evidence when another edition writes.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( 'rows' === $mode ) {
			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Private helper: every caller passes only the result of $wpdb->prepare(), including the table identifier.
			$result = $wpdb->get_results( $query, ARRAY_A );
		} elseif ( 'value' === $mode ) {
			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Private helper: every caller passes only the result of $wpdb->prepare(), including the table identifier.
			$result = $wpdb->get_var( $query );
		} else {
			// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Private helper: every caller passes only the result of $wpdb->prepare(), including the table identifier.
			$result = $wpdb->get_row( $query );
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		if ( '' === $wpdb->last_error ) {
			self::$read_cache[ $key ] = $result;
		}
		return $result;
	}
	/** Register recording and snapshot hooks. */
	public function register(): void {
		add_action( 'woocommerce_update_product', array( $this, 'record_product' ), 20, 1 );
		add_action( 'woocommerce_update_product_variation', array( $this, 'record_variation' ), 20, 1 );
		add_action( 'pgxprh_daily_snapshot', array( $this, 'snapshot_catalog' ) );
		add_action( 'pgxprh_initial_snapshot', array( $this, 'snapshot_catalog' ) );
	}

	/** Record a non-variable product after it is updated. */
	public function record_product( int $product_id ): void {
		$product = wc_get_product( $product_id );
		if ( $product && ! $product->is_type( 'variable' ) ) {
			$this->record( $product, 'product-save' );
		}
	}

	/** Record a variation after it is updated. */
	public function record_variation( int $variation_id ): void {
		$product = wc_get_product( $variation_id );
		if ( $product ) {
			$this->record( $product, 'variation-save' );
		}
	}

	/** Append the current price state when it differs from the last state. */
	public function record( \WC_Product $product, string $source = 'manual' ): bool {
		global $wpdb;

		$effective = $product->get_price( 'edit' );
		if ( '' === $effective ) {
			return false;
		}

		$product_id   = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$variation_id = $product->is_type( 'variation' ) ? $product->get_id() : 0;
		$latest       = $this->latest( $product_id, $variation_id );
		$regular      = $this->decimal_or_null( $product->get_regular_price( 'edit' ) );
		$sale         = $this->decimal_or_null( $product->get_sale_price( 'edit' ) );
		$effective    = wc_format_decimal( $effective, 6 );

		if ( $latest && $this->same_price_state( $latest, $regular, $sale, $effective ) ) {
			return false;
		}

		$table = $wpdb->prefix . 'pgxprh_history';
		// Invalidate request-local reads before appending to our custom ledger.
		self::$read_cache = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Append-only custom ledger has no WordPress CRUD API.
		return false !== $wpdb->insert(
			$table,
			array(
				'product_id'      => $product_id,
				'variation_id'    => $variation_id,
				'regular_price'   => $regular,
				'sale_price'      => $sale,
				'effective_price' => $effective,
				'currency'        => get_woocommerce_currency(),
				'source'          => sanitize_key( $source ),
				'changed_at'      => current_time( 'mysql', true ),
			),
			array( '%d', '%d', '%f', '%f', '%f', '%s', '%s', '%s' )
		);
	}

	/** Return the latest stored price state. */
	public function latest( int $product_id, int $variation_id = 0 ): ?object {
		global $wpdb;
		$table = $wpdb->prefix . 'pgxprh_history';
		$row   = $this->read_history(
			$wpdb->prepare(
				'SELECT id, product_id, variation_id, regular_price, sale_price, effective_price, currency, source, changed_at FROM %i WHERE product_id = %d AND variation_id = %d ORDER BY changed_at DESC, id DESC LIMIT 1',
				$table,
				$product_id,
				$variation_id
			)
		);
		return $row ? $row : null;
	}

	/** Calculate the lowest effective price in the pre-sale window. */
	public function lowest_price( \WC_Product $product, ?int $window_end = null, ?int $days = null ): ?float {
		$details = $this->lowest_price_details( $product, $window_end, $days );
		return $details['complete'] ? $details['price'] : null;
	}

	/** Return the minimum price together with evidence-coverage information. */
	public function lowest_price_details( \WC_Product $product, ?int $window_end = null, ?int $days = null ): array {
		global $wpdb;

		$settings     = get_option( 'pgxprh_settings', array() );
		$days         = $days ? $days : max( 1, absint( $settings['tracking_days'] ?? 30 ) );
		$window_end   = $window_end ? $window_end : $this->sale_reference_timestamp( $product );
		$window_start = $window_end - ( DAY_IN_SECONDS * $days );
		$product_id   = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$variation_id = $product->is_type( 'variation' ) ? $product->get_id() : 0;
		$table        = $wpdb->prefix . 'pgxprh_history';
		$baseline     = $this->read_history(
			$wpdb->prepare(
				'SELECT effective_price, changed_at FROM %i
				 WHERE product_id = %d AND variation_id = %d AND changed_at <= %s
				 ORDER BY changed_at DESC, id DESC LIMIT 1',
				$table,
				$product_id,
				$variation_id,
				gmdate( 'Y-m-d H:i:s', $window_start )
			)
		);
		$window_min   = $this->read_history(
			$wpdb->prepare(
				'SELECT MIN(effective_price) FROM %i
				 WHERE product_id = %d AND variation_id = %d
				 AND changed_at > %s AND changed_at < %s',
				$table,
				$product_id,
				$variation_id,
				gmdate( 'Y-m-d H:i:s', $window_start ),
				gmdate( 'Y-m-d H:i:s', $window_end )
			),
			'value'
		);

		$candidates = array();
		if ( $baseline ) {
			$candidates[] = (float) $baseline->effective_price;
		}
		if ( null !== $window_min ) {
			$candidates[] = (float) $window_min;
		}

		return array(
			'price'          => $candidates ? min( $candidates ) : null,
			'complete'       => (bool) $baseline,
			'coverage_start' => $baseline ? $baseline->changed_at : $this->earliest_timestamp( $product ),
			'window_start'   => $window_start,
			'window_end'     => $window_end,
			'days'           => $days,
		);
	}

	/** Return the earliest recorded timestamp for a product or variation. */
	public function earliest_timestamp( \WC_Product $product ): string {
		global $wpdb;
		list( $product_id, $variation_id ) = $this->product_keys( $product );
		$table                             = $wpdb->prefix . 'pgxprh_history';
		$value                             = $this->read_history(
			$wpdb->prepare(
				'SELECT MIN(changed_at) FROM %i WHERE product_id = %d AND variation_id = %d',
				$table,
				$product_id,
				$variation_id
			),
			'value'
		);
		return is_string( $value ) ? $value : '';
	}

	/** Return the earliest evidence timestamp for every product/variation in one query. */
	public function coverage_map(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'pgxprh_history';
		$rows  = $this->read_history(
			$wpdb->prepare(
				'SELECT product_id, variation_id, MIN(changed_at) AS coverage_start FROM %i GROUP BY product_id, variation_id',
				$table
			),
			'rows'
		);
		$map   = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$key         = absint( $row['product_id'] ) . ':' . absint( $row['variation_id'] );
			$map[ $key ] = (string) $row['coverage_start'];
		}
		return $map;
	}

	/** Return ledger rows for an administrator audit view. */
	public function history_rows( \WC_Product $product, int $limit = 500 ): array {
		global $wpdb;
		list( $product_id, $variation_id ) = $this->product_keys( $product );
		$table                             = $wpdb->prefix . 'pgxprh_history';
		$rows                              = $this->read_history(
			$wpdb->prepare(
				'SELECT id, regular_price, sale_price, effective_price, currency, source, changed_at
				 FROM %i WHERE product_id = %d AND variation_id = %d
				 ORDER BY changed_at DESC, id DESC LIMIT %d',
				$table,
				$product_id,
				$variation_id,
				min( 5000, max( 1, $limit ) )
			),
			'rows'
		);
		return is_array( $rows ) ? $rows : array();
	}

	/** Insert a merchant-verified historical state without rewriting prior evidence. */
	public function import_verified_state( \WC_Product $product, string $effective_price, string $effective_from, ?string $regular_price = null, ?string $sale_price = null ): bool {
		global $wpdb;
		list( $product_id, $variation_id ) = $this->product_keys( $product );
		$table                             = $wpdb->prefix . 'pgxprh_history';
		$exists                            = $this->read_history(
			$wpdb->prepare(
				'SELECT id FROM %i WHERE product_id = %d AND variation_id = %d AND changed_at = %s LIMIT 1',
				$table,
				$product_id,
				$variation_id,
				$effective_from
			),
			'value'
		);
		if ( $exists ) {
			return false;
		}

		self::$read_cache = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Append-only custom ledger has no WordPress CRUD API.
		return false !== $wpdb->insert(
			$table,
			array(
				'product_id'      => $product_id,
				'variation_id'    => $variation_id,
				'regular_price'   => $regular_price,
				'sale_price'      => $sale_price,
				'effective_price' => $effective_price,
				'currency'        => get_woocommerce_currency(),
				'source'          => 'verified-import',
				'changed_at'      => $effective_from,
			),
			array( '%d', '%d', '%f', '%f', '%f', '%s', '%s', '%s' )
		);
	}

	/** Determine the start timestamp for the active sale. */
	public function sale_reference_timestamp( \WC_Product $product ): int {
		$from = $product->get_date_on_sale_from( 'edit' );
		if ( $from ) {
			return $from->getTimestamp();
		}
		$stored = absint( $product->get_meta( '_pgxprh_sale_started_at', true ) );
		return $stored ? $stored : time();
	}

	/** Record the current state of every published or private catalog item. */
	public function snapshot_catalog(): void {
		$page = 1;
		do {
			$query    = new \WC_Product_Query(
				array(
					'limit'  => 100,
					'page'   => $page,
					'return' => 'objects',
					'status' => array( 'publish', 'private' ),
				)
			);
			$products = $query->get_products();
			foreach ( $products as $product ) {
				if ( $product->is_type( 'variable' ) ) {
					foreach ( $product->get_children() as $variation_id ) {
						$variation = wc_get_product( $variation_id );
						if ( $variation ) {
							$this->record( $variation, 'daily-snapshot' );
						}
					}
				} else {
					$this->record( $product, 'daily-snapshot' );
				}
			}
			$product_count = count( $products );
			++$page;
		} while ( 100 === $product_count );
	}

	/** Normalize an optional decimal for storage. */
	private function decimal_or_null( $value ): ?string {
		return '' === $value || null === $value ? null : wc_format_decimal( $value, 6 );
	}

	/** Determine whether a stored row matches the current price state. */
	private function same_price_state( object $latest, ?string $regular, ?string $sale, string $effective ): bool {
		return $this->same_nullable_decimal( $latest->regular_price, $regular )
			&& $this->same_nullable_decimal( $latest->sale_price, $sale )
			&& (float) $latest->effective_price === (float) $effective;
	}

	/** Compare two optional decimal values. */
	private function same_nullable_decimal( $left, $right ): bool {
		if ( null === $left && null === $right ) {
			return true;
		}
		return (float) $left === (float) $right;
	}

	/** Return the parent product and variation identifiers used by the ledger. */
	private function product_keys( \WC_Product $product ): array {
		return array(
			$product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id(),
			$product->is_type( 'variation' ) ? $product->get_id() : 0,
		);
	}
}
