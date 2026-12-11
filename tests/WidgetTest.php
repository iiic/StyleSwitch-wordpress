<?php

use StyleSwitch\Widget;

use const StyleSwitch\RENDERED_ACTION;

/**
 * Front-end rendering integration tests.
 *
 * @package StyleSwitch
 */
class Test_StyleSwitch_Widget extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		// Every test is a new page: StyleSwitch fills only the first switch on a page.
		unset( $GLOBALS['wp_actions'][ RENDERED_ACTION ] );
	}

	public function test_widget_outputs_settings_and_custom_element(): void {
		$output = $this->render_widget( 'radioList' );

		$this->assertStringContainsString( '<aside class="widget">', $output );
		$this->assertStringContainsString( 'id="styleSwitchSettings"', $output );
		$this->assertStringContainsString( '"caption":"Color scheme"', $output );
		$this->assertStringContainsString( '"outputFormat":"radioList"', $output );
		$this->assertStringContainsString( '<style-switch></style-switch>', $output );
		$this->assertStringContainsString( '</aside>', $output );
	}

	public function test_widget_leaves_out_the_format_the_library_uses_by_default(): void {
		// The select is the default of StyleSwitch.DEFAULT_SETTINGS: only settings which differ are written into the page.
		$output = $this->render_widget( 'select' );

		$this->assertStringContainsString( 'id="styleSwitchSettings"', $output );
		$this->assertStringNotContainsString( '"outputFormat"', $output );
		$this->assertStringContainsString( '<style-switch></style-switch>', $output );
	}

	/**
	 * Output of the widget with the given format.
	 */
	private function render_widget( string $format ): string {
		$widget = new Widget();

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '<aside class="widget">',
				'after_widget'  => '</aside>',
			),
			array(
				'title'  => 'Color scheme',
				'format' => $format,
			)
		);
		$output = ob_get_clean();

		$this->assertIsString( $output );

		return $output;
	}
}
