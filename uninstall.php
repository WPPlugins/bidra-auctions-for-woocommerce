<?php
/**
 * Uninstalling Bidra Auctions for WooCommerce.
 *
 * Data is only removed when the store owner has explicitly opted in through
 * WooCommerce → Auctions → Settings → Remove data on uninstall.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'bafw_delete_data_on_uninstall' ) ) {
	return;
}

global $wpdb;

// Remove the bids table.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'bafw_bids' ) );

// Remove the plugin options.
$bafw_options = array(
	'bafw_version',
	'bafw_db_version',
	'bafw_flash_notices',
	'bafw_auction_page_id',
	'bafw_show_finished',
	'bafw_show_future',
	'bafw_hide_from_shop',
	'bafw_watchlist_enabled',
	'bafw_max_bid_amount',
	'bafw_allow_buy_now_after_bid',
	'bafw_current_bidder_can_bid',
	'bafw_mask_bidder_names',
	'bafw_countdown_in_loop',
	'bafw_ajax_refresh_enabled',
	'bafw_ajax_refresh_interval',
	'bafw_delete_data_on_uninstall',
);

foreach ( $bafw_options as $bafw_option ) {
	delete_option( $bafw_option );
}

// Remove any bid locks left behind by a request that died mid bid.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'bafw\_bid\_lock\_%'" );

// Remove the admin notice state.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'bafw\_notice\_%'" );
delete_transient( 'bafw_notices_last_cleanup' );

// Remove the auction product meta.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\_bafw\_%'" );

// Remove the auction visibility terms.
$bafw_terms = get_terms(
	array(
		'taxonomy'   => 'auction_visibility',
		'hide_empty' => false,
		'fields'     => 'ids',
	)
);

if ( ! is_wp_error( $bafw_terms ) ) {
	foreach ( $bafw_terms as $bafw_term_id ) {
		wp_delete_term( $bafw_term_id, 'auction_visibility' );
	}
}

// Remove the scheduled auction checker.
wp_clear_scheduled_hook( 'bafw_check_auctions' );
