<?php
/**
 * Helper functions used for Image Placeholders.
 *
 * @package dominant-color-images
 *
 * @since 1.0.0
 */

declare( strict_types = 1 );

// @codeCoverageIgnoreStart
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
// @codeCoverageIgnoreEnd

/**
 * Overloads wp_image_editors() to load the extended classes.
 *
 * @since 1.0.0
 *
 * @param string[] $editors Array of available image editor class names. Defaults are 'WP_Image_Editor_Imagick', 'WP_Image_Editor_GD'.
 * @return string[] Registered image editors class names.
 */
function dominant_color_set_image_editors( array $editors ): array {
	if ( ! class_exists( 'Dominant_Color_Image_Editor_GD' ) ) {
		require_once __DIR__ . '/class-dominant-color-image-editor-gd.php';// @codeCoverageIgnore
	}
	if ( ! class_exists( 'Dominant_Color_Image_Editor_Imagick' ) ) {
		require_once __DIR__ . '/class-dominant-color-image-editor-imagick.php';// @codeCoverageIgnore
	}

	$replaces = array(
		WP_Image_Editor_GD::class      => Dominant_Color_Image_Editor_GD::class,
		WP_Image_Editor_Imagick::class => Dominant_Color_Image_Editor_Imagick::class,
	);

	foreach ( $replaces as $old => $new ) {
		$key = array_search( $old, $editors, true );
		if ( false !== $key ) {
			$editors[ $key ] = $new;
		}
	}

	return $editors;
}

/**
 * Filters the list of image editors to include the dominant color editors.
 *
 * Ensures core editor classes are loaded before delegating to
 * {@see dominant_color_set_image_editors()}, since the `wp_image_editors`
 * filter can run early (e.g. during `wp_image_editor_supports()`).
 *
 * @since n.e.x.t
 *
 * @param string[]|mixed $editors List of image editor class names, or mixed value from previous filter.
 * @return string[] Filtered list of image editor class names.
 */
function dominant_color_filter_image_editors( $editors ): array {
	if ( ! is_array( $editors ) ) {
		$editors = array();
	}
	/**
	 * Because plugins do bad things.
	 *
	 * @var string[] $editors
	 */

	if ( ! class_exists( 'WP_Image_Editor_GD' ) ) {
		require_once ABSPATH . WPINC . '/class-wp-image-editor-gd.php'; // @codeCoverageIgnore
	}
	if ( ! class_exists( 'WP_Image_Editor_Imagick' ) ) {
		require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php'; // @codeCoverageIgnore
	}

	return dominant_color_set_image_editors( $editors );
}

/**
 * Computes the dominant color of the given attachment image and whether it has transparency.
 *
 * The image types jpeg, png, gif, webp, and avif are supported for determining the dominant color.
 *
 * Animated GIFs are supported, but when the GD-based editor is used only the first frame is
 * processed to determine the dominant color. This may not represent the dominant color of the
 * entire animation. This behavior is intentional and can be customized via the
 * {@see 'dominant_color_supported_mime_types'} filter if needed.
 *
 * @since 1.0.0
 *
 * @access private
 *
 * @param int $attachment_id The attachment ID.
 * @return array{ has_transparency?: bool, dominant_color?: string, lqip?: int }|WP_Error Array with the dominant color, has transparency, and optional LQIP values or WP_Error on error.
 */
function dominant_color_get_dominant_color_data( int $attachment_id ) {
	$mime_type            = get_post_mime_type( $attachment_id );
	$supported_mime_types = array(
		'image/jpeg',
		'image/png',
		'image/gif',
		'image/webp',
		'image/avif',
	);

	/**
	 * Filters supported mime types for dominant color extraction.
	 *
	 * Filter the array of supported mime types for dominant color extraction, by default the plugin
	 * supports image types supported by WordPress Core.
	 *
	 * @since 1.2.1
	 *
	 * @param string[] $supported_mime_types Array of supported mime types. Defaults are 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'.
	 */
	$supported_mime_types = (array) apply_filters( 'dominant_color_supported_mime_types', $supported_mime_types );

	if ( ! in_array( $mime_type, $supported_mime_types, true ) ) {
		return new WP_Error( 'unsupported_attachment_type', __( 'Unsupported attachment type.', 'dominant-color-images' ) );
	}

	$file = dominant_color_get_attachment_file_path( $attachment_id );
	if ( false === $file ) {
		return new WP_Error( 'no_image_found', __( 'Unable to load image.', 'dominant-color-images' ) );
	}

	/**
	 * Editor.
	 *
	 * @see dominant_color_set_image_editors()
	 * @var WP_Image_Editor|Dominant_Color_Image_Editor_GD|Dominant_Color_Image_Editor_Imagick|WP_Error $editor
	 */
	$editor = wp_get_image_editor(
		$file,
		array(
			'methods' => array(
				'get_dominant_color',
				'has_transparency',
			),
		)
	);

	if ( is_wp_error( $editor ) ) {
		return $editor;
	}

	if ( ! ( $editor instanceof Dominant_Color_Image_Editor_GD || $editor instanceof Dominant_Color_Image_Editor_Imagick ) ) {
		return new WP_Error( 'image_no_editor', __( 'No editor could be selected.', 'default' ) );
	}

	$has_transparency = $editor->has_transparency();
	if ( is_wp_error( $has_transparency ) ) {
		return $has_transparency;
	}
	$dominant_color_data = array();

	$dominant_color_data['has_transparency'] = $has_transparency;

	$rgb = $editor->get_dominant_color_rgb();
	if ( is_wp_error( $rgb ) ) {
		return $rgb;
	}
	$hex = dominant_color_rgb_to_hex( $rgb['r'], $rgb['g'], $rgb['b'] );
	if ( null === $hex ) {
		return new WP_Error( 'image_editor_dominant_color_error', __( 'Dominant color detection failed.', 'dominant-color-images' ) );
	}
	$dominant_color_data['dominant_color'] = $hex;

	// LQIP generation.
	if ( ! $has_transparency ) {
		require_once __DIR__ . '/lqip-generator.php';

		$grid = $editor->get_lqip_grid_values( $has_transparency );
		if ( ! is_wp_error( $grid ) ) {
			try {
				$dominant_color_data['lqip'] = dominant_color_lqip_generate( $rgb, $grid );
			} catch ( \UnexpectedValueException $e ) {
				wp_trigger_error( 'dominant_color_lqip_generate', $e->getMessage() );
			}
		}
	}

	return $dominant_color_data;
}

/**
 * Retrieves attachment metadata for an image attachment.
 *
 * @since n.e.x.t
 *
 * @param int $attachment_id Attachment ID.
 * @return array<string, mixed>|null Attachment metadata array, or null if not an image or metadata unavailable.
 */
function dominant_color_get_attachment_metadata( int $attachment_id ): ?array {

	if ( ! wp_attachment_is_image( $attachment_id ) ) {
		return null;
	}

	$image_meta = wp_get_attachment_metadata( $attachment_id );
	if ( ! is_array( $image_meta ) ) {
		return null;
	}

	return $image_meta;
}

/**
 * Gets file path of image based on size.
 *
 * @since 1.0.0
 *
 * @param int    $attachment_id Attachment ID for image.
 * @param string $size          Optional. Image size. Default 'medium'.
 * @return false|string Path to an image or false if not found.
 */
function dominant_color_get_attachment_file_path( int $attachment_id, string $size = 'medium' ) {

	$filepath = get_attached_file( $attachment_id );
	if ( false === $filepath ) {
		return false;
	}

	$image_meta = dominant_color_get_attachment_metadata( $attachment_id );

	if ( isset( $image_meta['sizes'][ $size ] ) ) {
		$filepath = str_replace( wp_basename( $filepath ), $image_meta['sizes'][ $size ]['file'], $filepath );
	}

	return $filepath;
}

/**
 * Gets the dominant color for an image attachment.
 *
 * @since 1.0.0
 *
 * @param int $attachment_id Attachment ID for image.
 * @return non-empty-string|null Hex value of dominant color or null if not set.
 */
function dominant_color_get_dominant_color( int $attachment_id ): ?string {
	$image_meta = dominant_color_get_attachment_metadata( $attachment_id );

	if ( ! isset( $image_meta['dominant_color'] ) || ! is_string( $image_meta['dominant_color'] ) || '' === $image_meta['dominant_color'] ) {
		return null;
	}

	return $image_meta['dominant_color'];
}

/**
 * Returns whether an image attachment has transparency.
 *
 * @since 1.0.0
 *
 * @param int $attachment_id Attachment ID for image.
 * @return bool|null Whether the image has transparency, or null if not set.
 */
function dominant_color_has_transparency( int $attachment_id ): ?bool {
	$image_meta = dominant_color_get_attachment_metadata( $attachment_id );

	if ( ! isset( $image_meta['has_transparency'] ) ) {
		return null;
	}

	return (bool) $image_meta['has_transparency'];
}

/**
 * Gets hex color from RGB.
 *
 * @since 1.0.0
 *
 * @param int $red Red 0-255.
 * @param int $green Green 0-255.
 * @param int $blue Blue 0-255.
 *
 * @return string|null Hex color or null if error.
 */
function dominant_color_rgb_to_hex( int $red, int $green, int $blue ): ?string {
	if ( ! (
		$red >= 0 && $red <= 255
		&& $green >= 0 && $green <= 255
		&& $blue >= 0 && $blue <= 255
	) ) {
		return null;
	}

	return sprintf( '%02x%02x%02x', $red, $green, $blue );
}
