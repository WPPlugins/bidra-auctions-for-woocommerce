<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Connects auction data to the WordPress privacy tools.
 *
 * Adds a personal data exporter and eraser for bids, the watchlist and the auction terms
 * consent, and suggests text for the store's privacy policy.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce
 */
class Privacy {

	/**
	 * Number of rows handled per privacy request page.
	 *
	 * @var int
	 * @since 1.3.0
	 */
	const PER_PAGE = 100;

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_eraser' ) );
		add_action( 'admin_init', array( $this, 'add_policy_content' ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Registered exporters.
	 *
	 * @since 1.3.0
	 * @return array Registered exporters.
	 */
	public function register_exporter( $exporters ) {
		$exporters['bidra-auctions'] = array(
			'exporter_friendly_name' => __( 'Auction bids and watchlist', 'bidra-auctions-for-woocommerce' ),
			'callback'               => array( __CLASS__, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Registered erasers.
	 *
	 * @since 1.3.0
	 * @return array Registered erasers.
	 */
	public function register_eraser( $erasers ) {
		$erasers['bidra-auctions'] = array(
			'eraser_friendly_name' => __( 'Auction bids and watchlist', 'bidra-auctions-for-woocommerce' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * Suggest privacy policy text.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function add_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'This sample text describes the data the auctions on your store collect. Adapt it to how you run your auctions.', 'bidra-auctions-for-woocommerce' ) . '</p>';
		$content .= '<h2>' . esc_html__( 'Auctions', 'bidra-auctions-for-woocommerce' ) . '</h2>';
		$content .= '<p>' . esc_html__( 'When you take part in an auction we store each bid you place: the auction, the amount and the date and time. Your bids are linked to your account so that we can determine the winner, show you the auctions you bid on and contact you about them (for example when you are outbid or when you win).', 'bidra-auctions-for-woocommerce' ) . '</p>';
		$content .= '<p>' . esc_html__( 'The bid history of an auction is public. It shows your display name, or a masked version of it, next to your bids.', 'bidra-auctions-for-woocommerce' ) . '</p>';
		$content .= '<p>' . esc_html__( 'If you add auctions to your watchlist, we store that list with your account. If you accept our auction terms, we store the date you accepted them.', 'bidra-auctions-for-woocommerce' ) . '</p>';
		$content .= '<p>' . esc_html__( 'Bids are kept as part of the record of each auction. If you ask us to erase your personal data, your watchlist and consent are deleted and your bids are anonymised: the amounts stay in the auction history, but are no longer linked to you. Bids on auctions that are still running are withdrawn.', 'bidra-auctions-for-woocommerce' ) . '</p>';

		wp_add_privacy_policy_content( __( 'Bidra Auctions for WooCommerce', 'bidra-auctions-for-woocommerce' ), wp_kses_post( $content ) );
	}

	/**
	 * Export the auction data of a user.
	 *
	 * @param string $email_address Email address of the user.
	 * @param int    $page          Page number.
	 *
	 * @since 1.3.0
	 * @return array Export data and whether the export is done.
	 */
	public static function export( $email_address, $page = 1 ) {
		$user = get_user_by( 'email', $email_address );
		$data = array();
		$done = true;

		if ( ! $user ) {
			return array(
				'data' => $data,
				'done' => $done,
			);
		}

		$page = max( 1, absint( $page ) );
		$bids = Bids::query(
			array(
				'user_id'  => $user->ID,
				'listing'  => 'all',
				'orderby'  => 'id',
				'order'    => 'ASC',
				'per_page' => self::PER_PAGE,
				'page'     => $page,
			)
		);

		foreach ( $bids as $bid ) {
			$data[] = array(
				'group_id'          => 'bafw_bids',
				'group_label'       => __( 'Auction bids', 'bidra-auctions-for-woocommerce' ),
				'group_description' => __( 'Bids this user placed on auctions.', 'bidra-auctions-for-woocommerce' ),
				'item_id'           => 'bafw-bid-' . absint( $bid->id ),
				'data'              => array(
					array(
						'name'  => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
						'value' => get_the_title( $bid->auction_id ) ? get_the_title( $bid->auction_id ) : '#' . absint( $bid->auction_id ),
					),
					array(
						'name'  => __( 'Bid', 'bidra-auctions-for-woocommerce' ),
						'value' => bafw_price_text( $bid->bid, array( 'convert' => false ) ),
					),
					array(
						'name'  => __( 'Date', 'bidra-auctions-for-woocommerce' ),
						'value' => bafw_format_date( $bid->date_created ),
					),
				),
			);
		}

		$done = count( $bids ) < self::PER_PAGE;

		// The watchlist and the terms consent are small, so they go out with the first page.
		if ( 1 === $page ) {
			foreach ( self::get_watched_auction_ids( $user->ID ) as $auction_id ) {
				$data[] = array(
					'group_id'          => 'bafw_watchlist',
					'group_label'       => __( 'Auction watchlist', 'bidra-auctions-for-woocommerce' ),
					'group_description' => __( 'Auctions this user is watching.', 'bidra-auctions-for-woocommerce' ),
					'item_id'           => 'bafw-watch-' . $auction_id,
					'data'              => array(
						array(
							'name'  => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
							'value' => get_the_title( $auction_id ),
						),
						array(
							'name'  => __( 'URL', 'bidra-auctions-for-woocommerce' ),
							'value' => get_permalink( $auction_id ),
						),
					),
				);
			}

			$accepted = get_user_meta( $user->ID, '_bafw_terms_accepted', true );

			if ( $accepted ) {
				$data[] = array(
					'group_id'          => 'bafw_terms',
					'group_label'       => __( 'Auction terms', 'bidra-auctions-for-woocommerce' ),
					'group_description' => __( 'Consent this user gave to the auction terms.', 'bidra-auctions-for-woocommerce' ),
					'item_id'           => 'bafw-terms-' . $user->ID,
					'data'              => array(
						array(
							'name'  => __( 'Accepted on (UTC)', 'bidra-auctions-for-woocommerce' ),
							'value' => $accepted,
						),
					),
				);
			}
		}

		/**
		 * Filters the auction data exported for a user.
		 *
		 * @since 1.3.0
		 * @param array    $data Export items.
		 * @param \WP_User $user The user.
		 * @param int      $page Page number.
		 */
		$data = (array) apply_filters( 'bafw_privacy_export_data', $data, $user, $page );

		return array(
			'data' => $data,
			'done' => $done,
		);
	}

	/**
	 * Erase the auction data of a user.
	 *
	 * Bids on closed auctions are anonymised (the amount stays in the history, the bidder
	 * does not). Bids on auctions that are still open are deleted and the auction is
	 * recalculated, so an erased account can never win.
	 *
	 * @param string $email_address Email address of the user.
	 * @param int    $page          Page number.
	 *
	 * @since 1.3.0
	 * @return array Result of the erasure.
	 */
	public static function erase( $email_address, $page = 1 ) {
		global $wpdb;

		$user   = get_user_by( 'email', $email_address );
		$result = array(
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);

		if ( ! $user ) {
			return $result;
		}

		// Every pass handles the first rows that still belong to the user.
		$bids = Bids::query(
			array(
				'user_id'  => $user->ID,
				'listing'  => 'all',
				'orderby'  => 'id',
				'order'    => 'ASC',
				'per_page' => self::PER_PAGE,
			)
		);

		$anonymised  = 0;
		$deleted     = 0;
		$recalculate = array();

		foreach ( $bids as $bid ) {
			$auction = bafw_get_auction( $bid->auction_id );

			if ( $auction && ! $auction->is_closed() && absint( $bid->listing ) === $auction->get_listing() ) {
				if ( Bids::delete( $bid->id ) ) {
					++$deleted;
					$recalculate[ $auction->get_id() ] = true;
				}

				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$updated = $wpdb->update( Installer::get_bids_table(), array( 'user_id' => 0 ), array( 'id' => absint( $bid->id ) ), array( '%d' ), array( '%d' ) );

			if ( $updated ) {
				++$anonymised;
			}
		}

		foreach ( array_keys( $recalculate ) as $auction_id ) {
			Bidding::recalculate( $auction_id );
		}

		$result['done'] = count( $bids ) < self::PER_PAGE;

		if ( $anonymised ) {
			$result['items_removed'] = true;
			$result['messages'][]    = sprintf(
				/* translators: %s: number of bids. */
				_n( '%s auction bid was anonymised. The amount stays in the auction history.', '%s auction bids were anonymised. The amounts stay in the auction history.', $anonymised, 'bidra-auctions-for-woocommerce' ),
				number_format_i18n( $anonymised )
			);
		}

		if ( $deleted ) {
			$result['items_removed'] = true;
			$result['messages'][]    = sprintf(
				/* translators: %s: number of bids. */
				_n( '%s bid on a running auction was withdrawn.', '%s bids on running auctions were withdrawn.', $deleted, 'bidra-auctions-for-woocommerce' ),
				number_format_i18n( $deleted )
			);
		}

		if ( $result['done'] ) {
			$watched = self::get_watched_auction_ids( $user->ID );

			foreach ( $watched as $auction_id ) {
				delete_post_meta( $auction_id, '_bafw_watcher', $user->ID );
			}

			$had_consent = (bool) get_user_meta( $user->ID, '_bafw_terms_accepted', true );

			delete_user_meta( $user->ID, '_bafw_terms_accepted' );
			delete_user_meta( $user->ID, '_bafw_terms_page_id' );
			delete_user_meta( $user->ID, '_bafw_last_bid_time' );

			if ( $watched || $had_consent ) {
				$result['items_removed'] = true;
			}

			/**
			 * Fires after the auction data of a user has been erased.
			 *
			 * @since 1.3.0
			 * @param \WP_User $user The user.
			 */
			do_action( 'bafw_privacy_erased', $user );
		}

		return $result;
	}

	/**
	 * Get the auctions a user is watching.
	 *
	 * @param int $user_id User ID.
	 *
	 * @since 1.3.0
	 * @return int[] Auction product IDs.
	 */
	private static function get_watched_auction_ids( $user_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM %i WHERE meta_key = '_bafw_watcher' AND meta_value = %s",
				$wpdb->postmeta,
				(string) absint( $user_id )
			)
		);

		return array_values( array_unique( array_map( 'absint', (array) $ids ) ) );
	}
}
