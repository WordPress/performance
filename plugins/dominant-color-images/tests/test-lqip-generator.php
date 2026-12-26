<?php
/**
 * Tests for the LQIP generator functions.
 *
 * @package dominant-color-images
 * @since n.e.x.t
 */

use Dominant_Color_Images\Tests\TestCase;

/**
 * Tests for lqip-generator.php.
 */
class Test_Lqip_Generator extends TestCase {

	/**
	 * Loads the LQIP generator functions.
	 */
	public function set_up(): void {
		parent::set_up();
		require_once __DIR__ . '/../lqip-generator.php';
	}

	/**
	 * Tests dominant_color_lqip_generate() with a variety of base and grid colors.
	 *
	 * @dataProvider data_lqip_generate
	 *
	 * @covers ::dominant_color_lqip_generate
	 *
	 * @param array{r: int, g: int, b: int}             $rgb      Base color.
	 * @param array<int, array{r: int, g: int, b: int}> $grid_rgb Grid cell colors.
	 * @param int                                       $expected Expected LQIP value.
	 */
	public function test_lqip_generate( array $rgb, array $grid_rgb, int $expected ): void {
		$this->assertSame( $expected, dominant_color_lqip_generate( $rgb, $grid_rgb ) );
	}

	/**
	 * Data provider for test_lqip_generate().
	 *
	 * @return array<string, array{rgb: array{r: int, g: int, b: int}, grid_rgb: array<int, array{r: int, g: int, b: int}>, expected: int}>
	 */
	public function data_lqip_generate(): array {
		$white = array(
			'r' => 255,
			'g' => 255,
			'b' => 255,
		);
		$black = array(
			'r' => 0,
			'g' => 0,
			'b' => 0,
		);
		$gray  = array(
			'r' => 128,
			'g' => 128,
			'b' => 128,
		);

		return array(
			'white'                      => array(
				'rgb'      => $white,
				'grid_rgb' => array_fill( 0, 6, $white ),
				'expected' => 174819,
			),
			'black'                      => array(
				'rgb'      => $black,
				'grid_rgb' => array_fill( 0, 6, $black ),
				'expected' => -174813,
			),
			'black base with white grid' => array(
				'rgb'      => $black,
				'grid_rgb' => array_fill( 0, 6, $white ),
				'expected' => 524067,
			),
			'white base with black grid' => array(
				'rgb'      => $white,
				'grid_rgb' => array_fill( 0, 6, $black ),
				'expected' => -524061,
			),
			'mixed grid colors'          => array(
				'rgb'      => $gray,
				'grid_rgb' => array(
					array(
						'r' => 255,
						'g' => 0,
						'b' => 0,
					),
					array(
						'r' => 0,
						'g' => 255,
						'b' => 0,
					),
					array(
						'r' => 0,
						'g' => 0,
						'b' => 255,
					),
					array(
						'r' => 255,
						'g' => 255,
						'b' => 0,
					),
					array(
						'r' => 0,
						'g' => 255,
						'b' => 255,
					),
					array(
						'r' => 255,
						'g' => 0,
						'b' => 255,
					),
				),
				'expected' => 162467,
			),
		);
	}

	/**
	 * Tests dominant_color_lqip_rgb_to_oklab().
	 *
	 * @dataProvider data_rgb_to_oklab
	 *
	 * @covers ::dominant_color_lqip_rgb_to_oklab
	 *
	 * @param int   $r          Red channel.
	 * @param int   $g          Green channel.
	 * @param int   $b          Blue channel.
	 * @param float $expected_l Expected L channel.
	 * @param float $expected_a Expected a channel.
	 * @param float $expected_b Expected b channel.
	 */
	public function test_lqip_rgb_to_oklab( int $r, int $g, int $b, float $expected_l, float $expected_a, float $expected_b ): void {
		$oklab = dominant_color_lqip_rgb_to_oklab( $r, $g, $b );

		$this->assertEqualsWithDelta( $expected_l, $oklab['L'], 1e-5 );
		$this->assertEqualsWithDelta( $expected_a, $oklab['a'], 1e-5 );
		$this->assertEqualsWithDelta( $expected_b, $oklab['b'], 1e-5 );
	}

	/**
	 * Data provider for test_lqip_rgb_to_oklab().
	 *
	 * @return array<string, array{r: int, g: int, b: int, expected_l: float, expected_a: float, expected_b: float}>
	 */
	public function data_rgb_to_oklab(): array {
		return array(
			'black' => array(
				'r'          => 0,
				'g'          => 0,
				'b'          => 0,
				'expected_l' => 0.0,
				'expected_a' => 0.0,
				'expected_b' => 0.0,
			),
			'white' => array(
				'r'          => 255,
				'g'          => 255,
				'b'          => 255,
				'expected_l' => 1.0,
				'expected_a' => 0.0,
				'expected_b' => 0.0,
			),
			'red'   => array(
				'r'          => 255,
				'g'          => 0,
				'b'          => 0,
				'expected_l' => 0.627955,
				'expected_a' => 0.224863,
				'expected_b' => 0.125846,
			),
			'gray'  => array(
				'r'          => 128,
				'g'          => 128,
				'b'          => 128,
				'expected_l' => 0.599871,
				'expected_a' => 0.0,
				'expected_b' => 0.0,
			),
		);
	}

	/**
	 * Tests dominant_color_lqip_bits_to_lab().
	 *
	 * @dataProvider data_bits_to_lab
	 *
	 * @covers ::dominant_color_lqip_bits_to_lab
	 *
	 * @param int   $ll         Lightness bits.
	 * @param int   $aaa        a-axis bits.
	 * @param int   $bbb        b-axis bits.
	 * @param float $expected_l Expected L channel.
	 * @param float $expected_a Expected a channel.
	 * @param float $expected_b Expected b channel.
	 */
	public function test_lqip_bits_to_lab( int $ll, int $aaa, int $bbb, float $expected_l, float $expected_a, float $expected_b ): void {
		$lab = dominant_color_lqip_bits_to_lab( $ll, $aaa, $bbb );

		$this->assertEqualsWithDelta( $expected_l, $lab['L'], 1e-9 );
		$this->assertEqualsWithDelta( $expected_a, $lab['a'], 1e-9 );
		$this->assertEqualsWithDelta( $expected_b, $lab['b'], 1e-9 );
	}

	/**
	 * Data provider for test_lqip_bits_to_lab().
	 *
	 * @return array<string, array{ll: int, aaa: int, bbb: int, expected_l: float, expected_a: float, expected_b: float}>
	 */
	public function data_bits_to_lab(): array {
		return array(
			'neutral dark'   => array(
				'll'         => 0,
				'aaa'        => 4,
				'bbb'        => 3,
				'expected_l' => 0.2,
				'expected_a' => 0.0,
				'expected_b' => 0.0,
			),
			'extreme values' => array(
				'll'         => 3,
				'aaa'        => 0,
				'bbb'        => 7,
				'expected_l' => 0.8,
				'expected_a' => -0.35,
				'expected_b' => 0.35,
			),
			'mixed values'   => array(
				'll'         => 1,
				'aaa'        => 7,
				'bbb'        => 0,
				'expected_l' => 0.4,
				'expected_a' => 0.2625,
				'expected_b' => -0.2625,
			),
		);
	}

	/**
	 * Tests dominant_color_lqip_scale_component_for_diff().
	 *
	 * @covers ::dominant_color_lqip_scale_component_for_diff
	 */
	public function test_lqip_scale_component_for_diff(): void {
		$this->assertEqualsWithDelta( 0.49999975, dominant_color_lqip_scale_component_for_diff( 1.0, 4.0 ), 1e-9 );
		$this->assertEqualsWithDelta( 0.0, dominant_color_lqip_scale_component_for_diff( 0.0, 0.0 ), 1e-9 );
	}

	/**
	 * Tests dominant_color_lqip_find_oklab_bits().
	 *
	 * @dataProvider data_find_oklab_bits
	 *
	 * @covers ::dominant_color_lqip_find_oklab_bits
	 *
	 * @param float                              $target_l Target L channel.
	 * @param float                              $target_a Target a channel.
	 * @param float                              $target_b Target b channel.
	 * @param array{ll: int, aaa: int, bbb: int} $expected Expected bits.
	 */
	public function test_lqip_find_oklab_bits( float $target_l, float $target_a, float $target_b, array $expected ): void {
		$this->assertSame( $expected, dominant_color_lqip_find_oklab_bits( $target_l, $target_a, $target_b ) );
	}

	/**
	 * Data provider for test_lqip_find_oklab_bits().
	 *
	 * @return array<string, array{target_l: float, target_a: float, target_b: float, expected: array{ll: int, aaa: int, bbb: int}}>
	 */
	public function data_find_oklab_bits(): array {
		return array(
			'black' => array(
				'target_l' => 0.0,
				'target_a' => 0.0,
				'target_b' => 0.0,
				'expected' => array(
					'll'  => 0,
					'aaa' => 4,
					'bbb' => 3,
				),
			),
			'white' => array(
				'target_l' => 1.0,
				'target_a' => 0.0,
				'target_b' => 0.0,
				'expected' => array(
					'll'  => 3,
					'aaa' => 4,
					'bbb' => 3,
				),
			),
			'red'   => array(
				'target_l' => 0.627955,
				'target_a' => 0.224863,
				'target_b' => 0.125846,
				'expected' => array(
					'll'  => 2,
					'aaa' => 7,
					'bbb' => 5,
				),
			),
			'gray'  => array(
				'target_l' => 0.599871,
				'target_a' => 0.0,
				'target_b' => 0.0,
				'expected' => array(
					'll'  => 2,
					'aaa' => 4,
					'bbb' => 3,
				),
			),
		);
	}
}
