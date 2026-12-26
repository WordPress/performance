<?php
/**
 * Support for WordPress Core API for Speculative Loading.
 *
 * @package speculation-rules
 * @since 1.5.0
 */

declare( strict_types = 1 );

// @codeCoverageIgnoreStart
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
// @codeCoverageIgnoreEnd

/**
 * Filters the WordPress Core speculation rules configuration to use the settings configured in the plugin.
 *
 * By default, this will override the Core implementation to use moderate prerender instead of conservative prefetch.
 *
 * @since 1.5.0
 *
 * @param array<string, string>|null|mixed $config Associative array with 'mode' and 'eagerness' keys, or `null`.
 * @return array<string, string>|null Filtered $config.
 */
function plsr_filter_speculation_rules_configuration( $config ): ?array {
	if ( ! is_array( $config ) ) {
		// Because plugins do bad things.
		$config = null;
	}

	if ( plsr_is_speculative_loading_enabled() ) {
		$option = plsr_get_stored_setting_value();
		$config = array(
			'mode'      => $option['mode'],
			'eagerness' => $option['eagerness'],
		);
	}

	return $config;
}

/**
 * Filters the WordPress Core speculation rules paths for which speculative loading should be disabled.
 *
 * This is present for backward compatibility so that usage of the plugin-specific filter does not break.
 *
 * @since 1.5.0
 *
 * @param string[]|mixed $href_exclude_paths Additional path patterns to disable speculative loading for.
 * @param string         $mode               Mode used to apply speculative loading. Either 'prefetch' or 'prerender'.
 * @return string[] Filtered $href_exclude_paths.
 */
function plsr_filter_speculation_rules_exclude_paths( $href_exclude_paths, string $mode ): array {
	if ( ! is_array( $href_exclude_paths ) ) {
		$href_exclude_paths = (bool) $href_exclude_paths ? (array) $href_exclude_paths : array();
	}

	/**
	 * Filters the paths for which speculative prerendering should be disabled.
	 *
	 * All paths should start in a forward slash, relative to the root document. The `*` can be used as a wildcard.
	 *
	 * If the WordPress site is in a subdirectory, the exclude paths will automatically be prefixed as necessary.
	 *
	 * @since 1.0.0
	 * @since 1.1.0 The $mode parameter was added.
	 *
	 * @param string[] $href_exclude_paths Additional paths to disable speculative prerendering for. The base exclude paths,
	 *                                     such as for wp-admin, cannot be removed.
	 * @param string   $mode               Mode used to apply speculative prerendering. Either 'prefetch' or 'prerender'.
	 */
	return (array) apply_filters( 'plsr_speculation_rules_href_exclude_paths', $href_exclude_paths, $mode );
}

/**
 * Excludes the WooCommerce cart and checkout pages from speculative loading.
 *
 * Their contents depend on the current cart and customer, so a page which was speculatively loaded before either one
 * changed would be shown outdated.
 *
 * @since n.e.x.t
 * @access private
 *
 * @param string[]|mixed $href_exclude_paths Paths for which speculative loading is disabled.
 * @return mixed[] Paths for which speculative loading is disabled.
 */
function plsr_exclude_woocommerce_paths( $href_exclude_paths ): array {
	if ( ! is_array( $href_exclude_paths ) ) {
		$href_exclude_paths = array();
	}

	if ( ! function_exists( 'wc_get_page_id' ) || ! function_exists( 'wc_get_cart_url' ) || ! function_exists( 'wc_get_checkout_url' ) ) {
		return $href_exclude_paths;
	}

	$home_path = trailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );
	$page_urls = array(
		'cart'     => wc_get_cart_url(),
		'checkout' => wc_get_checkout_url(),
	);
	foreach ( $page_urls as $page => $url ) {
		// Without an assigned page, or with plain permalinks, there is no path which identifies only this page.
		if ( wc_get_page_id( $page ) <= 0 || null !== wp_parse_url( $url, PHP_URL_QUERY ) ) {
			continue;
		}

		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( '' === $path ) {
			continue;
		}
		$href_exclude_paths[] = $path;

		// Also exclude sub-pages such as checkout endpoints, unless the page is the front page.
		if ( trailingslashit( $path ) !== $home_path ) {
			$href_exclude_paths[] = trailingslashit( $path ) . '*';
		}
	}

	return $href_exclude_paths;
}
