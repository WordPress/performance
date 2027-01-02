<?php
/**
 * Tests for View Transitions Abilities API registrations.
 *
 * @package view-transitions
 */

/**
 * Tests for view-transitions abilities.
 *
 * @package view-transitions
 */
class Test_View_Transitions_Abilities extends WP_UnitTestCase {

	/**
	 * Original value of the custom theme support global.
	 *
	 * @var bool|null
	 */
	private $original_has_theme_support_with_args;

	/**
	 * Sets up test state.
	 */
	public function set_up(): void {
		parent::set_up();

		global $plvt_has_theme_support_with_args;
		$this->original_has_theme_support_with_args = $plvt_has_theme_support_with_args;
	}

	/**
	 * Restores unmanaged global state after each test.
	 */
	public function tear_down(): void {
		global $plvt_has_theme_support_with_args;
		$plvt_has_theme_support_with_args = $this->original_has_theme_support_with_args;

		parent::tear_down();
	}

	/**
	 * Tests that the shared navigation category and all four View Transitions abilities are registered.
	 *
	 * @covers ::plvt_register_ability_category
	 * @covers ::plvt_register_abilities
	 * @covers ::plvt_get_settings_ability_schema_properties
	 */
	public function test_abilities_and_category_are_registered(): void {
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'WordPress Abilities API is not available.' );
		}

		$this->assertTrue( wp_has_ability_category( 'performance-lab-navigation' ), 'Category performance-lab-navigation should be registered.' );

		$expected_abilities = array(
			'view-transitions/get-settings'              => true,
			'view-transitions/update-settings'           => false,
			'view-transitions/list-available-animations' => true,
			'view-transitions/get-theme-support-status'  => true,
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
	 * Tests permission callbacks for manage_options and read abilities.
	 *
	 * @covers ::plvt_ability_manage_options_permission_check
	 * @covers ::plvt_ability_read_permission_check
	 */
	public function test_permission_callbacks(): void {
		wp_set_current_user( 0 );
		$this->assertFalse( plvt_ability_manage_options_permission_check(), 'Logged-out user should not pass manage_options check.' );
		$this->assertFalse( plvt_ability_read_permission_check(), 'Logged-out user should not pass read check.' );

		$subscriber_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( $subscriber_id );
		$this->assertFalse( plvt_ability_manage_options_permission_check(), 'Subscriber should not pass manage_options check.' );
		$this->assertTrue( plvt_ability_read_permission_check(), 'Subscriber should pass read check.' );

		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );
		$this->assertTrue( plvt_ability_manage_options_permission_check(), 'Administrator should pass manage_options check.' );
		$this->assertTrue( plvt_ability_read_permission_check(), 'Administrator should pass read check.' );
	}

	/**
	 * Tests view-transitions/get-settings returns defaults and reflects stored option updates.
	 *
	 * @covers ::plvt_ability_get_settings
	 */
	public function test_get_settings_returns_defaults_and_stored_values(): void {
		$this->assertSame( plvt_get_setting_default(), plvt_ability_get_settings(), 'Default settings should be returned when option is unset.' );

		update_option(
			'plvt_view_transitions',
			array(
				'default_transition_animation'          => 'slide-from-right',
				'default_transition_animation_duration' => 600,
				'enable_admin_transitions'              => true,
			)
		);

		$settings = plvt_ability_get_settings();
		$this->assertSame( 'slide-from-right', $settings['default_transition_animation'], 'Stored animation should be returned.' );
		$this->assertSame( 600, $settings['default_transition_animation_duration'], 'Stored duration should be returned.' );
		$this->assertTrue( $settings['enable_admin_transitions'], 'Stored admin transitions flag should be returned.' );
	}

	/**
	 * Tests view-transitions/update-settings updates specified fields while preserving others.
	 *
	 * @covers ::plvt_ability_update_settings
	 */
	public function test_update_settings_merges_and_persists_valid_values(): void {
		$first_result = plvt_ability_update_settings(
			array(
				'default_transition_animation'          => 'wipe-from-left',
				'default_transition_animation_duration' => 250,
				'header_selector'                       => '#site-header',
				'override_theme_config'                 => true,
			)
		);

		$this->assertIsArray( $first_result, 'Valid update should return updated settings array.' );
		$this->assertSame( 'wipe-from-left', $first_result['default_transition_animation'], 'Updated animation should be persisted.' );
		$this->assertSame( 250, $first_result['default_transition_animation_duration'], 'Updated duration should be persisted.' );
		$this->assertSame( '#site-header', $first_result['header_selector'], 'Updated header selector should be persisted.' );
		$this->assertTrue( $first_result['override_theme_config'], 'Updated override flag should be persisted.' );

		$second_result = plvt_ability_update_settings(
			array(
				'enable_admin_transitions' => true,
			)
		);

		$this->assertIsArray( $second_result, 'Partial update should return settings array.' );
		$this->assertSame( 'wipe-from-left', $second_result['default_transition_animation'], 'Partial update should preserve previously saved animation.' );
		$this->assertSame( '#site-header', $second_result['header_selector'], 'Partial update should preserve previously saved header selector.' );
		$this->assertTrue( $second_result['enable_admin_transitions'], 'Partial update should persist new enable_admin_transitions flag.' );
	}

	/**
	 * Tests view-transitions/update-settings returns WP_Error for invalid inputs.
	 *
	 * @covers ::plvt_ability_update_settings
	 */
	public function test_update_settings_returns_wp_error_for_invalid_inputs(): void {
		$result = plvt_ability_update_settings( null );
		$this->assertInstanceOf( WP_Error::class, $result, 'Non-array input should return WP_Error.' );
		$this->assertSame( 'plvt_invalid_input', $result->get_error_code(), 'Non-array input should use plvt_invalid_input code.' );

		$result = plvt_ability_update_settings( array( 'default_transition_animation' => 'non-existent' ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Unknown animation slug should return WP_Error.' );
		$this->assertSame( 'plvt_invalid_animation', $result->get_error_code(), 'Unknown animation slug should use plvt_invalid_animation code.' );

		$result = plvt_ability_update_settings( array( 'default_transition_animation_duration' => -50 ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Negative duration should return WP_Error.' );
		$this->assertSame( 'plvt_invalid_duration', $result->get_error_code(), 'Negative duration should use plvt_invalid_duration code.' );

		$result = plvt_ability_update_settings( array( 'main_selector' => '   ' ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Whitespace-only selector should return WP_Error.' );
		$this->assertSame( 'plvt_invalid_selector', $result->get_error_code(), 'Empty selector should use plvt_invalid_selector code.' );

		$result = plvt_ability_update_settings( array( 'override_theme_config' => 'yes' ) );
		$this->assertInstanceOf( WP_Error::class, $result, 'Non-boolean override_theme_config should return WP_Error.' );
		$this->assertSame( 'plvt_invalid_boolean', $result->get_error_code(), 'Non-boolean flag should use plvt_invalid_boolean code.' );
	}

	/**
	 * Tests view-transitions/list-available-animations returns all built-in animations and default slug.
	 *
	 * @covers ::plvt_ability_list_available_animations
	 */
	public function test_list_available_animations_returns_all_built_in_animations(): void {
		$result = plvt_ability_list_available_animations();

		$this->assertSame( 'fade', $result['default'], 'Default animation slug should be fade.' );
		$expected_labels = plvt_get_view_transition_animation_labels();
		$this->assertCount( count( $expected_labels ), $result['animations'], 'Returned animation count should match built-in labels.' );

		$slugs = wp_list_pluck( $result['animations'], 'slug' );
		$this->assertSame( array_keys( $expected_labels ), $slugs, 'Returned animation slugs should match built-in slugs in order.' );
	}

	/**
	 * Tests view-transitions/get-theme-support-status reports theme support and custom config status.
	 *
	 * @covers ::plvt_ability_get_theme_support_status
	 */
	public function test_get_theme_support_status_reports_active_theme_state(): void {
		global $plvt_has_theme_support_with_args;

		$plvt_has_theme_support_with_args = null;
		$status                           = plvt_ability_get_theme_support_status();

		$this->assertSame( wp_get_theme()->get_stylesheet(), $status['theme'], 'Active theme stylesheet should be reported.' );
		$this->assertTrue( $status['theme_supports_view_transitions'], 'Theme support should be active.' );
		$this->assertFalse( $status['has_custom_theme_config'], 'Custom theme config should be false by default.' );
		$this->assertFalse( $status['override_theme_config'], 'Override setting should be false by default.' );
		$this->assertIsArray( $status['effective_config'], 'Effective config should be an array when active.' );

		$plvt_has_theme_support_with_args = true;
		update_option( 'plvt_view_transitions', array( 'override_theme_config' => true ) );
		$custom_status = plvt_ability_get_theme_support_status();

		$this->assertTrue( $custom_status['has_custom_theme_config'], 'Custom theme config flag should reflect theme support with args.' );
		$this->assertTrue( $custom_status['override_theme_config'], 'Override flag should reflect updated option.' );
	}
}
