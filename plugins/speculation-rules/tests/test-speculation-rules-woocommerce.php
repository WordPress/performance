<?php
/**
 * Tests for the WooCommerce exclusions in Speculative Loading.
 *
 * @package speculation-rules
 */

class Test_Speculation_Rules_WooCommerce extends WP_UnitTestCase {

	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once __DIR__ . '/data/woocommerce-functions.php';
	}

	public function tear_down(): void {
		unset( $GLOBALS['plsr_test_wc_pages'] );
		parent::tear_down();
	}

	/**
	 * @return array<string, array{ pages: array<string, string>, expected: string[] }>
	 */
	public function data_provider_woocommerce_pages(): array {
		return array(
			'pretty_permalinks' => array(
				'pages'    => array(
					'cart'     => '/cart/',
					'checkout' => '/checkout/',
				),
				'expected' => array( '/cart/', '/cart/*', '/checkout/', '/checkout/*' ),
			),
			'no_trailing_slash' => array(
				'pages'    => array( 'cart' => '/cart' ),
				'expected' => array( '/cart', '/cart/*' ),
			),
			'front_page'        => array(
				'pages'    => array( 'checkout' => '/' ),
				'expected' => array( '/' ),
			),
			'plain_permalinks'  => array(
				'pages'    => array( 'cart' => '/?page_id=8' ),
				'expected' => array(),
			),
			'no_pages_assigned' => array(
				'pages'    => array(),
				'expected' => array(),
			),
		);
	}

	/**
	 * @covers ::plsr_exclude_woocommerce_paths
	 *
	 * @dataProvider data_provider_woocommerce_pages
	 *
	 * @param array<string, string> $pages    Page paths, relative to the home URL.
	 * @param string[]              $expected Expected exclude paths, relative to the home path.
	 */
	public function test_plsr_exclude_woocommerce_paths( array $pages, array $expected ): void {
		$GLOBALS['plsr_test_wc_pages'] = array_map( 'home_url', $pages );
		$home_path                     = untrailingslashit( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ) );

		$this->assertSame(
			array_map(
				static function ( string $path ) use ( $home_path ): string {
					return $home_path . $path;
				},
				$expected
			),
			plsr_exclude_woocommerce_paths( array() )
		);
	}

	/**
	 * @covers ::plsr_exclude_woocommerce_paths
	 */
	public function test_plsr_exclude_woocommerce_paths_with_invalid_input(): void {
		$this->assertSame( array(), plsr_exclude_woocommerce_paths( null ) );
	}

	/**
	 * @covers ::plsr_exclude_woocommerce_paths
	 */
	public function test_plsr_exclude_woocommerce_paths_with_url_lacking_path(): void {
		$GLOBALS['plsr_test_wc_pages'] = array( 'cart' => 'https://example.com' );
		$this->assertSame( array(), plsr_exclude_woocommerce_paths( array() ) );
	}

	/**
	 * @covers ::plsr_exclude_woocommerce_paths
	 */
	public function test_plsr_exclude_woocommerce_paths_is_hooked(): void {
		$this->assertSame( 10, has_filter( 'plsr_speculation_rules_href_exclude_paths', 'plsr_exclude_woocommerce_paths' ) );
	}
}
