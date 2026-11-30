<?php
/**
 * The block StyleSwitch ( blocks/switch ).
 *
 * @package StyleSwitch
 */

namespace StyleSwitch;

defined( 'ABSPATH' ) || exit;

/**
 * Block with the form control for switching the style of the site, for block themes ( header, footer ), block widget
 * areas and the content. Rendered on the server like the widget, in the editor as a preview of the form control.
 */
final class Block {

	/** REST route of the preview of the block in the editor ( ServerSideRender ). */
	const PREVIEW_ROUTE = '/wp/v2/block-renderer/' . BLOCK_NAME;

	/**
	 * Whether the current request is the preview of the block in the editor.
	 *
	 * @var bool
	 */
	private static $is_editor_preview = false;

	/**
	 * Hooks of the block.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'rest_pre_dispatch', array( self::class, 'detect_editor_preview' ), 10, 3 );
		add_filter( 'widget_types_to_hide_from_legacy_widget_block', array( self::class, 'hide_legacy_widget' ) );
	}

	/**
	 * Registers the block from blocks/switch/block.json, with the translations bundled in the folder languages for its
	 * script in the editor.
	 */
	public static function register(): void {
		$block_type = register_block_type(
			dirname( PLUGIN_FILE ) . '/blocks/switch',
			array( 'render_callback' => array( self::class, 'render' ) )
		);
		if ( ! $block_type instanceof \WP_Block_Type ) {
			return;
		}
		foreach ( $block_type->editor_script_handles as $handle ) {
			// Translations from translate.wordpress.org are used too, the bundled ones are found first.
			wp_set_script_translations( $handle, 'style-switch', dirname( PLUGIN_FILE ) . '/languages' );
		}
	}

	/**
	 * Remembers that the editor asks for the preview of the block.
	 *
	 * @param mixed            $result  Response to replace the requested version with, passed on unchanged.
	 * @param \WP_REST_Server  $server  Server instance.
	 * @param \WP_REST_Request $request Request used to generate the response.
	 * @return mixed
	 */
	public static function detect_editor_preview( $result, $server, $request ) {
		if ( $request instanceof \WP_REST_Request && self::PREVIEW_ROUTE === $request->get_route() ) {
			self::$is_editor_preview = true;
		}
		return $result;
	}

	/**
	 * Hides the widget in the block inserter of the widget areas, the block replaces it there. Placed widgets keep
	 * working, the classic widget screen still offers the widget.
	 *
	 * @param string[] $widget_types Id bases of the widgets hidden from the Legacy Widget block.
	 * @return string[]
	 */
	public static function hide_legacy_widget( $widget_types ) {
		$widget_types   = (array) $widget_types;
		$widget_types[] = WIDGET_ID_BASE;
		return $widget_types;
	}

	/**
	 * Settings of the switch from the attributes of the block, of the structure of a widget instance.
	 *
	 * @param array $attributes Attributes of the block.
	 * @return array{title: string, format: string}
	 */
	public static function get_instance( array $attributes ): array {
		return array(
			'title'  => isset( $attributes['title'] ) && is_string( $attributes['title'] ) ? sanitize_text_field( $attributes['title'] ) : '',
			'format' => Widget::get_format( $attributes ),
		);
	}

	/**
	 * Output of the block: the switch ( render_switch() ) in the wrapper of the block, in the editor the preview.
	 *
	 * @param array $attributes Attributes of the block.
	 * @return string
	 */
	public static function render( $attributes ): string {
		$instance = self::get_instance( (array) $attributes );
		if ( self::$is_editor_preview ) {
			return self::render_preview( $instance );
		}

		$html = render_switch( $instance );

		return '' !== $html ? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>' : '';
	}

	/**
	 * Preview of the form control in the editor, the same as on the help page. The switch itself is built by StyleSwitch
	 * in the browser, which does not run in the editor.
	 *
	 * @param array $instance Title and format.
	 */
	private static function render_preview( array $instance ): string {
		if ( count( get_styles() ) < 2 ) {
			return '<p>' . esc_html( Help::get_too_few_styles_text() ) . '</p>';
		}
		ob_start();
		Help::print_preview( Widget::get_format( $instance ), $instance, wp_unique_id( 'style-switch-block-preview-' ) );
		return (string) ob_get_clean();
	}
}
