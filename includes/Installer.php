<?php

namespace BidraAuctionsForWooCommerce;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Handles installation, database schema and version upgrades.
 *
 * @since 1.0.0
 * @package BidraAuctionsForWooCommerce
 */
class Installer {

	/**
	 * Current database schema version.
	 *
	 * Bump this whenever the schema changes and add the matching routine to
	 * {@see Installer::$db_updates}.
	 *
	 * @var string
	 * @since 1.0.0
	 */
	const DB_VERSION = '1.3.0';

	/**
	 * Database update callbacks keyed by the version that introduces them.
	 *
	 * @var array
	 * @since 1.0.0
	 */
	private static $db_updates = array();

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Runs after WooCommerce and the plugin have registered their taxonomies on `init`.
		add_action( 'init', array( __CLASS__, 'check_version' ), 10 );
	}

	/**
	 * Run the installer when the stored version does not match the current one.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function check_version() {
		if ( defined( 'IFRAME_REQUEST' ) && IFRAME_REQUEST ) {
			return;
		}

		if ( version_compare( get_option( 'bafw_version', '0' ), BAFW_VERSION, '<' ) ) {
			self::install();
		}
	}

	/**
	 * Install the plugin.
	 *
	 * Creates the database tables, the default options and the required taxonomy terms.
	 * The routine is guarded by a transient so that it cannot run twice concurrently.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public static function install() {
		if ( ! is_blog_installed() ) {
			return;
		}

		if ( 'yes' === get_transient( 'bafw_installing' ) ) {
			return;
		}

		set_transient( 'bafw_installing', 'yes', MINUTE_IN_SECONDS * 10 );

		// Only a first-time install is offered the setup wizard; upgrades never are.
		if ( false === get_option( 'bafw_db_version', false ) && false === get_option( 'bafw_auction_page_id', false ) ) {
			set_transient( 'bafw_setup_redirect', 'yes', MINUTE_IN_SECONDS * 10 );
		}

		self::create_tables();
		self::create_options();
		self::create_terms();
		self::maybe_update_db_version();

		update_option( 'bafw_version', BAFW_VERSION );

		delete_transient( 'bafw_installing' );

		/**
		 * Fires once the plugin has finished installing or upgrading.
		 *
		 * @since 1.0.0
		 */
		do_action( 'bafw_installed' );
	}

	/**
	 * Get the fully qualified name of the bids table.
	 *
	 * @since 1.0.0
	 * @return string Table name.
	 */
	public static function get_bids_table() {
		global $wpdb;

		return $wpdb->prefix . 'bafw_bids';
	}

	/**
	 * Create the plugin database tables.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$wpdb->hide_errors();

		$collate = $wpdb->has_cap( 'collation' ) ? $wpdb->get_charset_collate() : '';
		$table   = self::get_bids_table();

		$schema = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			auction_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			bid decimal(26,8) NOT NULL DEFAULT 0,
			is_proxy tinyint(1) NOT NULL DEFAULT 0,
			listing int(10) unsigned NOT NULL DEFAULT 0,
			date_created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY auction_id (auction_id),
			KEY auction_listing (auction_id,listing),
			KEY user_id (user_id),
			KEY date_created (date_created)
		) {$collate};";

		dbDelta( $schema );
	}

	/**
	 * Create the default plugin options.
	 *
	 * Existing values are never overwritten because `add_option()` is a no-op when the
	 * option already exists.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function create_options() {
		$defaults = array(
			'bafw_auction_page_id'          => '',
			'bafw_show_finished'            => 'no',
			'bafw_show_future'              => 'yes',
			'bafw_hide_from_shop'           => 'no',
			'bafw_watchlist_enabled'        => 'yes',
			'bafw_max_bid_amount'           => '',
			'bafw_allow_buy_now_after_bid'  => 'yes',
			'bafw_current_bidder_can_bid'   => 'no',
			'bafw_mask_bidder_names'        => 'no',
			'bafw_countdown_in_loop'        => 'yes',
			'bafw_ajax_refresh_enabled'     => 'yes',
			'bafw_ajax_refresh_interval'    => '10',
			'bafw_delete_data_on_uninstall' => 'no',
			'bafw_quick_bids_enabled'       => 'yes',
			'bafw_bid_confirmation'         => 'yes',
			'bafw_terms_page_id'            => '',
			'bafw_show_watchers_count'      => 'no',
			'bafw_local_time_enabled'       => 'yes',
			'bafw_loop_badges'              => array_keys( bafw_get_badge_types() ),
			'bafw_ending_soon_minutes'      => '60',
		);

		foreach ( $defaults as $option => $value ) {
			add_option( $option, $value );
		}
	}

	/**
	 * Create the taxonomy terms the plugin relies on.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function create_terms() {
		$taxonomies = array(
			'product_type'       => array( 'auction' ),
			'auction_visibility' => array( 'finished', 'sold', 'buy-now', 'future' ),
		);

		foreach ( $taxonomies as $taxonomy => $terms ) {
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				if ( ! get_term_by( 'slug', $term, $taxonomy ) ) {
					wp_insert_term( $term, $taxonomy );
				}
			}
		}
	}

	/**
	 * Run any pending database update routines.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private static function maybe_update_db_version() {
		$current = get_option( 'bafw_db_version', null );

		// A fresh install already has the latest schema.
		if ( is_null( $current ) ) {
			update_option( 'bafw_db_version', self::DB_VERSION );

			return;
		}

		foreach ( self::$db_updates as $version => $callbacks ) {
			if ( version_compare( $current, $version, '>=' ) ) {
				continue;
			}

			foreach ( $callbacks as $callback ) {
				if ( is_callable( $callback ) ) {
					call_user_func( $callback );
				}
			}
		}

		update_option( 'bafw_db_version', self::DB_VERSION );
	}
}
