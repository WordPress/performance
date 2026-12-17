<?php
/**
 * Tests for priming the attachment caches before blocks render.
 *
 * @package auto-sizes
 * @group   prime-attachment-caches
 */

class Tests_Prime_Attachment_Caches extends WP_UnitTestCase {

	/**
	 * Attachment IDs.
	 *
	 * @var int[]
	 */
	public static $image_ids = array();

	/**
	 * Set up the environment for the tests.
	 */
	public static function set_up_before_class(): void {
		parent::set_up_before_class();

		// Priming only happens for more than one image. Four attachments let the query count test compare two sizes of content.
		for ( $i = 0; $i < 4; $i++ ) {
			self::$image_ids[] = self::factory()->attachment->create_upload_object( TESTS_PLUGIN_DIR . '/tests/data/images/leaves.jpg' );
		}
	}

	/**
	 * Test that the priming filter is registered to run before blocks are rendered.
	 */
	public function test_priming_runs_before_do_blocks(): void {
		$priming_priority   = has_filter( 'the_content', 'auto_sizes_prime_attachment_caches' );
		$do_blocks_priority = has_filter( 'the_content', 'do_blocks' );

		$this->assertIsInt( $priming_priority, 'The priming filter should be registered on the_content.' );
		$this->assertIsInt( $do_blocks_priority, 'Core should register do_blocks on the_content.' );
		$this->assertLessThan( $do_blocks_priority, $priming_priority, 'Priming must run before do_blocks so that image blocks render with warm caches.' );
	}

	/**
	 * Test that the attachment caches are warm by the time each image block renders.
	 *
	 * @covers ::auto_sizes_prime_attachment_caches
	 */
	public function test_attachment_caches_are_warm_when_image_blocks_render(): void {
		$block_content = '';
		foreach ( self::$image_ids as $image_id ) {
			$block_content .= '<!-- wp:image {"id":' . $image_id . ',"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="' . wp_get_attachment_image_url( $image_id, 'large' ) . '" alt="" class="wp-image-' . $image_id . '"/></figure><!-- /wp:image -->';
		}

		// Start cold: building the markup above has loaded the attachments.
		foreach ( self::$image_ids as $image_id ) {
			clean_post_cache( $image_id );
			$this->assertFalse( wp_cache_get( $image_id, 'posts' ) );
			$this->assertFalse( wp_cache_get( $image_id, 'post_meta' ) );
		}

		// Record the cache state for each image block right before it renders.
		$cache_states = array();
		add_filter(
			'render_block_data',
			static function ( array $parsed_block ) use ( &$cache_states ): array {
				if ( 'core/image' === $parsed_block['blockName'] && isset( $parsed_block['attrs']['id'] ) ) {
					$image_id                  = (int) $parsed_block['attrs']['id'];
					$cache_states[ $image_id ] = array(
						'post' => is_object( wp_cache_get( $image_id, 'posts' ) ), // Core caches the raw post object, not a WP_Post.
						'meta' => false !== wp_cache_get( $image_id, 'post_meta' ),
					);
				}
				return $parsed_block;
			}
		);

		apply_filters( 'the_content', $block_content );

		$this->assertSame( self::$image_ids, array_keys( $cache_states ), 'Every image block should have rendered.' );
		foreach ( self::$image_ids as $image_id ) {
			$this->assertTrue( $cache_states[ $image_id ]['post'], "The post cache for attachment {$image_id} should be primed before its block renders." );
			$this->assertTrue( $cache_states[ $image_id ]['meta'], "The meta cache for attachment {$image_id} should be primed before its block renders." );
		}
	}

	/**
	 * Test that rendering more image blocks does not add database queries.
	 *
	 * @covers ::auto_sizes_prime_attachment_caches
	 */
	public function test_query_count_does_not_grow_with_number_of_images(): void {
		// Warm up caches unrelated to the attachments, such as options and theme data.
		$this->get_query_count_for_image_blocks( 2 );

		$two_images  = $this->get_query_count_for_image_blocks( 2 );
		$four_images = $this->get_query_count_for_image_blocks( 4 );

		$this->assertSame( $two_images, $four_images, 'Rendering more image blocks should not add database queries once the attachment caches are primed.' );
	}

	/**
	 * Returns the number of queries made while filtering content with the given number of image blocks.
	 *
	 * @param int $count Number of image blocks.
	 * @return int Number of queries.
	 */
	private function get_query_count_for_image_blocks( int $count ): int {
		global $wpdb;

		$image_ids = array_slice( self::$image_ids, 0, $count );
		$content   = '';
		foreach ( $image_ids as $image_id ) {
			$content .= '<!-- wp:image {"id":' . $image_id . ',"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="' . wp_get_attachment_image_url( $image_id, 'large' ) . '" alt="" class="wp-image-' . $image_id . '"/></figure><!-- /wp:image -->';
		}

		// Start with cold attachment caches.
		foreach ( $image_ids as $image_id ) {
			clean_post_cache( $image_id );
		}

		$queries_before = $wpdb->num_queries;
		apply_filters( 'the_content', $content );

		return $wpdb->num_queries - $queries_before;
	}
}
