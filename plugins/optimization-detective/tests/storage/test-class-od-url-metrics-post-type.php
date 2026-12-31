<?php
/**
 * Tests for optimization-detective plugin storage/post-type.php.
 *
 * @package optimization-detective
 *
 * @coversDefaultClass OD_URL_Metrics_Post_Type
 * @noinspection PhpUnhandledExceptionInspection
 * @noinspection PhpDocMissingThrowsInspection
 */

class Test_OD_Storage_Post_Type extends WP_UnitTestCase {
	use Optimization_Detective_Test_Helpers;

	/**
	 * Test add_hooks().
	 *
	 * @covers ::add_hooks
	 */
	public function test_add_hooks(): void {
		remove_all_actions( 'init' );
		remove_all_actions( 'admin_init' );
		remove_all_actions( OD_URL_Metrics_Post_Type::GC_CRON_EVENT_NAME );

		OD_URL_Metrics_Post_Type::add_hooks();

		$this->assertSame(
			10,
			has_action(
				'init',
				array(
					OD_URL_Metrics_Post_Type::class,
					'register_post_type',
				)
			)
		);
		$this->assertSame( 10, has_action( 'admin_init', array( OD_URL_Metrics_Post_Type::class, 'schedule_garbage_collection' ) ) );
		$this->assertSame( 10, has_action( OD_URL_Metrics_Post_Type::GC_CRON_EVENT_NAME, array( OD_URL_Metrics_Post_Type::class, 'delete_stale_posts' ) ) );
	}

	/**
	 * Test register_post_type().
	 *
	 * @covers ::register_post_type
	 */
	public function test_register_post_type(): void {
		unregister_post_type( OD_URL_Metrics_Post_Type::SLUG );
		OD_URL_Metrics_Post_Type::register_post_type();
		$post_type_object = get_post_type_object( OD_URL_Metrics_Post_Type::SLUG );
		$this->assertInstanceOf( WP_Post_Type::class, $post_type_object );
		$this->assertFalse( $post_type_object->public );
	}

	/**
	 * Test get_post() when there is no post.
	 *
	 * @covers ::get_post
	 */
	public function test_od_post_when_absent(): void {
		$slug = od_get_url_metrics_slug( array( 'p' => '1' ) );
		$this->assertNull( OD_URL_Metrics_Post_Type::get_post( $slug ) );
	}

	/**
	 * Test get_post() when there is a post.
	 *
	 * @covers ::get_post
	 */
	public function test_od_post_when_present(): void {
		$slug = od_get_url_metrics_slug( array( 'p' => '1' ) );

		$post_id = self::factory()->post->create(
			array(
				'post_type' => OD_URL_Metrics_Post_Type::SLUG,
				'post_name' => $slug,
			)
		);

		$post = OD_URL_Metrics_Post_Type::get_post( $slug );
		$this->assertInstanceOf( WP_Post::class, $post );
		$this->assertSame( $post_id, $post->ID );
	}

	/**
	 * Data provider for test_get_url_metrics_from_post.
	 *
	 * @return array<string, mixed> Data.
	 */
	public function data_provider_test_get_url_metrics_from_post(): array {
		$valid_content = array(
			array(
				'url'       => home_url( '/' ),
				'etag'      => md5( '' ),
				'viewport'  => array(
					'width'  => 640,
					'height' => 480,
				),
				'timestamp' => microtime( true ),
				'elements'  => array(
					array(
						'xpath'              => '/HTML/BODY/DIV[@id=\'page\']/*[1][self::IMG]',
						'isLCP'              => false,
						'isLCPCandidate'     => true,
						'intersectionRatio'  => 0.123,
						'intersectionRect'   => $this->get_sample_dom_rect(),
						'boundingClientRect' => $this->get_sample_dom_rect(),
					),
				),
			),
		);

		$valid_content_with_uuid            = $valid_content;
		$valid_content_with_uuid[0]['uuid'] = wp_generate_uuid4();

		$valid_content_with_extra_property             = $valid_content_with_uuid;
		$valid_content_with_extra_property[0]['extra'] = 'foo';

		return array(
			'malformed_json'        => array(
				'post_content'           => '{"bad":',
				'expected_value'         => array(),
				'expect_triggered_error' => true,
			),
			'not_array_json'        => array(
				'post_content'   => '{"cool":"beans"}',
				'expected_value' => array(),
			),
			'missing_keys'          => array(
				'post_content'           => '[{},{},{}]',
				'expected_value'         => array(),
				'expect_triggered_error' => true,
			),
			'valid_sans_uuid'       => array(
				'post_content'   => wp_json_encode( $valid_content ),
				'expected_value' => $valid_content,
			),
			'valid_with_uuid'       => array(
				'post_content'   => wp_json_encode( $valid_content_with_uuid ),
				'expected_value' => $valid_content_with_uuid,
			),
			'valid_with_extra_prop' => array(
				'post_content'   => wp_json_encode( $valid_content_with_extra_property ),
				'expected_value' => $valid_content_with_extra_property,
			),
		);
	}

	/**
	 * Test get_url_metrics_from_post().
	 *
	 * @covers ::get_url_metrics_from_post
	 *
	 * @dataProvider data_provider_test_get_url_metrics_from_post
	 *
	 * @param string               $post_content           Post content.
	 * @param array<string, mixed> $expected_value         Expected value.
	 * @param bool                 $expect_triggered_error Whether wp_trigger_error() is expected to be called.
	 */
	public function test_get_url_metrics_from_post( string $post_content, array $expected_value, bool $expect_triggered_error = false ): void {
		if ( $expect_triggered_error ) {
			$this->set_expected_triggered_error( 'OD_URL_Metrics_Post_Type::get_url_metrics_from_post' );
		}
		$post = self::factory()->post->create_and_get(
			array(
				'post_type'    => OD_URL_Metrics_Post_Type::SLUG,
				'post_content' => $post_content,
			)
		);

		$url_metrics = array_map(
			static function ( OD_URL_Metric $url_metric ): array {
				return $url_metric->jsonSerialize();
			},
			OD_URL_Metrics_Post_Type::get_url_metrics_from_post( $post )
		);

		$this->assertCount( count( $expected_value ), $url_metrics );
		while ( count( $url_metrics ) > 0 ) { // phpcs:ignore Squiz.PHP.DisallowSizeFunctionsInLoops.Found
			$url_metric = array_shift( $url_metrics );
			$expected   = array_shift( $expected_value );

			if ( ! array_key_exists( 'uuid', $expected ) ) {
				$this->assertTrue( wp_is_uuid( $url_metric['uuid'] ) );
				unset( $url_metric['uuid'] );
			}

			$this->assertSame( $url_metric, $expected );
		}
	}

	/**
	 * Test update_post().
	 *
	 * @covers ::update_post
	 */
	public function test_update_post(): void {
		$slug         = od_get_url_metrics_slug( array( 'p' => 1 ) );
		$current_etag = md5( '' );

		$url_metric_group_collection = new OD_URL_Metric_Group_Collection(
			array(),
			$current_etag,
			od_get_breakpoint_max_widths(),
			od_get_url_metrics_breakpoint_sample_size(),
			od_get_url_metric_freshness_ttl()
		);

		// Test with empty URL Metric group collection.
		$result = OD_URL_Metrics_Post_Type::update_post( $slug, $url_metric_group_collection );
		$this->assertInstanceOf( WP_Error::class, $result );
		$this->assertSame( 'no_url_metrics', $result->get_error_code() );

		$validated_url_metric         = $this->get_sample_url_metric(
			array(
				'url'  => home_url( '/' ),
				'etag' => $current_etag,
			)
		);
		$another_validated_url_metric = $this->get_sample_url_metric(
			array(
				'url'  => home_url( '/sample-page/' ),
				'etag' => $current_etag,
			)
		);

		$url_metric_group_collection->add_url_metric( $validated_url_metric );
		$post_id = OD_URL_Metrics_Post_Type::update_post( $slug, $url_metric_group_collection );
		$this->assertIsInt( $post_id );

		$post = OD_URL_Metrics_Post_Type::get_post( $slug );
		$this->assertInstanceOf( WP_Post::class, $post );
		$this->assertSame( $post_id, $post->ID );
		$parsed_json = json_decode( $post->post_content, true );
		$this->assertIsArray( $parsed_json );
		$this->assertSame( array( $validated_url_metric->jsonSerialize() ), $parsed_json );

		$url_metrics = OD_URL_Metrics_Post_Type::get_url_metrics_from_post( $post );
		$this->assertCount( 1, $url_metrics );

		$url_metric_group_collection->add_url_metric( $another_validated_url_metric );
		$again_post_id = OD_URL_Metrics_Post_Type::update_post( $slug, $url_metric_group_collection );
		$again_post    = get_post( $again_post_id );
		$this->assertInstanceOf( WP_Post::class, $again_post );
		$this->assertSame( $post_id, $again_post_id );
		$url_metrics = OD_URL_Metrics_Post_Type::get_url_metrics_from_post( $again_post );
		$this->assertCount( 2, $url_metrics );
		$parsed_json = json_decode( $again_post->post_content, true );
		$this->assertIsArray( $parsed_json );
		$this->assertSame( array( $validated_url_metric->jsonSerialize(), $another_validated_url_metric->jsonSerialize() ), $parsed_json );
	}

	/**
	 * Test schedule_garbage_collection() when the user has not logged-in to the admin yet.
	 *
	 * @covers ::schedule_garbage_collection
	 */
	public function test_schedule_garbage_collection_logged_out(): void {
		OD_URL_Metrics_Post_Type::schedule_garbage_collection();
		$this->assertFalse( wp_get_scheduled_event( OD_URL_Metrics_Post_Type::GC_CRON_EVENT_NAME ), 'Expected scheduling to be skipped because user is not logged-in.' );
	}

	/**
	 * Test schedule_garbage_collection() the first time the user logs in to the admin.
	 *
	 * @covers ::schedule_garbage_collection
	 */
	public function test_schedule_garbage_collection_first_log_in(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		OD_URL_Metrics_Post_Type::schedule_garbage_collection();
		$scheduled_event = wp_get_scheduled_event( OD_URL_Metrics_Post_Type::GC_CRON_EVENT_NAME );
		$this->assertIsObject( $scheduled_event );
		$this->assertEquals( OD_URL_Metrics_Post_Type::GC_CRON_RECURRENCE, $scheduled_event->schedule );
	}

	/**
	 * Test schedule_garbage_collection() when the schedule has changed.
	 *
	 * @covers ::schedule_garbage_collection
	 */
	public function test_schedule_garbage_collection_reschedule(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		wp_schedule_event( time(), 'hourly', OD_URL_Metrics_Post_Type::GC_CRON_EVENT_NAME );
		OD_URL_Metrics_Post_Type::schedule_garbage_collection();
		$scheduled_event = wp_get_scheduled_event( OD_URL_Metrics_Post_Type::GC_CRON_EVENT_NAME );
		$this->assertIsObject( $scheduled_event );
		$this->assertEquals( OD_URL_Metrics_Post_Type::GC_CRON_RECURRENCE, $scheduled_event->schedule );
	}

	/**
	 * Test delete_stale_posts().
	 *
	 * @covers ::delete_stale_posts
	 */
	public function test_delete_stale_posts(): void {
		global $wpdb;

		$stale_timestamp_gmt = gmdate( 'Y-m-d H:i:s', time() - ( 3 * MONTH_IN_SECONDS + 1 ) );

		$new_generic_post = self::factory()->post->create();
		$old_generic_post = self::factory()->post->create();
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => get_date_from_gmt( $stale_timestamp_gmt ),
				'post_modified_gmt' => $stale_timestamp_gmt,
			),
			array( 'ID' => $old_generic_post )
		);
		clean_post_cache( $old_generic_post );

		$new_url_metrics_slug = od_get_url_metrics_slug( array( 'p' => $new_generic_post ) );
		$new_url_metrics_post = $this->store_url_metric( $new_url_metrics_slug, $this->get_sample_url_metric( array( 'url' => get_permalink( $new_generic_post ) ) ) );
		$old_url_metrics_slug = od_get_url_metrics_slug( array( 'p' => $old_generic_post ) );
		$old_url_metrics_post = $this->store_url_metric( $old_url_metrics_slug, $this->get_sample_url_metric( array( 'url' => get_permalink( $old_generic_post ) ) ) );
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => get_date_from_gmt( $stale_timestamp_gmt ),
				'post_modified_gmt' => $stale_timestamp_gmt,
			),
			array( 'ID' => $old_url_metrics_post )
		);
		clean_post_cache( $old_url_metrics_post );

		// Now we delete the stale URL Metrics.
		OD_URL_Metrics_Post_Type::delete_stale_posts();

		$this->assertInstanceOf( WP_Post::class, get_post( $new_generic_post ), 'Expected new generic post to not have been deleted.' );
		$this->assertInstanceOf( WP_Post::class, get_post( $old_generic_post ), 'Expected old generic post to not have been deleted.' );
		$this->assertInstanceOf( WP_Post::class, get_post( $new_url_metrics_post ), 'Expected new URL Metrics post to not have been deleted.' );
		$this->assertNull( get_post( $old_url_metrics_post ), 'Expected old URL Metrics post to have been deleted.' );

		// Remove the URL Metrics post older than 6 months.
		add_filter(
			'od_url_metric_garbage_collection_ttl',
			static function (): int {
				return 6 * MONTH_IN_SECONDS;
			}
		);

		// Update timestamp to 6 months older.
		$new_stale_timestamp_gmt = gmdate( 'Y-m-d H:i:s', time() - ( 6 * MONTH_IN_SECONDS + 1 ) );

		$older_generic_post = self::factory()->post->create();
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => get_date_from_gmt( $new_stale_timestamp_gmt ),
				'post_modified_gmt' => $new_stale_timestamp_gmt,
			),
			array( 'ID' => $older_generic_post )
		);
		clean_post_cache( $older_generic_post );

		$older_url_metrics_slug = od_get_url_metrics_slug( array( 'p' => $older_generic_post ) );
		$older_url_metrics_post = $this->store_url_metric( $older_url_metrics_slug, $this->get_sample_url_metric( array( 'url' => get_permalink( $older_generic_post ) ) ) );
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => get_date_from_gmt( $new_stale_timestamp_gmt ),
				'post_modified_gmt' => $new_stale_timestamp_gmt,
			),
			array( 'ID' => $older_url_metrics_post )
		);
		clean_post_cache( $older_url_metrics_post );

		// Now we delete the stale URL Metrics.
		OD_URL_Metrics_Post_Type::delete_stale_posts();

		$this->assertInstanceOf( WP_Post::class, get_post( $older_generic_post ), 'Expected old generic post to not have been deleted.' );
		$this->assertNull( get_post( $older_url_metrics_post ), 'Expected old URL Metrics post to not have been deleted.' );

		// Prevent garbage collection to happen.
		add_filter( 'od_url_metric_garbage_collection_ttl', '__return_zero' );

		$generic_post = self::factory()->post->create();
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => get_date_from_gmt( $new_stale_timestamp_gmt ),
				'post_modified_gmt' => $new_stale_timestamp_gmt,
			),
			array( 'ID' => $generic_post )
		);
		clean_post_cache( $generic_post );

		$url_metrics_slug = od_get_url_metrics_slug( array( 'p' => $generic_post ) );
		$url_metrics_post = $this->store_url_metric( $url_metrics_slug, $this->get_sample_url_metric( array( 'url' => get_permalink( $generic_post ) ) ) );
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_modified'     => get_date_from_gmt( $new_stale_timestamp_gmt ),
				'post_modified_gmt' => $new_stale_timestamp_gmt,
			),
			array( 'ID' => $url_metrics_post )
		);
		clean_post_cache( $url_metrics_post );

		// Now we delete the stale URL Metrics.
		OD_URL_Metrics_Post_Type::delete_stale_posts();

		$this->assertInstanceOf( WP_Post::class, get_post( $generic_post ), 'Expected old generic post to not have been deleted.' );
		$this->assertNotNull( get_post( $url_metrics_post ), 'Expected old URL Metrics post to not have been deleted.' );
	}

	/**
	 * Test delete_all_posts().
	 *
	 * @covers ::delete_all_posts
	 */
	public function test_delete_all_posts(): void {
		global $wpdb;

		$other_post_meta_key       = 'foo';
		$other_post_meta_value     = 'bar';
		$url_metrics_post_meta_key = 'baz';

		// Create sample posts of all post types other than URL Metrics.
		$other_post_ids = array();
		foreach ( array_diff( get_post_types(), array( OD_URL_Metrics_Post_Type::SLUG ) ) as $post_type ) {
			for ( $i = 0; $i < 10; $i++ ) {
				$other_post = self::factory()->post->create_and_get( compact( 'post_type' ) );
				$this->assertInstanceOf(
					WP_Post::class,
					$other_post,
					"Failed to create post of $post_type post type: " . ( $other_post instanceof WP_Error ? $other_post->get_error_message() : 'Unknown' )
				);
				$other_post_ids[] = $other_post->ID;
			}
		}
		foreach ( $other_post_ids as $post_id ) {
			update_post_meta( $post_id, $other_post_meta_key, $other_post_meta_value );
		}

		// Now create sample URL Metrics posts.
		for ( $i = 1; $i <= 101; $i++ ) {
			$slug    = od_get_url_metrics_slug( array( 'p' => $i ) );
			$post_id = $this->store_url_metric( $slug, $this->get_sample_url_metric( array( 'url' => home_url( "/?p=$i" ) ) ) );
			update_post_meta( $post_id, $url_metrics_post_meta_key, '' );
		}

		$get_post_type_counts = static function (): array {
			$post_type_counts = array();
			foreach ( get_post_types() as $post_type ) {
				$post_type_counts[ $post_type ] = (array) wp_count_posts( $post_type );
			}
			return $post_type_counts;
		};

		// Capture the initial post type counts.
		$initial_post_counts = $get_post_type_counts();
		$this->assertEquals( 10, $initial_post_counts['post']['publish'] );
		$this->assertEquals( 10, $initial_post_counts['page']['publish'] );
		$this->assertEquals( 101, $initial_post_counts[ OD_URL_Metrics_Post_Type::SLUG ]['publish'] );
		$other_post_meta_count = $wpdb->get_var( $wpdb->prepare( "SELECT count(*) FROM $wpdb->postmeta WHERE meta_key = %s AND meta_value = %s", $other_post_meta_key, $other_post_meta_value ) );
		$this->assertGreaterThan( 0, $other_post_meta_count );
		$this->assertEquals( 101, $wpdb->get_var( $wpdb->prepare( "SELECT count(*) FROM $wpdb->postmeta WHERE meta_key = %s", $url_metrics_post_meta_key ) ) );

		// Delete the URL Metrics posts.
		OD_URL_Metrics_Post_Type::delete_all_posts();

		wp_cache_flush();

		// Make sure that the counts are as expected.
		$final_post_counts = $get_post_type_counts();
		$this->assertEquals( 10, $final_post_counts['post']['publish'] );
		$this->assertEquals( 10, $final_post_counts['page']['publish'] );
		$this->assertEquals( 0, $final_post_counts[ OD_URL_Metrics_Post_Type::SLUG ]['publish'] );
		$initial_post_counts[ OD_URL_Metrics_Post_Type::SLUG ]['publish'] = 0;
		$this->assertEquals( $initial_post_counts, $final_post_counts );

		// Make sure post meta is intact.
		foreach ( $other_post_ids as $post_id ) {
			$this->assertInstanceOf( WP_Post::class, get_post( $post_id ) );
			$this->assertSame( $other_post_meta_value, get_post_meta( $post_id, $other_post_meta_key, true ) );
		}
		$this->assertEquals( 0, $wpdb->get_var( $wpdb->prepare( "SELECT count(*) FROM $wpdb->postmeta WHERE meta_key = %s", $url_metrics_post_meta_key ) ) );
		$this->assertEquals( $other_post_meta_count, $wpdb->get_var( $wpdb->prepare( "SELECT count(*) FROM $wpdb->postmeta WHERE meta_key = %s and meta_value = %s", $other_post_meta_key, $other_post_meta_value ) ) );
	}
}
