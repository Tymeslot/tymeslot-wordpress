<?php
/**
 * Regression test: the snippet engine stays byte-identical to Tymeslot Core's
 * own embed generator (`embed_code/2`).
 *
 * The golden file tests/fixtures/core-snippets.txt is Core's real output for every case in
 * dev/parity/cases.json. Refresh it from a Core checkout with
 * `dev/parity/run.sh --update-fixture` whenever Core's generator changes,
 * then make the engine match again.
 *
 * @package Tymeslot
 */

/**
 * Golden-file parity test.
 */
class Tymeslot_Parity_Test extends Tymeslot_Test_Case {

	/**
	 * Render the case matrix exactly as the dev harness does.
	 *
	 * @return string
	 */
	private function render_cases() {
		$this->save_settings(
			array(
				'instance_url' => 'https://x.test',
				'username'     => '',
			)
		);

		$cases = json_decode( file_get_contents( dirname( __DIR__ ) . '/dev/parity/cases.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$map   = array(
			'page'           => 'page',
			'type'           => 'meeting_type',
			'locale'         => 'locale',
			'theme'          => 'theme',
			'primary_color'  => 'primary_color',
			'layout'         => 'layout',
			'initial_height' => 'initial_height',
			'max_width'      => 'max_width',
		);

		$out = '';
		foreach ( $cases as $i => $case ) {
			$args = array( 'username' => $case['u'] );
			foreach ( $map as $from => $to ) {
				if ( isset( $case[ $from ] ) ) {
					$args[ $to ] = $case[ $from ];
				}
			}
			$out .= '=== ' . ( $i + 1 ) . ' ' . $case['mode'] . "\n" . Tymeslot_Snippet::render( $case['mode'], $args ) . "\n";
		}

		return $out;
	}

	/**
	 * Drop blank lines, as the Core side's output is compared without them.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private function strip_blank_lines( $text ) {
		return implode( "\n", array_filter( explode( "\n", $text ), 'strlen' ) );
	}

	public function test_snippets_match_core_byte_for_byte() {
		$expected = file_get_contents( __DIR__ . '/fixtures/core-snippets.txt' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		$this->assertSame(
			$this->strip_blank_lines( $expected ),
			$this->strip_blank_lines( $this->render_cases() )
		);
	}
}
