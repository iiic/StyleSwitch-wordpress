<?php

use StyleSwitch\Settings;
use StyleSwitch\Widget;

/**
 * Tests for persisted settings and widget values.
 *
 * @package StyleSwitch
 */
class Test_StyleSwitch_Settings extends WP_UnitTestCase {

	public function test_settings_sanitize_invalid_values_and_remove_markup(): void {
		$settings = Settings::sanitize(
			array(
				'default_style'      => 'sepia',
				'cookie_days'        => '0',
				'naked_day_month'    => '12',
				'switch_divider'     => ' <b>/</b> ',
				'switch_label_class' => 'my switch',
				'id_prefix'          => 'prefix !',
				'cookie_path'        => 'relative/path',
				'text_caption'       => '<script>alert(1)</script>',
				'reverse_order'      => '1',
			)
		);

		$this->assertSame( Settings::DEFAULT_STYLE_SYSTEM, $settings['default_style'] );
		$this->assertSame( 365, $settings['cookie_days'] );
		$this->assertSame( 12, $settings['naked_day_month'] );
		$this->assertSame( ' / ', $settings['switch_divider'] );
		$this->assertSame( 'myswitch', $settings['switch_label_class'] );
		$this->assertSame( 'prefix', $settings['id_prefix'] );
		$this->assertSame( '/', $settings['cookie_path'] );
		$this->assertStringNotContainsString( '<script>', $settings['text_caption'] );
		$this->assertTrue( $settings['reverse_order'] );
	}

	public function test_settings_accept_valid_boundary_values(): void {
		$settings = Settings::sanitize(
			array(
				'cookie_days'     => '3650',
				'naked_day_month' => '1',
				'naked_day_day'   => '31',
				'cookie_path'     => '/shop/',
			)
		);

		$this->assertSame( 3650, $settings['cookie_days'] );
		$this->assertSame( 1, $settings['naked_day_month'] );
		$this->assertSame( 31, $settings['naked_day_day'] );
		$this->assertSame( '/shop/', $settings['cookie_path'] );
	}

	public function test_widget_update_sanitizes_title_and_rejects_unknown_format(): void {
		$widget = new Widget();
		$result = $widget->update(
			array(
				'title'  => '<script>alert(1)</script> Switch ',
				'format' => 'unknown',
			),
			array()
		);

		$this->assertStringNotContainsString( '<script>', $result['title'] );
		$this->assertSame( 'Switch', trim( $result['title'] ) );
		$this->assertSame( 'switch', $result['format'] );
	}
}
