<?php
/**
 * Abilities API registrations for View Transitions.
 *
 * @package view-transitions
 *
 * @since n.e.x.t
 */

declare( strict_types = 1 );

// @codeCoverageIgnoreStart
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
// @codeCoverageIgnoreEnd

/**
 * Registers the shared Performance Lab navigation ability category if not already registered.
 *
 * @since n.e.x.t
 */
function plvt_register_ability_category(): void {
	if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( 'performance-lab-navigation' ) ) {
		return;
	}

	wp_register_ability_category(
		'performance-lab-navigation',
		array(
			'label'       => __( 'Performance Lab: Navigation', 'view-transitions' ),
			'description' => __( 'Abilities for configuring and inspecting navigation performance enhancements such as View Transitions and Speculative Loading.', 'view-transitions' ),
		)
	);
}
add_action( 'wp_abilities_api_categories_init', 'plvt_register_ability_category' );

/**
 * Returns the JSON schema properties shared by the get-settings and update-settings abilities.
 *
 * @since n.e.x.t
 *
 * @return array<string, array<string, mixed>> Schema properties for View Transitions settings.
 */
function plvt_get_settings_ability_schema_properties(): array {
	return array(
		'override_theme_config'                 => array(
			'type'        => 'boolean',
			'description' => __( "Whether to override the active theme's view transitions configuration.", 'view-transitions' ),
		),
		'default_transition_animation'          => array(
			'type'        => 'string',
			'enum'        => array_keys( plvt_get_view_transition_animation_labels() ),
			'description' => __( 'Default animation slug used for view transitions.', 'view-transitions' ),
		),
		'default_transition_animation_duration' => array(
			'type'        => 'integer',
			'minimum'     => 0,
			'description' => __( 'Default view transition animation duration in milliseconds.', 'view-transitions' ),
		),
		'header_selector'                       => array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => __( 'CSS selector for the global header element.', 'view-transitions' ),
		),
		'main_selector'                         => array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => __( 'CSS selector for the global main content element.', 'view-transitions' ),
		),
		'post_title_selector'                   => array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => __( 'CSS selector for the post title element.', 'view-transitions' ),
		),
		'post_thumbnail_selector'               => array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => __( 'CSS selector for the post thumbnail element.', 'view-transitions' ),
		),
		'post_content_selector'                 => array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => __( 'CSS selector for the post content element.', 'view-transitions' ),
		),
		'enable_admin_transitions'              => array(
			'type'        => 'boolean',
			'description' => __( 'Whether view transitions are enabled in the WordPress admin area.', 'view-transitions' ),
		),
	);
}

/**
 * Registers the View Transitions abilities.
 *
 * @since n.e.x.t
 */
function plvt_register_abilities(): void {
	$settings_properties = plvt_get_settings_ability_schema_properties();

	wp_register_ability(
		'view-transitions/get-settings',
		array(
			'label'               => __( 'Get View Transitions Settings', 'view-transitions' ),
			'description'         => __( 'Retrieves the current View Transitions configuration settings stored in WordPress.', 'view-transitions' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plvt_ability_get_settings',
			'permission_callback' => 'plvt_ability_manage_options_permission_check',
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => $settings_properties,
			),
			'meta'                => array(
				'show_in_rest' => true,
				'mcp'          => array(
					'public' => true,
				),
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		)
	);

	wp_register_ability(
		'view-transitions/update-settings',
		array(
			'label'               => __( 'Update View Transitions Settings', 'view-transitions' ),
			'description'         => __( 'Updates one or more View Transitions configuration settings and returns the saved settings.', 'view-transitions' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plvt_ability_update_settings',
			'permission_callback' => 'plvt_ability_manage_options_permission_check',
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => $settings_properties,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => $settings_properties,
			),
			'meta'                => array(
				'show_in_rest' => true,
				'mcp'          => array(
					'public' => true,
				),
				'annotations'  => array(
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		)
	);

	wp_register_ability(
		'view-transitions/list-available-animations',
		array(
			'label'               => __( 'List Available View Transition Animations', 'view-transitions' ),
			'description'         => __( 'Lists all built-in View Transitions animation slugs and human-readable labels.', 'view-transitions' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plvt_ability_list_available_animations',
			'permission_callback' => 'plvt_ability_read_permission_check',
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'animations' => array(
						'type'        => 'array',
						'description' => __( 'Available view transition animations.', 'view-transitions' ),
						'items'       => array(
							'type'       => 'object',
							'properties' => array(
								'slug'  => array(
									'type'        => 'string',
									'description' => __( 'Animation slug identifier.', 'view-transitions' ),
								),
								'label' => array(
									'type'        => 'string',
									'description' => __( 'Human-readable animation label.', 'view-transitions' ),
								),
							),
						),
					),
					'default'    => array(
						'type'        => 'string',
						'description' => __( 'Default animation slug.', 'view-transitions' ),
					),
				),
			),
			'meta'                => array(
				'show_in_rest' => true,
				'mcp'          => array(
					'public' => true,
				),
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		)
	);

	wp_register_ability(
		'view-transitions/get-theme-support-status',
		array(
			'label'               => __( 'Get View Transitions Theme Support Status', 'view-transitions' ),
			'description'         => __( 'Reports whether the active theme declares native view transitions support, whether settings override it, and the effective configuration.', 'view-transitions' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plvt_ability_get_theme_support_status',
			'permission_callback' => 'plvt_ability_manage_options_permission_check',
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'theme'                           => array(
						'type'        => 'string',
						'description' => __( 'Active theme stylesheet slug.', 'view-transitions' ),
					),
					'theme_supports_view_transitions' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether view transitions theme support is active.', 'view-transitions' ),
					),
					'has_custom_theme_config'         => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the active theme explicitly declared custom view transitions arguments.', 'view-transitions' ),
					),
					'override_theme_config'           => array(
						'type'        => 'boolean',
						'description' => __( "Whether plugin settings are configured to override the theme's custom configuration.", 'view-transitions' ),
					),
					'effective_config'                => array(
						'type'        => array( 'object', 'null' ),
						'description' => __( 'Effective sanitized view transitions theme support configuration, or null when inactive.', 'view-transitions' ),
					),
				),
			),
			'meta'                => array(
				'show_in_rest' => true,
				'mcp'          => array(
					'public' => true,
				),
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		)
	);
}
add_action( 'wp_abilities_api_init', 'plvt_register_abilities' );

/**
 * Permission callback for View Transitions abilities requiring `manage_options`.
 *
 * @since n.e.x.t
 *
 * @return bool Whether the current user can manage options.
 */
function plvt_ability_manage_options_permission_check(): bool {
	return current_user_can( 'manage_options' );
}

/**
 * Permission callback for View Transitions abilities requiring `read`.
 *
 * @since n.e.x.t
 *
 * @return bool Whether the current user can read.
 */
function plvt_ability_read_permission_check(): bool {
	return current_user_can( 'read' );
}

/**
 * Execute callback for the `view-transitions/get-settings` ability.
 *
 * @since n.e.x.t
 *
 * @return array{ override_theme_config: bool, default_transition_animation: non-empty-string, default_transition_animation_duration: int, header_selector: non-empty-string, main_selector: non-empty-string, post_title_selector: non-empty-string, post_thumbnail_selector: non-empty-string, post_content_selector: non-empty-string, enable_admin_transitions: bool } Current View Transitions settings.
 */
function plvt_ability_get_settings(): array {
	return plvt_get_stored_setting_value();
}

/**
 * Execute callback for the `view-transitions/update-settings` ability.
 *
 * @since n.e.x.t
 *
 * @param mixed $input Input arguments containing settings fields to update.
 * @return array{ override_theme_config: bool, default_transition_animation: non-empty-string, default_transition_animation_duration: int, header_selector: non-empty-string, main_selector: non-empty-string, post_title_selector: non-empty-string, post_thumbnail_selector: non-empty-string, post_content_selector: non-empty-string, enable_admin_transitions: bool }|WP_Error Updated settings or WP_Error on invalid input.
 */
function plvt_ability_update_settings( $input ) {
	if ( ! is_array( $input ) ) {
		return new WP_Error(
			'plvt_invalid_input',
			__( 'Input must be an object containing View Transitions settings to update.', 'view-transitions' )
		);
	}

	$valid_animations = array_keys( plvt_get_view_transition_animation_labels() );
	if ( array_key_exists( 'default_transition_animation', $input ) ) {
		if ( ! is_string( $input['default_transition_animation'] ) || ! in_array( $input['default_transition_animation'], $valid_animations, true ) ) {
			return new WP_Error(
				'plvt_invalid_animation',
				__( 'Invalid default_transition_animation value.', 'view-transitions' )
			);
		}
	}

	if ( array_key_exists( 'default_transition_animation_duration', $input ) ) {
		if ( ! is_int( $input['default_transition_animation_duration'] ) || $input['default_transition_animation_duration'] < 0 ) {
			return new WP_Error(
				'plvt_invalid_duration',
				__( 'default_transition_animation_duration must be a non-negative integer.', 'view-transitions' )
			);
		}
	}

	$selector_keys = array(
		'header_selector',
		'main_selector',
		'post_title_selector',
		'post_thumbnail_selector',
		'post_content_selector',
	);
	foreach ( $selector_keys as $selector_key ) {
		if ( array_key_exists( $selector_key, $input ) ) {
			if ( ! is_string( $input[ $selector_key ] ) || '' === trim( sanitize_text_field( $input[ $selector_key ] ) ) ) {
				return new WP_Error(
					'plvt_invalid_selector',
					sprintf(
						/* translators: %s: setting key name */
						__( '%s must be a non-empty string.', 'view-transitions' ),
						$selector_key
					)
				);
			}
		}
	}

	$boolean_keys = array(
		'override_theme_config',
		'enable_admin_transitions',
	);
	foreach ( $boolean_keys as $boolean_key ) {
		if ( array_key_exists( $boolean_key, $input ) && ! is_bool( $input[ $boolean_key ] ) ) {
			return new WP_Error(
				'plvt_invalid_boolean',
				sprintf(
					/* translators: %s: setting key name */
					__( '%s must be a boolean.', 'view-transitions' ),
					$boolean_key
				)
			);
		}
	}

	$current   = plvt_get_stored_setting_value();
	$merged    = array_merge( $current, $input );
	$sanitized = plvt_sanitize_setting( $merged );

	update_option( 'plvt_view_transitions', $sanitized );

	return plvt_get_stored_setting_value();
}

/**
 * Execute callback for the `view-transitions/list-available-animations` ability.
 *
 * @since n.e.x.t
 *
 * @return array{ animations: list<array{ slug: non-empty-string, label: string }>, default: non-empty-string } Available animations and default slug.
 */
function plvt_ability_list_available_animations(): array {
	$animations = array();
	foreach ( plvt_get_view_transition_animation_labels() as $slug => $label ) {
		$animations[] = array(
			'slug'  => $slug,
			'label' => $label,
		);
	}

	return array(
		'animations' => $animations,
		'default'    => plvt_get_setting_default()['default_transition_animation'],
	);
}

/**
 * Execute callback for the `view-transitions/get-theme-support-status` ability.
 *
 * @since n.e.x.t
 *
 * @global bool|null            $plvt_has_theme_support_with_args Whether the current theme explicitly supports view transitions with custom config.
 * @global array<string, mixed> $_wp_theme_features               Theme support features added and their arguments.
 *
 * @return array{ theme: string, theme_supports_view_transitions: bool, has_custom_theme_config: bool, override_theme_config: bool, effective_config: array<string, mixed>|null } Theme support status payload.
 */
function plvt_ability_get_theme_support_status(): array {
	global $plvt_has_theme_support_with_args, $_wp_theme_features;

	$settings       = plvt_get_stored_setting_value();
	$theme_supports = current_theme_supports( 'view-transitions' );

	$effective_config = null;
	if ( $theme_supports && isset( $_wp_theme_features['view-transitions'] ) && is_array( $_wp_theme_features['view-transitions'] ) ) {
		$effective_config = $_wp_theme_features['view-transitions'];
	}

	return array(
		'theme'                           => wp_get_theme()->get_stylesheet(),
		'theme_supports_view_transitions' => $theme_supports,
		'has_custom_theme_config'         => (bool) $plvt_has_theme_support_with_args,
		'override_theme_config'           => $settings['override_theme_config'],
		'effective_config'                => $effective_config,
	);
}
