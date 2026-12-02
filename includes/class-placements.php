<?php
/**
 * Where the switch is on the site: the widget, the block and the shortcode.
 *
 * @package StyleSwitch
 */

namespace StyleSwitch;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the switch in the widget areas, in the content of the current page and in the published content of the site.
 * Each found switch is an array with kind ( one of the KIND_ constants ) and instance ( title and format, as a widget
 * instance ).
 */
final class Placements {

	/** Kinds of the switch. */
	const KIND_WIDGET    = 'widget';
	const KIND_BLOCK     = 'block';
	const KIND_SHORTCODE = 'shortcode';

	/** Post types of a block theme searched for the switch besides the public post types. */
	const TEMPLATE_POST_TYPES = array( 'wp_template', 'wp_template_part' );

	/**
	 * Switches in the widget areas of the active theme, in the order of the areas: the widget, the block in a block
	 * widget, the shortcode in a block, text or custom HTML widget.
	 *
	 * @return array<int, array{area: string, kind: string, instance: array}>
	 */
	public static function get_widget_areas(): array {
		global $wp_registered_sidebars;

		// The option is read directly: wp_get_sidebars_widgets() is private to WordPress core.
		$sidebars_widgets = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $sidebars_widgets ) ) {
			return array();
		}

		$placed = array();
		foreach ( $sidebars_widgets as $sidebar_id => $widget_ids ) {
			// Inactive widgets and widgets of areas the theme does not register are not shown.
			if ( 'wp_inactive_widgets' === $sidebar_id || ! isset( $wp_registered_sidebars[ $sidebar_id ] ) || ! is_array( $widget_ids ) ) {
				continue;
			}
			foreach ( $widget_ids as $widget_id ) {
				foreach ( self::find_in_widget( (string) $widget_id ) as $found ) {
					$placed[] = array( 'area' => (string) $wp_registered_sidebars[ $sidebar_id ]['name'] ) + $found;
				}
			}
		}

		return $placed;
	}

	/**
	 * Switches in the content of the current post or page ( on the front end, before the content is rendered ).
	 *
	 * @return array<int, array{kind: string, instance: array}>
	 */
	public static function get_in_queried_content(): array {
		if ( ! is_singular() ) {
			return array();
		}
		$post = get_queried_object();

		return $post instanceof \WP_Post ? self::find_in_content( (string) $post->post_content ) : array();
	}

	/**
	 * Published posts, pages, patterns and templates of the active theme with the block or the shortcode, the last
	 * modified first.
	 *
	 * @param int $limit The most posts to search for each kind ( block, shortcode ).
	 * @return array<int, array{post: \WP_Post, found: array<int, array{kind: string, instance: array}>}>
	 */
	public static function get_posts( int $limit ): array {
		$post_types = array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) );
		$post_types = array_merge( array_values( $post_types ), array( 'wp_block' ), self::TEMPLATE_POST_TYPES );
		$posts      = array();
		foreach ( array( 'wp:' . BLOCK_NAME, '[' . SHORTCODE ) as $search ) {
			$query = new \WP_Query(
				array(
					'post_type'              => $post_types,
					'post_status'            => 'publish',
					's'                      => $search,
					'search_columns'         => array( 'post_content' ),
					'posts_per_page'         => $limit,
					'orderby'                => 'modified',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'ignore_sticky_posts'    => true,
					'update_post_meta_cache' => false,
				)
			);
			foreach ( $query->posts as $post ) {
				if ( ! $post instanceof \WP_Post || isset( $posts[ $post->ID ] ) ) {
					continue;
				}
				// Templates of other themes are not used on the site.
				if ( in_array( $post->post_type, self::TEMPLATE_POST_TYPES, true ) && ! has_term( get_stylesheet(), 'wp_theme', $post ) ) {
					continue;
				}
				// The search is only a rough filter ( e.g. [style_switcher ).
				$found = self::find_in_content( (string) $post->post_content );
				if ( $found ) {
					$posts[ $post->ID ] = array(
						'post'  => $post,
						'found' => $found,
					);
				}
			}
		}

		return array_values( $posts );
	}

	/**
	 * Whether the switch is anywhere on the site: in a widget area or in published content.
	 */
	public static function is_placed(): bool {
		return self::get_widget_areas() || self::get_posts( 1 );
	}

	/**
	 * Switches in the content of a post, a template or a widget: the blocks ( also nested ) and the shortcodes.
	 *
	 * @param string $content Content with block markup and shortcodes.
	 * @return array<int, array{kind: string, instance: array}>
	 */
	public static function find_in_content( string $content ): array {
		$found = array();
		if ( has_block( BLOCK_NAME, $content ) ) {
			foreach ( self::find_blocks( parse_blocks( $content ) ) as $attributes ) {
				$found[] = array(
					'kind'     => self::KIND_BLOCK,
					'instance' => Block::get_instance( $attributes ),
				);
			}
		}
		$found = array_merge( $found, self::find_shortcodes( $content ) );

		return $found;
	}

	/**
	 * Switches in one widget.
	 *
	 * @param string $widget_id Id of the widget, e.g. style_switch-2 or block-5.
	 * @return array<int, array{kind: string, instance: array}>
	 */
	private static function find_in_widget( string $widget_id ): array {
		if ( ! preg_match( '/^(.+)-(\d+)$/', $widget_id, $match ) ) {
			return array();
		}
		$instances = get_option( 'widget_' . $match[1] );
		$instance  = is_array( $instances ) && isset( $instances[ $match[2] ] ) && is_array( $instances[ $match[2] ] ) ? $instances[ $match[2] ] : array();

		switch ( $match[1] ) {
			case WIDGET_ID_BASE:
				return array(
					array(
						'kind'     => self::KIND_WIDGET,
						'instance' => $instance,
					),
				);
			case 'block':
				return isset( $instance['content'] ) && is_string( $instance['content'] ) ? self::find_in_content( $instance['content'] ) : array();
			case 'text':
				return isset( $instance['text'] ) && is_string( $instance['text'] ) ? self::find_shortcodes( $instance['text'] ) : array();
			case 'custom_html':
				return isset( $instance['content'] ) && is_string( $instance['content'] ) ? self::find_shortcodes( $instance['content'] ) : array();
			default:
				return array();
		}
	}

	/**
	 * Attributes of the blocks of the switch, also nested in other blocks.
	 *
	 * @param array $blocks Parsed blocks ( parse_blocks() ).
	 * @return array[]
	 */
	private static function find_blocks( array $blocks ): array {
		$found = array();
		foreach ( $blocks as $block ) {
			if ( BLOCK_NAME === $block['blockName'] ) {
				$found[] = is_array( $block['attrs'] ) ? $block['attrs'] : array();
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = array_merge( $found, self::find_blocks( $block['innerBlocks'] ) );
			}
		}
		return $found;
	}

	/**
	 * Shortcodes of the switch in a text.
	 *
	 * @param string $content Text with shortcodes.
	 * @return array<int, array{kind: string, instance: array}>
	 */
	private static function find_shortcodes( string $content ): array {
		if ( false === strpos( $content, '[' . SHORTCODE ) ) {
			return array();
		}
		preg_match_all( '/' . get_shortcode_regex( array( SHORTCODE ) ) . '/', $content, $matches, PREG_SET_ORDER );
		$found = array();
		foreach ( $matches as $match ) {
			if ( '[' === $match[1] && ']' === $match[6] ) {
				continue; // An escaped shortcode, [[style_switch]] shows the text [style_switch].
			}
			$found[] = array(
				'kind'     => self::KIND_SHORTCODE,
				'instance' => Shortcode::get_instance( shortcode_parse_atts( $match[3] ) ),
			);
		}
		return $found;
	}
}
