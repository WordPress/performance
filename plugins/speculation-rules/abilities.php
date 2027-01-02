<?php
/**
 * Abilities API registrations for Speculative Loading.
 *
 * @package speculation-rules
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
function plsr_register_ability_category(): void {
	if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( 'performance-lab-navigation' ) ) {
		return;
	}

	wp_register_ability_category(
		'performance-lab-navigation',
		array(
			'label'       => __( 'Performance Lab: Navigation', 'speculation-rules' ),
			'description' => __( 'Abilities for configuring and inspecting navigation performance enhancements such as View Transitions and Speculative Loading.', 'speculation-rules' ),
		)
	);
}
add_action( 'wp_abilities_api_categories_init', 'plsr_register_ability_category' );

/**
 * Returns the JSON schema properties shared by the get-settings and update-settings abilities.
 *
 * @since n.e.x.t
 *
 * @return array<string, array<string, mixed>> Schema properties for Speculative Loading settings.
 */
function plsr_get_settings_ability_schema_properties(): array {
	return array(
		'mode'           => array(
			'type'        => 'string',
			'enum'        => array_keys( plsr_get_mode_labels() ),
			'description' => __( 'Speculative loading mode (prefetch or prerender).', 'speculation-rules' ),
		),
		'eagerness'      => array(
			'type'        => 'string',
			'enum'        => array_keys( plsr_get_eagerness_labels() ),
			'description' => __( 'Speculative loading eagerness level (conservative, moderate, or eager).', 'speculation-rules' ),
		),
		'authentication' => array(
			'type'        => 'string',
			'enum'        => array_keys( plsr_get_authentication_labels() ),
			'description' => __( 'User authentication scope for speculative loading.', 'speculation-rules' ),
		),
	);
}

/**
 * Registers the Speculative Loading abilities.
 *
 * @since n.e.x.t
 */
function plsr_register_abilities(): void {
	$settings_properties = plsr_get_settings_ability_schema_properties();

	wp_register_ability(
		'speculation-rules/get-settings',
		array(
			'label'               => __( 'Get Speculative Loading Settings', 'speculation-rules' ),
			'description'         => __( 'Retrieves the current Speculative Loading configuration settings stored in WordPress.', 'speculation-rules' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plsr_ability_get_settings',
			'permission_callback' => 'plsr_ability_manage_options_permission_check',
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
		'speculation-rules/update-settings',
		array(
			'label'               => __( 'Update Speculative Loading Settings', 'speculation-rules' ),
			'description'         => __( 'Updates one or more Speculative Loading configuration settings and returns the saved settings.', 'speculation-rules' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plsr_ability_update_settings',
			'permission_callback' => 'plsr_ability_manage_options_permission_check',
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
		'speculation-rules/get-rules-for-url',
		array(
			'label'               => __( 'Get Speculation Rules for URL', 'speculation-rules' ),
			'description'         => __( 'Returns the effective Speculation Rules configuration and JSON payload emitted for a site URL.', 'speculation-rules' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plsr_ability_get_rules_for_url',
			'permission_callback' => 'plsr_ability_edit_posts_permission_check',
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(
					'url'           => array(
						'type'        => 'string',
						'description' => __( 'On-site URL or path to inspect. Defaults to the site home URL.', 'speculation-rules' ),
					),
					'as_logged_out' => array(
						'type'        => 'boolean',
						'default'     => true,
						'description' => __( 'Whether to evaluate speculation rules as a logged-out visitor (default true).', 'speculation-rules' ),
					),
				),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'url'           => array(
						'type'        => 'string',
						'description' => __( 'Normalized on-site URL inspected.', 'speculation-rules' ),
					),
					'enabled'       => array(
						'type'        => 'boolean',
						'description' => __( 'Whether speculative loading is active in the evaluated context.', 'speculation-rules' ),
					),
					'configuration' => array(
						'type'        => array( 'object', 'null' ),
						'description' => __( 'Effective mode and eagerness configuration, or null when disabled.', 'speculation-rules' ),
					),
					'rules'         => array(
						'type'        => array( 'object', 'null' ),
						'description' => __( 'Serialized Speculation Rules JSON payload, or null when disabled.', 'speculation-rules' ),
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
		'speculation-rules/get-excluded-paths',
		array(
			'label'               => __( 'Get Speculative Loading Excluded Paths', 'speculation-rules' ),
			'description'         => __( 'Returns the URL path patterns excluded from speculative loading, including core base paths and paths added via filters.', 'speculation-rules' ),
			'category'            => 'performance-lab-navigation',
			'execute_callback'    => 'plsr_ability_get_excluded_paths',
			'permission_callback' => 'plsr_ability_edit_posts_permission_check',
			'input_schema'        => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(
					'mode' => array(
						'type'        => 'string',
						'enum'        => array_keys( plsr_get_mode_labels() ),
						'description' => __( 'Speculative loading mode to evaluate exclusion filters for. Defaults to the stored mode setting.', 'speculation-rules' ),
					),
				),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'mode'           => array(
						'type'        => 'string',
						'description' => __( 'Speculative loading mode evaluated.', 'speculation-rules' ),
					),
					'base_paths'     => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Core non-removable excluded URL path patterns.', 'speculation-rules' ),
					),
					'filtered_paths' => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Additional excluded URL path patterns contributed by filters.', 'speculation-rules' ),
					),
					'excluded_paths' => array(
						'type'        => 'array',
						'items'       => array( 'type' => 'string' ),
						'description' => __( 'Complete deduplicated list of excluded URL path patterns.', 'speculation-rules' ),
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
add_action( 'wp_abilities_api_init', 'plsr_register_abilities' );

/**
 * Permission callback for Speculative Loading abilities requiring `manage_options`.
 *
 * @since n.e.x.t
 *
 * @return bool Whether the current user can manage options.
 */
function plsr_ability_manage_options_permission_check(): bool {
	return current_user_can( 'manage_options' );
}

/**
 * Permission callback for Speculative Loading abilities requiring `edit_posts`.
 *
 * @since n.e.x.t
 *
 * @return bool Whether the current user can edit posts.
 */
function plsr_ability_edit_posts_permission_check(): bool {
	return current_user_can( 'edit_posts' );
}

/**
 * Execute callback for the `speculation-rules/get-settings` ability.
 *
 * @since n.e.x.t
 *
 * @return array{ mode: 'prefetch'|'prerender', eagerness: 'conservative'|'moderate'|'eager', authentication: 'logged_out'|'logged_out_and_admins'|'any' } Current Speculative Loading settings.
 */
function plsr_ability_get_settings(): array {
	return plsr_get_stored_setting_value();
}

/**
 * Execute callback for the `speculation-rules/update-settings` ability.
 *
 * @since n.e.x.t
 *
 * @param mixed $input Input arguments containing settings fields to update.
 * @return array{ mode: 'prefetch'|'prerender', eagerness: 'conservative'|'moderate'|'eager', authentication: 'logged_out'|'logged_out_and_admins'|'any' }|WP_Error Updated settings or WP_Error on invalid input.
 */
function plsr_ability_update_settings( $input ) {
	if ( ! is_array( $input ) ) {
		return new WP_Error(
			'plsr_invalid_input',
			__( 'Input must be an object containing Speculative Loading settings to update.', 'speculation-rules' )
		);
	}

	if ( array_key_exists( 'mode', $input ) ) {
		if ( ! is_string( $input['mode'] ) || ! in_array( $input['mode'], array_keys( plsr_get_mode_labels() ), true ) ) {
			return new WP_Error(
				'plsr_invalid_mode',
				__( 'Invalid mode value. Allowed values: prefetch, prerender.', 'speculation-rules' )
			);
		}
	}

	if ( array_key_exists( 'eagerness', $input ) ) {
		if ( ! is_string( $input['eagerness'] ) || ! in_array( $input['eagerness'], array_keys( plsr_get_eagerness_labels() ), true ) ) {
			return new WP_Error(
				'plsr_invalid_eagerness',
				__( 'Invalid eagerness value. Allowed values: conservative, moderate, eager.', 'speculation-rules' )
			);
		}
	}

	if ( array_key_exists( 'authentication', $input ) ) {
		if ( ! is_string( $input['authentication'] ) || ! in_array( $input['authentication'], array_keys( plsr_get_authentication_labels() ), true ) ) {
			return new WP_Error(
				'plsr_invalid_authentication',
				__( 'Invalid authentication value. Allowed values: logged_out, logged_out_and_admins, any.', 'speculation-rules' )
			);
		}
	}

	$current   = plsr_get_stored_setting_value();
	$merged    = array_merge( $current, $input );
	$sanitized = plsr_sanitize_setting( $merged );

	update_option( 'plsr_speculation_rules', $sanitized );

	return plsr_get_stored_setting_value();
}

/**
 * Normalizes and validates that a URL belongs to the current WordPress site.
 *
 * @since n.e.x.t
 *
 * @param string $raw_url Raw URL or relative path.
 * @return string|WP_Error Normalized on-site URL, or WP_Error when off-site or invalid.
 */
function plsr_ability_normalize_site_url( string $raw_url ) {
	$trimmed = trim( $raw_url );
	if ( '' === $trimmed ) {
		return home_url( '/' );
	}

	$home_parsed = wp_parse_url( home_url( '/' ) );
	$home_host   = is_array( $home_parsed ) && isset( $home_parsed['host'] ) ? strtolower( (string) $home_parsed['host'] ) : '';

	// Treat leading-slash paths as relative to home_url().
	if ( str_starts_with( $trimmed, '/' ) && ! str_starts_with( $trimmed, '//' ) ) {
		return home_url( $trimmed );
	}

	$parsed = wp_parse_url( $trimmed );
	if (
		! is_array( $parsed ) ||
		! isset( $parsed['scheme'] ) ||
		'' === $parsed['scheme'] ||
		! in_array( strtolower( (string) $parsed['scheme'] ), array( 'http', 'https' ), true ) ||
		! isset( $parsed['host'] ) ||
		'' === $parsed['host']
	) {
		return new WP_Error(
			'plsr_invalid_url',
			__( 'URL must be a valid http(s) URL or root-relative path on this site.', 'speculation-rules' )
		);
	}

	if ( '' !== $home_host && strtolower( (string) $parsed['host'] ) !== $home_host ) {
		return new WP_Error(
			'plsr_offsite_url',
			__( 'URL must belong to the current WordPress site.', 'speculation-rules' )
		);
	}

	return $trimmed;
}

/**
 * Execute callback for the `speculation-rules/get-rules-for-url` ability.
 *
 * @since n.e.x.t
 *
 * @param mixed $input Optional input arguments (`url`, `as_logged_out`).
 * @return array{ url: string, enabled: bool, configuration: array<string, string>|null, rules: array<string, mixed>|null }|WP_Error Rules payload or WP_Error.
 */
function plsr_ability_get_rules_for_url( $input = array() ) {
	if ( null === $input ) {
		$input = array();
	}

	if ( ! is_array( $input ) ) {
		return new WP_Error(
			'plsr_invalid_input',
			__( 'Input must be an object.', 'speculation-rules' )
		);
	}

	$raw_url = '';
	if ( array_key_exists( 'url', $input ) ) {
		if ( ! is_string( $input['url'] ) ) {
			return new WP_Error(
				'plsr_invalid_url',
				__( 'url must be a string.', 'speculation-rules' )
			);
		}
		$raw_url = $input['url'];
	}

	$url = plsr_ability_normalize_site_url( $raw_url );
	if ( is_wp_error( $url ) ) {
		return $url;
	}

	$as_logged_out = true;
	if ( array_key_exists( 'as_logged_out', $input ) ) {
		if ( ! is_bool( $input['as_logged_out'] ) ) {
			return new WP_Error(
				'plsr_invalid_boolean',
				__( 'as_logged_out must be a boolean.', 'speculation-rules' )
			);
		}
		$as_logged_out = $input['as_logged_out'];
	}

	$previous_user_id = get_current_user_id();
	try {
		if ( $as_logged_out && 0 !== $previous_user_id ) {
			wp_set_current_user( 0 );
		}

		$configuration = wp_get_speculation_rules_configuration();
		// @phpstan-ignore no.private.function (WordPress Core marks wp_get_speculation_rules() as @access private, and it is the canonical source for the emitted Speculation Rules payload.)
		$speculation_rules = wp_get_speculation_rules();
	} finally {
		if ( $as_logged_out && 0 !== $previous_user_id ) {
			wp_set_current_user( $previous_user_id );
		}
	}

	return array(
		'url'           => $url,
		'enabled'       => null !== $speculation_rules,
		'configuration' => $configuration,
		'rules'         => null !== $speculation_rules ? $speculation_rules->jsonSerialize() : null,
	);
}

/**
 * Execute callback for the `speculation-rules/get-excluded-paths` ability.
 *
 * @since n.e.x.t
 *
 * @param mixed $input Optional input arguments (`mode`).
 * @return array{ mode: string, base_paths: list<string>, filtered_paths: list<string>, excluded_paths: list<string> }|WP_Error Excluded paths payload or WP_Error.
 */
function plsr_ability_get_excluded_paths( $input = array() ) {
	if ( null === $input ) {
		$input = array();
	}

	if ( ! is_array( $input ) ) {
		return new WP_Error(
			'plsr_invalid_input',
			__( 'Input must be an object.', 'speculation-rules' )
		);
	}

	$mode = plsr_get_stored_setting_value()['mode'];
	if ( array_key_exists( 'mode', $input ) ) {
		if ( ! is_string( $input['mode'] ) || ! in_array( $input['mode'], array_keys( plsr_get_mode_labels() ), true ) ) {
			return new WP_Error(
				'plsr_invalid_mode',
				__( 'Invalid mode value. Allowed values: prefetch, prerender.', 'speculation-rules' )
			);
		}
		$mode = $input['mode'];
	}

	// @phpstan-ignore no.private.class (WordPress Core marks WP_URL_Pattern_Prefixer as @access private; used here to match Core's exact path-prefixing behavior.)
	$prefixer   = new WP_URL_Pattern_Prefixer();
	$base_paths = array(
		$prefixer->prefix_path_pattern( '/wp-*.php', 'site' ),
		$prefixer->prefix_path_pattern( '/wp-admin/*', 'site' ),
		$prefixer->prefix_path_pattern( '/*', 'uploads' ),
		$prefixer->prefix_path_pattern( '/*', 'content' ),
		$prefixer->prefix_path_pattern( '/*', 'plugins' ),
		$prefixer->prefix_path_pattern( '/*', 'template' ),
		$prefixer->prefix_path_pattern( '/*', 'stylesheet' ),
	);

	if ( (bool) get_option( 'permalink_structure' ) ) {
		$base_paths[] = $prefixer->prefix_path_pattern( '/*\\?(.+)', 'home' );
	} else {
		$base_paths[] = $prefixer->prefix_path_pattern( '/*\\?*(^|&)*nonce*=*', 'home' );
	}

	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
	$raw_filtered = (array) apply_filters( 'wp_speculation_rules_href_exclude_paths', array(), $mode );
	$raw_filtered = array_filter( $raw_filtered, 'is_string' );

	$filtered_paths = array_values(
		array_unique(
			array_map(
				static function ( string $path ) use ( $prefixer ): string {
					return $prefixer->prefix_path_pattern( $path );
				},
				$raw_filtered
			)
		)
	);

	$excluded_paths = array_values( array_unique( array_merge( $base_paths, $filtered_paths ) ) );

	return array(
		'mode'           => $mode,
		'base_paths'     => $base_paths,
		'filtered_paths' => $filtered_paths,
		'excluded_paths' => $excluded_paths,
	);
}
