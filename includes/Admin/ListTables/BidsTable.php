<?php

namespace BidraAuctionsForWooCommerce\Admin\ListTables;

use BidraAuctionsForWooCommerce\Bids;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Lists every bid placed in the store.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce\Admin\ListTables
 */
class BidsTable extends \WP_List_Table {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'bid',
				'plural'   => 'bids',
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
			'cb'           => '<input type="checkbox" />',
			'auction'      => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
			'bidder'       => __( 'Bidder', 'bidra-auctions-for-woocommerce' ),
			'bid'          => __( 'Bid', 'bidra-auctions-for-woocommerce' ),
			'date_created' => __( 'Date', 'bidra-auctions-for-woocommerce' ),
		);
	}

	/**
	 * Get the sortable columns.
	 *
	 * @since 1.0.0
	 * @return array Array of sortable column definitions.
	 */
	protected function get_sortable_columns() {
		return array(
			'bid'          => array( 'bid', false ),
			'date_created' => array( 'date_created', true ),
		);
	}

	/**
	 * Get the bulk actions.
	 *
	 * @since 1.0.0
	 * @return array Array of bulk action labels keyed by action.
	 */
	protected function get_bulk_actions() {
		return array(
			'delete_bid' => __( 'Delete', 'bidra-auctions-for-woocommerce' ),
		);
	}

	/**
	 * Prepare the table items.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function prepare_items() {
		$per_page = $this->get_items_per_page( 'bafw_bids_per_page', 20 );

		// This is a read-only listing driven by navigation parameters.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$args = array(
			'auction_id' => isset( $_GET['auction_id'] ) ? absint( wp_unslash( $_GET['auction_id'] ) ) : 0,
			'search'     => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
			'orderby'    => isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'date_created',
			'order'      => isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'desc',
			'per_page'   => $per_page,
			'page'       => $this->get_pagenum(),
			// The store sees every bid, including those of earlier listings.
			'listing'    => 'all',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$total = Bids::count( $args );

		$this->items = Bids::query( $args );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
				'total_pages' => (int) ceil( $total / $per_page ),
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param object $item Bid row.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="bid[]" value="%d" />', absint( $item->id ) );
	}

	/**
	 * Render the auction column.
	 *
	 * @param object $item Bid row.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_auction( $item ) {
		$auction = bafw_get_auction( $item->auction_id );

		if ( ! $auction ) {
			$title = sprintf(
				/* translators: %d: auction ID. */
				__( 'Deleted auction (#%d)', 'bidra-auctions-for-woocommerce' ),
				absint( $item->auction_id )
			);

			$output = esc_html( $title );
		} else {
			$output = sprintf(
				'<strong><a href="%1$s">%2$s</a></strong>',
				esc_url( get_edit_post_link( $auction->get_id() ) ),
				esc_html( $auction->get_name() )
			);

			// Bids kept from before the auction was restarted or relisted.
			if ( isset( $item->listing ) && absint( $item->listing ) !== $auction->get_listing() ) {
				$output .= ' <span class="bafw-status bafw-status--archived">' . esc_html__( 'Previous listing', 'bidra-auctions-for-woocommerce' ) . '</span>';
			}
		}

		$delete_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'   => 'bafw',
					'tab'    => 'bids',
					'action' => 'delete_bid',
					'bid_id' => absint( $item->id ),
				),
				admin_url( 'admin.php' )
			),
			'bafw_delete_bid'
		);

		$actions = array(
			'delete' => sprintf(
				'<a href="%1$s" class="bafw-delete-bid submitdelete">%2$s</a>',
				esc_url( $delete_url ),
				esc_html__( 'Delete', 'bidra-auctions-for-woocommerce' )
			),
		);

		return $output . $this->row_actions( $actions );
	}

	/**
	 * Render the bidder column.
	 *
	 * @param object $item Bid row.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_bidder( $item ) {
		$user = get_userdata( absint( $item->user_id ) );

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
	 * Render the bid column.
	 *
	 * @param object $item Bid row.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_bid( $item ) {
		return wp_kses_post( bafw_price( $item->bid, array( 'convert' => false ) ) );
	}

	/**
	 * Render the date column.
	 *
	 * @param object $item Bid row.
	 *
	 * @since 1.0.0
	 * @return string Column markup.
	 */
	public function column_date_created( $item ) {
		return esc_html( bafw_format_date( $item->date_created ) );
	}

	/**
	 * Render the message shown when there are no bids.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No bids have been placed yet.', 'bidra-auctions-for-woocommerce' );
	}
}
