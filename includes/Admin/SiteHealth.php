<?php

namespace BidraAuctionsForWooCommerce\Admin;

use BidraAuctionsForWooCommerce\Scheduler;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Adds auction checks to Tools → Site Health.
 *
 * Auctions depend on a few things outside the plugin's control: scheduled events have to
 * run for auctions to open and close on time, the site needs a timezone, and the live bid
 * refresh must reach the server without a cache answering for it.
 *
 * @since 1.3.0
 * @package BidraAuctionsForWooCommerce\Admin
 */
class SiteHealth {

	/**
	 * Constructor.
	 *
	 * @since 1.3.0
	 */
	public function __construct() {
		add_filter( 'site_status_tests', array( $this, 'register_tests' ) );
	}

	/**
	 * Register the tests.
	 *
	 * @param array $tests Site Health tests.
	 *
	 * @since 1.3.0
	 * @return array Site Health tests.
	 */
	public function register_tests( $tests ) {
		$tests['direct']['bafw_scheduler'] = array(
			'label' => __( 'Auction scheduler', 'bidra-auctions-for-woocommerce' ),
			'test'  => array( $this, 'test_scheduler' ),
		);

		$tests['direct']['bafw_timezone'] = array(
			'label' => __( 'Auction timezone', 'bidra-auctions-for-woocommerce' ),
			'test'  => array( $this, 'test_timezone' ),
		);

		$tests['direct']['bafw_auctions_page'] = array(
			'label' => __( 'Auctions page', 'bidra-auctions-for-woocommerce' ),
			'test'  => array( $this, 'test_auctions_page' ),
		);

		$tests['direct']['bafw_live_refresh'] = array(
			'label' => __( 'Auction live updates', 'bidra-auctions-for-woocommerce' ),
			'test'  => array( $this, 'test_live_refresh' ),
		);

		return $tests;
	}

	/**
	 * Build a test result.
	 *
	 * @param string $test        Test ID.
	 * @param string $status      `good`, `recommended` or `critical`.
	 * @param string $label       Result headline.
	 * @param string $description Result description (plain text).
	 * @param string $actions     Optional. Action links (HTML).
	 *
	 * @since 1.3.0
	 * @return array Site Health test result.
	 */
	private function result( $test, $status, $label, $description, $actions = '' ) {
		return array(
			'label'       => $label,
			'status'      => $status,
			'badge'       => array(
				'label' => __( 'Auctions', 'bidra-auctions-for-woocommerce' ),
				'color' => 'good' === $status ? 'blue' : ( 'critical' === $status ? 'red' : 'orange' ),
			),
			'description' => '<p>' . esc_html( $description ) . '</p>',
			'actions'     => $actions,
			'test'        => $test,
		);
	}

	/**
	 * Check that the event which opens and closes auctions is running.
	 *
	 * @since 1.3.0
	 * @return array Site Health test result.
	 */
	public function test_scheduler() {
		$next = wp_next_scheduled( Scheduler::EVENT );

		if ( ! $next ) {
			return $this->result(
				'bafw_scheduler',
				'critical',
				__( 'The auction scheduler is not scheduled', 'bidra-auctions-for-woocommerce' ),
				__( 'The event that opens and closes auctions is missing. It is normally re-created on the next page load. If this message stays, another plugin may be removing scheduled events.', 'bidra-auctions-for-woocommerce' )
			);
		}

		// More than ten minutes late means WP-Cron is not being triggered.
		if ( $next < time() - 10 * MINUTE_IN_SECONDS ) {
			return $this->result(
				'bafw_scheduler',
				'critical',
				__( 'The auction scheduler is running late', 'bidra-auctions-for-woocommerce' ),
				sprintf(
					/* translators: %s: how late the scheduled event is. */
					__( 'The event that opens and closes auctions was due %s ago. Auctions still close when someone views them, but closing emails are late. Make sure WP-Cron runs: if DISABLE_WP_CRON is set, a server cron job must call wp-cron.php every minute.', 'bidra-auctions-for-woocommerce' ),
					human_time_diff( $next, time() )
				)
			);
		}

		if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
			return $this->result(
				'bafw_scheduler',
				'good',
				__( 'The auction scheduler is running from a server cron job', 'bidra-auctions-for-woocommerce' ),
				__( 'WP-Cron is triggered by your server. For auctions to close on the minute, the cron job should call wp-cron.php every minute.', 'bidra-auctions-for-woocommerce' )
			);
		}

		return $this->result(
			'bafw_scheduler',
			'good',
			__( 'The auction scheduler is running', 'bidra-auctions-for-woocommerce' ),
			__( 'Auctions open and close on time. On a site with few visitors, a server cron job that calls wp-cron.php every minute makes this exact.', 'bidra-auctions-for-woocommerce' )
		);
	}

	/**
	 * Check that the site has a named timezone.
	 *
	 * @since 1.3.0
	 * @return array Site Health test result.
	 */
	public function test_timezone() {
		if ( get_option( 'timezone_string' ) ) {
			return $this->result(
				'bafw_timezone',
				'good',
				__( 'Auction dates use a named timezone', 'bidra-auctions-for-woocommerce' ),
				sprintf(
					/* translators: %s: timezone name. */
					__( 'Auction start and end dates are in the %s timezone and follow daylight saving time.', 'bidra-auctions-for-woocommerce' ),
					wp_timezone_string()
				)
			);
		}

		return $this->result(
			'bafw_timezone',
			'recommended',
			__( 'Choose a city as the site timezone', 'bidra-auctions-for-woocommerce' ),
			sprintf(
				/* translators: %s: UTC offset, e.g. +06:00. */
				__( 'The site uses a fixed UTC offset (%s) instead of a city. A fixed offset does not follow daylight saving time, so auction end times can be an hour off for part of the year. Pick a city near you in Settings → General.', 'bidra-auctions-for-woocommerce' ),
				wp_timezone_string()
			),
			'<p><a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Open the general settings', 'bidra-auctions-for-woocommerce' ) . '</a></p>'
		);
	}

	/**
	 * Check that the store has a page that lists its auctions.
	 *
	 * @since 1.3.0
	 * @return array Site Health test result.
	 */
	public function test_auctions_page() {
		$page_id = absint( get_option( 'bafw_auction_page_id' ) );

		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return $this->result(
				'bafw_auctions_page',
				'good',
				__( 'The store has an auctions page', 'bidra-auctions-for-woocommerce' ),
				__( 'Shoppers have one place to browse every auction.', 'bidra-auctions-for-woocommerce' )
			);
		}

		return $this->result(
			'bafw_auctions_page',
			'recommended',
			__( 'Create a page that lists your auctions', 'bidra-auctions-for-woocommerce' ),
			__( 'No published auctions page is selected. A page with the Auction grid block (or the [bafw_auctions] shortcode) gives shoppers one place to browse every auction.', 'bidra-auctions-for-woocommerce' ),
			'<p><a href="' . esc_url( admin_url( 'admin.php?page=' . SetupWizard::PAGE ) ) . '">' . esc_html__( 'Run the setup wizard', 'bidra-auctions-for-woocommerce' ) . '</a></p>'
		);
	}

	/**
	 * Check that the live bid refresh reaches the server and is not cached.
	 *
	 * @since 1.3.0
	 * @return array Site Health test result.
	 */
	public function test_live_refresh() {
		if ( 'yes' !== get_option( 'bafw_ajax_refresh_enabled', 'yes' ) ) {
			return $this->result(
				'bafw_live_refresh',
				'good',
				__( 'Live bid updates are switched off', 'bidra-auctions-for-woocommerce' ),
				__( 'Shoppers see new bids when they reload the page. You can switch live updates on in WooCommerce → Auctions → Settings.', 'bidra-auctions-for-woocommerce' )
			);
		}

		$times = array();

		for ( $i = 0; $i < 2; $i++ ) {
			$response = wp_remote_post(
				admin_url( 'admin-ajax.php' ),
				array(
					'timeout'   => 5,
					'body'      => array( 'action' => 'bafw_ping' ),
					/** This filter is documented in wp-includes/class-wp-http-streams.php */
					'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				)
			);

			if ( is_wp_error( $response ) ) {
				// A site that cannot call itself is reported by WordPress' own loopback test.
				return $this->result(
					'bafw_live_refresh',
					'recommended',
					__( 'Live bid updates could not be checked', 'bidra-auctions-for-woocommerce' ),
					sprintf(
						/* translators: %s: error message. */
						__( 'The site could not send a test request to itself (%s). This does not mean live updates are broken for shoppers, only that this check could not run.', 'bidra-auctions-for-woocommerce' ),
						$response->get_error_message()
					)
				);
			}

			$body = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || empty( $body['success'] ) || empty( $body['data']['time'] ) ) {
				return $this->result(
					'bafw_live_refresh',
					'critical',
					__( 'Live bid updates are blocked', 'bidra-auctions-for-woocommerce' ),
					sprintf(
						/* translators: %d: HTTP status code. */
						__( 'A test request to admin-ajax.php did not get a valid answer (HTTP %d). A security plugin, firewall or server rule may be blocking it. Shoppers will not see new bids until they reload the page.', 'bidra-auctions-for-woocommerce' ),
						(int) wp_remote_retrieve_response_code( $response )
					)
				);
			}

			$times[] = (string) $body['data']['time'];
		}

		// Two requests must get two different answers; the same answer twice came from a cache.
		if ( $times[0] === $times[1] ) {
			return $this->result(
				'bafw_live_refresh',
				'critical',
				__( 'Live bid updates are being cached', 'bidra-auctions-for-woocommerce' ),
				__( 'Two test requests to admin-ajax.php got the same answer, so a page cache or CDN is caching it. Shoppers would see old bids. Exclude /wp-admin/admin-ajax.php (POST requests) from your cache.', 'bidra-auctions-for-woocommerce' )
			);
		}

		return $this->result(
			'bafw_live_refresh',
			'good',
			__( 'Live bid updates reach the server', 'bidra-auctions-for-woocommerce' ),
			__( 'The live refresh endpoint answers and is not cached, so shoppers see new bids without reloading.', 'bidra-auctions-for-woocommerce' )
		);
	}
}
