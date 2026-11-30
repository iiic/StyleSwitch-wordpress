<?php

use StyleSwitch\Widget;

/**
 * Front-end rendering integration tests.
 *
 * @package StyleSwitch
 */
class Test_StyleSwitch_Widget extends WP_UnitTestCase {

	public function test_widget_outputs_settings_and_custom_element(): void {
		$widget = new Widget();

		ob_start();
		$widget->widget(
			array(
				'before_widget' => '<aside class="widget">',
				'after_widget'  => '</aside>',
			),
			array(
				'title'  => 'Color scheme',
				'format' => 'select',
			)
		);
		$output = ob_get_clean();

		$this->assertIsString( $output );
		$this->assertStringContainsString( '<aside class="widget">', $output );
		$this->assertStringContainsString( 'id="styleSwitchSettings"', $output );
		$this->assertStringContainsString( '"outputFormat":"select"', $output );
		$this->assertStringContainsString( '<style-switch></style-switch>', $output );
		$this->assertStringContainsString( '</aside>', $output );
	}
}
