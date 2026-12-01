<?php

/**
 * Release metadata consistency tests.
 *
 * @package StyleSwitch
 */
class Test_StyleSwitch_Release_Metadata extends WP_UnitTestCase {

	public function test_readme_and_plugin_versions_match(): void {
		$plugin_file = dirname( __DIR__ ) . '/style-switch.php';
		$readme_file = dirname( __DIR__ ) . '/readme.txt';
		$plugin      = get_file_data(
			$plugin_file,
			array(
				'Version' => 'Version',
				'License' => 'License',
			)
		);
		$readme = file_get_contents( $readme_file );

		$this->assertIsString( $readme );
		$this->assertSame( $plugin['Version'], $this->get_readme_header( $readme, 'Stable tag' ) );
		$this->assertSame( $plugin['License'], $this->get_readme_header( $readme, 'License' ) );
		$this->assertNotSame( '', $this->get_readme_header( $readme, 'Contributors' ) );
	}

	public function test_block_and_plugin_versions_match(): void {
		$plugin = get_file_data( dirname( __DIR__ ) . '/style-switch.php', array( 'Version' => 'Version' ) );
		$block  = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/blocks/switch/block.json' ), true );

		$this->assertIsArray( $block );
		$this->assertSame( $plugin['Version'], $block['version'] ?? null );
	}

	/**
	 * Reads a key from the readme.txt header.
	 */
	private function get_readme_header( string $readme, string $key ): string {
		if ( preg_match( '/^' . preg_quote( $key, '/' ) . ':\s*(.+)$/mi', $readme, $matches ) ) {
			return trim( $matches[1] );
		}

		return '';
	}
}
