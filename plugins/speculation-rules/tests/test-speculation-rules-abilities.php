<?php
/**
 * Tests for Speculative Loading Abilities API registrations.
 *
 * @package speculation-rules
 */

/**
 * Tests for speculation-rules abilities.
 *
 * @package speculation-rules
 */
class Test_Speculation_Rules_Abilities extends WP_UnitTestCase {

	/**
	 * Tests that the shared navigation category and all four Speculative Loading abilities are registered.
	 *
	 * @covers ::plsr_register_ability_category
	 * @covers ::plsr_register_abilities
	 * @covers ::plsr_get_settings_ability_schema_properties
	 */
	public function test_abilities_and_category_are_registered(): void {
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'WordPress Abilities API is not available.' );
		}

		$this->assertTrue( wp_has_ability_category( 'performance-lab-navigation' ), 'Category performance-lab-navigation should be registered.' );

		$expected_abilities = array(
			'speculation-rules/get-settings'       => true,
			'speculation-rules/update-settings'    => false,
			'speculation-rules/get-rules-for-url'  => true,
			'speculation-rules/get-excluded-paths' => true,
		);

		foreach ( $expected_abilities as $ability_name => $expected_readonly ) {
			$ability = wp_get_ability( $ability_name );
			$this->assertInstanceOf( WP_Ability::class, $ability, sprintf( 'Ability %s should be registered.', $ability_name ) );
			$this->assertSame( 'performance-lab-navigation', $ability->get_category(), sprintf( 'Ability %s should use performance-lab-navigation category.', $ability_name ) );

			$meta = $ability->get_meta();
			$this->assertTrue( $meta['show_in_rest'], sprintf( 'Ability %s should be exposed in REST.', $ability_name ) );
			$this->assertTrue( $meta['mcp']['public'], sprintf( 'Ability %s should be public for MCP.', $ability_name ) );
			$this->assertSame( $expected_readonly, $meta['annotations']['readonly'], sprintf( 'Ability %s readonly annotation mismatch.', $ability_name ) );
			$this->assertFalse( $meta['annotations']['destructive'], sprintf( 'Ability %s should not be destructive.', $ability_name ) );
			$this->assertTrue( $meta['annotations']['idempotent'], sprintf( 'Ability %s should be idempotent.', $ability_name ) );
		}
	}

	/**
	 * Tests permission callbacks for manage_options and edit_posts abilities.
	 *
	 * @covers ::plsr_ability_manage_options_permission_check
	 * @covers ::plsr_ability_edit_posts_permission_check
	 */
	public function test_permission_callbacks(): void {
		wp_set_current_user( 0 );
		$this->assertFalse( plsr_ability_manage_options_permission_check(), 'Logged-out user should not pass manage_options check.' );
		$this->assertFalse( plsr_ability_edit_posts_permission_check(), 'Logged-out user should not pass edit_posts check.' );

		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );
		$this->assertFalse( plsr_ability_manage_options_permission_check(), 'Subscriber should not pass manage_options check.' );
		$this->assertFalse( plsr_ability_edit_posts_permission_check(), 'Subscriber should not pass edit_posts check.' );

		$editor_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor_id );
		$this->assertFalse( plsr_ability_manage_options_permission_check(), 'Editor should not pass manage_options check.' );
		$this->assertTrue( plsr_ability_edit_posts_permission_check(), 'Editor should pass edit_posts check.' );

		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );
		$this->assertTrue( plsr_ability_manage_options_permission_check(), 'Administrator should pass manage_options check.' );
		$this->assertTrue( plsr_ability_edit_posts_permission_check(), 'Administrator should pass edit_posts check.' );
	}

	/**
	 * Tests speculation-rules/get-settings returns defaults and reflects stored option updates.
	 *
	 * @covers ::plsr_ability_get_settings
	 */
	public function test_get_settings_returns_defaults_and_stored_values(): void {
		$this->assertSame( plsr_get_setting_default(), plsr_ability_get_settings(), 'Default settings should be returned when option is unset.' );

		update_option(
			'plsr_speculation_rules',
			array(
				'mode'           => 'prefetch',
				'eagerness'      => 'eager',
				'authentication' => 'any',
			)
		);

		$this->assertSame(
			array(
				'mode'           => 'prefetch',
				'eagerness'      => 'eager',
				'authentication' => 'any',
			),
			plsr_ability_get_settings(),
			'Stored settings should be returned.'
		);
	}

	/**
	 * Tests speculation-rules/update-settings merges partial updates and persists valid values.
	 *
	 * @covers ::plsr_ability_update_settings
	 */
	public function test_update_settings_merges_and_persists_valid_values(): void {
		$first_result = plsr_ability_update_settings(
			array(
				'mode'      => 'prefetch',
				'eagerness' => 'conservative',
			)
		);

		$this->assertIsArray( $first_result, 'Valid update should return updated settings array.' );
		$this->assertSame( 'prefetch', $first_result['mode'], 'Updated mode should be persisted.' );
		$this->assertSame( 'conservative', $first_result['eagerness'], 'Updated eagerness should be persisted.' );
		$this->assertSame( 'logged_out', $first_result['authentication'], 'Untouched authentication field should retain default.' );

		$second_result = plsr_ability_update_settings(
			array(
				'authentication' => 'logged_out_and_admins',
			)
		);

		$this->assertIsArray( $second_result, 'Partial update should return settings array.' );
		$this->assertSame( 'prefetch', $second_result['mode'], 'Partial update should preserve previously saved mode.' );
		$this->assertSame( 'conservative', $second_result['eagerness'], 'Partial update should preserve previously saved eagerness.' );
		$this->assertSame( 'logged_out_and_admins', $second_result['authentication'], 'Partial update should persist new authentication setting.' );
	}

	/**
	 * Tests speculation-rules/update-settings returns WP_Error for invalid inputs.
	 *
	 * @covers ::plsr_ability_update_settings
	 */
	public function test_update_settings_returns_wp_error_for_invalid_inputs(): void {
		$result = plsr_ability_update_settings( null );
		$this->assertInstanceOf( WP_Error::class, $result, 'Non-array input should return WP_Error.' );
		$this->assertSame( 'plsr_invalid_input', $result->get_error_code(), 'Non-array input should use plsr_invalid_input code.' );

		$result = plsr_ability_update_settings( array( 'mode' => 'invalid' ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Invalid mode should return WP_Error.' );
		$this->assertSame( 'plsr_invalid_mode', $result->get_error_code(), 'Invalid mode should use plsr_invalid_mode code.' );

		$result = plsr_ability_update_settings( array( 'eagerness' => 'immediate' ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Unsupported eagerness should return WP_Error.' );
		$this->assertSame( 'plsr_invalid_eagerness', $result->get_error_code(), 'Invalid eagerness should use plsr_invalid_eagerness code.' );

		$result = plsr_ability_update_settings( array( 'authentication' => 'everyone' ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Invalid authentication should return WP_Error.' );
		$this->assertSame( 'plsr_invalid_authentication', $result->get_error_code(), 'Invalid authentication should use plsr_invalid_authentication code.' );
	}

	/**
	 * Tests speculation-rules/get-rules-for-url normalizes on-site URLs, rejects off-site URLs, and returns rules.
	 *
	 * @covers ::plsr_ability_get_rules_for_url
	 * @covers ::plsr_ability_normalize_site_url
	 */
	public function test_get_rules_for_url_validates_url_and_returns_rules(): void {
		$this->set_permalink_structure( '/%postname%/' );

		$editor_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $editor_id );

		$result = plsr_ability_get_rules_for_url( array( 'url' => '/sample-page/' ) );
		$this->assertIsArray( $result, 'Relative on-site URL should succeed.' );
		$this->assertSame( home_url( '/sample-page/' ), $result['url'], 'Relative path should be normalized with home_url().' );
		$this->assertTrue( $result['enabled'], 'Rules should be enabled when evaluated as logged-out with pretty permalinks.' );
		$this->assertSame(
			array(
				'mode'      => 'prerender',
				'eagerness' => 'moderate',
			),
			$result['configuration'],
			'Default plugin configuration should be reported.'
		);
		$this->assertIsArray( $result['rules'], 'Serialized rules payload should be an array.' );
		$this->assertArrayHasKey( 'prerender', $result['rules'], 'Rules payload should contain prerender rules.' );
		$this->assertSame( $editor_id, get_current_user_id(), 'Current user ID should be restored after logged-out evaluation.' );

		$logged_in_result = plsr_ability_get_rules_for_url( array( 'as_logged_out' => false ) );
		$this->assertIsArray( $logged_in_result, 'Logged-in evaluation should return an array.' );
		$this->assertFalse( $logged_in_result['enabled'], 'Speculative loading should be disabled for logged-in editors by default.' );
		$this->assertNull( $logged_in_result['rules'], 'Rules should be null when disabled for logged-in user.' );

		$offsite_result = plsr_ability_get_rules_for_url( array( 'url' => 'https://external.example.com/page/' ) );
		$this->assertInstanceOf( WP_Error::class, $offsite_result, 'Off-site URL should return WP_Error.' );
		$this->assertSame( 'plsr_offsite_url', $offsite_result->get_error_code(), 'Off-site URL should use plsr_offsite_url code.' );

		$invalid_result = plsr_ability_get_rules_for_url( array( 'url' => 'javascript:alert(1)' ) );
		$this->assertInstanceOf( WP_Error::class, $invalid_result, 'Non-http(s) URL should return WP_Error.' );
		$this->assertSame( 'plsr_invalid_url', $invalid_result->get_error_code(), 'Invalid URL scheme should use plsr_invalid_url code.' );
	}

	/**
	 * Tests speculation-rules/get-excluded-paths includes core base paths and plugin-filtered paths.
	 *
	 * @covers ::plsr_ability_get_excluded_paths
	 */
	public function test_get_excluded_paths_returns_base_and_filtered_paths(): void {
		add_filter(
			'plsr_speculation_rules_href_exclude_paths',
			static function ( array $paths, string $mode ): array {
				if ( 'prerender' === $mode ) {
					$paths[] = '/checkout/*';
				}
				return $paths;
			},
			10,
			2
		);

		$prerender_result = plsr_ability_get_excluded_paths( array( 'mode' => 'prerender' ) );
		$this->assertIsArray( $prerender_result, 'Valid prerender mode should return array.' );
		$this->assertSame( 'prerender', $prerender_result['mode'], 'Evaluated mode should be prerender.' );
		$this->assertContains( '/wp-admin/*', $prerender_result['base_paths'], 'Base paths should include /wp-admin/*.' );
		$this->assertContains( '/checkout/*', $prerender_result['filtered_paths'], 'Filtered paths should include /checkout/*.' );
		$this->assertContains( '/checkout/*', $prerender_result['excluded_paths'], 'Combined excluded paths should include /checkout/*.' );

		$prefetch_result = plsr_ability_get_excluded_paths( array( 'mode' => 'prefetch' ) );
		$this->assertIsArray( $prefetch_result, 'Valid prefetch mode should return array.' );
		$this->assertNotContains( '/checkout/*', $prefetch_result['filtered_paths'], 'Prerender-only filter path should not appear for prefetch mode.' );

		$invalid_result = plsr_ability_get_excluded_paths( array( 'mode' => 'invalid' ) );
		$this->assertInstanceOf( WP_Error::class, $invalid_result, 'Invalid mode should return WP_Error.' );
		$this->assertSame( 'plsr_invalid_mode', $invalid_result->get_error_code(), 'Invalid mode should use plsr_invalid_mode code.' );
	}
}
