<?php

use StyleSwitch\Placements;
use StyleSwitch\Shortcode;

use const StyleSwitch\RENDERED_ACTION;

/**
 * The block, the shortcode and finding the switch on the site.
 *
 * @package StyleSwitch
 */
class Test_StyleSwitch_Block_Shortcode extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		// Every test is a new page: StyleSwitch fills only the first switch on a page, nothing is enqueued yet.
		unset( $GLOBALS['wp_actions'][ RENDERED_ACTION ] );
		wp_dequeue_style( StyleSwitch\PERSISTENT_STYLE_HANDLE );
		wp_dequeue_style( StyleSwitch\SWITCH_STYLE_HANDLE );
	}

	public function test_shortcode_outputs_switch_with_attributes(): void {
		$output = do_shortcode( '[style_switch title="Night" format="radios"]' );

		$this->assertStringContainsString( 'id="styleSwitchSettings"', $output );
		$this->assertStringContainsString( '"outputFormat":"radioList"', $output );
		$this->assertStringContainsString( '"caption":"Night"', $output );
		$this->assertStringContainsString( '<style-switch></style-switch>', $output );
	}

	public function test_shortcode_attributes_are_normalized(): void {
		$this->assertSame( 'radioList', Shortcode::get_instance( array( 'format' => 'RadioList' ) )['format'] );
		$this->assertSame( 'select', Shortcode::get_instance( array( 'format' => ' SELECT ' ) )['format'] );
		$this->assertSame( 'switch', Shortcode::get_instance( array( 'format' => 'unknown' ) )['format'] );
		$this->assertSame( 'switch', Shortcode::get_instance( '' )['format'] );
		$this->assertStringNotContainsString( '<', Shortcode::get_instance( array( 'title' => '<b>Dark</b>' ) )['title'] );
	}

	public function test_only_the_first_switch_on_a_page_is_output(): void {
		$this->assertNotSame( '', do_shortcode( '[style_switch]' ) );
		$this->assertSame( '', do_shortcode( '[style_switch]' ) );
		$this->assertSame( '', do_blocks( '<!-- wp:style-switch/switch /-->' ) );
		$this->assertSame( 1, did_action( RENDERED_ACTION ) );
	}

	public function test_block_renders_switch_in_its_wrapper(): void {
		$output = do_blocks( '<!-- wp:style-switch/switch {"format":"radioList","title":"Look"} /-->' );

		$this->assertStringStartsWith( '<div class="wp-block-style-switch-switch">', trim( $output ) );
		$this->assertStringContainsString( '"outputFormat":"radioList"', $output );
		$this->assertStringContainsString( '"caption":"Look"', $output );
		$this->assertStringContainsString( '<style-switch></style-switch>', $output );
	}

	public function test_block_enqueues_assets_and_the_look_of_the_switch(): void {
		do_blocks( '<!-- wp:style-switch/switch /-->' );

		$this->assertTrue( wp_style_is( StyleSwitch\PERSISTENT_STYLE_HANDLE ) );
		$this->assertTrue( wp_style_is( StyleSwitch\SWITCH_STYLE_HANDLE ) );
	}

	public function test_find_in_content_finds_nested_blocks_and_shortcodes(): void {
		$found = Placements::find_in_content(
			'[[style_switch]] [style_switch format="select"]'
			. '<!-- wp:group --><div class="wp-block-group"><!-- wp:style-switch/switch {"format":"radioList"} /--></div><!-- /wp:group -->'
		);

		$this->assertSame(
			array( 'block:radioList', 'shortcode:select' ),
			array_map(
				static function ( array $placed ): string {
					return $placed['kind'] . ':' . $placed['instance']['format'];
				},
				$found
			)
		);
	}

	public function test_get_widget_areas_finds_the_block_in_a_block_widget(): void {
		register_sidebar(
			array(
				'id'   => 'style-switch-test-area',
				'name' => 'Test area',
			)
		);
		update_option(
			'widget_block',
			array(
				2              => array( 'content' => '<!-- wp:style-switch/switch {"format":"select"} /-->' ),
				'_multiwidget' => 1,
			)
		);
		wp_set_sidebars_widgets(
			array(
				'wp_inactive_widgets'    => array(),
				'style-switch-test-area' => array( 'block-2' ),
			)
		);

		$areas = Placements::get_widget_areas();

		$this->assertCount( 1, $areas );
		$this->assertSame( 'Test area', $areas[0]['area'] );
		$this->assertSame( Placements::KIND_BLOCK, $areas[0]['kind'] );
		$this->assertSame( 'select', $areas[0]['instance']['format'] );
	}

	public function test_get_posts_finds_only_published_content(): void {
		$published = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_content' => 'Text [style_switch format="radios"]',
			)
		);
		self::factory()->post->create(
			array(
				'post_status'  => 'draft',
				'post_content' => '<!-- wp:style-switch/switch /-->',
			)
		);
		self::factory()->post->create(
			array(
				'post_status'  => 'publish',
				'post_content' => '[style_switcher] is another shortcode',
			)
		);

		$posts = Placements::get_posts( 10 );

		$this->assertCount( 1, $posts );
		$this->assertSame( $published, $posts[0]['post']->ID );
		$this->assertSame( 'radioList', $posts[0]['found'][0]['instance']['format'] );
	}
}
