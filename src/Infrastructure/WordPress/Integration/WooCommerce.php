<?php

namespace Alimuzzaman\HtmlSocialShareButtons\Infrastructure\WordPress\Integration;

/**
 * What the plugin asks WooCommerce about the current page.
 */
final class WooCommerce {
	private function __construct() {
	}

	public static function isActive() {
		return class_exists( 'WooCommerce', false );
	}

	public static function isProduct() {
		return function_exists( 'is_product' ) && is_product();
	}

	/**
	 * The cart, checkout and account pages. The page after an order is a checkout page, unless
	 * another plugin has its own. Its address holds the key that opens the order.
	 */
	public static function isCustomerPage() {
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return true;
		}
		// With a cart in the footer, or the cart page among the results, WooCommerce calls a list of posts the cart too.
		if ( is_archive() || is_search() ) {
			return false;
		}
		foreach ( array( 'is_cart', 'is_checkout', 'is_account_page' ) as $isPage ) {
			if ( function_exists( $isPage ) && $isPage() ) {
				return true;
			}
		}

		return false;
	}
}
