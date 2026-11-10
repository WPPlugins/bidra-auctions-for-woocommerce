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

/**
 * Format an amount as price HTML in the store currency.
 *
 * Use this instead of calling `wc_price()` directly, so every auction amount follows the
 * WooCommerce currency settings (symbol, symbol position, separators and decimals) and
 * can be adjusted in one place.
 *
 * Amounts are stored in the store's base currency. By default the amount is passed through
 * `bafw_display_amount()` so a currency switcher can show it in the visitor's currency.
 * Pass `'convert' => false` where the base currency must be shown: emails (they are not
 * read in the visitor's session) and admin screens.
 *
 * @param float $amount Amount to format, in the base currency.
 * @param array $args   Optional. Arguments passed to `wc_price()`, plus `convert` (bool, whether to
 *                      convert to the display currency, default true) and `auction` (the auction
 *                      the amount belongs to, passed to the filters).
 *
 * @since 1.1.0
 * @return string Price HTML.
 */
function bafw_price( $amount, $args = array() ) {
	$args    = (array) $args;
	$convert = ! isset( $args['convert'] ) || $args['convert'];
	$auction = isset( $args['auction'] ) ? $args['auction'] : null;

	unset( $args['convert'], $args['auction'] );

	if ( $convert ) {
		$amount = bafw_display_amount( $amount, $auction );
	} else {
		// A currency switcher may have changed the symbol, decimals or format for this
		// request; an unconverted amount must keep the base currency's format.
		$args = array_merge( bafw_get_base_price_args(), $args );
	}

	/**
	 * Filters the arguments used to format an auction amount.
	 *
	 * @since 1.1.0
	 * @param array $args    Arguments passed to `wc_price()`.
	 * @param float $amount  Amount being formatted (already converted when `$convert` is true).
	 * @param bool  $convert Whether the amount was converted to the display currency.
	 */
	$args = apply_filters( 'bafw_price_args', $args, $amount, $convert );

	return wc_price( (float) $amount, $args );
}

/**
 * Get the store's base currency code.
 *
 * This is the currency every bid, price and report is stored in, regardless of the
 * currency a visitor has switched to.
 *
 * @since 1.1.0
 * @return string Currency code, e.g. `USD`.
 */
function bafw_get_base_currency() {
	/**
	 * Filters the base currency auction amounts are stored in.
	 *
	 * @since 1.1.0
	 * @param string $currency Currency code.
	 */
	return (string) apply_filters( 'bafw_base_currency', get_option( 'woocommerce_currency', 'USD' ) );
}

/**
 * Get `wc_price()` arguments for the base currency, read from the raw store settings.
 *
 * Currency switchers filter `woocommerce_currency`, `wc_get_price_decimals` and
 * `woocommerce_price_format` for the visitor's currency. These arguments ignore those
 * filters so base-currency amounts always show with the store's own settings.
 *
 * @since 1.1.0
 * @return array `wc_price()` arguments.
 */
function bafw_get_base_price_args() {
	$formats = array(
		'left'        => '%1$s%2$s',
		'right'       => '%2$s%1$s',
		'left_space'  => '%1$s&nbsp;%2$s',
		'right_space' => '%2$s&nbsp;%1$s',
	);
	$pos     = get_option( 'woocommerce_currency_pos', 'left' );

	$args = array(
		'currency'           => bafw_get_base_currency(),
		'decimals'           => bafw_get_base_price_decimals(),
		'decimal_separator'  => stripslashes( (string) get_option( 'woocommerce_price_decimal_sep', '.' ) ),
		'thousand_separator' => stripslashes( (string) get_option( 'woocommerce_price_thousand_sep', ',' ) ),
		'price_format'       => isset( $formats[ $pos ] ) ? $formats[ $pos ] : $formats['left'],
	);

	/**
	 * Filters the `wc_price()` arguments used for base-currency amounts.
	 *
	 * @since 1.1.0
	 * @param array $args `wc_price()` arguments.
	 */
	return (array) apply_filters( 'bafw_base_price_args', $args );
}

/**
 * Convert a base-currency amount to the currency shown to the current visitor.
 *
 * Without a currency switcher this returns the amount unchanged.
 *
 * @param float               $amount  Amount in the base currency.
 * @param AuctionProduct|null $auction Optional. Auction the amount belongs to.
 *
 * @since 1.1.0
 * @return float Amount in the display currency.
 */
function bafw_display_amount( $amount, $auction = null ) {
	/**
	 * Filters an auction amount for display, converting it from the base currency to the
	 * visitor's currency. Currency switcher integrations hook in here.
	 *
	 * @since 1.1.0
	 * @param float               $amount  Amount in the base currency.
	 * @param AuctionProduct|null $auction Auction the amount belongs to, when known.
	 */
	return (float) apply_filters( 'bafw_display_amount', (float) $amount, $auction );
}

/**
 * Convert an amount entered by the visitor back to the base currency.
 *
 * Without a currency switcher this returns the amount unchanged.
 *
 * @param float               $amount  Amount in the visitor's currency.
 * @param AuctionProduct|null $auction Optional. Auction the amount belongs to.
 *
 * @since 1.1.0
 * @return float Amount in the base currency.
 */
function bafw_input_amount( $amount, $auction = null ) {
	/**
	 * Filters an amount entered by a bidder, converting it from the visitor's currency to the
	 * base currency. Currency switcher integrations hook in here.
	 *
	 * @since 1.1.0
	 * @param float               $amount  Amount in the visitor's currency.
	 * @param AuctionProduct|null $auction Auction the amount belongs to, when known.
	 */
	return (float) apply_filters( 'bafw_input_amount', (float) $amount, $auction );
}

/**
 * Read a bid amount from the current request and convert it to the base currency.
 *
 * When a currency switcher is active, the bidder types an amount in their own currency.
 * The amount is converted back to the base currency. If the bidder entered at least the
 * minimum bid as it was shown to them, the bid is accepted at the true minimum, so
 * conversion rounding can never reject a bid that matches the displayed minimum.
 *
 * @param AuctionProduct|null $auction Auction being bid on.
 * @param string              $key     Optional. Request field. Default `bafw_bid_value`.
 *
 * @since 1.1.0
 * @return string Bid amount in the base currency as a decimal string, or '' when missing.
 */
function bafw_get_posted_bid_amount( $auction, $key = 'bafw_bid_value' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified by the bid handlers.
	if ( ! isset( $_POST[ $key ] ) || '' === $_POST[ $key ] ) {
		return '';
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified by the bid handlers.
	$entered = (float) wc_format_decimal( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
	$amount  = bafw_input_amount( $entered, $auction );

	if ( $auction && abs( $amount - $entered ) > 0.000001 ) {
		$minimum         = (float) $auction->get_minimum_bid();
		$shown_minimum   = round( bafw_display_amount( $minimum, $auction ), wc_get_price_decimals() );
		$entered_rounded = round( $entered, wc_get_price_decimals() );

		if ( $amount < $minimum && $entered_rounded >= $shown_minimum ) {
			$amount = $minimum;
		}
	}

	// Round to the base currency's decimals: the converted amount is what gets stored.
	return wc_format_decimal( $amount, bafw_get_base_price_decimals() );
}

/**
 * Format an amount as plain text in the store currency.
 *
 * `wc_price()` returns markup with HTML entities for the currency symbol and spaces
 * (for example `&#2547;&nbsp;` or `&euro;`). Stripping the tags alone leaves those entities,
 * which then show up literally in plain-text emails, email subjects and JavaScript
 * `textContent`. This returns real characters instead. Escape the result for its context.
 *
 * @param float $amount Amount to format.
 * @param array $args   Optional. Arguments passed to `wc_price()`.
 *
 * @since 1.1.0
 * @return string Formatted price without markup or entities.
 */
function bafw_price_text( $amount, $args = array() ) {
	$text = html_entity_decode( wp_strip_all_tags( bafw_price( $amount, $args ) ), ENT_QUOTES, 'UTF-8' );

	// Some currency symbols carry a trailing non-breaking space; trim it from both ends but
	// keep the one between the amount and the symbol so they never wrap apart.
	return (string) preg_replace( '/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $text );
}

/**
 * Get a currency symbol as plain text, without HTML entities or surrounding spaces.
 *
 * `get_woocommerce_currency_symbol()` returns entities (and, for some currencies, a trailing
 * `&nbsp;`), which shows as stray spaces in labels such as "Start price (৳ )".
 *
 * @param string $currency Optional. Currency code. Defaults to the current WooCommerce currency.
 *
 * @since 1.1.0
 * @return string Currency symbol.
 */
function bafw_get_currency_symbol( $currency = '' ) {
	$symbol = html_entity_decode( get_woocommerce_currency_symbol( $currency ), ENT_QUOTES, 'UTF-8' );

	return (string) preg_replace( '/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $symbol );
}

/**
 * Get the number of decimals of the base currency.
 *
 * Use this, not `wc_get_price_decimals()`, for any calculation on stored (base-currency)
 * amounts: currency switchers filter `wc_get_price_decimals()` to the visitor's currency,
 * which would round bids and minimums with the wrong precision (for example to whole yen).
 *
 * @since 1.1.0
 * @return int Number of decimals.
 */
function bafw_get_base_price_decimals() {
	/**
	 * Filters the number of decimals of the base currency.
	 *
	 * @since 1.1.0
	 * @param int $decimals Number of decimals.
	 */
	return absint( apply_filters( 'bafw_base_price_decimals', get_option( 'woocommerce_price_num_decimals', 2 ) ) );
}

/**
 * Get the user who sells an auction.
 *
 * Defaults to the product author. Marketplace integrations can map it to the store owner.
 *
 * @param AuctionProduct|int $auction Auction product or ID.
 *
 * @since 1.2.0
 * @return int Seller user ID, or 0 when unknown.
 */
function bafw_get_auction_seller_id( $auction ) {
	$auction_id = is_object( $auction ) ? $auction->get_id() : absint( $auction );
	$seller_id  = $auction_id ? absint( get_post_field( 'post_author', $auction_id ) ) : 0;

	/**
	 * Filters the user who sells an auction.
	 *
	 * @since 1.2.0
	 * @param int $seller_id  Seller user ID.
	 * @param int $auction_id Auction product ID.
	 */
	return absint( apply_filters( 'bafw_auction_seller_id', $seller_id, $auction_id ) );
}

/**
 * Get the marketplace vendor who sells an auction.
 *
 * Returns 0 for auctions sold by the store itself, or when no marketplace plugin is active.
 *
 * @param AuctionProduct|int $auction Auction product or ID.
 *
 * @since 1.2.0
 * @return int Vendor user ID, or 0.
 */
function bafw_get_auction_vendor_id( $auction ) {
	$auction_id = is_object( $auction ) ? $auction->get_id() : absint( $auction );

	/**
	 * Filters the marketplace vendor who sells an auction. Marketplace integrations
	 * (Dokan, WCFM Marketplace) return the vendor's user ID.
	 *
	 * @since 1.2.0
	 * @param int $vendor_id  Vendor user ID. Default 0.
	 * @param int $auction_id Auction product ID.
	 */
	return absint( apply_filters( 'bafw_auction_vendor_id', 0, $auction_id ) );
}

/**
 * Whether a multivendor marketplace plugin with Bidra support is active.
 *
 * @since 1.2.0
 * @return bool True when a marketplace integration is loaded.
 */
function bafw_is_marketplace_active() {
	/**
	 * Filters whether a multivendor marketplace integration is active.
	 *
	 * @since 1.2.0
	 * @param bool $active Whether a marketplace is active. Default false.
	 */
	return (bool) apply_filters( 'bafw_marketplace_active', false );
}
