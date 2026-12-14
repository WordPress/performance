<?php
/**
 * Tests for the improve sizes for Images.
 *
 * @package auto-sizes
 * @group   improve-calculate-sizes
 */

class Tests_Improve_Calculate_Sizes extends WP_UnitTestCase {

	/**
	 * Attachment ID.
	 *
	 * @var int
	 */
	public static $image_id;

	/**
	 * Post ID.
	 *
	 * @var int
	 */
	public static $post_id;
	/**
	 * Set up the environment for the tests.
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();

		switch_theme( 'twentytwentyfour' );

		self::$image_id = self::factory()->attachment->create_upload_object( TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg' );

		self::$post_id = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_name'   => 'test-post',
			)
		);
	}

	public function set_up(): void {
		parent::set_up();

		// Disable auto sizes.
		remove_filter( 'wp_content_img_tag', 'auto_sizes_update_content_img_tag' );

		// Disable lazy loading attribute.
		add_filter( 'wp_img_tag_add_loading_attr', '__return_false' );

		// Run each test with fresh WP_Theme_JSON data so we can filter layout values.
		wp_clean_theme_json_cache();
	}

	/**
	 * Test that AUTO_SIZES_CONSTRAINTS contains all expected keys.
	 */
	public function test_auto_sizes_constraints_keys_exist(): void {
		$expected_keys = array( 'full', 'wide', 'left', 'right', 'default', 'center' );
		$constraints   = defined( 'AUTO_SIZES_CONSTRAINTS' ) ? constant( 'AUTO_SIZES_CONSTRAINTS' ) : $GLOBALS['AUTO_SIZES_CONSTRAINTS'];
		$this->assertIsArray( $constraints );
		foreach ( $expected_keys as $key ) {
			$this->assertArrayHasKey( $key, $constraints, "Key '{$key}' not found in AUTO_SIZES_CONSTRAINTS." );
		}
	}

	/**
	 * Test that AUTO_SIZES_CONSTRAINTS values are as expected.
	 */
	public function test_auto_sizes_constraints_values(): void {
		$expected    = array(
			'full'    => 0,
			'wide'    => 1,
			'left'    => 2,
			'right'   => 2,
			'default' => 3,
			'center'  => 3,
		);
		$constraints = defined( 'AUTO_SIZES_CONSTRAINTS' ) ? constant( 'AUTO_SIZES_CONSTRAINTS' ) : $GLOBALS['AUTO_SIZES_CONSTRAINTS'];
		$this->assertEquals( $expected, $constraints );
	}

	/**
	 * Test that if disable responsive image then it will not add sizes attribute.
	 */
	public function test_that_if_disable_responsive_image_then_it_will_not_add_sizes_attribute(): void {
		// Disable responsive images.
		add_filter( 'wp_calculate_image_sizes', '__return_false' );

		$image_size = 'large';

		$block_content = '<!-- wp:image {"id":' . self::$image_id . ',"sizeSlug":"' . $image_size . '","linkDestination":"none"} --><figure class="wp-block-image size-' . $image_size . '"><img src="' . wp_get_attachment_image_url( self::$image_id, $image_size ) . '" alt="" class="wp-image-' . self::$image_id . '"/></figure><!-- /wp:image -->';

		$result = apply_filters( 'the_content', $block_content );

		$img_processor = new WP_HTML_Tag_Processor( $result );
		$this->assertTrue( $img_processor->next_tag( array( 'tag_name' => 'IMG' ) ) );
		$this->assertNull( $img_processor->get_attribute( 'sizes' ), 'The sizes attribute should not added in IMG tag.' );
	}

	/**
	 * Test the image block with different image sizes and full alignment.
	 *
	 * @dataProvider data_image_sizes
	 *
	 * @param string $image_size Image size.
	 */
	public function test_image_block_with_full_alignment( string $image_size ): void {
		$block_content = $this->get_image_block_markup( self::$image_id, $image_size, 'full' );

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="100vw" ', $result );
	}

	/**
	 * Test the cover block with full alignment.
	 */
	public function test_cover_block_with_full_alignment(): void {
		$image_url     = wp_get_attachment_image_url( self::$image_id, 'full' );
		$block_content = '<!-- wp:cover {"url":"' . $image_url . '","id":' . self::$image_id . ',"dimRatio":50,"align":"full","style":{"color":{}}} -->
		<div class="wp-block-cover alignfull"><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><img class="wp-block-cover__image-background wp-image-' . self::$image_id . '" alt="" src="' . $image_url . '" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","fontSize":"large"} -->
		<p class="has-text-align-center has-large-font-size"></p>
		<!-- /wp:paragraph --></div></div>
		<!-- /wp:cover -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="100vw" ', $result );
	}

	/**
	 * Test the image block with different image sizes and wide alignment.
	 *
	 * @dataProvider data_image_sizes
	 *
	 * @param string $image_size Image size.
	 */
	public function test_image_block_with_wide_alignment( string $image_size ): void {
		$block_content = $this->get_image_block_markup( self::$image_id, $image_size, 'wide' );

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="(max-width: 1280px) 100vw, 1280px" ', $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<array<string>> The image sizes.
	 */
	public static function data_image_sizes(): array {
		return array(
			'Return full or wideSize 1280px instead of medium size 300px'  => array(
				'medium',
			),
			'Return full or wideSize 1280px instead of large size 1024px'  => array(
				'large',
			),
			'Return full or wideSize 1280px instead of full size 1080px'  => array(
				'full',
			),
		);
	}

	/**
	 * Test the cover block with wide alignment.
	 */
	public function test_cover_block_with_wide_alignment(): void {
		$image_url     = wp_get_attachment_image_url( self::$image_id, 'full' );
		$block_content = '<!-- wp:cover {"url":"' . $image_url . '","id":' . self::$image_id . ',"dimRatio":50,"align":"wide","style":{"color":{}}} -->
		<div class="wp-block-cover alignwide"><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><img class="wp-block-cover__image-background wp-image-' . self::$image_id . '" alt="" src="' . $image_url . '" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","fontSize":"large"} -->
		<p class="has-text-align-center has-large-font-size"></p>
		<!-- /wp:paragraph --></div></div>
		<!-- /wp:cover -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="(max-width: 1280px) 100vw, 1280px" ', $result );
	}

	/**
	 * Test the image block with different image sizes and default alignment (contentSize).
	 *
	 * @dataProvider data_image_sizes_for_default_alignment
	 *
	 * @param string $image_size Image size.
	 * @param string $expected   Expected output.
	 * @param bool   $is_resize  Whether resize or not.
	 */
	public function test_image_block_with_default_alignment( string $image_size, string $expected, bool $is_resize = false ): void {
		if ( $is_resize ) {
			$block_content = '<!-- wp:image {"id":' . self::$image_id . ',"width":"100px","sizeSlug":"' . $image_size . '","linkDestination":"none"} --><figure class="wp-block-image size-' . $image_size . '"><img src="' . wp_get_attachment_image_url( self::$image_id, $image_size ) . '"  style="width:100px" alt="" class="wp-image-' . self::$image_id . '"/></figure><!-- /wp:image -->';
		} else {
			$block_content = '<!-- wp:image {"id":' . self::$image_id . ',"sizeSlug":"' . $image_size . '","linkDestination":"none"} --><figure class="wp-block-image size-' . $image_size . '"><img src="' . wp_get_attachment_image_url( self::$image_id, $image_size ) . '" alt="" class="wp-image-' . self::$image_id . '"/></figure><!-- /wp:image -->';
		}

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The image sizes.
	 */
	public static function data_image_sizes_for_default_alignment(): array {
		return array(
			'Return medium image size 300px instead of contentSize 620px'                          => array(
				'medium',
				'sizes="(max-width: 300px) 100vw, 300px" ',
			),
			'Return contentSize 620px instead of large image size 1024px'                          => array(
				'large',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px instead of full image size 1080px'                           => array(
				'full',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return resized size 100px instead of contentSize 620px or medium image size 300px'    => array(
				'medium',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				true,
			),
			'Return resized size 100px instead of contentSize 620px or large image size 1024px'    => array(
				'large',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				true,
			),
			'Return resized size 100px instead of contentSize 620px or full image size 1080px'     => array(
				'full',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				true,
			),
		);
	}

	/**
	 * Test the cover block with default alignment (contentSize).
	 */
	public function test_cover_block_with_default_alignment(): void {
		$image_url     = wp_get_attachment_image_url( self::$image_id, 'full' );
		$block_content = '<!-- wp:cover {"url":"' . $image_url . '","id":' . self::$image_id . ',"dimRatio":50,"style":{"color":{}}} -->
		<div class="wp-block-cover alignwide"><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><img class="wp-block-cover__image-background wp-image-' . self::$image_id . '" alt="" src="' . $image_url . '" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","fontSize":"large"} -->
		<p class="has-text-align-center has-large-font-size"></p>
		<!-- /wp:paragraph --></div></div>
		<!-- /wp:cover -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="(max-width: 620px) 100vw, 620px" ', $result );
	}

	/**
	 * Test the image block with different image sizes and left, right and center alignment.
	 *
	 * @dataProvider data_image_sizes_for_left_right_center_alignment
	 *
	 * @param string $image_size Image size.
	 * @param string $expected   Expected output.
	 * @param string $alignment  Alignment of the image.
	 * @param bool   $is_resize  Whether resize or not.
	 */
	public function test_image_block_with_left_right_center_alignment( string $image_size, string $expected, string $alignment, bool $is_resize = false ): void {
		if ( $is_resize ) {
			$block_content = '<!-- wp:image {"id":' . self::$image_id . ',"width":"100px","sizeSlug":"' . $image_size . '","linkDestination":"none","align":"' . $alignment . '"} --><figure class="wp-block-image size-' . $image_size . '"><img src="' . wp_get_attachment_image_url( self::$image_id, $image_size ) . '"  style="width:100px" alt="" class="wp-image-' . self::$image_id . '"/></figure><!-- /wp:image -->';
		} else {
			$block_content = '<!-- wp:image {"id":' . self::$image_id . ',"sizeSlug":"' . $image_size . '","linkDestination":"none","align":"' . $alignment . '"} --><figure class="wp-block-image size-' . $image_size . '"><img src="' . wp_get_attachment_image_url( self::$image_id, $image_size ) . '" alt="" class="wp-image-' . self::$image_id . '"/></figure><!-- /wp:image -->';
		}

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The image sizes and alignments.
	 */
	public static function data_image_sizes_for_left_right_center_alignment(): array {
		return array(
			'Return medium image size 300px with left alignment'                                    => array(
				'medium',
				'sizes="(max-width: 300px) 100vw, 300px" ',
				'left',
			),
			'Return large image size 1024px with left alignment'                                    => array(
				'large',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
				'left',
			),
			'Return full image size 1080px with left alignment'                                     => array(
				'full',
				'sizes="(max-width: 1080px) 100vw, 1080px" ',
				'left',
			),
			'Return medium image size 300px with right alignment'                                   => array(
				'medium',
				'sizes="(max-width: 300px) 100vw, 300px" ',
				'right',
			),
			'Return large image size 1024px with right alignment'                                   => array(
				'large',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
				'right',
			),
			'Return full image size 1080px with right alignment'                                    => array(
				'full',
				'sizes="(max-width: 1080px) 100vw, 1080px" ',
				'right',
			),
			'Return medium image size 300px with center alignment'                                  => array(
				'medium',
				'sizes="(max-width: 300px) 100vw, 300px" ',
				'center',
			),
			'Return large image size 620px with center alignment'                                  => array(
				'large',
				'sizes="(max-width: 620px) 100vw, 620px" ',
				'center',
			),
			'Return full image size 620px with center alignment'                                   => array(
				'full',
				'sizes="(max-width: 620px) 100vw, 620px" ',
				'center',
			),
			'Return resized size 100px instead of medium image size 300px with left alignment'      => array(
				'medium',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'left',
				true,
			),
			'Return resized size 100px instead of large image size 1024px with left alignment'      => array(
				'large',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'left',
				true,
			),
			'Return resized size 100px instead of full image size 1080px with left alignment'       => array(
				'full',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'left',
				true,
			),
			'Return resized size 100px instead of medium image size 300px with right alignment'     => array(
				'medium',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'right',
				true,
			),
			'Return resized size 100px instead of large image size 1024px with right alignment'     => array(
				'large',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'right',
				true,
			),
			'Return resized size 100px instead of full image size 1080px with right alignment'      => array(
				'full',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'right',
				true,
			),
			'Return resized size 100px instead of medium image size 300px with center alignment'    => array(
				'medium',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'center',
				true,
			),
			'Return resized size 100px instead of large image size 1024px with center alignment'    => array(
				'large',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'center',
				true,
			),
			'Return resized size 100px instead of full image size 1080px with center alignment'     => array(
				'full',
				'sizes="(max-width: 100px) 100vw, 100px" ',
				'center',
				true,
			),
		);
	}

	/**
	 * Test the cover block with left, right and center alignment.
	 *
	 * @dataProvider data_image_left_right_center_alignment
	 *
	 * @param string $alignment Alignment of the image.
	 * @param string $expected  Expected output.
	 */
	public function test_cover_block_with_left_right_center_alignment( string $alignment, string $expected ): void {
		$image_url     = wp_get_attachment_image_url( self::$image_id, 'full' );
		$block_content = '<!-- wp:cover {"url":"' . $image_url . '","id":' . self::$image_id . ',"dimRatio":50,"align":"' . $alignment . '","style":{"color":{}}} -->
		<div class="wp-block-cover align' . $alignment . '"><span aria-hidden="true" class="wp-block-cover__background has-background-dim"></span><img class="wp-block-cover__image-background wp-image-' . self::$image_id . '" alt="" src="' . $image_url . '" data-object-fit="cover"/><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"align":"center","fontSize":"large"} -->
		<p class="has-text-align-center has-large-font-size"></p>
		<!-- /wp:paragraph --></div></div>
		<!-- /wp:cover -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<array<string>> The image sizes.
	 */
	public static function data_image_left_right_center_alignment(): array {
		return array(
			array( 'left', 'sizes="(max-width: 420px) 100vw, 420px' ),
			array( 'right', 'sizes="(max-width: 420px) 100vw, 420px' ),
			array( 'center', 'sizes="(max-width: 620px) 100vw, 620px' ),
		);
	}

	/**
	 * Test the function when no image is present.
	 */
	public function test_no_image(): void {
		$block_content = '<!-- wp:paragraph -->
		<p class="wp-block-paragraph">No image here</p>
		<!-- /wp:paragraph -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( '<p class="wp-block-paragraph">No image here</p>', $result );
	}

	/**
	 * Test that the layout property of a group block is passed by context to the image block.
	 *
	 * @dataProvider data_ancestor_and_image_block_alignment
	 *
	 * @param string $ancestor_block_alignment Ancestor block alignment.
	 * @param string $image_block_alignment    Image block alignment.
	 * @param string $expected                 Expected output.
	 */
	public function test_ancestor_layout_is_passed_by_context( string $ancestor_block_alignment, string $image_block_alignment, string $expected ): void {
		$block_content = $this->get_group_block_markup(
			$this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment ),
			array(
				'align' => $ancestor_block_alignment,
			)
		);

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The ancestor and image alignments.
	 */
	public static function data_ancestor_and_image_block_alignment(): array {
		return array(
			// Parent default alignment.
			'Return contentSize 620px, parent block default alignment, image block default alignment' => array(
				'',
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block wide alignment'    => array(
				'',
				'wide',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block full alignment'    => array(
				'',
				'full',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block left alignment'    => array(
				'',
				'left',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block center alignment'  => array(
				'',
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block right alignment'   => array(
				'',
				'right',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),

			// Parent wide alignment.
			'Return contentSize 620px, parent block wide alignment, image block default alignment'    => array(
				'wide',
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return wideSize 1280px, parent block wide alignment, image block wide alignment'         => array(
				'wide',
				'wide',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return wideSize 1280px, parent block wide alignment, image block full alignment'         => array(
				'wide',
				'full',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return image size 1024px, parent block wide alignment, image block left alignment'       => array(
				'wide',
				'left',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Return image size 620px, parent block wide alignment, image block center alignment'     => array(
				'wide',
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return image size 1024px, parent block wide alignment, image block right alignment'      => array(
				'wide',
				'right',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),

			// Parent full alignment.
			'Return contentSize 620px, parent block full alignment, image block default alignment'    => array(
				'full',
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return wideSize 1280px, parent block full alignment, image block wide alignment'         => array(
				'full',
				'wide',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return full size, parent block full alignment, image block full alignment'               => array(
				'full',
				'full',
				'sizes="100vw" ',
			),
			'Return image size 1024px, parent block full alignment, image block left alignment'       => array(
				'full',
				'left',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Return image size 620px, parent block full alignment, image block center alignment'     => array(
				'full',
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return image size 1024px, parent block full alignment, image block right alignment'      => array(
				'full',
				'right',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
		);
	}

	/**
	 * Test sizes attributes when alignments use relative units.
	 *
	 * @dataProvider data_image_blocks_with_relative_alignment
	 *
	 * @param string $ancestor_alignment Ancestor alignment.
	 * @param string $image_alignment    Image alignment.
	 * @param string $expected           Expected output.
	 */
	public function test_sizes_with_relative_layout_sizes( string $ancestor_alignment, string $image_alignment, string $expected ): void {
		add_filter( 'wp_theme_json_data_user', array( $this, 'filter_theme_json_layout_sizes' ) );

		$block_content = $this->get_group_block_markup(
			$this->get_image_block_markup( self::$image_id, 'large', $image_alignment ),
			array(
				'align' => $ancestor_alignment,
			)
		);

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The ancestor and image alignments.
	 */
	public static function data_image_blocks_with_relative_alignment(): array {
		return array(
			// Parent default alignment.
			'Return contentSize 50vw, parent block default alignment, image block default alignment' => array(
				'',
				'',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return contentSize 50vw, parent block default alignment, image block wide alignment'    => array(
				'',
				'wide',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return contentSize 50vw, parent block default alignment, image block full alignment'    => array(
				'',
				'full',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return contentSize 50vw, parent block default alignment, image block left alignment'    => array(
				'',
				'left',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return contentSize 50vw, parent block default alignment, image block center alignment'  => array(
				'',
				'center',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return contentSize 50vw, parent block default alignment, image block right alignment'   => array(
				'',
				'right',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),

			// Parent wide alignment.
			'Return contentSize 50vw, parent block wide alignment, image block default alignment'    => array(
				'wide',
				'',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return wideSize 75vw, parent block wide alignment, image block wide alignment'         => array(
				'wide',
				'wide',
				'sizes="(max-width: 75vw) 100vw, 75vw" ',
			),
			'Return wideSize 75vw, parent block wide alignment, image block full alignment'         => array(
				'wide',
				'full',
				'sizes="(max-width: 75vw) 100vw, 75vw" ',
			),
			'Return image size 1024px, parent block wide alignment, image block left alignment'       => array(
				'wide',
				'left',
				'sizes="(max-width: min(75vw, 1024px)) 100vw, min(75vw, 1024px)" ',
			),
			'Return image size 620px, parent block wide alignment, image block center alignment'     => array(
				'wide',
				'center',
				'sizes="(max-width: min(50vw, 1024px)) 100vw, min(50vw, 1024px)" ',
			),
			'Return image size 1024px, parent block wide alignment, image block right alignment'      => array(
				'wide',
				'right',
				'sizes="(max-width: min(75vw, 1024px)) 100vw, min(75vw, 1024px)" ',
			),
		);
	}

	/**
	 * Test the image block with different alignment in classic theme.
	 *
	 * @dataProvider data_image_blocks_with_relative_alignment_for_classic_theme
	 *
	 * @param string $image_alignment Image alignment.
	 */
	public function test_image_block_with_different_alignment_in_classic_theme( string $image_alignment ): void {
		switch_theme( 'twentytwentyone' );

		$block_content = $this->get_image_block_markup( self::$image_id, 'large', $image_alignment );

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="(max-width: 1024px) 100vw, 1024px" ', $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<array<string>> The ancestor and image alignments.
	 */
	public static function data_image_blocks_with_relative_alignment_for_classic_theme(): array {
		return array(
			array( '' ),
			array( 'wide' ),
			array( 'left' ),
			array( 'center' ),
			array( 'right' ),
		);
	}

	/**
	 * Test that the layout property of a column block is passed by context to the image block.
	 *
	 * @dataProvider data_image_block_with_column_block
	 *
	 * @param string $ancestor_block_alignment Ancestor block alignment.
	 * @param string $image_block_alignment    Image block alignment.
	 * @param string $expected                 Expected output.
	 */
	public function test_image_block_with_single_column_block( string $ancestor_block_alignment, string $image_block_alignment, string $expected ): void {
		$block_content = $this->get_columns_block_markup(
			$this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment ),
			array(
				'align' => $ancestor_block_alignment,
			)
		);

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The ancestor and image alignments.
	 */
	public static function data_image_block_with_column_block(): array {
		return array(
			// Parent default alignment.
			'Return contentSize 620px, parent block default alignment, image block default alignment' => array(
				'',
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block wide alignment'    => array(
				'',
				'wide',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block full alignment'    => array(
				'',
				'full',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block left alignment'    => array(
				'',
				'left',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block center alignment'  => array(
				'',
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px, parent block default alignment, image block right alignment'   => array(
				'',
				'right',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),

			// Parent wide alignment.
			'Return contentSize 620px, parent block wide alignment, image block default alignment'    => array(
				'wide',
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return wideSize 1280px, parent block wide alignment, image block wide alignment'         => array(
				'wide',
				'wide',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return wideSize 1280px, parent block wide alignment, image block full alignment'         => array(
				'wide',
				'full',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return image size 1024px, parent block wide alignment, image block left alignment'       => array(
				'wide',
				'left',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Return image size 620px, parent block wide alignment, image block center alignment'     => array(
				'wide',
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return image size 1024px, parent block wide alignment, image block right alignment'      => array(
				'wide',
				'right',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),

			// Parent full alignment.
			'Return contentSize 620px, parent block full alignment, image block default alignment'    => array(
				'full',
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return wideSize 1280px, parent block full alignment, image block wide alignment'         => array(
				'full',
				'wide',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return full size, parent block full alignment, image block full alignment'               => array(
				'full',
				'full',
				'sizes="100vw" ',
			),
			'Return image size 1024px, parent block full alignment, image block left alignment'       => array(
				'full',
				'left',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Return image size 620px, parent block full alignment, image block center alignment'     => array(
				'full',
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return image size 1024px, parent block full alignment, image block right alignment'      => array(
				'full',
				'right',
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
		);
	}

	/**
	 * Test that the layout property of a column block is passed by context to the image block.
	 *
	 * @dataProvider data_image_block_with_two_equal_column_block
	 *
	 * @param string $ancestor_block_alignment Ancestor block alignment.
	 * @param string $image_block_alignment    Image block alignment.
	 * @param string $expected                 Expected output.
	 */
	public function test_image_block_with_two_equal_column_block( string $ancestor_block_alignment, string $image_block_alignment, string $expected ): void {
		$block_content = $this->get_columns_block_markup(
			$this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment ),
			array(
				'align' => $ancestor_block_alignment,
			),
			array(
				'50%'    => true,
				'49.99%' => false,
			)
		);

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The ancestor and image alignments.
	 */
	public static function data_image_block_with_two_equal_column_block(): array {
		return array(
			// Parent default alignment.
			'Return half size of contentSize 310px, parent block default alignment, image block default alignment' => array(
				'',
				'',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of contentSize 310px, parent block default alignment, image block wide alignment'    => array(
				'',
				'wide',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of contentSize 310px, parent block default alignment, image block full alignment'    => array(
				'',
				'full',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of contentSize 310px, parent block default alignment, image block left alignment'    => array(
				'',
				'left',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of contentSize 310px, parent block default alignment, image block center alignment'  => array(
				'',
				'center',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of contentSize 310px, parent block default alignment, image block right alignment'   => array(
				'',
				'right',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),

			// Parent wide alignment.
			'Return half size of contentSize 310px, parent block wide alignment, image block default alignment'    => array(
				'wide',
				'',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of wideSize 640px, parent block wide alignment, image block wide alignment'         => array(
				'wide',
				'wide',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Return half size of wideSize 640px, parent block wide alignment, image block full alignment'         => array(
				'wide',
				'full',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Return half size of wideSize 640px, parent block wide alignment, image block left alignment'       => array(
				'wide',
				'left',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Return half size of contentSize 310px, parent block wide alignment, image block center alignment'     => array(
				'wide',
				'center',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of wideSize 640px, parent block wide alignment, image block right alignment'      => array(
				'wide',
				'right',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),

			// Parent full alignment.
			'Return half size of contentSize 310px, parent block full alignment, image block default alignment'    => array(
				'full',
				'',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of wideSize 640px, parent block full alignment, image block wide alignment'         => array(
				'full',
				'wide',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Return full size, parent block full alignment, image block full alignment'               => array(
				'full',
				'full',
				'sizes="100vw" ',
			),
			'Return half size of wideSize 640px, parent block full alignment, image block left alignment'       => array(
				'full',
				'left',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Return half size of contentSize 310px, parent block full alignment, image block center alignment'     => array(
				'full',
				'center',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Return half size of wideSize 640px, parent block full alignment, image block right alignment'      => array(
				'full',
				'right',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
		);
	}

	/**
	 * Test that the layout property of a column block is passed by context to the image block.
	 *
	 * @dataProvider data_image_block_with_two_different_width_column_block
	 *
	 * @param string $ancestor_block_alignment Ancestor block alignment.
	 * @param string $image_block_alignment    Image block alignment.
	 * @param string $expected                 Expected output.
	 */
	public function test_image_block_with_two_different_width_column_block( string $ancestor_block_alignment, string $image_block_alignment, string $expected ): void {
		$block_content = $this->get_columns_block_markup(
			$this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment ),
			array(
				'align' => $ancestor_block_alignment,
			),
			array(
				'66.66%' => true,
				'33.33%' => false,
			)
		);

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, bool|string>> The ancestor and image alignments.
	 */
	public static function data_image_block_with_two_different_width_column_block(): array {
		return array(
			// Parent default alignment.
			'Return 66.66% width of contentSize 413px, parent block default alignment, image block default alignment' => array(
				'',
				'',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block default alignment, image block wide alignment'    => array(
				'',
				'wide',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block default alignment, image block full alignment'    => array(
				'',
				'full',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block default alignment, image block left alignment'    => array(
				'',
				'left',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block default alignment, image block center alignment'  => array(
				'',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block default alignment, image block right alignment'   => array(
				'',
				'right',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),

			// Parent wide alignment.
			'Return 66.66% width of contentSize 413px, parent block wide alignment, image block default alignment'    => array(
				'wide',
				'',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, parent block wide alignment, image block wide alignment'         => array(
				'wide',
				'wide',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of wideSize 853px, parent block wide alignment, image block full alignment'         => array(
				'wide',
				'full',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of wideSize 853px, parent block wide alignment, image block left alignment'       => array(
				'wide',
				'left',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block wide alignment, image block center alignment'     => array(
				'wide',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, parent block wide alignment, image block right alignment'      => array(
				'wide',
				'right',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),

			// Parent full alignment.
			'Return 66.66% width of contentSize 413px, parent block full alignment, image block default alignment'    => array(
				'full',
				'',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, parent block full alignment, image block wide alignment'         => array(
				'full',
				'wide',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return full size, parent block full alignment, image block full alignment'               => array(
				'full',
				'full',
				'sizes="100vw" ',
			),
			'Return 66.66% width of wideSize 853px, parent block full alignment, image block left alignment'       => array(
				'full',
				'left',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of contentSize 413px, parent block full alignment, image block center alignment'     => array(
				'full',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, parent block full alignment, image block right alignment'      => array(
				'full',
				'right',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
		);
	}

	/**
	 * Test that the layout property of a column block is passed by context to the image block.
	 *
	 * @dataProvider data_image_block_with_parent_columns_and_its_parent_group_block
	 *
	 * @param string $group_block_alignment   Group block alignment.
	 * @param string $columns_block_alignment Columns block alignment.
	 * @param string $image_block_alignment   Image block alignment.
	 * @param string $expected                Expected output.
	 */
	public function test_image_block_with_parent_columns_and_its_parent_group_block( string $group_block_alignment, string $columns_block_alignment, string $image_block_alignment, string $expected ): void {
		$block_content = $this->get_group_block_markup(
			$this->get_columns_block_markup(
				$this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment ),
				array(
					'align' => $columns_block_alignment,
				),
				array(
					'66.66%' => true,
					'33.33%' => false,
				)
			),
			array(
				'align' => $group_block_alignment,
			)
		);

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( $expected, $result );
	}

	/**
	 * Data provider.
	 *
	 * @return array<string, array<int, string>> The ancestor and image alignments.
	 */
	public static function data_image_block_with_parent_columns_and_its_parent_group_block(): array {
		return array(
			// Parent default alignment.
			'Return 66.66% width of contentSize 413px, group block default alignment, columns block default alignment, image block default alignment' => array(
				'',
				'',
				'',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block default alignment, columns block default alignment, image block wide alignment' => array(
				'',
				'',
				'wide',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block default alignment, columns block default alignment, image block full alignment' => array(
				'',
				'',
				'full',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block default alignment, columns block default alignment, image block left alignment' => array(
				'',
				'',
				'left',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px,group block default alignment, columns block default alignment, image block center alignment' => array(
				'',
				'',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block default alignment, columns block default alignment, image block right alignment' => array(
				'',
				'',
				'right',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),

			// Parent wide alignment.
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block default alignment, image block default alignment' => array(
				'wide',
				'',
				'',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block default alignment, image block wide alignment' => array(
				'wide',
				'',
				'wide',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block default alignment, image block full alignment' => array(
				'wide',
				'',
				'full',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block default alignment, image block left alignment' => array(
				'wide',
				'',
				'left',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block default alignment, image block center alignment' => array(
				'wide',
				'',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block default alignment, image block right alignment' => array(
				'wide',
				'',
				'right',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),

			// Parent full alignment.
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block default alignment, image block default alignment' => array(
				'full',
				'',
				'',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block default alignment, image block wide alignment' => array(
				'full',
				'',
				'wide',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block default alignment, image block full alignment' => array(
				'full',
				'',
				'full',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block default alignment, image block left alignment' => array(
				'full',
				'',
				'left',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block default alignment, image block center alignment' => array(
				'full',
				'',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block default alignment, image block right alignment' => array(
				'full',
				'',
				'right',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, group block full alignment, columns block wide alignment, image block left alignment' => array(
				'full',
				'wide',
				'left',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block wide alignment, image block center alignment' => array(
				'full',
				'wide',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, group block full alignment, columns block wide alignment, image block right alignment' => array(
				'full',
				'wide',
				'right',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of wideSize 853px, group block wide alignment, columns block wide alignment, image block left alignment' => array(
				'wide',
				'wide',
				'left',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of contentSize 413px, group block wide alignment, columns block wide alignment, image block center alignment' => array(
				'wide',
				'wide',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, group block wide alignment, columns block wide alignment, image block right alignment' => array(
				'wide',
				'wide',
				'right',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of wideSize 853px, group block full alignment, columns block full alignment, image block left alignment' => array(
				'full',
				'full',
				'left',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
			'Return 66.66% width of contentSize 413px, group block full alignment, columns block full alignment, image block center alignment' => array(
				'full',
				'full',
				'center',
				'sizes="(max-width: 413px) 100vw, 413px" ',
			),
			'Return 66.66% width of wideSize 853px, group block full alignment, columns block full alignment, image block right alignment' => array(
				'full',
				'full',
				'right',
				'sizes="(max-width: 853px) 100vw, 853px" ',
			),
		);
	}

	/**
	 * Test that the image block in a two-column layout renders the correct sizes attribute.
	 *
	 * @cover ::auto_sizes_filter_image_tag
	 * @cover ::auto_sizes_filter_render_block_context
	 */
	public function test_image_block_in_two_column_layout_renders_correct_sizes_attribute(): void {
		$block_content = '<!-- wp:columns -->
			<div class="wp-block-columns"><!-- wp:column -->
			<div class="wp-block-column">
			' . $this->get_image_block_markup( self::$image_id, 'large' ) . '
			</div>
			<!-- /wp:column -->
			<!-- wp:column -->
			<div class="wp-block-column"></div>
			<!-- /wp:column --></div>
			<!-- /wp:columns -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="(max-width: 310px) 100vw, 310px" ', $result );
	}

	/**
	 * Test that the image block in a three-column layout renders the correct sizes attribute.
	 *
	 * @cover ::auto_sizes_filter_image_tag
	 * @cover ::auto_sizes_filter_render_block_context
	 */
	public function test_image_block_in_three_column_layout_renders_correct_sizes_attribute(): void {
		$block_content = '<!-- wp:columns -->
			<div class="wp-block-columns"><!-- wp:column -->
			<div class="wp-block-column">
			' . $this->get_image_block_markup( self::$image_id, 'large' ) . '
			</div>
			<!-- /wp:column -->
			<!-- wp:column -->
			<div class="wp-block-column"></div>
			<!-- /wp:column -->
			<!-- wp:column -->
			<div class="wp-block-column"></div>
			<!-- /wp:column --></div>
			<!-- /wp:columns -->';

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( 'sizes="(max-width: 206px) 100vw, 206px" ', $result );
	}

	/**
	 * Verifies that the post featured image block does not render when no featured image is set for the post.
	 */
	public function test_post_featured_image_block_without_featured_image(): void {
		$block_content = '<!-- wp:post-featured-image /-->';

		// Set up global $post so 'the_content' filter works as expected.
		global $post;
		$post = get_post( self::$post_id );
		setup_postdata( $post );

		$result = apply_filters( 'the_content', $block_content );

		$this->assertStringContainsString( '', $result );

		wp_reset_postdata();
	}

	/**
	 * Test that the post featured image block renders correctly with different image sizes.
	 *
	 * @dataProvider data_post_featured_image_block_image_sizes
	 *
	 * @param string $image_size Image size.
	 * @param string $expected   Expected output.
	 */
	public function test_post_featured_image_block_with_different_image_size( string $image_size, string $expected ): void {
		update_post_meta( self::$post_id, '_thumbnail_id', self::$image_id );

		$block_content = '<!-- wp:post-featured-image {"sizeSlug":"' . $image_size . '"} /-->';

		// Set up global $post so 'the_content' filter works as expected.
		global $post;
		$post = get_post( self::$post_id );
		setup_postdata( $post );

		$result = apply_filters( 'the_content', $block_content );

		// Check that the featured image block renders the image and has a sizes attribute.
		$this->assertStringContainsString( 'wp-block-post-featured-image', $result );
		$this->assertStringContainsString( $expected, $result );

		wp_reset_postdata();
	}

	/**
	 * Data provider.
	 *
	 * @return array<array<string>> The image sizes.
	 */
	public static function data_post_featured_image_block_image_sizes(): array {
		return array(
			'Return thumbnail image size 150px' => array(
				'thumbnail',
				'sizes="(max-width: 150px) 100vw, 150px" ',
			),
			'Return contentSize 620px instead of medium size 300px' => array(
				'medium',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px instead of large size 1024px' => array(
				'large',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return contentSize 620px instead of full size 1080px' => array(
				'full',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
		);
	}

	/**
	 * Test that the post featured image block renders correctly with different alignment.
	 *
	 * @dataProvider data_post_featured_image_block_alignment
	 *
	 * @param string $alignment Alignment of the image.
	 * @param string $expected  Expected output.
	 */
	public function test_post_featured_image_block_with_different_alignment( string $alignment, string $expected ): void {
		update_post_meta( self::$post_id, '_thumbnail_id', self::$image_id );

		$block_content = '<!-- wp:post-featured-image {"align":"' . $alignment . '"} /-->';

		// Set up global $post so 'the_content' filter works as expected.
		global $post;
		$post = get_post( self::$post_id );
		setup_postdata( $post );

		$result = apply_filters( 'the_content', $block_content );

		// Check that the featured image block renders the image and has a sizes attribute.
		$this->assertStringContainsString( 'wp-block-post-featured-image', $result );
		$this->assertStringContainsString( $expected, $result );

		wp_reset_postdata();
	}

	/**
	 * Data provider.
	 *
	 * @return array<array<string>> The image sizes.
	 */
	public static function data_post_featured_image_block_alignment(): array {
		return array(
			'Return contentSize 620px instead of image size 1080px, block default alignment'  => array(
				'',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Return wideSize 1280px instead of image size 1080px, block wide alignment'  => array(
				'wide',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Return full size instead of image size 1080px, block full alignment'  => array(
				'full',
				'sizes="100vw" ',
			),
			'Return image size 1080px, block left alignment'  => array(
				'left',
				'sizes="(max-width: 1080px) 100vw, 1080px" ',
			),
			'Return image size 1080px, block right alignment'  => array(
				'right',
				'sizes="(max-width: 1080px) 100vw, 1080px" ',
			),
			'Return contentSize 620px instead of image size 1080px, block center alignment'  => array(
				'center',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
		);
	}

	/**
	 * Test that auto_sizes_get_featured_image_attachment_id() returns 0 when post_id is not found.
	 *
	 * @covers ::auto_sizes_get_featured_image_attachment_id
	 */
	public function test_auto_sizes_get_featured_image_attachment_id_returns_zero_for_zero_post_id(): void {
		$this->assertSame(
			0,
			auto_sizes_get_featured_image_attachment_id( 0 ),
			'Should return 0 when post_id is not found.'
		);
	}

	/**
	 * Test that the Gallery block dynamically calculates and outputs the correct responsive
	 * 'sizes' attribute based on the number of images and the configured automatic column count.
	 *
	 * @dataProvider data_gallery_block_with_automatic_columns_set
	 *
	 * @param string $ancestor_block_alignment Ancestor block alignment.
	 * @param string $image_block_alignment    Image block alignment.
	 * @param int    $image_count              Number of images.
	 * @param string $expected                 Expected output.
	 */
	public function test_gallery_block_with_automatic_columns_set( string $ancestor_block_alignment, string $image_block_alignment, int $image_count, string $expected ): void {
		$image_block = '';
		for ( $i = 0; $i < $image_count; $i++ ) {
			$image_block .= $this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment );
		}
		$block_content = $this->get_gallery_block_markup(
			$image_block,
			array(
				'align' => $ancestor_block_alignment,
			)
		);

		$result = apply_filters( 'the_content', $block_content );
		$result = $this->remove_gallery_mobile_sizes( $result );
		$this->assertSame( $image_count, substr_count( $result, $expected ), 'Expected all gallery images to have the same calculated sizes attribute.' );
	}

	/**
	 * Data provider for testing Gallery block layout sizes with automatic columns set.
	 *
	 * @return array<string, array<mixed>> Arguments passed to the test method.
	 */
	public static function data_gallery_block_with_automatic_columns_set(): array {
		return array(
			'Default alignment, 1 image (1 column)'   => array(
				'',
				'',
				1,
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 1 image (1 column)' => array(
				'wide',
				'',
				1,
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 2 images (2 columns)' => array(
				'',
				'',
				2,
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 2 images (2 columns)' => array(
				'wide',
				'',
				2,
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 3 images (3 columns)' => array(
				'',
				'',
				3,
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 3 images (3 columns)' => array(
				'wide',
				'',
				3,
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 6 images (maxes out column constraints)' => array(
				'',
				'',
				6,
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 6 images (maxes out column constraints)' => array(
				'wide',
				'',
				6,
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 9 images (maxes out column constraints)' => array(
				'',
				'',
				9,
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 9 images (maxes out column constraints)' => array(
				'wide',
				'',
				9,
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),

			/*
			 * A full aligned gallery with a single image spans the whole viewport,
			 * so the image covers '100vw'. Once the gallery has more than one column
			 * the image no longer spans the viewport and the default sizes are used.
			 */
			'Full gallery alignment, Default image alignment, 1 image (1 column)' => array(
				'full',
				'',
				1,
				'sizes="100vw" ',
			),
			'Full gallery alignment, Default image alignment, 2 images (2 columns)' => array(
				'full',
				'',
				2,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Full gallery alignment, Default image alignment, 3 images (3 columns)' => array(
				'full',
				'',
				3,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Full gallery alignment, Default image alignment, 6 images (maxes out column constraints)' => array(
				'full',
				'',
				6,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Full gallery alignment, Default image alignment, 9 images (maxes out column constraints)' => array(
				'full',
				'',
				9,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
		);
	}

	/**
	 * Test that the Gallery block dynamically calculates and outputs the correct responsive
	 * 'sizes' attribute based on the number of images and columns.
	 *
	 * @dataProvider data_gallery_block_with_columns_set
	 *
	 * @param string $ancestor_block_alignment Ancestor block alignment.
	 * @param string $image_block_alignment    Image block alignment.
	 * @param int    $image_count              Number of images.
	 * @param int    $columns                  Number of columns in the gallery.
	 * @param string $big_img_expected         Expected sizes attribute output for large images.
	 * @param string $small_img_expected       Expected sizes attribute output for small images (optional).
	 */
	public function test_gallery_block_with_columns_set( string $ancestor_block_alignment, string $image_block_alignment, int $image_count, int $columns, string $big_img_expected, string $small_img_expected = '' ): void {
		$image_block = '';
		for ( $i = 0; $i < $image_count; $i++ ) {
			$image_block .= $this->get_image_block_markup( self::$image_id, 'large', $image_block_alignment );
		}
		$block_content = $this->get_gallery_block_markup(
			$image_block,
			array(
				'align'   => $ancestor_block_alignment,
				'columns' => $columns,
			)
		);

		$result = apply_filters( 'the_content', $block_content );
		$result = $this->remove_gallery_mobile_sizes( $result );

		if ( '' === $small_img_expected || $small_img_expected === $big_img_expected ) {
			$this->assertSame( $image_count, substr_count( $result, $big_img_expected ) );
		} else {
			$remainder            = $columns > 0 ? ( $image_count % $columns ) : 0;
			$small_expected_count = 0 === $remainder ? 0 : $remainder;
			$big_expected_count   = $image_count - $small_expected_count;
			$this->assertSame( $big_expected_count, substr_count( $result, $big_img_expected ) );
			$this->assertSame( $small_expected_count, substr_count( $result, $small_img_expected ) );
		}
	}

	/**
	 * Data provider for testing Gallery block layout sizes with columns set.
	 *
	 * @return array<string, array<mixed>> Arguments passed to the test method.
	 */
	public static function data_gallery_block_with_columns_set(): array {
		return array(
			// Equal image and columns.
			'Default alignment, 1 image (1 column)'   => array(
				'',
				'',
				1,
				1,
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 1 image (1 column)' => array(
				'wide',
				'',
				1,
				1,
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 2 images (2 columns)' => array(
				'',
				'',
				2,
				2,
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 2 images (2 columns)' => array(
				'wide',
				'',
				2,
				2,
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 3 images (3 columns)' => array(
				'',
				'',
				3,
				3,
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 3 images (3 columns)' => array(
				'wide',
				'',
				3,
				3,
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 4 images (4 columns)' => array(
				'',
				'',
				4,
				4,
				'sizes="(max-width: 155px) 100vw, 155px" ',
			),
			'Wide gallery alignment, Default image alignment, 4 images (4 columns)' => array(
				'wide',
				'',
				4,
				4,
				'sizes="(max-width: 320px) 100vw, 320px" ',
			),
			'Default alignment, 5 images (5 columns)' => array(
				'',
				'',
				5,
				5,
				'sizes="(max-width: 124px) 100vw, 124px" ',
			),
			'Wide gallery alignment, Default image alignment, 5 images (5 columns)' => array(
				'wide',
				'',
				5,
				5,
				'sizes="(max-width: 256px) 100vw, 256px" ',
			),
			'Default alignment, 6 images (6 columns)' => array(
				'',
				'',
				6,
				6,
				'sizes="(max-width: 103px) 100vw, 103px" ',
			),
			'Wide gallery alignment, Default image alignment, 6 images (6 columns)' => array(
				'wide',
				'',
				6,
				6,
				'sizes="(max-width: 213px) 100vw, 213px" ',
			),
			'Default alignment, 7 images (7 columns)' => array(
				'',
				'',
				7,
				7,
				'sizes="(max-width: 88px) 100vw, 88px" ',
			),
			'Wide gallery alignment, Default image alignment, 7 images (7 columns)' => array(
				'wide',
				'',
				7,
				7,
				'sizes="(max-width: 182px) 100vw, 182px" ',
			),
			'Default alignment, 8 images (8 columns)' => array(
				'',
				'',
				8,
				8,
				'sizes="(max-width: 77px) 100vw, 77px" ',
			),
			'Wide gallery alignment, Default image alignment, 8 images (8 columns)' => array(
				'wide',
				'',
				8,
				8,
				'sizes="(max-width: 160px) 100vw, 160px" ',
			),

			// Different combination of image and columns.
			'Default alignment, 2 images (1 columns)' => array(
				'',
				'',
				2,
				1,
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 2 images (1 column)' => array(
				'wide',
				'',
				2,
				1,
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 3 image (2 columns)'  => array(
				'',
				'',
				3,
				2,
				'sizes="(max-width: 310px) 100vw, 310px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 3 images (2 columns)' => array(
				'wide',
				'',
				3,
				2,
				'sizes="(max-width: 640px) 100vw, 640px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 4 image (2 columns)'  => array(
				'',
				'',
				4,
				2,
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 4 images (2 columns)' => array(
				'wide',
				'',
				4,
				2,
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 5 image (2 columns)'  => array(
				'',
				'',
				5,
				2,
				'sizes="(max-width: 310px) 100vw, 310px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 5 images (2 columns)' => array(
				'wide',
				'',
				5,
				2,
				'sizes="(max-width: 640px) 100vw, 640px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 4 image (3 columns)'  => array(
				'',
				'',
				4,
				3,
				'sizes="(max-width: 206px) 100vw, 206px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 4 images (3 columns)' => array(
				'wide',
				'',
				4,
				3,
				'sizes="(max-width: 426px) 100vw, 426px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 5 image (3 columns)'  => array(
				'',
				'',
				5,
				3,
				'sizes="(max-width: 206px) 100vw, 206px" ',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 5 image (3 columns)' => array(
				'wide',
				'',
				5,
				3,
				'sizes="(max-width: 426px) 100vw, 426px" ',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 6 image (3 columns)'  => array(
				'',
				'',
				6,
				3,
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 6 image (3 columns)' => array(
				'wide',
				'',
				6,
				3,
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 5 image (4 columns)'  => array(
				'',
				'',
				5,
				4,
				'sizes="(max-width: 155px) 100vw, 155px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 5 image (4 columns)' => array(
				'wide',
				'',
				5,
				4,
				'sizes="(max-width: 320px) 100vw, 320px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 6 image (4 columns)'  => array(
				'',
				'',
				6,
				4,
				'sizes="(max-width: 155px) 100vw, 155px" ',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 6 image (4 columns)' => array(
				'wide',
				'',
				6,
				4,
				'sizes="(max-width: 320px) 100vw, 320px" ',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 7 image (4 columns)'  => array(
				'',
				'',
				7,
				4,
				'sizes="(max-width: 155px) 100vw, 155px" ',
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 7 image (4 columns)' => array(
				'wide',
				'',
				7,
				4,
				'sizes="(max-width: 320px) 100vw, 320px" ',
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 6 image (5 columns)'  => array(
				'',
				'',
				6,
				5,
				'sizes="(max-width: 124px) 100vw, 124px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 6 image (5 columns)' => array(
				'wide',
				'',
				6,
				5,
				'sizes="(max-width: 256px) 100vw, 256px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 7 image (5 columns)'  => array(
				'',
				'',
				7,
				5,
				'sizes="(max-width: 124px) 100vw, 124px" ',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 7 image (5 columns)' => array(
				'wide',
				'',
				7,
				5,
				'sizes="(max-width: 256px) 100vw, 256px" ',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 8 image (5 columns)'  => array(
				'',
				'',
				8,
				5,
				'sizes="(max-width: 124px) 100vw, 124px" ',
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 8 image (5 columns)' => array(
				'wide',
				'',
				8,
				5,
				'sizes="(max-width: 256px) 100vw, 256px" ',
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 7 image (6 columns)'  => array(
				'',
				'',
				7,
				6,
				'sizes="(max-width: 103px) 100vw, 103px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 7 image (6 columns)' => array(
				'wide',
				'',
				7,
				6,
				'sizes="(max-width: 213px) 100vw, 213px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 8 image (6 columns)'  => array(
				'',
				'',
				8,
				6,
				'sizes="(max-width: 103px) 100vw, 103px" ',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 8 image (6 columns)' => array(
				'wide',
				'',
				8,
				6,
				'sizes="(max-width: 213px) 100vw, 213px" ',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 9 image (6 columns)'  => array(
				'',
				'',
				9,
				6,
				'sizes="(max-width: 103px) 100vw, 103px" ',
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 9 image (6 columns)' => array(
				'wide',
				'',
				9,
				6,
				'sizes="(max-width: 213px) 100vw, 213px" ',
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 8 image (7 columns)'  => array(
				'',
				'',
				8,
				7,
				'sizes="(max-width: 88px) 100vw, 88px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 8 image (7 columns)' => array(
				'wide',
				'',
				8,
				7,
				'sizes="(max-width: 182px) 100vw, 182px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 9 image (7 columns)'  => array(
				'',
				'',
				9,
				7,
				'sizes="(max-width: 88px) 100vw, 88px" ',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 9 image (7 columns)' => array(
				'wide',
				'',
				9,
				7,
				'sizes="(max-width: 182px) 100vw, 182px" ',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 10 image (7 columns)' => array(
				'',
				'',
				10,
				7,
				'sizes="(max-width: 88px) 100vw, 88px" ',
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 10 image (7 columns)' => array(
				'wide',
				'',
				10,
				7,
				'sizes="(max-width: 182px) 100vw, 182px" ',
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),
			'Default alignment, 9 image (8 columns)'  => array(
				'',
				'',
				9,
				8,
				'sizes="(max-width: 77px) 100vw, 77px" ',
				'sizes="(max-width: 620px) 100vw, 620px" ',
			),
			'Wide gallery alignment, Default image alignment, 9 image (8 columns)' => array(
				'wide',
				'',
				9,
				8,
				'sizes="(max-width: 160px) 100vw, 160px" ',
				'sizes="(max-width: 1280px) 100vw, 1280px" ',
			),
			'Default alignment, 10 image (8 columns)' => array(
				'',
				'',
				10,
				8,
				'sizes="(max-width: 77px) 100vw, 77px" ',
				'sizes="(max-width: 310px) 100vw, 310px" ',
			),
			'Wide gallery alignment, Default image alignment, 10 image (8 columns)' => array(
				'wide',
				'',
				10,
				8,
				'sizes="(max-width: 160px) 100vw, 160px" ',
				'sizes="(max-width: 640px) 100vw, 640px" ',
			),
			'Default alignment, 11 image (8 columns)' => array(
				'',
				'',
				11,
				8,
				'sizes="(max-width: 77px) 100vw, 77px" ',
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 11 image (8 columns)' => array(
				'wide',
				'',
				11,
				8,
				'sizes="(max-width: 160px) 100vw, 160px" ',
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),

			// Random image columns setup.
			'Default alignment, 15 image (5 columns)' => array(
				'',
				'',
				15,
				5,
				'sizes="(max-width: 124px) 100vw, 124px" ',
			),
			'Wide gallery alignment, Default image alignment, 15 image (5 columns)' => array(
				'wide',
				'',
				15,
				5,
				'sizes="(max-width: 256px) 100vw, 256px" ',
			),
			'Default alignment, 15 image (6 columns)' => array(
				'',
				'',
				15,
				6,
				'sizes="(max-width: 103px) 100vw, 103px" ',
				'sizes="(max-width: 206px) 100vw, 206px" ',
			),
			'Wide gallery alignment, Default image alignment, 15 image (6 columns)' => array(
				'wide',
				'',
				15,
				6,
				'sizes="(max-width: 213px) 100vw, 213px" ',
				'sizes="(max-width: 426px) 100vw, 426px" ',
			),

			/*
			 * Full aligned galleries. Only a single column spans the whole viewport,
			 * every other column count falls back to the default sizes, including the
			 * images in an incomplete last row.
			 */
			'Full gallery alignment, Default image alignment, 1 image (1 column)' => array(
				'full',
				'',
				1,
				1,
				'sizes="100vw" ',
			),
			'Full gallery alignment, Default image alignment, 3 images (1 column)' => array(
				'full',
				'',
				3,
				1,
				'sizes="100vw" ',
			),
			'Full gallery alignment, Default image alignment, 3 images (2 columns; incomplete last row with remainder=1)' => array(
				'full',
				'',
				3,
				2,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
				'sizes="100vw" ',
			),
			'Full gallery alignment, Default image alignment, 4 images (2 columns)' => array(
				'full',
				'',
				4,
				2,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Full gallery alignment, Default image alignment, 5 images (3 columns)' => array(
				'full',
				'',
				5,
				3,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
			'Full gallery alignment, Default image alignment, 15 images (6 columns)' => array(
				'full',
				'',
				15,
				6,
				'sizes="(max-width: 1024px) 100vw, 1024px" ',
			),
		);
	}

	/**
	 * Test that a Gallery block only marks its child Image blocks as aligned for
	 * the alignments that actually break out of the content width.
	 *
	 * @dataProvider data_gallery_is_parent_aligned_context
	 *
	 * @cover ::auto_sizes_filter_render_block_context
	 *
	 * @param string $gallery_alignment Gallery block alignment.
	 * @param bool   $expected          Expected 'is_parent_aligned' context value.
	 */
	public function test_gallery_is_parent_aligned_context( string $gallery_alignment, bool $expected ): void {
		$block = array(
			'blockName'   => 'core/gallery',
			'attrs'       => '' !== $gallery_alignment ? array( 'align' => $gallery_alignment ) : array(),
			'innerBlocks' => array(),
		);

		$context = auto_sizes_filter_render_block_context( array(), $block, null );

		$this->assertArrayHasKey( 'is_parent_aligned', $context );
		$this->assertSame( $expected, $context['is_parent_aligned'] );
	}

	/**
	 * Data provider for testing the 'is_parent_aligned' gallery context.
	 *
	 * @return array<string, array{0: string, 1: bool}> Arguments passed to the test method.
	 */
	public static function data_gallery_is_parent_aligned_context(): array {
		return array(
			'wide alignment'   => array( 'wide', true ),
			'full alignment'   => array( 'full', true ),
			'no alignment'     => array( '', false ),
			'left alignment'   => array( 'left', false ),
			'right alignment'  => array( 'right', false ),
			'center alignment' => array( 'center', false ),
		);
	}

	/**
	 * Test that a non gallery block never receives the 'is_parent_aligned' context,
	 * even when it is full aligned.
	 *
	 * @cover ::auto_sizes_filter_render_block_context
	 */
	public function test_non_gallery_block_does_not_receive_is_parent_aligned_context(): void {
		$block = array(
			'blockName'   => 'core/group',
			'attrs'       => array( 'align' => 'full' ),
			'innerBlocks' => array(),
		);

		$context = auto_sizes_filter_render_block_context( array(), $block, null );

		$this->assertArrayNotHasKey( 'is_parent_aligned', $context );
	}

	/**
	 * Test that the Image block declares the context keys the gallery alignment
	 * handling depends on.
	 *
	 * @cover ::auto_sizes_filter_uses_context
	 */
	public function test_image_block_uses_is_parent_aligned_context(): void {
		$block_type = new WP_Block_Type( 'core/image' );

		$uses_context = auto_sizes_filter_uses_context( array(), $block_type );

		$this->assertContains( 'is_parent_aligned', $uses_context );
		$this->assertContains( 'max_alignment', $uses_context );
		$this->assertContains( 'container_relative_width', $uses_context );
	}

	/**
	 * Test the media condition that Gallery block images get for viewports below 600px.
	 *
	 * @dataProvider data_gallery_mobile_sizes
	 *
	 * @covers ::auto_sizes_filter_render_block_context
	 * @covers ::auto_sizes_filter_image_tag
	 *
	 * @param array<int, array<string, mixed>> $galleries             Attributes and image count of each gallery on the page.
	 * @param array<int, int|null>             $expected_mobile_sizes Expected vw value for each image in order, or null for no media condition.
	 */
	public function test_gallery_mobile_sizes( array $galleries, array $expected_mobile_sizes ): void {
		$block_content = '';
		foreach ( $galleries as $gallery ) {
			$image_block = '';
			for ( $i = 0; $i < $gallery['image_count']; $i++ ) {
				$image_block .= $this->get_image_block_markup( self::$image_id, 'large' );
			}
			$block_content .= $this->get_gallery_block_markup( $image_block, $gallery['attrs'] );
		}

		$result = apply_filters( 'the_content', $block_content );

		preg_match_all( '/sizes="([^"]+)"/', $result, $matches );
		$this->assertCount( count( $expected_mobile_sizes ), $matches[1] );

		foreach ( $expected_mobile_sizes as $index => $expected_mobile_size ) {
			if ( null === $expected_mobile_size ) {
				$this->assertStringNotContainsString( '599px', $matches[1][ $index ], "Image $index should not have a mobile media condition." );
			} else {
				$this->assertStringStartsWith( "(max-width: 599px) {$expected_mobile_size}vw, ", $matches[1][ $index ], "Image $index has the wrong mobile size." );
			}
		}
	}

	/**
	 * Data provider for {@see self::test_gallery_mobile_sizes()}.
	 *
	 * @return array<string, array{0: array<int, array<string, mixed>>, 1: array<int, int|null>}> Arguments passed to the test method.
	 */
	public static function data_gallery_mobile_sizes(): array {
		return array(
			'1 image, automatic columns'               => array(
				array(
					array(
						'image_count' => 1,
						'attrs'       => array(),
					),
				),
				array( null ),
			),
			'3 images, 1 column'                       => array(
				array(
					array(
						'image_count' => 3,
						'attrs'       => array( 'columns' => 1 ),
					),
				),
				array( null, null, null ),
			),
			'2 images, 2 columns'                      => array(
				array(
					array(
						'image_count' => 2,
						'attrs'       => array( 'columns' => 2 ),
					),
				),
				array( 50, 50 ),
			),
			'3 images, 3 columns: last image is alone' => array(
				array(
					array(
						'image_count' => 3,
						'attrs'       => array( 'columns' => 3 ),
					),
				),
				array( 50, 50, 100 ),
			),
			'3 images, automatic columns'              => array(
				array(
					array(
						'image_count' => 3,
						'attrs'       => array(),
					),
				),
				array( 50, 50, 100 ),
			),
			'4 images, 3 columns'                      => array(
				array(
					array(
						'image_count' => 4,
						'attrs'       => array( 'columns' => 3 ),
					),
				),
				array( 50, 50, 50, 50 ),
			),
			'5 images, 3 columns'                      => array(
				array(
					array(
						'image_count' => 5,
						'attrs'       => array( 'columns' => 3 ),
					),
				),
				array( 50, 50, 50, 50, 100 ),
			),
			'3 images, 3 columns, wide alignment'      => array(
				array(
					array(
						'image_count' => 3,
						'attrs'       => array(
							'columns' => 3,
							'align'   => 'wide',
						),
					),
				),
				array( 50, 50, 100 ),
			),
			'3 images, 3 columns, random order'        => array(
				array(
					array(
						'image_count' => 3,
						'attrs'       => array(
							'columns'     => 3,
							'randomOrder' => true,
						),
					),
				),
				array( 100, 100, 100 ),
			),
			'Two galleries: 3 images, then 2 images'   => array(
				array(
					array(
						'image_count' => 3,
						'attrs'       => array( 'columns' => 3 ),
					),
					array(
						'image_count' => 2,
						'attrs'       => array( 'columns' => 2 ),
					),
				),
				array( 50, 50, 100, 50, 50 ),
			),
		);
	}

	/**
	 * Removes the Gallery block mobile media condition from sizes attributes.
	 *
	 * The mobile media condition is tested in {@see self::test_gallery_mobile_sizes()}.
	 *
	 * @param string $content Rendered content.
	 * @return string Content without the mobile media condition.
	 */
	private function remove_gallery_mobile_sizes( string $content ): string {
		return (string) preg_replace( '/sizes="\(max-width: 599px\) \d+vw, /', 'sizes="', $content );
	}

	/**
	 * Filter the theme.json data to include relative layout sizes.
	 *
	 * @param WP_Theme_JSON_Data $theme_json Theme JSON object.
	 * @return WP_Theme_JSON_Data Updated theme JSON object.
	 */
	public function filter_theme_json_layout_sizes( WP_Theme_JSON_Data $theme_json ): WP_Theme_JSON_Data {
		$data = array(
			'version'  => 2,
			'settings' => array(
				'layout' => array(
					'contentSize' => '50vw',
					'wideSize'    => '75vw',
				),
			),
		);

		$theme_json = $theme_json->update_with( $data );

		return $theme_json;
	}

	/**
	 * Helper to generate image block markup.
	 *
	 * @param int         $attachment_id Attachment ID.
	 * @param string      $size          Optional. Image size. Default 'full'.
	 * @param string|null $align         Optional. Image alignment. Default null.
	 * @return string Image block markup.
	 */
	public function get_image_block_markup( int $attachment_id, string $size = 'full', ?string $align = null ): string {
		$image_url = wp_get_attachment_image_url( $attachment_id, $size );

		$atts = array(
			'id'              => $attachment_id,
			'sizeSlug'        => $size,
			'align'           => $align,
			'linkDestination' => 'none',
		);

		$align_class = null !== $align ? ' align' . $align : '';

		return '<!-- wp:image ' . wp_json_encode( $atts ) . ' --><figure class="wp-block-image size-' . $size . $align_class . '"><img src="' . $image_url . '" alt="" class="wp-image-' . $attachment_id . '"/></figure><!-- /wp:image -->';
	}

	/**
	 * Helper to generate group block markup.
	 *
	 * @param string       $content Block content.
	 * @param array<mixed> $atts    Optional. Block attributes. Default empty array.
	 * @return string Group block markup.
	 */
	public function get_group_block_markup( string $content, array $atts = array() ): string {
		$atts = wp_parse_args(
			$atts,
			array(
				'layout' => array(
					'type' => 'constrained',
				),
			)
		);

		$align_class = (bool) $atts['align'] ? ' align' . $atts['align'] : '';

		return '<!-- wp:group ' . wp_json_encode( $atts ) . ' -->
		<div class="wp-block-group' . $align_class . '">' . $content . '</div>
		<!-- /wp:group -->';
	}

	/**
	 * Helper to generate columns block markup.
	 *
	 * This function generates a WordPress columns block with optional alignment,
	 * column widths, and conditional content for columns.
	 *
	 * @param string       $content      Content to be included in the columns.
	 * @param array<mixed> $atts         Optional. Block attributes. Default empty array.
	 * @param array<mixed> $column_width Optional. An array of column widths and content flags.
	 *                                   Each key represents a column width (string),
	 *                                   and the value is a boolean indicating whether the column
	 *                                   should contain the image block content. Default empty array.
	 * @return string The generated columns block markup.
	 */
	public function get_columns_block_markup( string $content, array $atts = array(), array $column_width = array() ): string {
		// Generate alignment class if align attribute is provided.
		$align_class  = isset( $atts['align'] ) && '' !== $atts['align'] ? $atts['align'] : '';
		$column_block = '';

		// Generate individual column markup based on provided widths and content flags.
		if ( count( $column_width ) > 0 ) {
			foreach ( $column_width as $width => $is_image ) {
				$width_data     = array( 'width' => $width );
				$width_style    = '' !== $width ? ' style="flex-basis: ' . esc_attr( $width ) . ';"' : '';
				$column_content = (bool) $is_image ? $content : '';

				$column_block .= sprintf(
					'<!-- wp:column %1$s -->
					<div class="wp-block-column"%2$s>%3$s</div>
					<!-- /wp:column -->',
					wp_json_encode( $width_data ),
					$width_style,
					$column_content
				);
			}
		} else {
			$column_block .= sprintf(
				'<!-- wp:column -->
				<div class="wp-block-column">%1$s</div>
				<!-- /wp:column -->',
				$content
			);
		}

		// Generate and return the final columns block markup.
		return sprintf(
			'<!-- wp:columns %1$s -->
			<div class="wp-block-columns align%2$s">%3$s</div>
			<!-- /wp:columns -->',
			wp_json_encode( $atts ),
			esc_attr( $align_class ),
			$column_block
		);
	}

	/**
	 * Helper to generate gallery block markup.
	 *
	 * This function generates a WordPress gallery block with optional alignment.
	 *
	 * @param string       $content Content to be included in the gallery.
	 * @param array<mixed> $atts    Optional. Block attributes. Default empty array.
	 * @return string The generated gallery block markup.
	 */
	public function get_gallery_block_markup( string $content, array $atts = array() ): string {
		$atts = wp_parse_args(
			$atts,
			array(
				'linkTo' => 'none',
			)
		);

		$class  = '';
		$class .= ( isset( $atts['align'] ) && '' !== $atts['align'] ) ? ' align' . $atts['align'] : '';
		$class .= ' columns-' . ( ( isset( $atts['columns'] ) && '' !== $atts['columns'] ) ? $atts['columns'] : 'default' );

		// Generate and return the final gallery block markup.
		return sprintf(
			'<!-- wp:gallery ' . wp_json_encode( $atts ) . ' -->
			<figure class="wp-block-gallery has-nested-images is-cropped' . $class . '">
				%1$s
			</figure>
			<!-- /wp:gallery -->',
			$content
		);
	}
}
