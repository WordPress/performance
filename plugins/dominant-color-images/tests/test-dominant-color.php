<?php

use Dominant_Color_Images\Tests\TestCase;
/**
 * Tests for Image Placeholders plugin.
 *
 * @package dominant-color-images
 */
class Test_Dominant_Color extends TestCase {

	/**
	 * Tests dominant_color_metadata().
	 *
	 * @dataProvider provider_get_dominant_color
	 *
	 * @covers ::dominant_color_metadata
	 *
	 * @param string   $image_path Image path.
	 * @param string[] $expected_color Expected color.
	 * @param bool     $expected_transparency Expected transparency.
	 * @param int|null $expected_lqip Expected LQIP value, or null if not expected.
	 */
	public function test_dominant_color_metadata( string $image_path, array $expected_color, bool $expected_transparency, ?int $expected_lqip ): void {
		$this->skip_if_mime_type_unsupported( $image_path );

		// Non-existing attachment.
		$dominant_color_metadata = dominant_color_metadata( array(), 1 );
		$this->assertSame( array(), $dominant_color_metadata );

		// Creating attachment.
		$attachment_id           = self::factory()->attachment->create_upload_object( $image_path );
		$dominant_color_metadata = dominant_color_metadata( array(), $attachment_id );
		$this->assertArrayHasKey( 'dominant_color', $dominant_color_metadata );
		$this->assertNotSame( '', $dominant_color_metadata['dominant_color'] );
		$this->assertContains( $dominant_color_metadata['dominant_color'], $expected_color );

		if ( null === $expected_lqip ) {
			$this->assertArrayNotHasKey( 'lqip', $dominant_color_metadata );
		} else {
			$this->assertArrayHasKey( 'lqip', $dominant_color_metadata );
			$this->assertSame( $expected_lqip, $dominant_color_metadata['lqip'] );
		}
	}

	/**
	 * Tests dominant_color_get_dominant_color().
	 *
	 * @dataProvider provider_get_dominant_color
	 *
	 * @param string   $image_path Image path.
	 * @param string[] $expected_color Expected color.
	 */
	public function test_dominant_color_get_dominant_color( string $image_path, array $expected_color ): void {
		$this->skip_if_mime_type_unsupported( $image_path );

		// Test when attachment is not an image.
		$non_image_attachment = self::factory()->post->create(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'application/pdf',
			)
		);
		$this->assertNull( dominant_color_get_dominant_color( $non_image_attachment ) );

		// Creating attachment.
		$attachment_id = self::factory()->attachment->create_upload_object( $image_path );
		$this->assertContains( dominant_color_get_dominant_color( $attachment_id ), $expected_color );
	}

	/**
	 * Tests has_transparency_metadata().
	 *
	 * @dataProvider provider_get_dominant_color
	 *
	 * @covers ::dominant_color_metadata
	 *
	 * @param string   $image_path Image path.
	 * @param string[] $expected_color Expected color.
	 * @param bool     $expected_transparency Expected transparency.
	 * @param int|null $expected_lqip Expected LQIP value, or null if not expected.
	 */
	public function test_has_transparency_metadata( string $image_path, array $expected_color, bool $expected_transparency, ?int $expected_lqip ): void {
		$this->skip_if_mime_type_unsupported( $image_path );

		// Non-existing attachment.
		$transparency_metadata = dominant_color_metadata( array(), 1 );
		$this->assertSame( array(), $transparency_metadata );

		$attachment_id         = self::factory()->attachment->create_upload_object( $image_path );
		$transparency_metadata = dominant_color_metadata( array(), $attachment_id );
		$this->assertArrayHasKey( 'has_transparency', $transparency_metadata );
		$this->assertSame( $expected_transparency, $transparency_metadata['has_transparency'] );

		if ( null === $expected_lqip ) {
			$this->assertArrayNotHasKey( 'lqip', $transparency_metadata );
		} else {
			$this->assertArrayHasKey( 'lqip', $transparency_metadata );
			$this->assertSame( $expected_lqip, $transparency_metadata['lqip'] );
		}
	}

	/**
	 * Tests dominant_color_get_dominant_color().
	 *
	 * @dataProvider provider_get_dominant_color
	 *
	 * @param string   $image_path Image path.
	 * @param string[] $expected_color Expected color.
	 * @param bool     $expected_transparency Expected transparency.
	 */
	public function test_dominant_color_has_transparency( string $image_path, array $expected_color, bool $expected_transparency ): void {
		$this->skip_if_mime_type_unsupported( $image_path );

		// Test when metadata is not an array.
		$invalid_meta_attachment = self::factory()->attachment->create(
			array(
				'post_mime_type' => 'image/jpeg',
			)
		);
		update_post_meta( $invalid_meta_attachment, '_wp_attachment_metadata', 'not_an_array' );
		$this->assertNull( dominant_color_has_transparency( $invalid_meta_attachment ) );

		// Test when has_transparency is not set in metadata.
		delete_post_meta( $invalid_meta_attachment, '_wp_attachment_metadata' );
		update_post_meta( $invalid_meta_attachment, '_wp_attachment_metadata', array( 'other_key' => 'value' ) );
		$this->assertNull( dominant_color_has_transparency( $invalid_meta_attachment ) );

		// Creating attachment.
		$attachment_id = self::factory()->attachment->create_upload_object( $image_path );
		$this->assertSame( $expected_transparency, dominant_color_has_transparency( $attachment_id ) );
	}

	/**
	 * Tests tag_add_adjust().
	 *
	 * @dataProvider provider_get_dominant_color
	 *
	 * @covers ::dominant_color_img_tag_add_dominant_color
	 *
	 * @param string   $image_path Image path.
	 * @param string[] $expected_color Expected color.
	 * @param bool     $expected_transparency Expected transparency.
	 */
	public function test_tag_add_adjust_to_image_attributes( string $image_path, array $expected_color, bool $expected_transparency ): void {
		$this->skip_if_mime_type_unsupported( $image_path );

		$attachment_id = self::factory()->attachment->create_upload_object( $image_path );

		list( $src, $width, $height ) = wp_get_attachment_image_src( $attachment_id );
		// Testing tag_add_adjust() with image being lazy load.
		$filtered_image_mock_lazy_load = sprintf( '<img loading="lazy" class="test" src="%s" width="%d" height="%d" alt="" />', $src, $width, $height );

		$filtered_image_tags_added = dominant_color_img_tag_add_dominant_color( $filtered_image_mock_lazy_load, 'the_content', $attachment_id );

		$this->assertStringContainsString( 'data-has-transparency="' . wp_json_encode( $expected_transparency ) . '"', $filtered_image_tags_added );

		$image_meta = wp_get_attachment_metadata( $attachment_id );

		foreach ( $expected_color as $color ) {
			if ( str_contains( $filtered_image_tags_added, $color ) ) {
				if ( $expected_transparency ) {
					$this->assertStringNotContainsString( 'data-lqip="', $filtered_image_tags_added );
					$this->assertStringNotContainsString( '--lqip:', $filtered_image_tags_added );
				} else {
					$this->assertStringContainsString( 'data-lqip="' . $image_meta['lqip'] . '"', $filtered_image_tags_added );
					$this->assertStringContainsString( '--dominant-color: #' . $color . ';', $filtered_image_tags_added );
					$this->assertStringNotContainsString( '--lqip:', $filtered_image_tags_added );
				}
				$this->assertStringContainsString( 'data-dominant-color="' . $color . '"', $filtered_image_tags_added );
				break;
			}
		}

		// Deactivate filter.
		add_filter( 'dominant_color_img_tag_add_dominant_color', '__return_false' );
		$filtered_image_tags_not_added = dominant_color_img_tag_add_dominant_color( $filtered_image_mock_lazy_load, 'the_content', $attachment_id );
		$this->assertEquals( $filtered_image_mock_lazy_load, $filtered_image_tags_not_added );
	}

	/**
	 * Tests that only img tags using double quotes are updated.
	 *
	 * @dataProvider data_dominant_color_img_tag_add_dominant_color_requires_proper_quotes
	 *
	 * @covers ::dominant_color_img_tag_add_dominant_color
	 *
	 * @param string $image    The image markup.
	 *                         Must include %s for the 'src' value.
	 * @param bool   $expected Whether the dominant color should be added.
	 */
	public function test_dominant_color_img_tag_add_dominant_color_requires_proper_quotes( string $image, bool $expected ): void {
		$attachment_id = self::factory()->attachment->create_upload_object( TESTS_PLUGIN_DIR . '/tests/data/images/red.jpg' );

		$image_url = wp_get_attachment_image_url( $attachment_id );
		$image     = sprintf( $image, $image_url );
		$result    = dominant_color_img_tag_add_dominant_color( $image, 'the_content', $attachment_id );

		if ( $expected ) {
			$this->assertStringContainsString( ' data-dominant-color=', $result );
		} else {
			$this->assertStringNotContainsString( ' data-dominant-color=', $result );
		}
	}

	/**
	 * Data provider for test_dominant_color_img_tag_add_dominant_color_requires_proper_quotes();
	 *
	 * @return array<string, mixed>
	 */
	public function data_dominant_color_img_tag_add_dominant_color_requires_proper_quotes(): array {
		return array(
			'double quotes' => array(
				'image'    => '<img src="%s" alt="">',
				'expected' => true,
			),
			'single quotes' => array(
				'image'    => "<img src='%s' alt=''>",
				'expected' => true,
			),
		);
	}

	/**
	 * Tests that dominant_color_img_tag_add_dominant_color() does not replace existing inline styles.
	 *
	 * @dataProvider data_provider_dominant_color_check_inline_style
	 *
	 * @covers ::dominant_color_img_tag_add_dominant_color
	 *
	 * @param string $filtered_image The filtered image markup.
	 *                               Must include `src="%s" width="%d" height="%d"`.
	 * @param string $expected       The expected style attribute and value.
	 */
	public function test_dominant_color_img_tag_add_dominant_color_should_add_dominant_color_inline_style( string $filtered_image, string $expected ): void {
		$attachment_id = self::factory()->attachment->create_upload_object( TESTS_PLUGIN_DIR . '/tests/data/images/red.jpg' );

		list( $src, $width, $height ) = wp_get_attachment_image_src( $attachment_id );

		$filtered_image = sprintf( $filtered_image, $src, $width, $height );

		$result = dominant_color_img_tag_add_dominant_color( $filtered_image, 'the_content', $attachment_id );
		$this->assertStringContainsString( $expected, $result );
		$this->assertStringContainsString( 'data-lqip="174772"', $result );
		$this->assertStringNotContainsString( '--lqip:', $result );
	}

	/**
	 * Data provider for test_dominant_color_img_tag_add_dominant_color_should_add_dominant_color_inline_style().
	 *
	 * @return array<string, mixed>
	 */
	public function data_provider_dominant_color_check_inline_style(): array {
		return array(
			'no existing inline styles' => array(
				'filtered_image' => '<img src="%s" width="%d" height="%d" alt="" />',
				'expected'       => '--dominant-color: #fe0000;',
			),
			'existing inline styles'    => array(
				'filtered_image' => '<img style="color: #ffffff;" src="%s" width="%d" height="%d" alt="" />',
				'expected'       => '--dominant-color: #fe0000; color: #ffffff',
			),
		);
	}

	/**
	 * Tests that the dominant color style always comes before other existing inline styles.
	 *
	 * @dataProvider data_provider_dominant_color_filter_check_inline_style
	 *
	 * @param string $style_attr The image style attribute.
	 * @param string $expected   The expected style attribute and value.
	 */
	public function test_dominant_color_update_attachment_image_attributes( string $style_attr, string $expected ): void {
		$attachment_id = self::factory()->attachment->create_upload_object( TESTS_PLUGIN_DIR . '/tests/data/images/red.jpg' );

		$attachment_image = wp_get_attachment_image( $attachment_id, 'full', false, array( 'style' => $style_attr ) );
		$this->assertStringContainsString( $expected, $attachment_image );
		$this->assertStringContainsString( 'data-lqip="174772"', $attachment_image );
		$this->assertStringNotContainsString( '--lqip:', $attachment_image );
	}

	/**
	 * Tests that the attributes are returned unchanged when no attachment post is found.
	 *
	 * The `wp_get_attachment_image_attributes` filter passes null for the attachment when
	 * `wp_get_attachment_image_src()` is filtered to return an image for an ID with no post.
	 *
	 * @covers ::dominant_color_update_attachment_image_attributes
	 */
	public function test_dominant_color_update_attachment_image_attributes_with_null_attachment(): void {
		$nonexistent_id = -1;
		$image_url      = 'https://example.com/image.jpg';
		add_filter(
			'wp_get_attachment_image_src',
			static function ( $image, $attachment_id ) use ( $nonexistent_id, $image_url ) {
				if ( $nonexistent_id === $attachment_id ) {
					return array( $image_url, 100, 100, false );
				}
				return $image;
			},
			10,
			2
		);

		$processor = new WP_HTML_Tag_Processor( wp_get_attachment_image( $nonexistent_id ) );
		$this->assertTrue( $processor->next_tag( 'IMG' ) );
		$this->assertSame( $image_url, $processor->get_attribute( 'src' ) );
		$this->assertNull( $processor->get_attribute( 'data-dominant-color' ) );
		$this->assertNull( $processor->get_attribute( 'data-has-transparency' ) );
		$this->assertNull( $processor->get_attribute( 'data-lqip' ) );

		$attr = array( 'class' => 'foo' );
		$this->assertSame( $attr, dominant_color_update_attachment_image_attributes( $attr, null ) );
	}

	/**
	 * Data provider for test_dominant_color_update_attachment_image_attributes().
	 *
	 * @return array<string, mixed>
	 */
	public function data_provider_dominant_color_filter_check_inline_style(): array {
		return array(
			'no inline styles'                   => array(
				'style_attr' => '',
				'expected'   => '--dominant-color: #fe0000;',
			),
			'inline style with end semicolon'    => array(
				'style_attr' => 'color: #ffffff;',
				'expected'   => '--dominant-color: #fe0000;color: #ffffff;',
			),
			'inline style without end semicolon' => array(
				'style_attr' => 'color: #ffffff',
				'expected'   => '--dominant-color: #fe0000;color: #ffffff',
			),
		);
	}

	/**
	 * Tests dominant_color_set_image_editors().
	 *
	 * @dataProvider provider_dominant_color_set_image_editors
	 *
	 * @covers ::dominant_color_set_image_editors
	 *
	 * @param array<string, mixed> $existing Existing.
	 * @param array<string, mixed> $expected Expected.
	 */
	public function test_dominant_color_set_image_editors( array $existing, array $expected ): void {
		$this->assertEqualSets( dominant_color_set_image_editors( $existing ), $expected );
	}

	/** @return array<string, mixed> */
	public function provider_dominant_color_set_image_editors(): array {
		return array(
			'default'  => array(
				'existing' => array(
					'WP_Image_Editor_GD',
					'WP_Image_Editor_Imagick',
				),
				'expected' => array(
					'Dominant_Color_Image_Editor_GD',
					'Dominant_Color_Image_Editor_Imagick',
				),
			),
			'filtered' => array(
				'existing' => array(
					'WP_Image_Editor_Filtered_GD',
					'WP_Image_Editor_Filtered_Imagick',
				),
				'expected' => array(
					'WP_Image_Editor_Filtered_GD',
					'WP_Image_Editor_Filtered_Imagick',
				),
			),
			'added'    => array(
				'existing' => array(
					'WP_Image_Editor_Filtered_GD',
					'WP_Image_Editor_Filtered_Imagick',
					'WP_Image_Editor_GD',
					'WP_Image_Editor_Imagick',
				),
				'expected' => array(
					'WP_Image_Editor_Filtered_GD',
					'WP_Image_Editor_Filtered_Imagick',
					'Dominant_Color_Image_Editor_GD',
					'Dominant_Color_Image_Editor_Imagick',
				),
			),
			'empty'    => array(
				'existing' => array(),
				'expected' => array(),
			),
		);
	}

	/**
	 * Tests dominant_color_rgb_to_hex().
	 *
	 * @dataProvider provider_get_hex_color
	 *
	 * @covers ::dominant_color_rgb_to_hex
	 */
	public function test_dominant_color_rgb_to_hex( int $red, int $green, int $blue, ?string $hex ): void {
		$this->assertSame( $hex, dominant_color_rgb_to_hex( $red, $green, $blue ) );
	}

	/** @return array<string, mixed> */
	public function provider_get_hex_color(): array {
		return array(
			'black'    => array(
				'red'   => 0,
				'green' => 0,
				'blue'  => 0,
				'hex'   => '000000',
			),
			'white'    => array(
				'red'   => 255,
				'green' => 255,
				'blue'  => 255,
				'hex'   => 'ffffff',
			),
			'blue'     => array(
				'red'   => 255,
				'green' => 0,
				'blue'  => 0,
				'hex'   => 'ff0000',
			),
			'teal'     => array(
				'red'   => 255,
				'green' => 255,
				'blue'  => 0,
				'hex'   => 'ffff00',
			),
			'pink'     => array(
				'red'   => 255,
				'green' => 0,
				'blue'  => 255,
				'hex'   => 'ff00ff',
			),
			'purple'   => array(
				'red'   => 88,
				'green' => 42,
				'blue'  => 158,
				'hex'   => '582a9e',
			),
			'invalid1' => array(
				'red'   => -1,
				'green' => -1,
				'blue'  => -1,
				'hex'   => null,
			),
			'invalid2' => array(
				'red'   => 256,
				'green' => 256,
				'blue'  => 256,
				'hex'   => null,
			),
		);
	}

	/**
	 * Test printing the meta generator tag.
	 *
	 * @covers ::dominant_color_render_generator
	 */
	public function test_dominant_color_render_generator(): void {
		$tag = get_echo( 'dominant_color_render_generator' );
		$this->assertStringStartsWith( '<meta', $tag );
		$this->assertStringContainsString( 'generator', $tag );
		$this->assertStringContainsString( 'dominant-color-images ' . DOMINANT_COLOR_IMAGES_VERSION, $tag );
	}

	/**
	 * @covers ::dominant_color_add_inline_style
	 */
	public function test_dominant_color_add_inline_style(): void {
		dominant_color_add_inline_style();

		// Verify the style was registered.
		$this->assertTrue( wp_style_is( 'dominant-color-styles', 'registered' ) );

		// Verify the style was enqueued.
		$this->assertTrue( wp_style_is( 'dominant-color-styles', 'enqueued' ) );

		// Verify the inline style was added.
		$inline_styles = wp_styles()->get_data( 'dominant-color-styles', 'after' );
		$this->assertIsArray( $inline_styles );
		$this->assertNotCount( 0, $inline_styles );
		$this->assertStringContainsString(
			'img[data-dominant-color]:not(.has-transparency) { background-color: var(--dominant-color); }',
			implode( '', $inline_styles )
		);
	}

	/**
	 * @covers ::dominant_color_admin_inline_style
	 */
	public function test_dominant_color_admin_inline_style(): void {
		dominant_color_admin_inline_style();

		// Verify the style was registered.
		$this->assertTrue( wp_style_is( 'dominant-color-admin-styles', 'registered' ) );

		// Verify the style was enqueued.
		$this->assertTrue( wp_style_is( 'dominant-color-admin-styles', 'enqueued' ) );

		// Verify the inline style was added.
		$inline_styles = wp_styles()->get_data( 'dominant-color-admin-styles', 'after' );
		$this->assertIsArray( $inline_styles );
		$this->assertNotCount( 0, $inline_styles );
		$this->assertStringContainsString(
			'.wp-core-ui .attachment-preview[data-dominant-color]:not(.has-transparency) { background-color: var(--dominant-color); }',
			implode( '', $inline_styles )
		);
	}

	/**
	 * @covers ::dominant_color_admin_script
	 */
	public function test_dominant_color_admin_script(): void {
		$output = get_echo( 'dominant_color_admin_script' );

		// Verify if script tag exists.
		$this->assertStringEndsWith( '</script>', trim( $output ) );

		// Verify the key elements of the script.
		$this->assertStringContainsString( 'tmpl.textContent.replace', $output );
		$this->assertStringContainsString( 'data-dominant-color', $output );
		$this->assertStringContainsString( 'data-has-transparency', $output );
		$this->assertStringContainsString( '--dominant-color', $output );
		$this->assertStringContainsString( 'data-lqip=', $output );
		$this->assertStringNotContainsString( '--lqip:', $output );
		$this->assertStringContainsString( 'typeof data.lqip', $output );
	}

	/**
	 * @covers ::dominant_color_prepare_attachment_for_js
	 */
	public function test_dominant_color_prepare_attachment_for_js(): void {
		$attachment = self::factory()->post->create_and_get( array( 'post_type' => 'attachment' ) );

		$meta = array(
			'dominant_color'   => 'ff0000',
			'has_transparency' => true,
			'lqip'             => 174772,
		);

		$response = dominant_color_prepare_attachment_for_js( array(), $attachment, $meta );

		$this->assertArrayHasKey( 'dominantColor', $response );
		$this->assertArrayHasKey( 'hasTransparency', $response );
		$this->assertArrayHasKey( 'lqip', $response );
		$this->assertEquals( 'ff0000', $response['dominantColor'] );
		$this->assertTrue( $response['hasTransparency'] );
		$this->assertSame( 174772, $response['lqip'] );

		$response_without_lqip = dominant_color_prepare_attachment_for_js( array(), $attachment, array( 'dominant_color' => 'ff0000' ) );
		$this->assertArrayHasKey( 'lqip', $response_without_lqip );
		$this->assertNull( $response_without_lqip['lqip'] );

		$meta['lqip']            = 0;
		$response_with_zero_lqip = dominant_color_prepare_attachment_for_js( array(), $attachment, $meta );
		$this->assertSame( 0, $response_with_zero_lqip['lqip'] );
	}

	/**
	 * @covers ::dominant_color_enqueue_lqip_css
	 */
	public function test_dominant_color_enqueue_lqip_css(): void {
		dominant_color_enqueue_lqip_css();

		$this->assertTrue( wp_style_is( 'dominant-color-lqip', 'registered' ) );
		$this->assertTrue( wp_style_is( 'dominant-color-lqip', 'enqueued' ) );

		$src = wp_styles()->registered['dominant-color-lqip']->src;
		$this->assertIsString( $src );
		$this->assertStringContainsString( '/assets/lqip', $src );
		$this->assertStringEndsWith( '.css', $src );
	}

	/**
	 * @covers ::dominant_color_lqip_generate
	 */
	public function test_dominant_color_lqip_generate(): void {
		require_once __DIR__ . '/../lqip-generator.php';

		$rgb      = array(
			'r' => 255,
			'g' => 0,
			'b' => 0,
		);
		$grid_rgb = array_fill( 0, 6, $rgb );
		$result   = dominant_color_lqip_generate( $rgb, $grid_rgb );

		$this->assertSame( 174781, $result );
	}

	/**
	 * Skips if MIME type is not supported.
	 *
	 * @param string $image_path Image path.
	 */
	private function skip_if_mime_type_unsupported( string $image_path ): void {
		$mime_type = wp_check_filetype( $image_path )['type'];
		if ( ! wp_image_editor_supports( array( 'mime_type' => $mime_type ) ) ) {
			$this->markTestSkipped( "Mime type $mime_type is not supported." );
		}
	}
}
