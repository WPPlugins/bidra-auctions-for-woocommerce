<?php

namespace BidraAuctionsForWooCommerce\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Adds the auction information to the Products list table.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class Products {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'manage_edit-product_columns', array( $this, 'add_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_column' ), 20, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'render_filter' ) );
		add_filter( 'parse_query', array( $this, 'filter_query' ) );
		add_filter( 'post_row_actions', array( $this, 'add_row_actions' ), 10, 2 );
	}

	/**
	 * Add the manual close actions to auctions in the products list table.
	 *
	 * @param array    $actions Existing row actions.
	 * @param \WP_Post $post    Post being listed.
	 *
	 * @since 1.0.5
	 * @return array Row actions.
	 */
	public function add_row_actions( $actions, $post ) {
		if ( 'product' !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_product', $post->ID ) ) {
			return $actions;
		}

		$auction = bafw_get_auction( $post->ID );

		if ( ! $auction ) {
			return $actions;
		}

		// Anything that has not been paid for can be run again as a new listing.
		if ( ! $auction->is_paid() && ( $auction->is_closed() || $auction->get_bid_count() > 0 ) ) {
			$actions['bafw_restart_auction'] = sprintf(
				'<a href="%1$s" class="bafw-restart-auction">%2$s</a>',
				esc_url( Actions::get_close_auction_url( $auction, 'restart' ) ),
				esc_html__( 'Restart auction', 'bidra-auctions-for-woocommerce' )
			);
		}

		if ( $auction->is_closed() && ! $auction->is_failed() ) {
			return $actions;
		}

		if ( ! $auction->is_closed() ) {
			$actions['bafw_end_auction'] = sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( Actions::get_close_auction_url( $auction, 'end' ) ),
				esc_html__( 'End auction now', 'bidra-auctions-for-woocommerce' )
			);

			if ( $auction->get_end_date() ) {
				$actions['bafw_extend_auction'] = sprintf(
					'<a href="%1$s">%2$s</a>',
					esc_url( Actions::get_close_auction_url( $auction, 'extend', array( 'seconds' => DAY_IN_SECONDS ) ) ),
					esc_html__( 'Extend 1 day', 'bidra-auctions-for-woocommerce' )
				);
			}
		}

		$actions['bafw_mark_sold'] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( Actions::get_close_auction_url( $auction, 'sold' ) ),
			esc_html__( 'Mark as sold', 'bidra-auctions-for-woocommerce' )
		);

		return $actions;
	}

	/**
	 * Add the auction column to the products list table.
	 *
	 * @param array $columns Existing columns.
	 *
	 * @since 1.0.0
	 * @return array Columns including the auction column.
	 */
	public function add_column( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;

			if ( 'price' === $key ) {
				$new_columns['bafw_auction'] = esc_html__( 'Auction', 'bidra-auctions-for-woocommerce' );
			}
		}

		if ( ! isset( $new_columns['bafw_auction'] ) ) {
			$new_columns['bafw_auction'] = esc_html__( 'Auction', 'bidra-auctions-for-woocommerce' );
		}

		return $new_columns;
	}

	/**
	 * Render the auction column.
	 *
	 * @param string $column  Column being rendered.
	 * @param int    $post_id Product ID.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_column( $column, $post_id ) {
		if ( 'bafw_auction' !== $column ) {
			return;
		}

		$auction = bafw_get_auction( $post_id );

		if ( ! $auction ) {
			echo '<span aria-hidden="true">&ndash;</span>';

			return;
		}

		if ( $auction->is_closed() ) {
			$status = $auction->is_sold()
				? __( 'Sold', 'bidra-auctions-for-woocommerce' )
				: __( 'Did not sell', 'bidra-auctions-for-woocommerce' );
			$class  = $auction->is_sold() ? 'sold' : 'failed';
		} elseif ( $auction->is_scheduled() ) {
			$status = __( 'Scheduled', 'bidra-auctions-for-woocommerce' );
			$class  = 'scheduled';
		} else {
			$status = __( 'Running', 'bidra-auctions-for-woocommerce' );
			$class  = 'running';
		}

		printf(
			'<span class="bafw-status bafw-status--%1$s">%2$s</span>',
			esc_attr( $class ),
			esc_html( $status )
		);

		echo '<br />';

		printf(
			/* translators: 1: current bid, 2: number of bids. */
			esc_html__( '%1$s from %2$s bids', 'bidra-auctions-for-woocommerce' ),
			esc_html( bafw_price_text( $auction->get_auction_price(), array( 'convert' => false ) ) ),
			esc_html( number_format_i18n( $auction->get_bid_count() ) )
		);

		if ( $auction->get_end_date() ) {
			echo '<br /><small>' . esc_html( bafw_format_date( $auction->get_end_date() ) ) . '</small>';
		}
	}

	/**
	 * Render the auction status filter above the products list table.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_filter() {
		global $typenow;

		if ( 'product' !== $typenow ) {
			return;
		}

		// Reading the current filter value is a navigation concern, so no nonce is required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$selected = isset( $_GET['bafw_auction_status'] ) ? sanitize_key( wp_unslash( $_GET['bafw_auction_status'] ) ) : '';
		?>
		<select name="bafw_auction_status" id="bafw_auction_status">
			<option value=""><?php esc_html_e( 'Filter by auction status', 'bidra-auctions-for-woocommerce' ); ?></option>
			<?php foreach ( bafw_get_auction_statuses() as $slug => $label ) : ?>
				<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected, $slug ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Apply the auction status filter to the products query.
	 *
	 * @param \WP_Query $query Query being parsed.
	 *
	 * @since 1.0.0
	 * @return \WP_Query Modified query.
	 */
	public function filter_query( $query ) {
		global $pagenow, $typenow;

		if ( ! is_admin() || 'edit.php' !== $pagenow || 'product' !== $typenow || ! $query->is_main_query() ) {
			return $query;
		}

		// Reading the current filter value is a navigation concern, so no nonce is required.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['bafw_auction_status'] ) ? sanitize_key( wp_unslash( $_GET['bafw_auction_status'] ) ) : '';

		if ( ! $status || ! array_key_exists( $status, bafw_get_auction_statuses() ) ) {
			return $query;
		}

		$tax_query = (array) $query->get( 'tax_query' );

		$tax_query[] = array(
			'taxonomy' => 'product_type',
			'field'    => 'slug',
			'terms'    => array( 'auction' ),
		);

		$meta_query = (array) $query->get( 'meta_query' );

		switch ( $status ) {
			case 'running':
				$tax_query[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished', 'future' ),
					'operator' => 'NOT IN',
				);
				break;

			case 'scheduled':
				$tax_query[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'future' ),
				);
				break;

			case 'finished':
				$tax_query[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished' ),
				);
				break;

			case 'sold':
				$tax_query[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'sold' ),
				);
				break;

			case 'failed':
				$tax_query[] = array(
					'taxonomy' => 'auction_visibility',
					'field'    => 'slug',
					'terms'    => array( 'finished' ),
				);

				$meta_query[] = array(
					'key'     => '_bafw_fail_reason',
					'value'   => '',
					'compare' => '!=',
				);
				break;
		}

		$query->set( 'tax_query', $tax_query );
		$query->set( 'meta_query', $meta_query );

		return $query;
	}
}
