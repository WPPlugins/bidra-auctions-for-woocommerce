<?php
/**
 * Plugin Name:       Bidra Auctions for WooCommerce
 * Plugin URI:        https://beautifulplugins.com/plugins/bidra-auctions-for-woocommerce-pro/
 * Description:       Bidra Auctions for WooCommerce is a plugin that allows you to create and manage auctions on your WooCommerce store. With this plugin, you can easily set up auction products, manage bids, and provide a seamless auction experience for your customers.
 * Version:           1.3.5
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            BeautifulPlugins
 * Author URI:        https://beautifulplugins.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bidra-auctions-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 * Requires Plugins:  woocommerce
 *
 * @package BidraAuctionsForWooCommerce
 *
 * Bidra Auctions for WooCommerce is free software; you can redistribute it and/or modify it
 * under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 */

use BidraAuctionsForWooCommerce\Plugin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// Autoload optimized classes.
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Get the plugin instance.
 *
 * @since 1.0.0
 * @return Plugin The plugin instance.
 */
function bidra_auctions_for_woocommerce() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Prefixed with the full plugin slug.
	return Plugin::create( __FILE__, '1.3.5' );
}

// Initialize the plugin.
bidra_auctions_for_woocommerce();
