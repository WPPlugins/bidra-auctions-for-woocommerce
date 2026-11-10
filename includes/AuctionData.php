<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Validates and applies auction settings to an auction product.
 *
 * This is the single save path for auction settings. The admin Auction tab uses it, and so do
 * front-end editors such as marketplace vendor dashboards, so every screen applies the same
 * validation and the same "reopen a closed auction" rules.
 *
 * @since 1.2.0
 * @package BidraAuctionsForWooCommerce
 */
class AuctionData {

	/**
	 * Get the auction setting keys this class understands, with their defaults.
	 *
	 * Dates use the site-local `Y-m-d H:i:s` format; `Y-m-d\TH:i` (a `datetime-local` value)
	 * is accepted too. Amounts are in the store's base currency.
	 *
	 * @since 1.2.0
	 * @return array<string, string> Setting keys and default values.
	 */
	public static function get_keys() {
		return array(
			'item_condition' => '',
			'start_price'    => '',
			'bid_increment'  => '',
			'reserve_price'  => '',
			'buy_now_price'  => '',
			'start_date'     => '',
			'end_date'       => '',
		);
	}

	/**
	 * Read the current auction settings of a product in the format accepted by `apply()`.
	 *
	 * @param AuctionProduct|null $auction   Auction product, or null for a new auction.
	 * @param bool                $localized Optional. Format amounts for display in a form. Default true.
	 *
	 * @since 1.2.0
	 * @return array<string, string> Setting values.
	 */
	public static function get_values( $auction, $localized = true ) {
		if ( ! $auction instanceof AuctionProduct ) {
			return self::get_keys();
		}

		$format = static function ( $amount ) use ( $localized ) {
			return $localized ? wc_format_localized_price( $amount ) : wc_format_decimal( $amount );
		};

		return array(
			'item_condition' => $auction->get_item_condition(),
			'start_price'    => $format( $auction->get_start_price() ),
			'bid_increment'  => $format( $auction->get_bid_increment() ),
			'reserve_price'  => $auction->has_reserve() ? $format( $auction->get_reserve_price() ) : '',
			'buy_now_price'  => $auction->has_buy_now() ? $format( $auction->get_buy_now_price() ) : '',
			'start_date'     => self::to_input_date( $auction->get_start_date() ),
			'end_date'       => self::to_input_date( $auction->get_end_date() ),
		);
	}

	/**
	 * Validate and apply auction settings to a product. The product is not saved.
	 *
	 * Missing keys keep the product's current value, so callers can update a subset.
	 *
	 * @param AuctionProduct $product Auction product to update.
	 * @param array          $data    Settings keyed as in `get_keys()`.
	 *
	 * @since 1.2.0
	 * @return true|\WP_Error True on success, or a WP_Error holding every validation message.
	 */
	public static function apply( $product, array $data ) {
		if ( ! $product instanceof AuctionProduct ) {
			return new \WP_Error( 'bafw_not_auction', __( 'This product is not an auction.', 'bidra-auctions-for-woocommerce' ) );
		}

		$data = self::sanitize( array_merge( self::get_values( $product, false ), array_intersect_key( $data, self::get_keys() ) ) );

		$errors = self::validate( $data );

		if ( ! empty( $errors ) ) {
			$error = new \WP_Error();

			foreach ( $errors as $message ) {
				$error->add( 'bafw_invalid_auction_data', $message );
			}

			return $error;
		}

		$product->set_item_condition( $data['item_condition'] );
		$product->set_start_price( max( 0, (float) $data['start_price'] ) );
		$product->set_bid_increment( max( 0, (float) $data['bid_increment'] ) );
		$product->set_reserve_price( max( 0, (float) $data['reserve_price'] ) );
		$product->set_buy_now_price( max( 0, (float) $data['buy_now_price'] ) );

		// The date field has minute precision, so compare the stored end date the same way.
		$end_date_changed = substr( $data['end_date'], 0, 16 ) !== substr( $product->get_end_date(), 0, 16 );

		$product->set_start_date( $data['start_date'] );
		$product->set_end_date( $data['end_date'] );
		$product->set_started( ! $data['start_date'] || bafw_local_to_timestamp( $data['start_date'] ) <= time() );

		// A closed auction is only reopened when its end date is moved into the future;
		// auctions sold with Buy It Now can still have a future end date.
		$reopen = ! $product->is_closed() || $end_date_changed;

		// A reopened auction should accept bids again.
		if ( $reopen && $data['end_date'] && bafw_local_to_timestamp( $data['end_date'] ) > time() ) {
			if ( $product->is_closed() ) {
				$product->set_auction_order_id( 0 );
				$product->set_sold_offline( false );
				$product->set_stock_status( 'instock' );
			}

			// A running auction cannot have been paid for yet.
			$product->set_paid( false );
			$product->set_closed( false );
			$product->set_fail_reason( '' );
			$product->set_winner_id( 0 );
		}

		$product->set_manage_stock( false );
		$product->set_sold_individually( true );
		$product->sync_price();

		// The visibility terms depend on the values above, so sync once they are stored.
		// New products (e.g. created from a vendor dashboard) fire `woocommerce_new_product` instead.
		$sync = static function ( $product_id ) use ( $product ) {
			if ( ! $product->get_id() || absint( $product_id ) === $product->get_id() ) {
				ProductType::sync_visibility( bafw_get_auction( $product_id ) );
			}
		};

		add_action( 'woocommerce_update_product', $sync, 20 );
		add_action( 'woocommerce_new_product', $sync, 20 );

		/**
		 * Fires after auction settings have been validated and applied to a product, before it is saved.
		 *
		 * @since 1.2.0
		 * @param AuctionProduct $product Auction product.
		 * @param array          $data    Sanitized settings.
		 */
		do_action( 'bafw_auction_data_applied', $product, $data );

		return true;
	}

	/**
	 * Sanitize raw auction settings.
	 *
	 * @param array $data Raw settings.
	 *
	 * @since 1.2.0
	 * @return array<string, string> Sanitized settings.
	 */
	public static function sanitize( array $data ) {
		$clean = array();

		foreach ( self::get_keys() as $key => $default ) {
			$value = isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ? sanitize_text_field( (string) $data[ $key ] ) : $default;

			switch ( $key ) {
				case 'item_condition':
					$value = sanitize_key( $value );
					$value = array_key_exists( $value, bafw_get_item_conditions() ) ? $value : '';
					break;
				case 'start_date':
				case 'end_date':
					$value = self::to_stored_date( $value );
					break;
				default:
					$value = '' === $value ? '' : wc_format_decimal( $value );
			}

			$clean[ $key ] = $value;
		}

		return $clean;
	}

	/**
	 * Validate sanitized auction settings.
	 *
	 * @param array $data Sanitized settings.
	 *
	 * @since 1.2.0
	 * @return string[] Error messages. Empty when everything is valid.
	 */
	public static function validate( array $data ) {
		$errors = array();

		if ( ! $data['end_date'] ) {
			$errors[] = __( 'Auction: please set the date and time the auction should end.', 'bidra-auctions-for-woocommerce' );
		}

		if ( $data['start_date'] && $data['end_date'] && bafw_local_to_timestamp( $data['end_date'] ) <= bafw_local_to_timestamp( $data['start_date'] ) ) {
			$errors[] = __( 'Auction: the end date must be later than the start date.', 'bidra-auctions-for-woocommerce' );
		}

		if ( '' !== $data['start_price'] && (float) $data['start_price'] < 0 ) {
			$errors[] = __( 'Auction: the start price cannot be negative.', 'bidra-auctions-for-woocommerce' );
		}

		if ( '' !== $data['reserve_price'] && (float) $data['reserve_price'] > 0 && (float) $data['reserve_price'] < (float) $data['start_price'] ) {
			$errors[] = __( 'Auction: the reserve price cannot be lower than the start price.', 'bidra-auctions-for-woocommerce' );
		}

		if ( '' !== $data['buy_now_price'] && (float) $data['buy_now_price'] > 0 && (float) $data['buy_now_price'] < (float) $data['start_price'] ) {
			$errors[] = __( 'Auction: the Buy It Now price cannot be lower than the start price.', 'bidra-auctions-for-woocommerce' );
		}

		/**
		 * Filters the validation errors for auction settings.
		 *
		 * @since 1.2.0
		 * @param string[] $errors Error messages.
		 * @param array    $data   Sanitized settings.
		 */
		return (array) apply_filters( 'bafw_validate_auction_data', $errors, $data );
	}

	/**
	 * Convert a stored date into the value a `datetime-local` input expects.
	 *
	 * @param string $date Date in `Y-m-d H:i:s` format.
	 *
	 * @since 1.2.0
	 * @return string Date in `Y-m-d\TH:i` format, or an empty string.
	 */
	public static function to_input_date( $date ) {
		if ( empty( $date ) ) {
			return '';
		}

		return str_replace( ' ', 'T', substr( $date, 0, 16 ) );
	}

	/**
	 * Convert a `datetime-local` (or stored) value into the stored format.
	 *
	 * @param string $value Date in `Y-m-d\TH:i` or `Y-m-d H:i(:s)` format.
	 *
	 * @since 1.2.0
	 * @return string Date in `Y-m-d H:i:s` format, or an empty string.
	 */
	public static function to_stored_date( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		$value = str_replace( 'T', ' ', $value );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $value ) ) {
			return '';
		}

		return substr( $value, 0, 16 ) . ':00';
	}

	/**
	 * Restore an auction after a third-party editor (such as a marketplace vendor dashboard) saved it.
	 *
	 * Those editors only know WooCommerce's own product types and price fields: they can save an
	 * auction as a simple product and write a regular or sale price that does not follow the bids.
	 * This puts the auction type back (when `$restore_type` is true and the auction settings are
	 * still there) and re-syncs the price from the bids.
	 *
	 * @param int  $product_id   Product ID.
	 * @param bool $restore_type Optional. Turn the product back into an auction. Default true.
	 *
	 * @since 1.2.0
	 * @return bool True when the product is an auction after the call.
	 */
	public static function restore_after_external_save( $product_id, $restore_type = true ) {
		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return false;
		}

		if ( ! has_term( 'auction', 'product_type', $product_id ) ) {
			// Only products that were auctions still carry an end date.
			if ( ! $restore_type || ! get_post_meta( $product_id, '_bafw_end_date', true ) ) {
				return false;
			}

			wp_set_object_terms( $product_id, 'auction', 'product_type' );
			wc_delete_product_transients( $product_id );
		}

		$auction = bafw_get_auction( $product_id );

		if ( ! $auction ) {
			return false;
		}

		$auction->set_sale_price( '' );
		$auction->set_date_on_sale_from( '' );
		$auction->set_date_on_sale_to( '' );
		$auction->set_manage_stock( false );
		$auction->set_sold_individually( true );
		$auction->sync_price();
		$auction->save();

		return true;
	}
}
