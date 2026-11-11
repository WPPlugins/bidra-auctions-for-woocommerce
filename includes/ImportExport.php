<?php

namespace BidraAuctionsForWooCommerce;

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Adds the auction fields to the WooCommerce product CSV exporter and importer.
 *
 * Stores can list auctions in bulk from a spreadsheet: set the product "Type" to
 * `auction` and fill in the auction columns.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce
 */
class ImportExport {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		// Export.
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'add_export_columns' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'add_export_columns' ) );

		// Add-ons add their columns once every plugin has loaded, so the value filters are hooked late.
		add_action( 'init', array( $this, 'register_export_values' ), 20 );

		// Import.
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'add_import_options' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'add_import_defaults' ) );
		add_filter( 'woocommerce_product_import_pre_insert_product_object', array( $this, 'import_auction_data' ), 10, 2 );
		add_action( 'woocommerce_product_import_inserted_product_object', array( $this, 'after_import' ), 10, 2 );
	}

	/**
	 * Hook the value callback of every auction export column.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function register_export_values() {
		foreach ( array_keys( self::get_columns() ) as $column ) {
			add_filter( 'woocommerce_product_export_product_column_' . $column, array( $this, 'export_column' ), 10, 3 );
		}
	}

	/**
	 * Get the auction CSV columns.
	 *
	 * Keys are the column IDs (`bafw_` + the `AuctionData` key); values the readable
	 * headings used in the CSV file.
	 *
	 * @since 1.3.0
	 * @return array Column headings keyed by column ID.
	 */
	public static function get_columns() {
		/**
		 * Filters the auction columns of the product CSV exporter and importer.
		 *
		 * A column ID must be `bafw_` followed by a key `AuctionData::apply()` understands,
		 * or be handled with the `bafw_csv_export_value` and `bafw_csv_import_row` hooks.
		 *
		 * @since 1.3.0
		 * @param array $columns Column headings keyed by column ID.
		 */
		return (array) apply_filters(
			'bafw_csv_columns',
			array(
				'bafw_item_condition' => __( 'Auction item condition', 'bidra-auctions-for-woocommerce' ),
				'bafw_start_price'    => __( 'Auction start price', 'bidra-auctions-for-woocommerce' ),
				'bafw_bid_increment'  => __( 'Auction bid increment', 'bidra-auctions-for-woocommerce' ),
				'bafw_reserve_price'  => __( 'Auction reserve price', 'bidra-auctions-for-woocommerce' ),
				'bafw_buy_now_price'  => __( 'Auction Buy It Now price', 'bidra-auctions-for-woocommerce' ),
				'bafw_start_date'     => __( 'Auction start date', 'bidra-auctions-for-woocommerce' ),
				'bafw_end_date'       => __( 'Auction end date', 'bidra-auctions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Add the auction columns to the exporter.
	 *
	 * @param array $columns Export columns.
	 *
	 * @since 1.3.0
	 * @return array Export columns.
	 */
	public function add_export_columns( $columns ) {
		return array_merge( (array) $columns, self::get_columns() );
	}

	/**
	 * Get the value of an auction column for the export.
	 *
	 * @param mixed       $value     Column value.
	 * @param \WC_Product $product   Product being exported.
	 * @param string      $column_id Column ID.
	 *
	 * @since 1.3.0
	 * @return mixed Column value.
	 */
	public function export_column( $value, $product, $column_id ) {
		if ( ! $product instanceof AuctionProduct ) {
			return '';
		}

		$values = AuctionData::get_values( $product, false );
		$key    = substr( $column_id, 5 );

		if ( isset( $values[ $key ] ) ) {
			// Dates are exported in the same readable format the importer accepts.
			$value = in_array( $key, array( 'start_date', 'end_date' ), true ) ? str_replace( 'T', ' ', $values[ $key ] ) : $values[ $key ];
		}

		/**
		 * Filters the exported value of an auction CSV column.
		 *
		 * @since 1.3.0
		 * @param mixed          $value     Column value.
		 * @param AuctionProduct $product   Auction product object.
		 * @param string         $column_id Column ID.
		 */
		return apply_filters( 'bafw_csv_export_value', $value, $product, $column_id );
	}

	/**
	 * Offer the auction columns in the importer's column mapping screen.
	 *
	 * @param array $options Mapping options.
	 *
	 * @since 1.3.0
	 * @return array Mapping options.
	 */
	public function add_import_options( $options ) {
		$options['bafw_auction'] = array(
			'name'    => __( 'Auction', 'bidra-auctions-for-woocommerce' ),
			'options' => self::get_columns(),
		);

		return $options;
	}

	/**
	 * Map the auction column headings automatically.
	 *
	 * @param array $columns Default heading to column ID map.
	 *
	 * @since 1.3.0
	 * @return array Default heading to column ID map.
	 */
	public function add_import_defaults( $columns ) {
		foreach ( self::get_columns() as $column_id => $heading ) {
			$columns[ $heading ] = $column_id;

			// Files exported in another language, or written by hand, can use the column ID.
			$columns[ $column_id ] = $column_id;
		}

		return $columns;
	}

	/**
	 * Apply the auction columns of an imported row to the product.
	 *
	 * @param \WC_Product $product Product being imported.
	 * @param array       $data    Parsed CSV row.
	 *
	 * @since 1.3.0
	 * @return \WC_Product|\WP_Error Product, or an error that skips the row.
	 */
	public function import_auction_data( $product, $data ) {
		if ( ! $product instanceof AuctionProduct ) {
			return $product;
		}

		$auction_data = array();

		foreach ( array_keys( AuctionData::get_keys() ) as $key ) {
			if ( isset( $data[ 'bafw_' . $key ] ) && '' !== $data[ 'bafw_' . $key ] ) {
				$auction_data[ $key ] = is_scalar( $data[ 'bafw_' . $key ] ) ? trim( (string) $data[ 'bafw_' . $key ] ) : '';
			}
		}

		// An update that does not touch the auction columns leaves the auction as it is.
		if ( empty( $auction_data ) && $product->get_id() ) {
			return $product;
		}

		foreach ( array( 'start_date', 'end_date' ) as $key ) {
			if ( ! empty( $auction_data[ $key ] ) ) {
				$auction_data[ $key ] = self::normalize_date( $auction_data[ $key ] );
			}
		}

		$result = AuctionData::apply( $product, $auction_data );

		if ( is_wp_error( $result ) ) {
			return new \WP_Error( 'bafw_import_invalid_auction', implode( ' ', $result->get_error_messages() ), array( 'status' => 400 ) );
		}

		/**
		 * Fires after the auction columns of an imported row were applied to the product.
		 *
		 * @since 1.3.0
		 * @param AuctionProduct $product Auction product object, before it is saved.
		 * @param array          $data    Parsed CSV row.
		 */
		do_action( 'bafw_csv_import_row', $product, $data );

		return $product;
	}

	/**
	 * Sync the visibility terms of an imported auction.
	 *
	 * @param \WC_Product $product Imported product.
	 * @param array       $data    Parsed CSV row.
	 *
	 * @since 1.3.0
	 * @return void
	 */
	public function after_import( $product, $data ) {
		if ( $product instanceof AuctionProduct ) {
			ProductType::sync_visibility( bafw_get_auction( $product->get_id() ) );
		}
	}

	/**
	 * Convert a date from a spreadsheet into the `Y-m-d H:i` format the auction uses.
	 *
	 * Accepts `2026-12-31 18:00`, `2026-12-31T18:00` and other formats PHP understands.
	 * The date is read as site local time.
	 *
	 * @param string $value Date from the CSV file.
	 *
	 * @since 1.3.0
	 * @return string Date in `Y-m-d H:i` format, or the original value when it cannot be read.
	 */
	private static function normalize_date( $value ) {
		$value = trim( (string) $value );

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}(:\d{2})?$/', $value ) ) {
			return $value;
		}

		// A date without a time means midnight at the start of that day.
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
			return $value . ' 00:00';
		}

		try {
			$date = new \DateTimeImmutable( $value, wp_timezone() );
		} catch ( \Exception $e ) {
			return $value;
		}

		return $date->format( 'Y-m-d H:i' );
	}
}
