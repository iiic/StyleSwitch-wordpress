<?php
/**
 * The shortcode [style_switch].
 *
 * @package StyleSwitch
 */

namespace StyleSwitch;

defined( 'ABSPATH' ) || exit;

/**
 * The shortcode with the form control for switching the style of the site, for places without widgets and blocks.
 *
 * [style_switch title="Dark mode" format="select"] – both attributes are optional, format is switch ( default ),
 * select or radios.
 */
final class Shortcode {

	/** Values of the attribute format ( lower case ) and the output formats of StyleSwitch. */
	const FORMATS = array(
		'switch'    => FORMAT_SWITCH,
		'select'    => FORMAT_SELECT,
		'radios'    => FORMAT_RADIOS,
		'radiolist' => FORMAT_RADIOS, // The name in StyleSwitch.
	);

	/**
	 * Registers the shortcode.
	 */
	public static function init(): void {
		add_shortcode( SHORTCODE, array( self::class, 'render' ) );
	}

	/**
	 * Settings of the switch from the attributes of the shortcode, of the structure of a widget instance.
	 *
	 * @param array|string $atts Attributes of the shortcode, an empty string without attributes.
	 * @return array{title: string, format: string}
	 */
	public static function get_instance( $atts ): array {
		$atts   = shortcode_atts(
			array(
				'title'  => '',
				'format' => '',
			),
			is_array( $atts ) ? $atts : array(),
			SHORTCODE
		);
		$format = strtolower( trim( (string) $atts['format'] ) );

		return array(
			'title'  => sanitize_text_field( (string) $atts['title'] ),
			'format' => self::FORMATS[ $format ] ?? FORMAT_SWITCH,
		);
	}

	/**
	 * Output of the shortcode, see render_switch().
	 *
	 * @param array|string $atts Attributes of the shortcode.
	 * @return string
	 */
	public static function render( $atts ): string {
		return render_switch( self::get_instance( $atts ) );
	}
}
