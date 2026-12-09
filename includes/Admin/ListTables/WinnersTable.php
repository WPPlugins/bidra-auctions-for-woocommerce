<?php

namespace BidraAuctionsForWooCommerce\Admin\ListTables;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists the auctions that closed with a winning bidder.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin\ListTables
 */
class WinnersTable extends \WP_List_Table {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'winner',
				'plural'   => 'winners',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Get the table columns.
	 *
	 * @since 1.0.0
	 * @return array Array of column labels keyed by column ID.
	 */
	public function get_columns() {
		return array(
			'auction' => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
			'winner'  => __( 'Winner', 'bidra-auctions-for-woocommerce' ),
			'bid'     => __( 'Winning bid', 'bidra-auctions-for-woocommerce' ),
			'ended'   => __( 'Ended', 'bidra-auctions-for-woocommerce' ),
			'order'   => __( 'Order', 'bidra-auctions-for-woocommerce' ),
			'payment' => __( 'Payment', 'bidra-auctions-for-woocommerce' ),
		);
	}

	/**
	 * Prepare the table items.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'bafw_winners_per_page', 20 );

		$query = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => $per_page,
				'paged'          => $this->get_pagenum(),
				'fields'         => 'ids',
				'orderby'        => 'meta_value',
				'meta_key'       => '_bafw_end_date', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_type'      => 'DATETIME',
				'order'          => 'DESC',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'product_type',
						'field'    => 'slug',
						'terms'    => array( 'auction' ),
					),
					array(
						'taxonomy' => 'auction_visibility',
						'field'    => 'slug',
						'terms'    => array( 'sold' ),
					),
				),
			)
		);

		$this->items = array();

		foreach ( $query->posts as $post_id ) {
			$auction = bafw_get_auction( $post_id );

			if ( $auction ) {
				$this->items[] = $auction;
			}
		}

		$this->set_pagination_args(
			array(
				'total_items' => (int) $query->found_posts,
				'per_page'    => $per_page,
				'total_pages' => (int) $query->max_num_pages,
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Render the auction column.
	 *
	 * @param object $item Auction product object.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_auction( $item ) {
		/**
		 * Filters the row actions of an auction in the Winners tab.
		 *
		 * Each action is ready-made HTML (usually a link), keyed by an action ID.
		 *
		 * @since 1.3.4
		 * @param string[] $actions Row action links.
		 * @param object   $item    Auction product object.
		 */
		$actions = (array) apply_filters( 'bafw_winners_row_actions', array(), $item );

		return sprintf(
			'<strong><a href="%1$s">%2$s</a></strong>%3$s',
			esc_url( get_edit_post_link( $item->get_id() ) ),
			esc_html( $item->get_name() ),
			$this->row_actions( $actions )
		);
	}

	/**
	 * Render the winner column.
	 *
	 * @param object $item Auction product object.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_winner( $item ) {
		if ( $item->is_sold_offline() ) {
			return esc_html__( 'Sold outside the store', 'bidra-auctions-for-woocommerce' );
		}

		if ( ! $item->get_winner_id() ) {
			return esc_html__( 'Guest', 'bidra-auctions-for-woocommerce' );
		}

		$user = get_userdata( $item->get_winner_id() );

		if ( ! $user ) {
			return esc_html__( 'Deleted user', 'bidra-auctions-for-woocommerce' );
		}

		return sprintf(
			'<a href="%1$s">%2$s</a><br /><small>%3$s</small>',
			esc_url( get_edit_user_link( $user->ID ) ),
			esc_html( $user->display_name ),
			esc_html( $user->user_email )
		);
	}

	/**
	 * Render the winning bid column.
	 *
	 * @param object $item Auction product object.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_bid( $item ) {
		return wp_kses_post( bafw_price( $item->get_current_bid(), array( 'convert' => false ) ) );
	}

	/**
	 * Render the end date column.
	 *
	 * @param object $item Auction product object.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_ended( $item ) {
		return esc_html( bafw_format_date( $item->get_end_date() ) );
	}

	/**
	 * Render the order column.
	 *
	 * @param object $item Auction product object.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_order( $item ) {
		$order_id = $item->get_auction_order_id();
		$order    = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order ) {
			return '<span aria-hidden="true">&ndash;</span>';
		}

		return sprintf(
			'<a href="%1$s">#%2$s</a>',
			esc_url( $order->get_edit_order_url() ),
			esc_html( $order->get_order_number() )
		);
	}

	/**
	 * Render the payment column.
	 *
	 * @param object $item Auction product object.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_payment( $item ) {
		$html = sprintf(
			'<span class="bafw-status bafw-status--%1$s">%2$s</span>',
			$item->is_paid() ? 'sold' : 'scheduled',
			$item->is_paid()
				? esc_html__( 'Paid', 'bidra-auctions-for-woocommerce' )
				: esc_html__( 'Awaiting payment', 'bidra-auctions-for-woocommerce' )
		);

		/**
		 * Filters the payment column of an auction in the Winners tab.
		 *
		 * @since 1.3.4
		 * @param string $html Column HTML.
		 * @param object $item Auction product object.
		 */
		return wp_kses_post( apply_filters( 'bafw_winners_payment_column', $html, $item ) );
	}

	/**
	 * Render the message shown when there are no winners.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No auctions have been won yet.', 'bidra-auctions-for-woocommerce' );
	}
}
