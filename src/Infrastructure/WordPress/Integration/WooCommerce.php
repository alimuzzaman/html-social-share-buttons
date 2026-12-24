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
		foreach ( array( 'is_cart', 'is_checkout', 'is_order_received_page', 'is_account_page' ) as $isPage ) {
			if ( function_exists( $isPage ) && $isPage() ) {
				return true;
			}
		}

		return false;
	}
}
