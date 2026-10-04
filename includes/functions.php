<?php
/**
 * Plugin Functions.
 *
 * Global helper functions available once the plugin has booted.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

use BidraAuctionsForWooCommerce\Products\AuctionProduct;

/**
 * Get an auction product object.
 *
 * @param int|WC_Product|WP_Post $product Product ID, product object or post object.
 *
 * @since 1.0.0
 * @return AuctionProduct|false Auction product object, or false when the product is not an auction.
 */
function bafw_get_auction( $product = 0 ) {
	if ( $product instanceof AuctionProduct ) {
		return $product;
	}

	$product = wc_get_product( $product );

	if ( ! $product instanceof AuctionProduct ) {
		return false;
	}

	return $product;
}

/**
 * Determine whether a product is an auction.
 *
 * @param int|WC_Product $product Product ID or product object.
 *
 * @since 1.0.0
 * @return bool True when the product is an auction.
 */
function bafw_is_auction( $product = 0 ) {
	return false !== bafw_get_auction( $product );
}

/**
 * Get the available auction item conditions.
 *
 * @since 1.0.0
 * @return array Array of condition labels keyed by condition slug.
 */
function bafw_get_item_conditions() {
	/**
	 * Filters the list of auction item conditions.
	 *
	 * @since 1.0.0
	 * @param array $conditions Array of condition labels keyed by condition slug.
	 */
	return apply_filters(
		'bafw_item_conditions',
		array(
			''     => __( 'Not specified', 'bidra-auctions-for-woocommerce' ),
			'new'  => __( 'New', 'bidra-auctions-for-woocommerce' ),
			'used' => __( 'Used', 'bidra-auctions-for-woocommerce' ),
		)
	);
}

/**
 * Get the auction lifecycle statuses used for filtering.
 *
 * @since 1.0.0
 * @return array Array of status labels keyed by status slug.
 */
function bafw_get_auction_statuses() {
	/**
	 * Filters the list of auction lifecycle statuses.
	 *
	 * @since 1.0.0
	 * @param array $statuses Array of status labels keyed by status slug.
	 */
	return apply_filters(
		'bafw_auction_statuses',
		array(
			'running'   => __( 'Running', 'bidra-auctions-for-woocommerce' ),
			'scheduled' => __( 'Scheduled', 'bidra-auctions-for-woocommerce' ),
			'finished'  => __( 'Finished', 'bidra-auctions-for-woocommerce' ),
			'sold'      => __( 'Sold', 'bidra-auctions-for-woocommerce' ),
			'failed'    => __( 'Failed', 'bidra-auctions-for-woocommerce' ),
		)
	);
}

/**
 * Get the name to display for a bidder.
 *
 * Honours the "mask bidder names" setting so that store owners can keep bidder
 * identities private in the public bid history.
 *
 * @param int $user_id Bidder user ID.
 *
 * @since 1.0.0
 * @return string Escaped-ready display name.
 */
function bafw_get_bidder_name( $user_id ) {
	$user_id = absint( $user_id );
	$user    = $user_id ? get_userdata( $user_id ) : false;
	$name    = $user ? $user->display_name : __( 'Guest', 'bidra-auctions-for-woocommerce' );

	if ( 'yes' === get_option( 'bafw_mask_bidder_names', 'no' ) ) {
		$name = bafw_mask_name( $name );
	}

	/**
	 * Filters the bidder name shown in the bid history.
	 *
	 * @since 1.0.0
	 * @param string $name    Bidder display name.
	 * @param int    $user_id Bidder user ID.
	 */
	return apply_filters( 'bafw_bidder_name', $name, $user_id );
}

/**
 * Mask a name, keeping only the first and last character.
 *
 * @param string $name Name to mask.
 *
 * @since 1.0.0
 * @return string Masked name, e.g. "B*******e".
 */
function bafw_mask_name( $name ) {
	$name   = (string) $name;
	$length = function_exists( 'mb_strlen' ) ? mb_strlen( $name ) : strlen( $name );

	if ( $length < 3 ) {
		return str_repeat( '*', max( 1, $length ) );
	}

	$first = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 1 ) : substr( $name, 0, 1 );
	$last  = function_exists( 'mb_substr' ) ? mb_substr( $name, -1 ) : substr( $name, -1 );

	return $first . str_repeat( '*', $length - 2 ) . $last;
}

/**
 * Check whether the watchlist feature is enabled.
 *
 * @since 1.0.0
 * @return bool True when watchlists are enabled.
 */
function bafw_is_watchlist_enabled() {
	return 'yes' === get_option( 'bafw_watchlist_enabled', 'yes' );
}

/**
 * Get the configured maximum amount allowed for a single bid.
 *
 * @since 1.0.0
 * @return float Maximum bid amount.
 */
function bafw_get_max_bid_amount() {
	$amount = (float) get_option( 'bafw_max_bid_amount', 0 );

	if ( $amount <= 0 ) {
		$amount = 999999999999.99;
	}

	/**
	 * Filters the maximum amount allowed for a single bid.
	 *
	 * @since 1.0.0
	 * @param float $amount Maximum bid amount.
	 */
	return (float) apply_filters( 'bafw_max_bid_amount', $amount );
}

/**
 * Get the URL of the My Account auctions endpoint.
 *
 * @param string $view Optional. Sub view to link to. Default empty.
 *
 * @since 1.0.0
 * @return string Endpoint URL.
 */
function bafw_get_account_auctions_url( $view = '' ) {
	$url = wc_get_account_endpoint_url( 'auctions' );

	if ( $view ) {
		$url = add_query_arg( 'view', sanitize_key( $view ), $url );
	}

	return $url;
}

/**
 * Get the available My Account auction views.
 *
 * @since 1.0.0
 * @return array Array of view labels keyed by view slug.
 */
function bafw_get_account_auction_views() {
	$views = array(
		'bids'    => __( 'My bids', 'bidra-auctions-for-woocommerce' ),
		'winning' => __( 'Winning', 'bidra-auctions-for-woocommerce' ),
		'won'     => __( 'Won', 'bidra-auctions-for-woocommerce' ),
	);

	if ( bafw_is_watchlist_enabled() ) {
		$views['watchlist'] = __( 'Watchlist', 'bidra-auctions-for-woocommerce' );
	}

	/**
	 * Filters the My Account auction views.
	 *
	 * @since 1.0.0
	 * @param array $views Array of view labels keyed by view slug.
	 */
	return apply_filters( 'bafw_account_auction_views', $views );
}

/**
 * Format a number of seconds as a human readable duration.
 *
 * @param int $seconds Number of seconds.
 *
 * @since 1.0.0
 * @return string Human readable duration.
 */
function bafw_format_duration( $seconds ) {
	$seconds = absint( $seconds );

	if ( $seconds < 1 ) {
		return __( 'Ended', 'bidra-auctions-for-woocommerce' );
	}

	$days    = (int) floor( $seconds / DAY_IN_SECONDS );
	$hours   = (int) floor( ( $seconds % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
	$minutes = (int) floor( ( $seconds % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
	$parts   = array();

	if ( $days ) {
		/* translators: %s: number of days. */
		$parts[] = sprintf( _n( '%s day', '%s days', $days, 'bidra-auctions-for-woocommerce' ), number_format_i18n( $days ) );
	}

	if ( $hours ) {
		/* translators: %s: number of hours. */
		$parts[] = sprintf( _n( '%s hour', '%s hours', $hours, 'bidra-auctions-for-woocommerce' ), number_format_i18n( $hours ) );
	}

	if ( $minutes && ! $days ) {
		/* translators: %s: number of minutes. */
		$parts[] = sprintf( _n( '%s minute', '%s minutes', $minutes, 'bidra-auctions-for-woocommerce' ), number_format_i18n( $minutes ) );
	}

	if ( empty( $parts ) ) {
		/* translators: %s: number of seconds. */
		$parts[] = sprintf( _n( '%s second', '%s seconds', $seconds, 'bidra-auctions-for-woocommerce' ), number_format_i18n( $seconds ) );
	}

	return implode( ' ', $parts );
}

/**
 * Convert a site-local date string into a Unix timestamp.
 *
 * Auction dates and bid dates are stored in the site timezone. They must not be passed
 * to wc_string_to_timestamp() or strtotime(), which read the string as UTC and would
 * shift every date by the site's UTC offset.
 *
 * @param string $date Date in `Y-m-d H:i:s` format, site local time.
 *
 * @since 1.0.1
 * @return int Unix timestamp, or 0 when the date is empty or invalid.
 */
function bafw_local_to_timestamp( $date ) {
	if ( empty( $date ) ) {
		return 0;
	}

	try {
		$datetime = new DateTimeImmutable( (string) $date, wp_timezone() );
	} catch ( Exception $e ) {
		return 0;
	}

	return $datetime->getTimestamp();
}

/**
 * Format a date for display in the auction UI.
 *
 * @param string $date Date string in `Y-m-d H:i:s` format, site local time.
 *
 * @since 1.0.0
 * @return string Formatted date, or an empty string when the date is invalid.
 */
function bafw_format_date( $date ) {
	if ( empty( $date ) ) {
		return '';
	}

	$timestamp = bafw_local_to_timestamp( $date );

	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( wc_date_format() . ' ' . wc_time_format(), $timestamp );
}

/**
 * Locate and load one of the plugin templates.
 *
 * Themes may override any template by copying it to
 * `yourtheme/woocommerce/<template-name>`.
 *
 * @param string $template_name Template file name, relative to the templates directory.
 * @param array  $args          Optional. Variables to extract into the template. Default empty array.
 *
 * @since 1.0.0
 * @return void
 */
function bafw_get_template( $template_name, $args = array() ) {
	wc_get_template( $template_name, $args, 'woocommerce', BAFW_PATH . 'templates/' );
}

/**
 * Get the rendered markup of one of the plugin templates.
 *
 * @param string $template_name Template file name, relative to the templates directory.
 * @param array  $args          Optional. Variables to extract into the template. Default empty array.
 *
 * @since 1.0.0
 * @return string Rendered template markup.
 */
function bafw_get_template_html( $template_name, $args = array() ) {
	ob_start();
	bafw_get_template( $template_name, $args );

	return ob_get_clean();
}
