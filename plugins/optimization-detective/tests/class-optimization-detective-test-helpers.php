<?php
/**
 * Helper trait for Optimization Detective tests.
 *
 * @package optimization-detective
 *
 * @noinspection PhpDocMissingThrowsInspection
 * @noinspection PhpUnhandledExceptionInspection
 */

use PHPUnit\Framework\ExpectationFailedException;

/**
 * @phpstan-type ElementDataSubset array{
 *     xpath: string,
 *     isLCP?: bool,
 *     intersectionRatio?: float,
 *     intersectionRect?: array<string, float>,
 *     boundingClientRect?: array<string, float>,
 * }
 */
trait Optimization_Detective_Test_Helpers {

	/**
	 * Function names for which a call to wp_trigger_error() is expected in the current test.
	 *
	 * @var string[]
	 */
	private $expected_triggered_errors = array();

	/**
	 * Function names for which wp_trigger_error() was called with an expected error.
	 *
	 * @var string[]
	 */
	private $caught_triggered_errors = array();

	/**
	 * Whether the error handler for expected triggered errors has been added.
	 *
	 * @var bool
	 */
	private $is_triggered_error_handler_added = false;

	/**
	 * Declares that the current test is expected to call wp_trigger_error() for the given function.
	 *
	 * The WordPress test framework tracks _doing_it_wrong() calls via setExpectedIncorrectUsage(), but not
	 * wp_trigger_error(), which raises a PHP error only when WP_DEBUG is enabled. This catches the expected
	 * error so that the test can continue, and fails the test if the error is not raised.
	 *
	 * @param string $function_name Function name passed to wp_trigger_error(), for example `OD_HTML_Tag_Processor::next_token`.
	 */
	public function set_expected_triggered_error( string $function_name ): void {
		$this->expected_triggered_errors[] = $function_name;
		if ( $this->is_triggered_error_handler_added ) {
			return;
		}

		$previous_handler = null;
		$previous_handler = set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Only used in tests.
			function ( int $errno, string $errstr, string $errfile = '', int $errline = 0 ) use ( &$previous_handler ): bool {
				if ( 0 !== ( $errno & ( E_USER_NOTICE | E_USER_WARNING | E_USER_DEPRECATED ) ) ) {
					foreach ( $this->expected_triggered_errors as $function_name ) {
						if ( 0 === strpos( $errstr, $function_name . '(): ' ) ) {
							$this->caught_triggered_errors[] = $function_name;
							return true;
						}
					}
				}
				if ( null === $previous_handler ) {
					return false;
				}
				return (bool) call_user_func( $previous_handler, $errno, $errstr, $errfile, $errline );
			}
		);
		$this->is_triggered_error_handler_added = true;
	}

	/**
	 * Removes the error handler and checks that each expected wp_trigger_error() call happened.
	 *
	 * @after
	 */
	public function check_expected_triggered_errors(): void {
		$expected = $this->expected_triggered_errors;
		$caught   = $this->caught_triggered_errors;
		if ( $this->is_triggered_error_handler_added ) {
			restore_error_handler();
		}
		$this->expected_triggered_errors        = array();
		$this->caught_triggered_errors          = array();
		$this->is_triggered_error_handler_added = false;

		// Without WP_DEBUG, wp_trigger_error() does not raise an error, so there is nothing to check.
		if ( ! WP_DEBUG ) {
			return;
		}

		$missing = array_values( array_unique( array_diff( $expected, $caught ) ) );
		if ( count( $missing ) > 0 ) {
			$this->fail( 'Failed to assert that wp_trigger_error() was called for: ' . implode( ', ', $missing ) );
		}
	}

	/**
	 * Populates complete URL metrics for the provided element data.
	 *
	 * @phpstan-param ElementDataSubset[] $elements
	 * @param array[] $elements Element data.
	 * @param bool    $complete Whether to fully populate the groups.
	 * @return positive-int ID for od_url_metrics post.
	 * @throws Exception If something terrible happens.
	 */
	public function populate_url_metrics( array $elements, bool $complete = true ): int {
		$slug        = od_get_url_metrics_slug( od_get_normalized_query_vars() );
		$etag        = od_get_current_url_metrics_etag( new OD_Tag_Visitor_Registry(), null, null ); // Note: Tests rely on the od_current_url_metrics_etag_data filter to set the desired value.
		$sample_size = $complete ? od_get_url_metrics_breakpoint_sample_size() : 1;
		$last_result = null;
		foreach ( array_merge( od_get_breakpoint_max_widths(), array( 1000 ) ) as $viewport_width ) {
			for ( $i = 0; $i < $sample_size; $i++ ) {
				$result = $this->store_url_metric(
					$slug,
					$this->get_sample_url_metric(
						array(
							'etag'           => $etag,
							'viewport_width' => $viewport_width,
							'elements'       => $elements,
						)
					)
				);
				if ( $result instanceof WP_Error ) {
					throw new Exception( 'Failed to store URL Metric: ' . $result->get_error_message() );
				}
				if ( null !== $last_result && $result !== $last_result ) {
					throw new Exception( 'Expected same post ID to always be returned.' );
				}
				$last_result = $result;
			}
		}
		if ( null === $last_result ) {
			throw new Exception( 'Unexpectedly did not create any URL Metrics.' );
		}
		return $last_result;
	}

	/**
	 * Gets a sample DOM rect for testing.
	 *
	 * @param float $width  Width.
	 * @param float $height Height.
	 * @return array<string, float>
	 */
	public function get_sample_dom_rect( float $width = 500.1, float $height = 500.2 ): array {
		$x = 100.3;
		$y = 200.0;
		return array(
			'width'  => $width,
			'height' => $height,
			'x'      => $x,
			'y'      => $y,
			'top'    => $y,
			'right'  => 0.2,
			'bottom' => 0.3,
			'left'   => $x,
		);
	}

	/**
	 * Gets a sample URL metric.
	 *
	 * @phpstan-param array{
	 *                    timestamp?:       float,
	 *                    etag?:            non-empty-string,
	 *                    url?:             string,
	 *                    viewport_width?:  int,
	 *                    viewport_height?: int,
	 *                    element?:         ElementDataSubset,
	 *                    elements?:        array<ElementDataSubset>
	 *                } $params Params.
	 *
	 * @return OD_URL_Metric URL metric.
	 */
	public function get_sample_url_metric( array $params ): OD_URL_Metric {
		$params = array_merge(
			array(
				'etag'           => od_get_current_url_metrics_etag( new OD_Tag_Visitor_Registry(), null, null ), // Note: Tests rely on the od_current_url_metrics_etag_data filter to set the desired value.
				'url'            => home_url( '/' ),
				'viewport_width' => 480,
				'elements'       => array(),
				'timestamp'      => microtime( true ),
				'extended_root'  => array(),
			),
			$params
		);
		if ( ! isset( $params['viewport_height'] ) ) {
			$params['viewport_height'] = ceil( $params['viewport_width'] / 2 );
		}

		if ( array_key_exists( 'element', $params ) ) {
			$params['elements'][] = $params['element'];
		}

		$data = array_merge(
			array(
				'etag'      => $params['etag'],
				'url'       => $params['url'],
				'viewport'  => array(
					'width'  => $params['viewport_width'],
					'height' => $params['viewport_height'],
				),
				'timestamp' => $params['timestamp'],
				'elements'  => array_map(
					function ( array $element ) use ( $params ): array {
						$default_props = array(
							'isLCP'              => false,
							'isLCPCandidate'     => $element['isLCP'] ?? false,
							'intersectionRatio'  => 1,
							'boundingClientRect' => $this->get_sample_dom_rect( round( $params['viewport_width'] ) * 0.9, round( $params['viewport_height'] * 0.9 ) ),
						);

						if ( isset( $element['intersectionRatio'] ) && $element['intersectionRatio'] < PHP_FLOAT_EPSILON ) {
							$default_props['intersectionRect'] = array_fill_keys( array_keys( $this->get_sample_dom_rect() ), 0.0 );
						} else {
							$default_props['intersectionRect'] = $default_props['boundingClientRect'];
						}

						$element['intersectionRect'] = array_merge(
							$this->get_sample_dom_rect(),
							$default_props['intersectionRect'],
							$element['intersectionRect'] ?? array()
						);

						$element['boundingClientRect'] = array_merge(
							$this->get_sample_dom_rect(),
							$default_props['boundingClientRect'],
							$element['boundingClientRect'] ?? array()
						);

						return array_merge(
							$default_props,
							$element
						);
					},
					$params['elements']
				),
			),
			$params['extended_root']
		);
		return new OD_URL_Metric( $data );
	}

	/**
	 * Stores URL Metric by merging it with the other URL Metrics which share the same normalized query vars.
	 *
	 * @param non-empty-string $slug           Slug (hash of normalized query vars).
	 * @param OD_URL_Metric    $new_url_metric New URL Metric.
	 * @return positive-int|WP_Error Post ID on success, or WP_Error on failure.
	 */
	public function store_url_metric( string $slug, OD_URL_Metric $new_url_metric ) {
		$post = OD_URL_Metrics_Post_Type::get_post( $slug );
		$etag = $new_url_metric->get_etag();

		$group_collection = new OD_URL_Metric_Group_Collection(
			$post instanceof WP_Post ? OD_URL_Metrics_Post_Type::get_url_metrics_from_post( $post ) : array(),
			$etag,
			od_get_breakpoint_max_widths(),
			od_get_url_metrics_breakpoint_sample_size(),
			od_get_url_metric_freshness_ttl()
		);

		$group_collection->add_url_metric( $new_url_metric );

		return OD_URL_Metrics_Post_Type::update_post( $slug, $group_collection );
	}

	/**
	 * Gets JSON-serializable data from an array of JsonSerializable objects.
	 *
	 * @param JsonSerializable[] $items Items.
	 * @return array<string|int, mixed> Data from items.
	 */
	public function get_array_json_data( array $items ): array {
		return array_map(
			static function ( JsonSerializable $item ) {
				return $item->jsonSerialize();
			},
			$items
		);
	}

	/**
	 * Loads snapshot test cases.
	 *
	 * @param non-empty-string $directory Directory for test cases.
	 * @return array<string, array{ directory: non-empty-string }> Test cases.
	 */
	public function load_snapshot_test_cases( string $directory ): array {
		$test_cases = array();
		foreach ( (array) glob( $directory . '/*' ) as $test_case ) {
			/**
			 * Test case directory.
			 *
			 * @var non-empty-string $test_case
			 */
			$test_cases[ basename( $test_case ) ] = array(
				'directory' => $test_case,
			);
		}
		return $test_cases;
	}

	/**
	 * Asserts equality against snapshot.
	 *
	 * @param non-empty-string $directory Directory for test cases.
	 */
	public function assert_snapshot_equals( string $directory ): void {
		$set_up_file = "$directory/set-up.php";
		if ( ! file_exists( $set_up_file ) ) {
			throw new Exception( "Missing required file: $directory/set-up.php" );
		}

		$set_up      = require $set_up_file;
		$buffer_file = "$directory/buffer.html";

		$buffer = file_get_contents( $buffer_file );
		if ( ! is_string( $buffer ) ) {
			throw new Exception( "Missing test case file: $buffer_file" );
		}

		$expected_file = "$directory/expected.html";
		$actual_file   = "$directory/actual.html";
		if ( file_exists( $expected_file ) ) {
			$expected = file_get_contents( $expected_file );
			if ( ! is_string( $expected ) ) {
				throw new Exception( "Missing test case file: $expected_file" );
			}
		} else {
			$expected = null;
		}

		$replacements = $set_up( $this, $this::factory() );

		// Replace placeholders with values computed in set_up.
		if ( is_array( $replacements ) && count( $replacements ) > 0 ) {
			$buffer = str_replace( array_keys( $replacements ), array_values( $replacements ), $buffer );
			if ( is_string( $expected ) ) {
				$expected = str_replace( array_keys( $replacements ), array_values( $replacements ), $expected );
			}
		}

		$buffer = od_optimize_template_output_buffer( $buffer );

		$home_url_needles = array( home_url( '/', 'http' ), home_url( '/', 'https' ) );

		// Normalize script module content so changes do not impact snapshots.
		$processor = new WP_HTML_Tag_Processor( $buffer );
		while ( $processor->next_tag( array( 'tag_name' => 'SCRIPT' ) ) ) {
			if ( 'module' !== strtolower( (string) $processor->get_attribute( 'type' ) ) ) {
				continue;
			}

			$text = $processor->get_modifiable_text();
			if ( '' === $text ) {
				continue;
			}

			$text = str_replace( "/* <![CDATA[ */\n", '', $text );
			$text = str_replace( "/* ]]> */\n", '', $text );
			$text = trim( $text );
			if ( 1 === preg_match( '/^(import|const) \w+/', $text, $matches ) ) {
				$text = '/* ' . $matches[0] . ' ... */';
			} elseif ( 1 === preg_match( '/^async function load/', $text ) ) {
				$text = '/* detect loader */';
			}

			// Normalize versions which occur in sourceURL.
			$text = preg_replace( '/ver=\d+\.\d+\.\d+(-\w+)?/', 'ver=__VERSION__', $text );

			// Ensure any home URLs are normalized to account for variations in the testing environment.
			$text = str_replace(
				$home_url_needles,
				'https://example.com/',
				$text
			);

			$processor->set_modifiable_text( $text );
		}
		$buffer = $processor->get_updated_html();

		// Normalize detect-args JSON script content so detect payloads do not impact snapshots.
		$processor = new WP_HTML_Tag_Processor( $buffer );
		while ( $processor->next_tag( array( 'tag_name' => 'SCRIPT' ) ) ) {
			if (
				'optimization-detective-detect-args' !== $processor->get_attribute( 'id' )
				||
				'application/json' !== strtolower( (string) $processor->get_attribute( 'type' ) )
			) {
				continue;
			}

			$text = $processor->get_modifiable_text();
			if ( '' === $text ) {
				continue;
			}

			$data = json_decode( $text, true );
			if ( is_array( $data ) && 2 === count( $data ) && is_string( $data[0] ) && is_array( $data[1] ) ) {
				$text = '[]';
			}

			$processor->set_modifiable_text( $text );
		}
		$buffer = $processor->get_updated_html();

		// Normalize style content so changes do not impact snapshots.
		$processor = new WP_HTML_Tag_Processor( $buffer );
		while ( $processor->next_tag( array( 'tag_name' => 'STYLE' ) ) ) {
			$text = $processor->get_modifiable_text();
			if ( '' === $text ) {
				continue;
			}

			// Normalize versions which occur in sourceURL.
			$text = preg_replace( '/ver=\d+\.\d+\.\d+(-\w+)?/', 'ver=__VERSION__', $text );

			// Ensure any home URLs are normalized to account for variations in the testing environment.
			$text = str_replace(
				$home_url_needles,
				'https://example.com/',
				$text
			);

			$processor->set_modifiable_text( $text );
		}
		$buffer = $processor->get_updated_html();

		// Undo replacements so that the placeholders are restored to the buffer for persisting in the snapshot.
		$snapshot = $buffer;
		if ( is_array( $replacements ) && count( $replacements ) > 0 ) {
			$snapshot = str_replace( array_values( $replacements ), array_keys( $replacements ), $snapshot );
		}

		$rel_actual_file   = str_replace( trailingslashit( getcwd() ), '', $actual_file );
		$rel_expected_file = str_replace( trailingslashit( getcwd() ), '', $expected_file );
		$rel_buffer_file   = str_replace( trailingslashit( getcwd() ), '', $buffer_file );

		if ( null === $expected ) {
			file_put_contents( $actual_file, $snapshot ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			$this->markTestIncomplete( "Examine $actual_file to see if it is expected and if so rename to $expected_file." );
		} else {
			try {
				$this->assertEqualHTML(
					$expected,
					$buffer,
					null,
					"Examine $rel_actual_file for differences with $rel_buffer_file and if acceptable move to $rel_expected_file"
				);
			} catch ( ExpectationFailedException $e ) {
				file_put_contents( $actual_file, $snapshot ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				throw $e;
			}
		}
	}
}
