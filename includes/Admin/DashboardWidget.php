<?php

namespace BidraAuctionsForWooCommerce\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The "Auctions" widget on the WordPress dashboard.
 *
 * Shows how many auctions are live, how many end within 24 hours and how many won
 * auctions are waiting for payment.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class DashboardWidget {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'register' ) );
	}

	/**
	 * Register the widget.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wp_add_dashboard_widget( 'bafw_dashboard_widget', __( 'Auctions', 'bidra-auctions-for-woocommerce' ), array( $this, 'render' ) );
	}

	/**
	 * Get the numbers shown in the widget.
	 *
	 * @since 1.3.0
	 * @return array Counts keyed by `live`, `ending` and `unpaid`.
	 */
	public static function get_counts() {
		$running = array(
			'taxonomy' => 'auction_visibility',
			'field'    => 'slug',
			'terms'    => array( 'finished', 'future' ),
			'operator' => 'NOT IN',
		);

		$counts = array(
			'live'   => self::count( array( $running ) ),
			'ending' => self::count(
				array( $running ),
				array(
					array(
						'key'     => '_bafw_end_date',
						'value'   => array( current_time( 'mysql' ), wp_date( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) ),
						'compare' => 'BETWEEN',
						'type'    => 'DATETIME',
					),
				)
			),
			'unpaid' => self::count(
				array(
					array(
						'taxonomy' => 'auction_visibility',
						'field'    => 'slug',
						'terms'    => array( 'sold' ),
					),
				),
				array(
					'relation' => 'AND',
					array(
						'key'     => '_bafw_winner_id',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
					array(
						'relation' => 'OR',
						array(
							'key'     => '_bafw_paid',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'     => '_bafw_paid',
							'value'   => 'yes',
							'compare' => '!=',
						),
					),
				)
			),
		);

		/**
		 * Filters the numbers shown in the Auctions dashboard widget.
		 *
		 * @since 1.3.0
		 * @param array $counts Counts keyed by `live`, `ending` and `unpaid`.
		 */
		return (array) apply_filters( 'bafw_dashboard_counts', $counts );
	}

	/**
	 * Count the published auctions matching a query.
	 *
	 * @param array $tax_query  Tax query clauses added to the auction product type clause.
	 * @param array $meta_query Optional. Meta query.
	 *
	 * @since 1.3.0
	 * @return int Number of auctions.
	 */
	private static function count( $tax_query, $meta_query = array() ) {
		$args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array_merge( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'relation' => 'AND',
					array(
						'taxonomy' => 'product_type',
						'field'    => 'slug',
						'terms'    => array( 'auction' ),
					),
				),
				$tax_query
			),
		);

		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$query = new \WP_Query( $args );

		return absint( $query->found_posts );
	}

	/**
	 * Render the widget.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function render() {
		$counts = self::get_counts();
		$items  = array(
			'live'   => array(
				'label' => __( 'Live auctions', 'bidra-auctions-for-woocommerce' ),
				'url'   => admin_url( 'edit.php?post_type=product&bafw_auction_status=running' ),
			),
			'ending' => array(
				'label' => __( 'Ending within 24 hours', 'bidra-auctions-for-woocommerce' ),
				'url'   => admin_url( 'edit.php?post_type=product&bafw_auction_status=running' ),
			),
			'unpaid' => array(
				'label' => __( 'Awaiting payment', 'bidra-auctions-for-woocommerce' ),
				'url'   => admin_url( 'admin.php?page=bafw&tab=winners' ),
			),
		);
		?>
		<ul class="bafw-dashboard">
			<?php foreach ( $items as $key => $item ) : ?>
				<li class="bafw-dashboard__item bafw-dashboard__item--<?php echo esc_attr( $key ); ?>">
					<a href="<?php echo esc_url( $item['url'] ); ?>">
						<strong class="bafw-dashboard__count"><?php echo esc_html( number_format_i18n( isset( $counts[ $key ] ) ? absint( $counts[ $key ] ) : 0 ) ); ?></strong>
						<span class="bafw-dashboard__label"><?php echo esc_html( $item['label'] ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="bafw-dashboard__links">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=bafw&tab=bids' ) ); ?>"><?php esc_html_e( 'View bids', 'bidra-auctions-for-woocommerce' ); ?></a>
			&middot;
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'Add an auction', 'bidra-auctions-for-woocommerce' ); ?></a>
		</p>
		<?php
	}
}
