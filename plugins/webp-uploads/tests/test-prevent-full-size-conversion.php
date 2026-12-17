<?php
/**
 * Tests for preventing modern format conversion of the full-size image.
 *
 * @package webp-uploads
 */

use WebP_Uploads\Tests\TestCase;

/**
 * Tests for `webp_uploads_convert_full_size_image` filter.
 *
 * @group webp-uploads
 */
class Test_WebP_Uploads_Prevent_Full_Size_Conversion extends TestCase {

	public function set_up(): void {
		parent::set_up();

		if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$this->markTestSkipped( 'Mime type image/webp is not supported.' );
		}

		update_option( 'perflab_modern_image_format', 'webp' );
	}

	/**
	 * Tests that returning false from `webp_uploads_convert_full_size_image` keeps the full-size
	 * JPEG unconverted while still converting sub-sizes when fallback output is disabled.
	 *
	 * @covers ::webp_uploads_should_convert_full_size_image
	 * @covers ::webp_uploads_create_sources_property
	 */
	public function test_prevents_full_size_conversion_while_converting_subsizes_without_fallback(): void {
		update_option( 'perflab_generate_webp_and_jpeg', '0' );
		add_filter( 'webp_uploads_convert_full_size_image', '__return_false' );

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg'
		);
		$this->assertIsInt( $attachment_id );

		$metadata = wp_get_attachment_metadata( $attachment_id );

		$this->assertStringEndsWith( '.jpg', $metadata['file'], 'Full-size metadata file should remain JPEG.' );
		$this->assertStringEndsWith( '.jpg', (string) get_attached_file( $attachment_id ), 'Attached file should remain JPEG.' );
		$this->assertImageHasSource( $attachment_id, 'image/jpeg' );
		$this->assertImageNotHasSource( $attachment_id, 'image/webp' );

		$this->assertGreaterThan( 0, count( $metadata['sizes'] ), 'Intermediate sizes should still be generated.' );
		foreach ( array_keys( $metadata['sizes'] ) as $size_name ) {
			$this->assertImageHasSizeSource( $attachment_id, $size_name, 'image/webp' );
			$this->assertImageNotHasSizeSource( $attachment_id, $size_name, 'image/jpeg' );
		}
	}

	/**
	 * Tests that scaled full-size images (over the big image size threshold) also stay in their
	 * original format when `webp_uploads_convert_full_size_image` returns false.
	 *
	 * @covers ::webp_uploads_maybe_pause_full_size_output_format
	 * @covers ::webp_uploads_restore_output_format_for_subsizes
	 * @covers ::webp_uploads_create_sources_property
	 */
	public function test_prevents_scaled_full_size_conversion_when_over_big_image_threshold(): void {
		update_option( 'perflab_generate_webp_and_jpeg', '0' );
		add_filter( 'webp_uploads_convert_full_size_image', '__return_false' );
		add_filter(
			'big_image_size_threshold',
			static function (): int {
				return 500;
			}
		);

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg'
		);
		$this->assertIsInt( $attachment_id );

		$metadata = wp_get_attachment_metadata( $attachment_id );

		$this->assertStringEndsWith( '-scaled.jpg', $metadata['file'], 'Scaled full-size file should remain JPEG.' );
		$this->assertImageHasSource( $attachment_id, 'image/jpeg' );
		$this->assertImageNotHasSource( $attachment_id, 'image/webp' );

		$this->assertGreaterThan( 0, count( $metadata['sizes'] ), 'Intermediate sizes should still be generated.' );
		foreach ( array_keys( $metadata['sizes'] ) as $size_name ) {
			$this->assertImageHasSizeSource( $attachment_id, $size_name, 'image/webp' );
			$this->assertImageNotHasSizeSource( $attachment_id, $size_name, 'image/jpeg' );
		}
	}

	/**
	 * Tests that `webp_uploads_convert_full_size_image` also prevents full-size conversion
	 * when fallback output is enabled, while subsizes keep both JPEG and WebP sources.
	 *
	 * @covers ::webp_uploads_should_convert_full_size_image
	 * @covers ::webp_uploads_create_sources_property
	 */
	public function test_prevents_full_size_conversion_with_fallback_enabled(): void {
		update_option( 'perflab_generate_webp_and_jpeg', '1' );
		add_filter( 'webp_uploads_convert_full_size_image', '__return_false' );

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg'
		);
		$this->assertIsInt( $attachment_id );

		$this->assertImageHasSource( $attachment_id, 'image/jpeg' );
		$this->assertImageNotHasSource( $attachment_id, 'image/webp' );
		$this->assertImageHasSizeSource( $attachment_id, 'medium', 'image/jpeg' );
		$this->assertImageHasSizeSource( $attachment_id, 'medium', 'image/webp' );
	}

	/**
	 * Tests that the `$attachment_id` parameter allows per-attachment filtering.
	 *
	 * @covers ::webp_uploads_should_convert_full_size_image
	 */
	public function test_supports_per_attachment_filtering(): void {
		update_option( 'perflab_generate_webp_and_jpeg', '0' );

		$first_attachment_id = null;
		add_filter(
			'webp_uploads_convert_full_size_image',
			static function ( bool $convert, int $attachment_id ) use ( &$first_attachment_id ): bool {
				if ( null === $first_attachment_id ) {
					$first_attachment_id = $attachment_id;
				}
				return $attachment_id !== $first_attachment_id;
			},
			10,
			2
		);

		$kept_jpeg_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg'
		);
		$this->assertIsInt( $kept_jpeg_id );

		$converted_webp_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg'
		);
		$this->assertIsInt( $converted_webp_id );

		$this->assertImageHasSource( $kept_jpeg_id, 'image/jpeg' );
		$this->assertImageNotHasSource( $kept_jpeg_id, 'image/webp' );

		$this->assertImageHasSource( $converted_webp_id, 'image/webp' );
		$this->assertImageNotHasSource( $converted_webp_id, 'image/jpeg' );
	}
}
