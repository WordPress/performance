<?php
/**
 * Tests for generating and serving JPEG fallback images when WebP/AVIF is uploaded originally.
 *
 * @package webp-uploads
 */

use WebP_Uploads\Tests\TestCase;

/**
 * Tests for fallback JPEG generation and delivery on modern-format uploads.
 *
 * @group webp-uploads
 */
class Test_WebP_Uploads_Modern_Upload_Fallback extends TestCase {

	public function set_up(): void {
		parent::set_up();

		if ( ! wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$this->markTestSkipped( 'Mime type image/webp is not supported.' );
		}
	}

	/**
	 * Tests that uploading a WebP image with fallback output enabled generates and keeps
	 * JPEG fallbacks for full and intermediate sizes even when JPEG is larger than WebP.
	 *
	 * @covers ::webp_uploads_create_sources_property
	 * @covers ::webp_uploads_get_upload_image_mime_transforms
	 */
	public function test_webp_upload_generates_and_retains_jpeg_fallback_when_fallback_enabled(): void {
		update_option( 'perflab_modern_image_format', 'webp' );
		update_option( 'perflab_generate_webp_and_jpeg', '1' );

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/balloons.webp'
		);
		$this->assertIsInt( $attachment_id );

		$this->assertImageHasSource( $attachment_id, 'image/webp' );
		$this->assertImageHasSource( $attachment_id, 'image/jpeg' );

		$metadata = wp_get_attachment_metadata( $attachment_id );
		$file     = get_attached_file( $attachment_id, true );
		$dirname  = pathinfo( $file, PATHINFO_DIRNAME );

		$this->assertFileExists(
			path_join( $dirname, $metadata['sources']['image/jpeg']['file'] ),
			'Full-size JPEG fallback file should exist on disk.'
		);

		foreach ( array( 'thumbnail', 'medium', 'large', 'medium_large' ) as $size_name ) {
			if ( ! isset( $metadata['sizes'][ $size_name ] ) ) {
				continue;
			}
			$this->assertImageHasSizeSource( $attachment_id, $size_name, 'image/webp' );
			$this->assertImageHasSizeSource( $attachment_id, $size_name, 'image/jpeg' );
			$this->assertFileExists(
				path_join( $dirname, $metadata['sizes'][ $size_name ]['sources']['image/jpeg']['file'] ),
				sprintf( 'JPEG fallback file for size %s should exist on disk.', $size_name )
			);
		}
	}

	/**
	 * Tests that uploading a WebP image when output format is set to AVIF still generates
	 * JPEG fallbacks when fallback output is enabled.
	 *
	 * @covers ::webp_uploads_create_sources_property
	 * @covers ::webp_uploads_get_upload_image_mime_transforms
	 */
	public function test_webp_upload_generates_jpeg_fallback_when_output_format_is_avif(): void {
		update_option( 'perflab_modern_image_format', 'avif' );
		update_option( 'perflab_generate_webp_and_jpeg', '1' );

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/balloons.webp'
		);
		$this->assertIsInt( $attachment_id );

		$this->assertImageHasSource( $attachment_id, 'image/webp' );
		$this->assertImageHasSource( $attachment_id, 'image/jpeg' );
	}

	/**
	 * Tests that wp_head returns the JPEG fallback URL for a WebP upload while outside wp_head
	 * the original WebP URL is preserved.
	 *
	 * @covers ::webp_uploads_filter_wp_head_attachment_image_src
	 * @covers ::webp_uploads_filter_wp_head_attachment_url
	 * @covers ::webp_uploads_get_fallback_mime_type_image
	 */
	public function test_wp_head_serves_jpeg_fallback_for_webp_upload(): void {
		update_option( 'perflab_modern_image_format', 'webp' );
		update_option( 'perflab_generate_webp_and_jpeg', '1' );

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/balloons.webp'
		);

		// Outside wp_head, the original WebP URL should be returned.
		$outside_full_url   = wp_get_attachment_image_url( $attachment_id, 'full' );
		$outside_medium_url = wp_get_attachment_image_url( $attachment_id, 'medium' );
		$outside_raw_url    = wp_get_attachment_url( $attachment_id );

		$this->assertStringEndsWith( '.webp', $outside_full_url, 'Full URL outside wp_head should remain WebP.' );
		$this->assertStringEndsWith( '.webp', $outside_medium_url, 'Medium URL outside wp_head should remain WebP.' );
		$this->assertStringEndsWith( '.webp', $outside_raw_url, 'Attachment URL outside wp_head should remain WebP.' );

		// Inside wp_head, JPEG fallback URLs should be returned.
		$head_full_url   = '';
		$head_medium_url = '';
		$head_raw_url    = '';

		remove_all_actions( 'wp_head' );
		add_action(
			'wp_head',
			static function () use ( $attachment_id, &$head_full_url, &$head_medium_url, &$head_raw_url ): void {
				$head_full_url   = (string) wp_get_attachment_image_url( $attachment_id, 'full' );
				$head_medium_url = (string) wp_get_attachment_image_url( $attachment_id, 'medium' );
				$head_raw_url    = (string) wp_get_attachment_url( $attachment_id );
			}
		);
		do_action( 'wp_head' );

		$this->assertStringEndsWith( '.jpg', $head_full_url, 'Full URL inside wp_head should use JPEG fallback.' );
		$this->assertStringEndsWith( '.jpg', $head_medium_url, 'Medium URL inside wp_head should use JPEG fallback.' );
		$this->assertStringEndsWith( '.jpg', $head_raw_url, 'Attachment URL inside wp_head should use JPEG fallback.' );
	}

	/**
	 * Tests that a WebP upload with a generated JPEG fallback is wrapped in a picture element
	 * with a WebP source and a JPEG img fallback.
	 *
	 * @covers ::webp_uploads_wrap_image_in_picture
	 */
	public function test_picture_element_uses_jpeg_fallback_for_webp_upload(): void {
		update_option( 'perflab_modern_image_format', 'webp' );
		update_option( 'perflab_generate_webp_and_jpeg', '1' );
		$this->opt_in_to_picture_element();
		$this->mock_frontend_body_hooks();

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/balloons.webp'
		);
		$this->assertIsInt( $attachment_id );

		$image = wp_get_attachment_image(
			$attachment_id,
			'medium',
			false,
			array(
				'class' => 'wp-image-' . $attachment_id,
				'alt'   => 'Balloons',
			)
		);

		$processor = new WP_HTML_Tag_Processor( $image );

		$this->assertTrue( $processor->next_tag( array( 'tag_name' => 'PICTURE' ) ), 'WebP upload with JPEG fallback should be wrapped in a picture element.' );
		$this->assertTrue( $processor->next_tag( array( 'tag_name' => 'SOURCE' ) ), 'Picture element should contain a source tag.' );
		$this->assertSame( 'image/webp', $processor->get_attribute( 'type' ), 'Source tag should be image/webp.' );
		$this->assertStringContainsString( '.webp', (string) $processor->get_attribute( 'srcset' ), 'Source srcset should reference WebP files.' );

		$this->assertTrue( $processor->next_tag( array( 'tag_name' => 'IMG' ) ), 'Picture element should contain a fallback img tag.' );
		$this->assertStringEndsWith( '.jpg', (string) $processor->get_attribute( 'src' ), 'Inner img src should fall back to JPEG.' );
		$this->assertStringContainsString( '.jpg', (string) $processor->get_attribute( 'srcset' ), 'Inner img srcset should fall back to JPEG.' );
		$this->assertStringNotContainsString( '.webp', (string) $processor->get_attribute( 'srcset' ), 'Inner img srcset should not contain WebP URLs.' );
	}

	/**
	 * Tests that a WebP upload without fallback output enabled does not generate a JPEG fallback
	 * and is not wrapped in a picture element.
	 *
	 * @covers ::webp_uploads_wrap_image_in_picture
	 * @covers ::webp_uploads_filter_wp_head_attachment_image_src
	 */
	public function test_webp_upload_without_fallback_enabled_preserves_webp_only(): void {
		update_option( 'perflab_modern_image_format', 'webp' );
		update_option( 'perflab_generate_webp_and_jpeg', '0' );
		$this->opt_in_to_picture_element();
		$this->mock_frontend_body_hooks();

		$attachment_id = self::factory()->attachment->create_upload_object(
			TESTS_PLUGIN_DIR . '/tests/data/images/balloons.webp'
		);
		$this->assertIsInt( $attachment_id );

		$this->assertImageHasSource( $attachment_id, 'image/webp' );
		$this->assertImageNotHasSource( $attachment_id, 'image/jpeg' );

		$head_url = '';
		remove_all_actions( 'wp_head' );
		add_action(
			'wp_head',
			static function () use ( $attachment_id, &$head_url ): void {
				$head_url = (string) wp_get_attachment_image_url( $attachment_id, 'full' );
			}
		);
		do_action( 'wp_head' );

		$this->assertStringEndsWith( '.webp', $head_url, 'Without fallback enabled, wp_head should keep the WebP URL.' );

		$image     = wp_get_attachment_image( $attachment_id, 'medium', false, array( 'class' => 'wp-image-' . $attachment_id ) );
		$processor = new WP_HTML_Tag_Processor( $image );

		$this->assertFalse( $processor->next_tag( array( 'tag_name' => 'PICTURE' ) ), 'Without a JPEG fallback, image should not be wrapped in a picture element.' );
	}
}
