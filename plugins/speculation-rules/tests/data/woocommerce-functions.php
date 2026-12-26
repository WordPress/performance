<?php
/**
 * Minimal stand-ins for the WooCommerce functions used by Speculative Loading.
 *
 * With no pages set in the global, they behave as if no cart or checkout page is assigned.
 *
 * @package speculation-rules
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- These mimic WooCommerce.

if ( ! function_exists( 'wc_get_page_id' ) ) {
	function wc_get_page_id( string $page ): int {
		return isset( $GLOBALS['plsr_test_wc_pages'][ $page ] ) ? 1 : -1;
	}

	function wc_get_cart_url(): string {
		return $GLOBALS['plsr_test_wc_pages']['cart'] ?? home_url( '/' );
	}

	function wc_get_checkout_url(): string {
		return $GLOBALS['plsr_test_wc_pages']['checkout'] ?? home_url( '/' );
	}
}
