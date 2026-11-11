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
		'active' => __( 'Active bids', 'bidra-auctions-for-woocommerce' ),
		'won'    => __( 'Won', 'bidra-auctions-for-woocommerce' ),
	);

	if ( bafw_is_watchlist_enabled() ) {
		$views['watchlist'] = __( 'Watchlist', 'bidra-auctions-for-woocommerce' );
	}

	$views['lost'] = __( 'Lost', 'bidra-auctions-for-woocommerce' );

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

/**
 * Get the badge types that can be shown on auctions in product lists.
 *
 * @since 1.3.0
 * @return array Badge labels keyed by badge slug.
 */
function bafw_get_badge_types() {
	/**
	 * Filters the auction badge types.
	 *
	 * @since 1.3.0
	 * @param array $types Badge labels keyed by badge slug.
	 */
	return (array) apply_filters(
		'bafw_badge_types',
		array(
			'live'        => __( 'Live', 'bidra-auctions-for-woocommerce' ),
			'starts_soon' => __( 'Starts soon', 'bidra-auctions-for-woocommerce' ),
			'ending_soon' => __( 'Ending soon', 'bidra-auctions-for-woocommerce' ),
			'ended'       => __( 'Ended', 'bidra-auctions-for-woocommerce' ),
			'sold'        => __( 'Sold', 'bidra-auctions-for-woocommerce' ),
			'no_reserve'  => __( 'No reserve', 'bidra-auctions-for-woocommerce' ),
			'reserve_met' => __( 'Reserve met', 'bidra-auctions-for-woocommerce' ),
		)
	);
}

/**
 * Get the number of seconds before the end at which an auction counts as "ending soon".
 *
 * @since 1.3.0
 * @return int Threshold in seconds. 0 disables the ending-soon state.
 */
function bafw_get_ending_soon_seconds() {
	$seconds = absint( get_option( 'bafw_ending_soon_minutes', 60 ) ) * MINUTE_IN_SECONDS;

	/**
	 * Filters the ending-soon threshold.
	 *
	 * @since 1.3.0
	 * @param int $seconds Threshold in seconds.
	 */
	return absint( apply_filters( 'bafw_ending_soon_seconds', $seconds ) );
}

/**
 * Check whether a running auction is about to end.
 *
 * @param AuctionProduct $auction Auction product object.
 *
 * @since 1.3.0
 * @return bool True when the auction is running and inside the ending-soon threshold.
 */
function bafw_is_ending_soon( $auction ) {
	$threshold = bafw_get_ending_soon_seconds();

	return $threshold > 0 && $auction->is_running() && $auction->get_seconds_remaining() <= $threshold;
}

/**
 * Get the badges to show for an auction in product lists.
 *
 * Only badges enabled in the settings are returned.
 *
 * @param AuctionProduct $auction Auction product object.
 *
 * @since 1.3.0
 * @return array Badge labels keyed by badge slug, in display order.
 */
function bafw_get_auction_badges( $auction ) {
	$types   = bafw_get_badge_types();
	$enabled = get_option( 'bafw_loop_badges', array_keys( $types ) );
	$enabled = is_array( $enabled ) ? $enabled : array();
	$slugs   = array();

	if ( $auction->is_closed() ) {
		$slugs[] = $auction->is_sold() ? 'sold' : 'ended';
	} elseif ( $auction->is_scheduled() ) {
		$slugs[] = 'starts_soon';
	} else {
		$slugs[] = bafw_is_ending_soon( $auction ) && in_array( 'ending_soon', $enabled, true ) ? 'ending_soon' : 'live';

		if ( ! $auction->has_reserve() ) {
			$slugs[] = 'no_reserve';
		} elseif ( $auction->is_reserve_met() ) {
			$slugs[] = 'reserve_met';
		}
	}

	$badges = array();

	foreach ( $slugs as $slug ) {
		if ( isset( $types[ $slug ] ) && in_array( $slug, $enabled, true ) ) {
			$badges[ $slug ] = $types[ $slug ];
		}
	}

	/**
	 * Filters the badges shown for an auction in product lists.
	 *
	 * @since 1.3.0
	 * @param array          $badges  Badge labels keyed by badge slug.
	 * @param AuctionProduct $auction Auction product object.
	 */
	return (array) apply_filters( 'bafw_auction_badges', $badges, $auction );
}

/**
 * Get the labels of the bid statuses shown to a bidder.
 *
 * @since 1.3.0
 * @return array Status labels keyed by status slug.
 */
function bafw_get_bid_status_labels() {
	/**
	 * Filters the bid status labels.
	 *
	 * @since 1.3.0
	 * @param array $labels Status labels keyed by status slug.
	 */
	return (array) apply_filters(
		'bafw_bid_status_labels',
		array(
			'winning' => __( 'You are winning', 'bidra-auctions-for-woocommerce' ),
			'outbid'  => __( 'You have been outbid', 'bidra-auctions-for-woocommerce' ),
			'won'     => __( 'You won', 'bidra-auctions-for-woocommerce' ),
			'lost'    => __( 'Not won', 'bidra-auctions-for-woocommerce' ),
		)
	);
}

/**
 * Get where a user stands in an auction.
 *
 * @param AuctionProduct $auction Auction product object.
 * @param int            $user_id Optional. User ID. Defaults to the current user.
 *
 * @since 1.3.0
 * @return string `winning`, `outbid`, `won`, `lost`, or an empty string when the user has not bid.
 */
function bafw_get_bid_status( $auction, $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	$status  = '';

	if ( $user_id && $auction instanceof AuctionProduct ) {
		if ( $auction->is_closed() ) {
			if ( $auction->is_winner( $user_id ) ) {
				$status = 'won';
			} elseif ( \BidraAuctionsForWooCommerce\Bids::has_user_bid( $auction->get_id(), $user_id ) ) {
				$status = 'lost';
			}
		} elseif ( $auction->get_bid_count() > 0 && $auction->get_current_bidder() === $user_id ) {
			$status = 'winning';
		} elseif ( \BidraAuctionsForWooCommerce\Bids::has_user_bid( $auction->get_id(), $user_id ) ) {
			$status = 'outbid';
		}
	}

	/**
	 * Filters where a user stands in an auction.
	 *
	 * Return an empty string to hide the status (for example while a sealed auction runs),
	 * or a custom slug that has a label in `bafw_bid_status_labels`.
	 *
	 * @since 1.3.0
	 * @param string              $status  Status slug, or an empty string.
	 * @param AuctionProduct|bool $auction Auction product object.
	 * @param int                 $user_id User ID.
	 */
	return (string) apply_filters( 'bafw_bid_status', $status, $auction, $user_id );
}

/**
 * Get the bid status badge markup for a user.
 *
 * The element is always printed for logged-in users, hidden while there is no status, so
 * the live refresh can reveal it when the user is outbid.
 *
 * @param AuctionProduct $auction Auction product object.
 * @param int            $user_id Optional. User ID. Defaults to the current user.
 *
 * @since 1.3.0
 * @return string Badge markup, or an empty string for logged-out visitors.
 */
function bafw_get_bid_status_html( $auction, $user_id = 0 ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

	if ( ! $user_id || ! $auction instanceof AuctionProduct ) {
		return '';
	}

	return bafw_get_template_html(
		'global/auction-bid-status.php',
		array(
			'auction' => $auction,
			'status'  => bafw_get_bid_status( $auction, $user_id ),
			'labels'  => bafw_get_bid_status_labels(),
		)
	);
}

/**
 * Get the quick-bid amounts offered under the bid field.
 *
 * Each amount is a number of increments above (or, for auctions that bid downwards,
 * below) the current bid, starting at the next acceptable bid.
 *
 * @param AuctionProduct $auction Auction product object.
 *
 * @since 1.3.0
 * @return array[] List of quick bids: `value` (amount in the visitor's currency, for the
 *                 field) and `label` (formatted price).
 */
function bafw_get_quick_bids( $auction ) {
	if ( 'yes' !== get_option( 'bafw_quick_bids_enabled', 'yes' ) || ! $auction instanceof AuctionProduct || ! $auction->is_running() ) {
		return array();
	}

	/**
	 * Filters the increment multipliers offered as quick bids.
	 *
	 * The first quick bid is always the next acceptable bid; `2` is one increment further,
	 * and so on.
	 *
	 * @since 1.3.0
	 * @param int[]          $multipliers Increment multipliers. Default 1, 2 and 5.
	 * @param AuctionProduct $auction     Auction product object.
	 */
	$multipliers = (array) apply_filters( 'bafw_quick_bid_multipliers', array( 1, 2, 5 ), $auction );
	$minimum     = (float) $auction->get_minimum_bid();
	$increment   = (float) $auction->get_bid_increment();
	$down        = 'down' === $auction->get_bid_direction();
	$maximum     = bafw_get_max_bid_amount();
	$decimals    = bafw_get_base_price_decimals();
	$quick_bids  = array();

	foreach ( $multipliers as $multiplier ) {
		$steps  = max( 0, absint( $multiplier ) - 1 );
		$amount = round( $down ? $minimum - ( $steps * $increment ) : $minimum + ( $steps * $increment ), $decimals );

		if ( $amount <= 0 || $amount > $maximum ) {
			continue;
		}

		$value = wc_format_decimal( bafw_display_amount( $amount, $auction ), wc_get_price_decimals() );

		$quick_bids[ $value ] = array(
			'value' => $value,
			'label' => bafw_price_text( $amount, array( 'auction' => $auction ) ),
		);
	}

	/**
	 * Filters the quick bids offered for an auction.
	 *
	 * @since 1.3.0
	 * @param array[]        $quick_bids List of quick bids (`value`, `label`).
	 * @param AuctionProduct $auction    Auction product object.
	 */
	return (array) apply_filters( 'bafw_quick_bids', array_values( $quick_bids ), $auction );
}

/**
 * Get the ID of the page that holds the auction terms.
 *
 * @since 1.3.0
 * @return int Page ID, or 0 when bidders are not asked to accept terms.
 */
function bafw_get_terms_page_id() {
	$page_id = absint( get_option( 'bafw_terms_page_id', 0 ) );

	if ( $page_id && 'publish' !== get_post_status( $page_id ) ) {
		$page_id = 0;
	}

	/**
	 * Filters the auction terms page.
	 *
	 * @since 1.3.0
	 * @param int $page_id Page ID, or 0.
	 */
	return absint( apply_filters( 'bafw_terms_page_id', $page_id ) );
}

/**
 * Check whether a user still has to accept the auction terms before bidding.
 *
 * @param int $user_id Optional. User ID. Defaults to the current user.
 *
 * @since 1.3.0
 * @return bool True when the store has auction terms the user has not accepted yet.
 */
function bafw_is_terms_consent_required( $user_id = 0 ) {
	$user_id  = $user_id ? absint( $user_id ) : get_current_user_id();
	$required = bafw_get_terms_page_id() > 0 && $user_id > 0 && ! get_user_meta( $user_id, '_bafw_terms_accepted', true );

	/**
	 * Filters whether a user still has to accept the auction terms.
	 *
	 * @since 1.3.0
	 * @param bool $required Whether consent is required.
	 * @param int  $user_id  User ID.
	 */
	return (bool) apply_filters( 'bafw_is_terms_consent_required', $required, $user_id );
}

/**
 * Record that a user accepted the auction terms.
 *
 * @param int $user_id User ID.
 *
 * @since 1.3.0
 * @return void
 */
function bafw_record_terms_consent( $user_id ) {
	$user_id = absint( $user_id );

	if ( ! $user_id ) {
		return;
	}

	// Stored in UTC together with the page that was accepted.
	update_user_meta( $user_id, '_bafw_terms_accepted', gmdate( 'Y-m-d H:i:s' ) );
	update_user_meta( $user_id, '_bafw_terms_page_id', bafw_get_terms_page_id() );

	/**
	 * Fires after a user accepted the auction terms.
	 *
	 * @since 1.3.0
	 * @param int $user_id User ID.
	 */
	do_action( 'bafw_terms_accepted', $user_id );
}

/**
 * Start a new listing for an auction.
 *
 * The bids of the listing that just ended stay in the bid table as an archive; the
 * auction itself starts again without bids. The caller resets the auction state and
 * saves the product.
 *
 * @param AuctionProduct $auction Auction product object.
 *
 * @since 1.3.0
 * @return int The new listing number.
 */
function bafw_start_new_listing( $auction ) {
	$listing = $auction->get_listing() + 1;

	$auction->update_meta_data( '_bafw_listing', $listing );

	// Bids read the listing straight from post meta, so store it right away.
	update_post_meta( $auction->get_id(), '_bafw_listing', $listing );

	\BidraAuctionsForWooCommerce\Bids::flush_cache();

	/**
	 * Fires when an auction starts a new listing.
	 *
	 * @since 1.3.0
	 * @param AuctionProduct $auction Auction product object.
	 * @param int            $listing The new listing number.
	 */
	do_action( 'bafw_new_listing', $auction, $listing );

	return $listing;
}

/**
 * Get the auction status filters available on the storefront.
 *
 * @since 1.3.0
 * @return array Filter labels keyed by the `auction_status` query value.
 */
function bafw_get_auction_status_filters() {
	/**
	 * Filters the storefront auction status filters.
	 *
	 * @since 1.3.0
	 * @param array $filters Filter labels keyed by the `auction_status` query value.
	 */
	return (array) apply_filters(
		'bafw_auction_status_filters',
		array(
			'live'     => __( 'Live', 'bidra-auctions-for-woocommerce' ),
			'upcoming' => __( 'Upcoming', 'bidra-auctions-for-woocommerce' ),
			'ended'    => __( 'Ended', 'bidra-auctions-for-woocommerce' ),
		)
	);
}

/**
 * Get the auction status requested on the storefront with `?auction_status=`.
 *
 * @since 1.3.0
 * @return string Status slug, or an empty string.
 */
function bafw_get_requested_auction_status() {
	// Reading a catalog filter is a navigation concern, so no nonce is required.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$status = isset( $_GET['auction_status'] ) ? sanitize_key( wp_unslash( $_GET['auction_status'] ) ) : '';

	return array_key_exists( $status, bafw_get_auction_status_filters() ) ? $status : '';
}

/**
 * Convert a site-local date string to an ISO 8601 date with the site's UTC offset.
 *
 * @param string $date Date in `Y-m-d H:i:s` format, site local time.
 *
 * @since 1.3.0
 * @return string ISO 8601 date, or an empty string when the date is invalid.
 */
function bafw_get_iso_date( $date ) {
	$timestamp = bafw_local_to_timestamp( $date );

	return $timestamp ? wp_date( 'c', $timestamp ) : '';
}

/**
 * Get the URL that downloads a calendar (.ics) reminder for an auction.
 *
 * @param AuctionProduct $auction Auction product object.
 *
 * @since 1.3.0
 * @return string Calendar URL, or an empty string when the auction has already ended.
 */
function bafw_get_calendar_url( $auction ) {
	if ( ! $auction instanceof AuctionProduct || $auction->is_closed() || $auction->has_ended() || ! $auction->get_end_date() ) {
		return '';
	}

	return add_query_arg( 'bafw_calendar', $auction->get_id(), home_url( '/' ) );
}

/**
 * Get the settings JavaScript needs to format an amount like `wc_price()` does.
 *
 * Uses the currency shown to the visitor, so it follows a currency switcher.
 *
 * @since 1.3.0
 * @return array Price format settings.
 */
function bafw_get_price_format_settings() {
	return array(
		'symbol'            => bafw_get_currency_symbol(),
		'decimals'          => wc_get_price_decimals(),
		'decimalSeparator'  => wc_get_price_decimal_separator(),
		'thousandSeparator' => wc_get_price_thousand_separator(),
		// %1$s is the symbol and %2$s the amount.
		'format'            => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
	);
}
