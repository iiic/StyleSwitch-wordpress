<?php
/**
 * Help page of the plugin for beginners ( link "Help" on the Plugins screen, options-general.php?page=style-switch-help ).
 *
 * @package StyleSwitch
 */

namespace StyleSwitch;

defined( 'ABSPATH' ) || exit;

/**
 * Help page: what the plugin does, how to put the widget on the site, what the settings mean, troubleshooting, and the
 * live status of this site. Registered under Settings, but not shown in the menu ( Settings → StyleSwitch stays
 * highlighted while it is open ).
 */
final class Help {

	/** Slug of the help page ( options-general.php?page=… ). */
	const PAGE = 'style-switch-help';

	/** Handle of the style sheet of the help page. */
	const STYLE_HANDLE = 'style-switch-help';

	/** Prefix of the ids of the sections ( links from the contents ). */
	const ID_PREFIX = 'style-switch-help-';

	/** Parent page of the help page in the menu. */
	const PARENT_PAGE = 'options-general.php';

	/** States of a row of the status table. */
	const STATE_OK   = 'ok';
	const STATE_TODO = 'todo';
	const STATE_INFO = 'info';

	/** The most posts, pages and templates with the block or the shortcode listed in the status table. */
	const MAX_LISTED_POSTS = 10;

	/** Theme files searched for the CSS function light-dark() and for prefers-color-scheme. */
	const SCANNED_EXTENSIONS = array( 'css', 'php', 'json', 'html' );
	const SKIPPED_FOLDERS    = array( 'node_modules', 'vendor', '.git' );
	const MAX_SCANNED_FILES  = 2000;
	const MAX_SCANNED_SIZE   = 1048576; // Bytes of one file.

	/** HTML allowed in the translated texts of the help page. */
	const ALLOWED_HTML = array(
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
		'strong' => array(),
		'em'     => array(),
		'code'   => array(),
		'kbd'    => array(),
		'br'     => array(),
		'span'   => array(
			'class'       => true,
			'aria-hidden' => true,
		),
	);

	/**
	 * Hook suffix of the help page, empty when it is not registered ( the user cannot open it ).
	 *
	 * @var string
	 */
	private static $hook_suffix = '';

	/**
	 * Hooks of the help page.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_head', array( self::class, 'hide_page' ) );
		add_filter( 'submenu_file', array( self::class, 'highlight_menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
	}

	/**
	 * URL of the help page, optionally of one of its sections.
	 *
	 * @param string $section Key from get_sections(), empty for the top of the page.
	 */
	public static function get_page_url( string $section = '' ): string {
		return admin_url( self::PARENT_PAGE . '?page=' . self::PAGE ) . ( '' !== $section ? self::anchor( $section ) : '' );
	}

	/**
	 * Registers the help page under Settings.
	 */
	public static function add_page(): void {
		$hook_suffix       = add_submenu_page(
			self::PARENT_PAGE,
			__( 'StyleSwitch help', 'style-switch' ),
			__( 'StyleSwitch help', 'style-switch' ),
			Settings::CAPABILITY,
			self::PAGE,
			array( self::class, 'render_page' )
		);
		self::$hook_suffix = is_string( $hook_suffix ) ? $hook_suffix : '';
	}

	/**
	 * Removes the help page from the menu. Runs after WordPress checked the access to the page and took its title,
	 * and before the menu is printed.
	 */
	public static function hide_page(): void {
		remove_submenu_page( self::PARENT_PAGE, self::PAGE );
	}

	/**
	 * Highlights Settings → StyleSwitch in the menu while the help page is open.
	 *
	 * @param string|null $submenu_file The submenu file.
	 * @return string|null
	 */
	public static function highlight_menu( $submenu_file ) {
		global $plugin_page;

		return self::PAGE === $plugin_page ? Settings::PAGE : $submenu_file;
	}

	/**
	 * Loads the style sheet of the help page and the look of the switch for the preview of the form controls.
	 *
	 * @param string $hook_suffix The current admin page.
	 */
	public static function enqueue_assets( $hook_suffix ): void {
		if ( '' === self::$hook_suffix || self::$hook_suffix !== $hook_suffix ) {
			return;
		}
		wp_enqueue_style( self::STYLE_HANDLE, plugins_url( 'assets/css/help.css', PLUGIN_FILE ), array(), VERSION );
		wp_enqueue_style( SWITCH_STYLE_HANDLE );
	}

	/**
	 * Sections of the help page in their order ( the contents ), keyed by their id ( without ID_PREFIX ). render_page()
	 * prints each one with heading() and its method render_….
	 *
	 * @return array<string, string> Titles.
	 */
	private static function get_sections(): array {
		return array(
			'how-it-works'    => __( 'How it works', 'style-switch' ),
			'status'          => __( 'Status on this site', 'style-switch' ),
			'requirements'    => __( 'What you need', 'style-switch' ),
			'add-widget'      => __( 'Step 1: Put the switch on the site', 'style-switch' ),
			'widget-settings' => __( 'Step 2: Set up the switch', 'style-switch' ),
			'try'             => __( 'Step 3: Try it on the site', 'style-switch' ),
			'settings'        => __( 'What the settings mean', 'style-switch' ),
			'cache'           => __( 'Page cache and static copies of the site', 'style-switch' ),
			'privacy'         => __( 'Cookie and privacy policy', 'style-switch' ),
			'developers'      => __( 'For theme developers', 'style-switch' ),
			'troubleshooting' => __( 'Troubleshooting', 'style-switch' ),
		);
	}

	/**
	 * Outputs the help page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( Settings::CAPABILITY ) ) {
			return;
		}
		$sections = self::get_sections();
		?>
		<div class="wrap style-switch-help">
			<h1><?php esc_html_e( 'StyleSwitch help', 'style-switch' ); ?></h1>
			<div class="postbox">
				<div class="inside">
					<div class="style-switch-help-body">
						<?php
						self::paragraph( __( 'StyleSwitch adds a switch to your site with which visitors choose between the light and the dark look of the site. Until they choose, the site follows the light or dark mode of their computer or phone. The choice is remembered, so the site keeps the chosen look on every page and on the next visit.', 'style-switch' ), 'style-switch-help-lead' );
						self::paragraph(
							sprintf(
								/* translators: %s: link to the section "Status on this site" */
								__( 'This help is written for beginners: what the plugin does, how to put the switch on the site step by step and what each setting means. You do not need to know CSS or programming, only the part for theme developers is technical. The table <a href="%s">Status on this site</a> shows what is already done.', 'style-switch' ),
								esc_url( self::anchor( 'status' ) )
							)
						);
						?>
						<p class="style-switch-help-actions">
							<a class="button button-primary" href="<?php echo esc_url( admin_url( 'widgets.php' ) ); ?>"><?php esc_html_e( 'Widgets', 'style-switch' ); ?></a>
							<a class="button" href="<?php echo esc_url( Settings::get_page_url() ); ?>"><?php esc_html_e( 'Settings → StyleSwitch', 'style-switch' ); ?></a>
							<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View the site', 'style-switch' ); ?></a>
						</p>
						<nav class="style-switch-help-contents" aria-label="<?php esc_attr_e( 'Contents', 'style-switch' ); ?>">
							<strong><?php esc_html_e( 'Contents', 'style-switch' ); ?></strong>
							<ul>
								<?php foreach ( $sections as $id => $title ) : ?>
									<li><a href="<?php echo esc_attr( self::anchor( $id ) ); ?>"><?php echo esc_html( $title ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</nav>
						<?php
						self::heading( 'how-it-works' );
						self::render_how_it_works();
						self::heading( 'status' );
						self::render_status();
						self::heading( 'requirements' );
						self::render_requirements();
						self::heading( 'add-widget' );
						self::render_add_widget();
						self::heading( 'widget-settings' );
						self::render_widget_settings();
						self::heading( 'try' );
						self::render_try();
						self::heading( 'settings' );
						self::render_settings();
						self::heading( 'cache' );
						self::render_cache();
						self::heading( 'privacy' );
						self::render_privacy();
						self::heading( 'developers' );
						self::render_developers();
						self::heading( 'troubleshooting' );
						self::render_troubleshooting();
						?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Section "How it works".
	 */
	private static function render_how_it_works(): void {
		self::items(
			array(
				sprintf(
					/* translators: 1: CSS property color-scheme, 2: link to the section "What you need" */
					__( '<strong>Two styles.</strong> The plugin has two tiny style sheets, light and dark. They only tell the browser whether the page is light or dark (the CSS property %1$s). The colors themselves come from your theme, see <a href="%2$s">What you need</a>.', 'style-switch' ),
					self::code( 'color-scheme' ),
					esc_url( self::anchor( 'requirements' ) )
				),
				__( '<strong>Before the visitor chooses,</strong> the site follows the light or dark mode of the visitor\'s system. You can also start always with the light or always with the dark style.', 'style-switch' ),
				__( '<strong>A click on the switch</strong> changes the look at once, without reloading the page, also in the other open tabs with your site.', 'style-switch' ),
				__( '<strong>The choice is stored in a cookie</strong> in the visitor\'s browser, for a year by default. The cookie only remembers the choice, it does not identify or track anyone.', 'style-switch' ),
				__( '<strong>No flash of the other style.</strong> The chosen style is used from the first moment the page is shown, also with a page cache.', 'style-switch' ),
				__( '<strong>Firefox</strong> also offers both styles in its menu View → Page Style.', 'style-switch' ),
			)
		);
		self::note( __( 'The plugin connects to no other servers and collects no data. Its files are loaded only on the pages with the switch.', 'style-switch' ) );
	}

	/**
	 * Section "Status on this site": live overview of what is done.
	 */
	private static function render_status(): void {
		self::paragraph( __( 'An overview by the current settings of this site. After each step reload this page and check whether the row got a green tick.', 'style-switch' ) );

		$rows = array(
			self::get_theme_row(),
			self::get_placement_row(),
			self::get_https_row(),
			self::get_styles_row(),
			self::get_default_style_row(),
			self::get_theme_colors_row(),
			self::get_choice_row(),
			self::get_cookie_row(),
			self::get_naked_row(),
		);
		$icons         = array(
			self::STATE_OK   => 'dashicons-yes',
			self::STATE_TODO => 'dashicons-warning',
			self::STATE_INFO => 'dashicons-info-outline',
		);
		$screen_reader = array(
			self::STATE_OK   => __( 'Done:', 'style-switch' ),
			self::STATE_TODO => __( 'To do:', 'style-switch' ),
			self::STATE_INFO => __( 'Information:', 'style-switch' ),
		);
		?>
		<table class="widefat striped style-switch-help-status">
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr class="is-<?php echo esc_attr( $row['state'] ); ?>">
						<th scope="row"><span class="dashicons <?php echo esc_attr( $icons[ $row['state'] ] ); ?>" aria-hidden="true"></span> <?php echo esc_html( $row['label'] ); ?></th>
						<td><span class="screen-reader-text"><?php echo esc_html( $screen_reader[ $row['state'] ] ); ?> </span><?php echo wp_kses( $row['value'], self::ALLOWED_HTML ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Status row: the theme and where the switch can go.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_theme_row(): array {
		global $wp_registered_sidebars;

		$count = is_array( $wp_registered_sidebars ) ? count( $wp_registered_sidebars ) : 0;
		$theme = self::strong( (string) wp_get_theme()->get( 'Name' ) );
		$state = self::STATE_OK;
		if ( wp_is_block_theme() ) {
			$value = sprintf(
				/* translators: 1: name of the theme, 2: link to the section "Step 1" */
				__( '%1$s is a block theme: put the StyleSwitch block into its header or footer in Appearance → Editor, see <a href="%2$s">Step 1</a>.', 'style-switch' ),
				$theme,
				esc_url( self::anchor( 'add-widget' ) )
			);
		} elseif ( $count > 0 ) {
			$value = sprintf(
				/* translators: 1: name of the theme, 2: number of widget areas */
				_n( 'The theme %1$s has %2$d widget area.', 'The theme %1$s has %2$d widget areas.', $count, 'style-switch' ),
				$theme,
				$count
			);
		} else {
			$state = self::STATE_INFO;
			$value = sprintf(
				/* translators: %s: name of the theme */
				__( 'The theme %s has no widget areas. The switch can be only in the content of the pages, as a block or a shortcode.', 'style-switch' ),
				$theme
			);
		}

		return self::row( __( 'Theme', 'style-switch' ), $value, $state );
	}

	/**
	 * Status row: where the switch is on the site ( widget areas, published content ) and with which form control.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_placement_row(): array {
		$label = __( 'Switch on the site', 'style-switch' );
		$kinds = array(
			Placements::KIND_WIDGET    => __( 'widget', 'style-switch' ),
			Placements::KIND_BLOCK     => __( 'block', 'style-switch' ),
			Placements::KIND_SHORTCODE => __( 'shortcode', 'style-switch' ),
		);
		$lines = array();
		foreach ( Placements::get_widget_areas() as $placed ) {
			$lines[] = sprintf(
				/* translators: 1: name of the widget area, 2: "widget", "block" or "shortcode", 3: name of the form control ( switch, drop-down list, radio buttons ) */
				__( 'Widget area %1$s – %2$s, form control: %3$s', 'style-switch' ),
				self::strong( $placed['area'] ),
				esc_html( $kinds[ $placed['kind'] ] ),
				self::describe_format( $placed['instance'] )
			);
		}
		foreach ( self::get_listed_posts() as $placed ) {
			$post  = $placed['post'];
			$type  = get_post_type_object( $post->post_type );
			$title = '' !== trim( $post->post_title ) ? $post->post_title : __( '(no title)', 'style-switch' );
			$url   = get_edit_post_link( $post, 'raw' );
			$title = is_string( $url ) && '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a>' : self::strong( $title );
			foreach ( $placed['found'] as $found ) {
				$lines[] = sprintf(
					/* translators: 1: type of the content ( page, post, template part… ), 2: title of the content, 3: "block" or "shortcode", 4: name of the form control ( switch, drop-down list, radio buttons ) */
					__( '%1$s %2$s – %3$s, form control: %4$s', 'style-switch' ),
					esc_html( $type instanceof \WP_Post_Type ? $type->labels->singular_name : $post->post_type ),
					$title,
					esc_html( $kinds[ $found['kind'] ] ),
					self::describe_format( $found['instance'] )
				);
			}
		}

		if ( ! $lines ) {
			return self::row(
				$label,
				sprintf(
					/* translators: %s: link to the section "Step 1" */
					__( 'Not on the site yet – <a href="%s">Step 1</a>.', 'style-switch' ),
					esc_url( self::anchor( 'add-widget' ) )
				),
				self::STATE_TODO
			);
		}
		if ( count( $lines ) > 1 ) {
			$lines[] = esc_html__( 'On a page where more of them are shown, visitors see only the first one.', 'style-switch' );
		}

		return self::row( $label, implode( '<br>', $lines ), self::STATE_OK );
	}

	/**
	 * Published content with the switch, see Placements::get_posts(). Searched once for the whole page.
	 *
	 * @return array<int, array{post: \WP_Post, found: array<int, array{kind: string, instance: array}>}>
	 */
	private static function get_listed_posts(): array {
		static $posts = null;

		if ( null === $posts ) {
			$posts = Placements::get_posts( self::MAX_LISTED_POSTS );
		}
		return $posts;
	}

	/**
	 * Name of the form control of a switch, with a note when the switch is shown as a drop-down list.
	 *
	 * @param array $instance Title and format of the switch.
	 * @return string HTML.
	 */
	private static function describe_format( array $instance ): string {
		$format = Widget::get_format( $instance );
		$html   = esc_html( self::get_format_labels()[ $format ] );
		// With fewer than two styles the switch is not shown at all, the row of the styles says so.
		if ( FORMAT_SWITCH === $format && count( self::get_preview_items( get_full_library_settings( $instance ) )['captions'] ) > 2 ) {
			$html .= ' ' . esc_html__( '(shown as a drop-down list, the switch is only for two styles)', 'style-switch' );
		}
		return $html;
	}

	/**
	 * Status row: HTTPS, browsers offer the Cookie Store API only in secure contexts.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_https_row(): array {
		$label = __( 'Secure connection (HTTPS)', 'style-switch' );
		$url   = home_url( '/' );
		if ( 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) ) {
			return self::row( $label, esc_html__( 'The site runs on HTTPS.', 'style-switch' ), self::STATE_OK );
		}

		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( self::is_local_host( $host ) ) {
			return self::row(
				$label,
				sprintf(
					/* translators: 1: http://, 2: host name of the site, e.g. localhost */
					__( 'The site runs on %1$s without HTTPS. Browsers show the switch here only because %2$s is an address of this computer – the public site needs HTTPS.', 'style-switch' ),
					self::code( 'http://' ),
					self::code( $host )
				),
				self::STATE_INFO
			);
		}

		return self::row(
			$label,
			sprintf(
				/* translators: 1: http://, 2: link to the section "What you need" */
				__( 'The site runs on %1$s without HTTPS, so browsers do not show the switch to visitors, see <a href="%2$s">What you need</a>. Hostings usually offer a free certificate, then change the address of the site to https:// in Settings → General.', 'style-switch' ),
				self::code( 'http://' ),
				esc_url( self::anchor( 'requirements' ) )
			),
			self::STATE_TODO
		);
	}

	/**
	 * Whether a host name is an address of this computer, a secure context for browsers also without HTTPS.
	 *
	 * @param string $host Host name in lower case, an IPv6 address in square brackets.
	 */
	private static function is_local_host( string $host ): bool {
		return in_array( $host, array( 'localhost', '[::1]' ), true )
			|| '.localhost' === substr( $host, -10 )
			|| 1 === preg_match( '/^127(\.\d{1,3}){3}$/', $host );
	}

	/**
	 * Status row: the styles the visitor switches between.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_styles_row(): array {
		$label  = __( 'Styles to switch between', 'style-switch' );
		$styles = get_styles();
		if ( count( $styles ) < 2 ) {
			return self::row( $label, esc_html( self::get_too_few_styles_text() ), self::STATE_TODO );
		}

		$value = esc_html( implode( ', ', array_column( $styles, 'title' ) ) );
		if ( Settings::get( 'naked_use' ) ) {
			$value .= ', ' . esc_html( '' !== Settings::get( 'naked_caption' ) ? Settings::get( 'naked_caption' ) : __( 'Without style (naked HTML)', 'style-switch' ) );
		}
		if ( has_filter( 'style_switch_styles' ) ) {
			$value .= ' – ' . sprintf(
				/* translators: %s: name of the filter */
				__( 'adjusted by the active theme or another plugin (filter %s).', 'style-switch' ),
				self::code( 'style_switch_styles' )
			);
		}

		return self::row( $label, $value, self::STATE_OK );
	}

	/**
	 * Status row: the style before the visitor chooses.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_default_style_row(): array {
		$default   = '';
		$preferred = null;
		foreach ( get_styles() as $style ) {
			if ( $style['default'] ) {
				$default = $style['title'];
			} elseif ( '' !== $style['media'] && null === $preferred ) {
				$preferred = $style;
			}
		}

		if ( null === $preferred ) {
			/* translators: %s: name of the style */
			$value = sprintf( __( 'Always the style %s', 'style-switch' ), self::strong( $default ) );
		} elseif ( DARK_MEDIA === $preferred['media'] ) {
			$value = sprintf(
				/* translators: 1: name of the default style, 2: name of the dark style */
				__( 'The style %1$s, or %2$s when the visitor\'s system is in dark mode', 'style-switch' ),
				self::strong( $default ),
				self::strong( $preferred['title'] )
			);
		} else {
			$value = sprintf(
				/* translators: 1: name of the default style, 2: name of another style, 3: media query */
				__( 'The style %1$s, or %2$s while %3$s matches', 'style-switch' ),
				self::strong( $default ),
				self::strong( $preferred['title'] ),
				self::code( $preferred['media'] )
			);
		}

		return self::row( __( 'Before the visitor chooses', 'style-switch' ), $value, self::STATE_INFO );
	}

	/**
	 * Status row: whether the colors of the theme follow the color scheme ( a guess from the files of the theme ).
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_theme_colors_row(): array {
		$found = self::scan_theme();
		if ( $found['light_dark'] ) {
			$value = sprintf(
				/* translators: %s: CSS function light-dark() */
				__( 'The files of the theme use the CSS function %s, so its colors most likely switch with the styles.', 'style-switch' ),
				self::code( 'light-dark()' )
			);
		} else {
			$value = sprintf(
				/* translators: 1: CSS function light-dark(), 2: link to the section "Step 3" */
				__( 'The CSS function %1$s was not found in the files of the theme. The switch may change only form fields and scroll bars – try it (<a href="%2$s">Step 3</a>).', 'style-switch' ),
				self::code( 'light-dark()' ),
				esc_url( self::anchor( 'try' ) )
			);
		}
		if ( $found['media'] ) {
			$value .= '<br>' . sprintf(
				/* translators: %s: CSS media query prefers-color-scheme */
				__( 'The style sheets of the theme also use %s: colors set this way follow only the system of the visitor and the switch does not change them.', 'style-switch' ),
				self::code( '@media (prefers-color-scheme: dark)' )
			);
		}

		return self::row( __( 'Colors of the theme', 'style-switch' ), $value, $found['light_dark'] && ! $found['media'] ? self::STATE_OK : self::STATE_TODO );
	}

	/**
	 * Status row: where the choice of the visitor is applied.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_choice_row(): array {
		$on_server = is_choice_applied_on_server();
		$state     = self::STATE_OK;
		$value     = $on_server
			? esc_html__( 'Applied on the server, already in the HTML of the page.', 'style-switch' )
			: esc_html__( 'Applied by a short script in the browser, before the page is shown.', 'style-switch' );
		if ( (bool) Settings::get( 'apply_on_server' ) !== $on_server ) {
			$value .= ' ' . sprintf(
				/* translators: %s: name of the filter */
				__( 'Set by the active theme or another plugin (filter %s).', 'style-switch' ),
				self::code( 'style_switch_apply_choice_on_server' )
			);
		}
		if ( $on_server && defined( 'WP_CACHE' ) && WP_CACHE ) {
			$state  = self::STATE_TODO;
			$value .= '<br>' . sprintf(
				/* translators: 1: name of the constant WP_CACHE, 2: link to the section "Page cache" */
				__( 'The site has a page cache turned on (%1$s): turn off applying the choice on the server, see <a href="%2$s">Page cache</a>.', 'style-switch' ),
				self::code( 'WP_CACHE' ),
				esc_url( self::anchor( 'cache' ) )
			);
		}

		return self::row( __( 'Choice of the visitor', 'style-switch' ), $value, $state );
	}

	/**
	 * Status row: the cookie.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_cookie_row(): array {
		$days = (int) Settings::get( 'cookie_days' );

		return self::row(
			__( 'Cookie', 'style-switch' ),
			sprintf(
				/* translators: 1: name of the cookie, 2: number of days */
				_n( '%1$s, the choice is kept for %2$d day', '%1$s, the choice is kept for %2$d days', $days, 'style-switch' ),
				self::code( COOKIE_NAME ),
				$days
			),
			self::STATE_INFO
		);
	}

	/**
	 * Status row: the style without CSS.
	 *
	 * @return array{label: string, value: string, state: string}
	 */
	private static function get_naked_row(): array {
		$label = __( 'Style without CSS', 'style-switch' );
		if ( ! Settings::get( 'naked_use' ) ) {
			return self::row( $label, esc_html__( 'Off', 'style-switch' ), self::STATE_INFO );
		}

		$caption = self::strong( '' !== Settings::get( 'naked_caption' ) ? Settings::get( 'naked_caption' ) : __( 'Without style (naked HTML)', 'style-switch' ) );
		if ( Settings::get( 'naked_day_auto' ) ) {
			// Noon of a leap year: the day stays the same in every time zone and 29 February exists.
			$day   = wp_date(
				/* translators: date format of the CSS Naked Day ( month and day ), see https://www.php.net/manual/datetime.format.php */
				__( 'F j', 'style-switch' ),
				(int) gmmktime( 12, 0, 0, (int) Settings::get( 'naked_day_month' ), (int) Settings::get( 'naked_day_day' ), 2024 ),
				new \DateTimeZone( 'UTC' )
			);
			$value = sprintf(
				/* translators: 1: name of the style without CSS, 2: month and day */
				__( 'On, as %1$s, switched on automatically on %2$s', 'style-switch' ),
				$caption,
				esc_html( (string) $day )
			);
		} else {
			/* translators: %s: name of the style without CSS */
			$value = sprintf( __( 'On, as %s', 'style-switch' ), $caption );
		}

		return self::row( $label, $value, self::STATE_INFO );
	}

	/**
	 * Section "What you need".
	 */
	private static function render_requirements(): void {
		self::items(
			array(
				sprintf(
					/* translators: %s: link to the section "Step 1" */
					__( '<strong>A place for the switch:</strong> the header or the footer of a block theme, a widget area of a classic theme (sidebar, footer), or the content of a page. See <a href="%s">Step 1</a>.', 'style-switch' ),
					esc_url( self::anchor( 'add-widget' ) )
				),
				sprintf(
					/* translators: 1: CSS function light-dark(), 2: link to the section "Troubleshooting" */
					__( '<strong>A theme whose colors follow the light and dark mode.</strong> Modern themes write the colors with the CSS function %1$s (a light and a dark color at once), these switch completely. With other themes the switch changes only what the browser draws itself (form fields, scroll bars). What to do then is in <a href="%2$s">Troubleshooting</a>.', 'style-switch' ),
					self::code( 'light-dark()' ),
					esc_url( self::anchor( 'troubleshooting' ) )
				),
				__( '<strong>Visitors with a current browser.</strong> The switch needs JavaScript and the Cookie Store API: Chrome and Edge 87 or newer, Firefox 140 or newer, Safari 18.4 or newer. Visitors with an older browser just do not see the switch, the site works for them as before.', 'style-switch' ),
				__( '<strong>A site on HTTPS.</strong> Browsers offer the Cookie Store API only on secure pages, on an address starting with http:// the switch is not shown. Addresses of your own computer, such as localhost, are an exception – the switch can work there and still be missing on the public site.', 'style-switch' ),
			)
		);
	}

	/**
	 * Section "Step 1": placing the widget.
	 */
	private static function render_add_widget(): void {
		$widget_name = self::strong( __( 'StyleSwitch – light / dark', 'style-switch' ) );

		self::paragraph( __( 'The switch is a block (and a widget for the classic widget screen), usually it goes into the header, the footer or the sidebar of the site. Where to put it depends on the theme, the row Theme in the status table above says which kind yours is.', 'style-switch' ) );

		self::subheading( __( 'Block theme: the Site Editor', 'style-switch' ) );
		self::items(
			array(
				sprintf(
					/* translators: %s: URL of Appearance → Editor */
					__( 'In the administration open <a href="%s">Appearance → Editor</a>.', 'style-switch' ),
					esc_url( admin_url( 'site-editor.php' ) )
				),
				__( 'Open <strong>Patterns</strong> and in <strong>Template parts</strong> choose <strong>Header</strong> (or Footer), or open a template.', 'style-switch' ),
				__( 'Click the place where the switch should be, then the blue <strong>+</strong> button (Add block) and type <kbd>StyleSwitch</kbd> into the search field.', 'style-switch' ),
				sprintf(
					/* translators: %s: name of the block */
					__( 'Click %s. In the sidebar on the right you can change its title and form control.', 'style-switch' ),
					$widget_name
				),
				__( 'Save with the <strong>Save</strong> button at the top right.', 'style-switch' ),
			),
			true
		);

		self::subheading( __( 'Classic theme: a widget area', 'style-switch' ) );
		self::items(
			array(
				sprintf(
					/* translators: %s: URL of Appearance → Widgets */
					__( 'In the administration open <a href="%s">Appearance → Widgets</a>.', 'style-switch' ),
					esc_url( admin_url( 'widgets.php' ) )
				),
				__( 'Click the name of the widget area where the switch should be, so that the area opens.', 'style-switch' ),
				__( 'Click the blue <strong>+</strong> button (Add block) at the top left and type <kbd>StyleSwitch</kbd> into the search field.', 'style-switch' ),
				sprintf(
					/* translators: %s: name of the block */
					__( 'Click %s. The block is added into the open widget area, you can move it with the arrows in its toolbar.', 'style-switch' ),
					$widget_name
				),
				__( 'Save with the <strong>Update</strong> button at the top right.', 'style-switch' ),
			),
			true
		);
		self::subheading( __( 'Classic widget screen', 'style-switch' ) );
		self::paragraph(
			sprintf(
				/* translators: %s: name of the widget */
				__( 'When Appearance → Widgets shows a list of available widgets on the left instead of blocks, the site uses the classic widget screen. Drag %s into a widget area on the right (or click it, choose the area and click <strong>Add Widget</strong>). Then click <strong>Save</strong> in the widget.', 'style-switch' ),
				$widget_name
			)
		);
		self::note(
			sprintf(
				/* translators: %s: URL of the widgets in the Customizer */
				__( 'The same can be done in <a href="%s">Appearance → Customize → Widgets</a>, where you see the result in a preview at once. The change goes to the site with the <strong>Publish</strong> button.', 'style-switch' ),
				esc_url( admin_url( 'customize.php?autofocus[panel]=widgets' ) )
			)
		);

		self::subheading( __( 'In the content of a page, or anywhere with a shortcode', 'style-switch' ), 'shortcode' );
		self::paragraph(
			sprintf(
				/* translators: %s: name of the block */
				__( 'In the editor of a page or a post add the block %s the same way. Where blocks cannot be used (the classic editor, a text widget, a page builder), write the shortcode:', 'style-switch' ),
				$widget_name
			)
		);
		self::code_block( '[' . SHORTCODE . ']' . "\n" . '[' . SHORTCODE . ' title="Dark mode" format="select"]' );
		self::paragraph(
			sprintf(
				/* translators: 1: attribute title, 2: attribute format, 3: value switch, 4: value select, 5: value radios */
				__( 'Both attributes are optional: %1$s is the caption, %2$s the form control – %3$s (default), %4$s or %5$s.', 'style-switch' ),
				self::code( 'title' ),
				self::code( 'format' ),
				self::code( 'switch' ),
				self::code( 'select' ),
				self::code( 'radios' )
			)
		);
		self::note( __( 'Only one switch is shown on a page – widget, block and shortcode together. When a page has more of them, visitors see only the first one.', 'style-switch' ), true );
	}

	/**
	 * Section "Step 2": settings of the switch and the preview of the form controls.
	 */
	private static function render_widget_settings(): void {
		$placed   = array_merge( Placements::get_widget_areas(), ...array_column( self::get_listed_posts(), 'found' ) );
		$instance = $placed ? $placed[0]['instance'] : array();
		$settings = get_full_library_settings( array( 'title' => '' ) );

		self::paragraph( __( 'The block and the widget have two settings: the block shows them in the sidebar on the right when you click it, the widget when you click it in the widget area. The shortcode has the same two as its attributes, see Step 1.', 'style-switch' ) );
		?>
		<ul>
			<li>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: the default caption */
						__( '<strong>Title</strong> – the caption next to the switch, for example <em>Dark mode</em>. When it is empty, %s from Settings → StyleSwitch is used.', 'style-switch' ),
						'<em>' . esc_html( (string) $settings['texts']['caption'] ) . '</em>'
					),
					self::ALLOWED_HTML
				);
				?>
			</li>
			<li>
				<?php echo wp_kses( __( '<strong>Form control</strong> – what the visitor clicks:', 'style-switch' ), self::ALLOWED_HTML ); ?>
				<?php
				self::items(
					array(
						__( '<strong>Switch</strong> – a toggle like on a phone, the default. Only for two styles, with more of them a drop-down list is shown instead.', 'style-switch' ),
						__( '<strong>Drop-down list</strong> – takes little space, suits more styles.', 'style-switch' ),
						__( '<strong>Radio buttons</strong> – all styles are visible at once, one below the other.', 'style-switch' ),
					)
				);
				?>
			</li>
		</ul>
		<?php
		self::paragraph(
			sprintf(
				/* translators: %s: URL of Settings → StyleSwitch */
				__( 'Save the changes. Everything else is shared by all switches on the site and is set in <a href="%s">Settings → StyleSwitch</a>.', 'style-switch' ),
				esc_url( Settings::get_page_url() )
			)
		);

		self::subheading( __( 'Preview with the current settings', 'style-switch' ) );
		if ( count( get_styles() ) < 2 ) {
			self::note( self::get_too_few_styles_text(), true );
			return;
		}
		self::paragraph( __( 'This is how the three form controls look with the texts from the settings. You can click them, but here they switch nothing. On the site the theme may give them a different look.', 'style-switch' ) );
		self::render_previews( $instance );
	}

	/**
	 * Outputs the preview of the three form controls with the texts from the settings, see print_preview().
	 *
	 * @param array $instance Title and format of a switch on the site, its title is the caption.
	 */
	private static function render_previews( array $instance ): void {
		$formats  = self::get_format_labels();
		$captions = self::get_preview_items( get_full_library_settings( $instance ) )['captions'];
		?>
		<div class="style-switch-help-previews">
			<?php foreach ( FORMATS as $format ) : ?>
				<figure class="style-switch-help-preview">
					<figcaption><?php echo esc_html( $formats[ $format ] ); ?></figcaption>
					<?php if ( FORMAT_SWITCH === $format && 2 !== count( $captions ) ) : ?>
						<p class="description"><?php esc_html_e( 'The switch is only for two styles. With the current settings there are more of them, so a drop-down list is shown instead.', 'style-switch' ); ?></p>
					<?php else : ?>
						<?php self::print_preview( $format, $instance, self::ID_PREFIX . 'preview-' . $format ); ?>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Outputs the preview of one form control, with the markup StyleSwitch builds ( createSwitch(), createSelect() and
	 * createRadioList() in assets/js/style-switch.js ) and the texts from the settings. Also the preview of the block in
	 * the editor. The switch for other than two styles is shown as a drop-down list, as StyleSwitch does it.
	 *
	 * @param string $format   One of FORMATS.
	 * @param array  $instance Title of the switch ( the caption ), the format is given separately.
	 * @param string $id       Id of the form control, unique on the page.
	 */
	public static function print_preview( string $format, array $instance, string $id ): void {
		$settings   = get_full_library_settings( array_merge( $instance, array( 'format' => $format ) ) );
		$texts      = $settings['texts'];
		$appearance = $settings['resultSnippetAppearance'];
		$preview    = self::get_preview_items( $settings );
		$captions   = $preview['captions'];
		$selected   = $preview['selected'];
		if ( FORMAT_SWITCH === $format && 2 !== count( $captions ) ) {
			$format = FORMAT_SELECT;
		}
		?>
		<?php if ( FORMAT_SWITCH === $format ) : ?>
			<?php
			$switch  = $appearance['switch'];
			$element = self::element_name( $switch['captionElementName'], Settings::INLINE_ELEMENTS, 'strong' );
			$status  = self::element_name( $switch['statusElementName'], Settings::INLINE_ELEMENTS, 'small' );
			$caption = '' !== (string) $texts['switch']['caption'] ? $texts['switch']['caption'] : $texts['caption'];
			$caption = '' !== (string) $caption ? $caption : implode( (string) $texts['switch']['versusDividerForRadio'], $captions );
			$title   = (string) $texts['switch']['title'];
			// Without white space between the elements, like the markup built by StyleSwitch.
			printf(
				'<style-switch><label for="%1$s" class="%2$s"%3$s><%4$s>%5$s</%4$s><input type="checkbox" id="%1$s" role="switch"%6$s><span class="%7$s"></span><span class="%8$s"><%9$s class="boolean on" aria-hidden="true">%10$s</%9$s><%9$s class="boolean off" aria-hidden="true">%11$s</%9$s></span></label></style-switch>',
				esc_attr( $id ),
				esc_attr( sanitize_html_class( (string) $switch['labelClassName'] ) ),
				'' !== $title ? ' title="' . esc_attr( $title ) . '"' : '',
				esc_html( $element ),
				esc_html( (string) $caption ),
				checked( 1, $selected, false ),
				esc_attr( sanitize_html_class( (string) $switch['visualSwitchClassName'] ) ),
				esc_attr( sanitize_html_class( (string) $switch['stateClassName'] ) ),
				esc_html( $status ),
				esc_html( (string) $texts['switch']['stateOnCaption'] ),
				esc_html( (string) $texts['switch']['stateOffCaption'] )
			);
			?>
		<?php elseif ( FORMAT_SELECT === $format ) : ?>
			<?php
			$element = self::element_name( $appearance['select']['captionElementName'], Settings::INLINE_ELEMENTS, 'strong' );
			$caption = '' !== (string) $texts['select']['caption'] ? $texts['select']['caption'] : $texts['caption'];
			// As in StyleSwitch: options without a group first, then the group of the styles and the group of the style without CSS.
			$groups = array(
				array( '', array() ),
				array( (string) $texts['select']['optGroupLabelForStyles'], array() ),
				array( (string) $texts['select']['otpGroupLabelForNaked'], array() ),
			);
			foreach ( $captions as $index => $option ) {
				$group = $index === $preview['naked'] ? 2 : 1;
				$group = '' !== $groups[ $group ][0] ? $group : 0;

				$groups[ $group ][1][ $index ] = $option;
			}
			?>
			<style-switch>
				<label for="<?php echo esc_attr( $id ); ?>">
					<<?php echo esc_html( $element ); ?>><?php echo esc_html( (string) $caption ); ?></<?php echo esc_html( $element ); ?>>
					<select id="<?php echo esc_attr( $id ); ?>">
						<?php foreach ( $groups as $group ) : ?>
							<?php if ( '' !== $group[0] && $group[1] ) : ?>
								<optgroup label="<?php echo esc_attr( $group[0] ); ?>">
							<?php endif; ?>
							<?php foreach ( $group[1] as $index => $option ) : ?>
								<option<?php selected( $index, $selected ); ?>><?php echo esc_html( (string) $option ); ?></option>
							<?php endforeach; ?>
							<?php if ( '' !== $group[0] && $group[1] ) : ?>
								</optgroup>
							<?php endif; ?>
						<?php endforeach; ?>
					</select>
				</label>
			</style-switch>
		<?php else : ?>
			<?php
			$element = self::element_name( $appearance['radioList']['captionElementName'], Settings::CAPTION_ELEMENTS, 'h3' );
			$caption = '' !== (string) $texts['radioList']['caption'] ? $texts['radioList']['caption'] : $texts['caption'];
			?>
			<style-switch>
				<<?php echo esc_html( $element ); ?> id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( (string) $caption ); ?></<?php echo esc_html( $element ); ?>>
				<ul role="radiogroup" aria-labelledby="<?php echo esc_attr( $id ); ?>">
					<?php foreach ( $captions as $index => $option ) : ?>
						<li><label><input type="radio" name="<?php echo esc_attr( $id ); ?>"<?php checked( $index, $selected ); ?>><?php echo esc_html( (string) $option ); ?></label></li>
					<?php endforeach; ?>
				</ul>
			</style-switch>
		<?php endif; ?>
		<?php
	}

	/**
	 * Captions of the styles in the order StyleSwitch offers them ( getCleanedStyleSheetsObject() ): the styles, then
	 * the style without CSS, all reversed with reverseOrder.
	 *
	 * @param array $settings Settings for StyleSwitch, from get_full_library_settings().
	 * @return array{captions: string[], selected: int, naked: int|null} Selected: index of the default style, naked:
	 *                                                                   index of the style without CSS.
	 */
	private static function get_preview_items( array $settings ): array {
		$captions = array();
		$selected = 0;
		foreach ( array_values( get_styles() ) as $index => $style ) {
			$captions[] = $style['title'];
			if ( $style['default'] ) {
				$selected = $index;
			}
		}
		$naked = null;
		if ( ! empty( $settings['nakedStyle']['use'] ) && '' !== (string) $settings['texts']['nakedStyleCaption'] ) {
			$naked      = count( $captions );
			$captions[] = (string) $settings['texts']['nakedStyleCaption'];
		}
		if ( ! empty( $settings['resultSnippetAppearance']['reverseOrder'] ) ) {
			$last     = count( $captions ) - 1;
			$captions = array_reverse( $captions );
			$selected = $last - $selected;
			$naked    = null === $naked ? null : $last - $naked;
		}

		return array(
			'captions' => $captions,
			'selected' => $selected,
			'naked'    => $naked,
		);
	}

	/**
	 * Section "Step 3": trying it on the site.
	 */
	private static function render_try(): void {
		self::items(
			array(
				sprintf(
					/* translators: %s: URL of the site */
					__( 'Open <a href="%s">your site</a> and find the switch in the widget area.', 'style-switch' ),
					esc_url( home_url( '/' ) )
				),
				__( 'Click it. The colors of the page change at once.', 'style-switch' ),
				__( 'Go to another page or reload the page (<kbd>F5</kbd>). The chosen style stays.', 'style-switch' ),
				__( 'To see the site as a new visitor, open it in a private window (<kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>N</kbd>, in Firefox <kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>P</kbd>). Until you click the switch there, the site follows the light or dark mode of your system – in Windows 11 it is in Settings → Personalization → Colors, on a Mac in System Settings → Appearance.', 'style-switch' ),
			),
			true
		);
		self::note(
			sprintf(
				/* translators: %s: link to the section "Troubleshooting" */
				__( 'Nothing changes after the click? See <a href="%s">Troubleshooting</a>.', 'style-switch' ),
				esc_url( self::anchor( 'troubleshooting' ) )
			)
		);
	}

	/**
	 * Section "What the settings mean": the sections of Settings → StyleSwitch in plain words.
	 */
	private static function render_settings(): void {
		self::paragraph(
			sprintf(
				/* translators: %s: URL of Settings → StyleSwitch */
				__( 'All StyleSwitch widgets share the settings in <a href="%s">Settings → StyleSwitch</a>. For most sites the defaults are fine and you do not have to change anything. Empty text fields use the default text shown in grey, in the language of the site.', 'style-switch' ),
				esc_url( Settings::get_page_url() )
			)
		);

		self::subheading( __( 'Styles', 'style-switch' ) );
		self::definitions(
			array(
				array(
					array( __( 'Style before the visitor chooses', 'style-switch' ) ),
					sprintf(
						/* translators: 1: "By the operating system of the visitor", 2: "Light", 3: "Dark" */
						__( '<strong>%1$s</strong> (recommended): light for visitors with a light system, dark for those with a dark one. <strong>%2$s</strong> or <strong>%3$s</strong>: always this style, until the visitor chooses the other one.', 'style-switch' ),
						esc_html__( 'By the operating system of the visitor', 'style-switch' ),
						esc_html__( 'Light', 'style-switch' ),
						esc_html__( 'Dark', 'style-switch' )
					),
				),
				array(
					array( __( 'Name of the light style', 'style-switch' ), __( 'Name of the dark style', 'style-switch' ) ),
					__( 'What the visitor reads in the widget, for example <em>Day</em> and <em>Night</em>. Empty fields use <em>Light</em> and <em>Dark</em>.', 'style-switch' ),
				),
			)
		);
		if ( has_filter( 'style_switch_styles' ) ) {
			self::note( __( 'The active theme or another plugin adjusts the styles with the filter style_switch_styles, it can override the settings in this section.', 'style-switch' ) );
		}

		self::subheading( __( 'Behavior', 'style-switch' ) );
		$change_items = array(
			self::strong( __( 'Follow it only until the visitor chooses a style', 'style-switch' ) ) . ' – ' . esc_html__( 'recommended, the choice of the visitor is kept.', 'style-switch' ),
			self::strong( __( 'Always follow it, even when the visitor has chosen a style ( the choice is deleted )', 'style-switch' ) ) . ' – ' . esc_html__( 'the site follows the system again.', 'style-switch' ),
			self::strong( __( 'Never follow it in the widget', 'style-switch' ) ) . ' – ' . esc_html__( 'the widget does not react until the page is loaded again.', 'style-switch' ),
		);
		self::definitions(
			array(
				array(
					array( __( 'When the operating system switches between light and dark colors', 'style-switch' ) ),
					__( 'Many phones and computers turn on dark mode in the evening by themselves. This setting says what the widget does when it happens while the page is open:', 'style-switch' ),
					$change_items,
				),
				array(
					array( __( 'Order', 'style-switch' ) ),
					__( 'Offers the styles in reverse order, for example the dark one first. With the switch it also swaps which style is "off" and which "on".', 'style-switch' ),
				),
				array(
					array( __( 'Server side', 'style-switch' ) ),
					sprintf(
						/* translators: %s: link to the section "Page cache and static copies of the site" */
						__( 'Leave it on, unless the site uses a page cache, see <a href="%s">Page cache and static copies of the site</a>.', 'style-switch' ),
						esc_url( self::anchor( 'cache' ) )
					),
				),
			)
		);

		self::subheading( __( 'Cookie', 'style-switch' ) );
		self::definitions(
			array(
				array(
					array( __( 'Keep the choice for ( days )', 'style-switch' ) ),
					__( 'How long the browser remembers the choice, 365 is a year. After that the site follows the system of the visitor again.', 'style-switch' ),
				),
				array(
					array( __( 'Path', 'style-switch' ) ),
					__( 'Leave <code>/</code>, the choice then applies to the whole site. A path such as <code>/blog/</code> limits it to that part of the site.', 'style-switch' ),
				),
				array(
					array( 'SameSite', __( 'Partitioned', 'style-switch' ) ),
					__( 'Technical security properties of the cookie. Leave the defaults (Strict, partitioned), unless a developer tells you otherwise.', 'style-switch' ),
				),
			)
		);

		self::subheading( __( 'Texts', 'style-switch' ) );
		self::paragraph( __( 'All texts of the form controls. A caption for one form control (switch, drop-down list, radio buttons) replaces the title of the widget only for that control. The texts of the switch turned off and on are by default the names of the two styles, so the switch shows which style is on.', 'style-switch' ) );

		self::subheading( __( 'Style without CSS', 'style-switch' ) );
		self::paragraph( __( 'Adds one more choice: the page completely without design, only text, pictures and links, as in the early days of the web. The CSS Naked Day (9 April) is a day on which some sites show themselves without CSS, to celebrate clean HTML. The plugin can switch to this style on that day automatically and back the next day. With this style there are three choices, so the widget shows a drop-down list instead of the switch.', 'style-switch' ) );

		self::subheading( __( 'Markup of the form control', 'style-switch' ) );
		self::paragraph(
			sprintf(
				/* translators: %s: name of the setting "Switch: look" */
				__( 'Mostly for developers: which HTML elements and class names StyleSwitch uses in the widget. %s loads the look of the switch from the plugin – turn it off only when your theme styles the switch itself. Otherwise you can leave this section as it is.', 'style-switch' ),
				self::strong( __( 'Switch: look', 'style-switch' ) )
			)
		);

		self::subheading( __( 'Fixed settings', 'style-switch' ) );
		self::paragraph( __( 'The table at the end of the settings page lists the settings of the StyleSwitch library which the plugin sets itself, with the reason. It is only for information.', 'style-switch' ) );
	}

	/**
	 * Section "Page cache and static copies of the site".
	 */
	private static function render_cache(): void {
		self::paragraph( __( 'Caching plugins (for example WP Super Cache, W3 Total Cache or LiteSpeed Cache) and some hostings store the finished HTML of a page and send the same copy to all visitors. The server then cannot put the choice of each visitor into the page – the style of one visitor could be stored and shown to everybody.', 'style-switch' ) );
		self::items(
			array(
				sprintf(
					/* translators: 1: URL of Settings → StyleSwitch, 2: name of the section "Behavior", 3: name of the setting */
					__( 'In <a href="%1$s">Settings → StyleSwitch</a>, section %2$s, turn off %3$s and save the settings.', 'style-switch' ),
					esc_url( Settings::get_page_url() ),
					self::strong( __( 'Behavior', 'style-switch' ) ),
					self::strong( __( 'Apply the choice of the visitor already in the HTML of the page', 'style-switch' ) )
				),
				__( 'Clear the cache in the caching plugin, so that no page with the old HTML is left.', 'style-switch' ),
			),
			true
		);
		self::paragraph( __( 'A short script in the page then applies the choice in the browser, still before the page is shown, so the page does not flash either.', 'style-switch' ) );

		self::subheading( __( 'Static copy of the site', 'style-switch' ), 'static-copy' );
		self::paragraph( __( 'The same applies to a site exported into plain HTML files (for example for GitHub Pages). Moreover, the addresses of the style sheets of the plugin must be the same on every page: complete (<code>https://…</code>) or from the root of the site (<code>/wp-content/…</code>), never relative like <code>../wp-content/…</code>. The browser stores them in the cookie exactly as they are written in the page, so with relative addresses the choice would work only on pages in the same folder.', 'style-switch' ) );
		self::paragraph(
			sprintf(
				/* translators: %s: name of the filter */
				__( 'A tool which generates the copy can turn off applying the choice on the server only while it exports, with the filter %s.', 'style-switch' ),
				self::code( 'style_switch_apply_choice_on_server' )
			)
		);
	}

	/**
	 * Section "Cookie and privacy policy".
	 */
	private static function render_privacy(): void {
		self::items(
			array(
				sprintf(
					/* translators: %s: name of the cookie */
					__( 'The cookie %s is created only when the visitor clicks the switch. It contains only the addresses of the style sheets of this site and whether each of them is turned on.', 'style-switch' ),
					self::code( COOKIE_NAME )
				),
				__( 'It remembers a setting the visitor chose themselves, like a cookie with the chosen language. Such functional cookies usually do not need consent in a cookie banner, but describe them in the privacy policy.', 'style-switch' ),
				sprintf(
					/* translators: %s: URL of the Privacy Policy Guide */
					__( 'The plugin suggests a paragraph for it: open <a href="%s">Settings → Privacy → Policy Guide</a>, find StyleSwitch and copy the text into your privacy policy.', 'style-switch' ),
					esc_url( admin_url( 'options-privacy.php?tab=policyguide' ) )
				),
			)
		);
	}

	/**
	 * Section "For theme developers".
	 */
	private static function render_developers(): void {
		self::paragraph(
			sprintf(
				/* translators: 1: CSS property color-scheme, 2: CSS function light-dark() */
				__( 'The plugin switches only the CSS property %1$s of the page. Write the colors of the theme with %2$s, the first color is for the light style, the second one for the dark style:', 'style-switch' ),
				self::code( 'color-scheme' ),
				self::code( 'light-dark()' )
			)
		);
		self::code_block(
			":root {\n" .
			"\t--color-background: light-dark(#ffffff, #1b1b1b);\n" .
			"\t--color-text: light-dark(#1b1b1b, #e8e8e8);\n" .
			"\t--color-link: light-dark(#0b57d0, #8ab4f8);\n" .
			"}\n" .
			"body {\n" .
			"\tbackground-color: var(--color-background);\n" .
			"\tcolor: var(--color-text);\n" .
			"}\n" .
			"a {\n" .
			"\tcolor: var(--color-link);\n" .
			'}'
		);
		self::paragraph(
			sprintf(
				/* translators: %s: CSS media query prefers-color-scheme */
				__( 'Do not set the colors in %s, they would follow only the system and the switch could not change them. Without the plugin the page uses the light colors.', 'style-switch' ),
				self::code( '@media (prefers-color-scheme: dark)' )
			)
		);
		self::paragraph( __( 'Filters of the plugin:', 'style-switch' ) );
		self::items(
			array(
				/* translators: %s: name of the filter */
				sprintf( __( '%s – the style sheets to switch between: names, addresses, the media query and the default style. A theme can offer its own style sheets with it.', 'style-switch' ), self::code( 'style_switch_styles' ) ),
				/* translators: %s: name of the filter */
				sprintf( __( '%s – the settings passed to the StyleSwitch library.', 'style-switch' ), self::code( 'style_switch_settings' ) ),
				/* translators: %s: name of the filter */
				sprintf( __( '%s – whether the choice is applied already on the server.', 'style-switch' ), self::code( 'style_switch_apply_choice_on_server' ) ),
			)
		);
		self::code_block(
			"add_filter( 'style_switch_styles', function ( \$styles ) {\n" .
			"\t\$styles['dark']['src']   = get_theme_file_uri( 'css/dark.css' );\n" .
			"\t\$styles['dark']['title'] = 'Night';\n" .
			"\treturn \$styles;\n" .
			'} );'
		);
		self::paragraph(
			sprintf(
				/* translators: 1: name of the block, 2: the shortcode, 3: name of the action */
				__( 'A block theme can put the block %1$s into its templates and template parts, a classic theme can print the switch with %2$s in a template. The action %3$s fires when the switch is output (only the first one on a page is).', 'style-switch' ),
				self::code( '<!-- wp:' . BLOCK_NAME . ' /-->' ),
				self::code( "<?php echo do_shortcode( '[" . SHORTCODE . "]' ); ?>" ),
				self::code( RENDERED_ACTION )
			)
		);
		self::paragraph(
			sprintf(
				/* translators: %s: link to the documentation of the StyleSwitch library */
				__( 'More is in the file readme.txt of the plugin and in the %s.', 'style-switch' ),
				self::external_link( 'https://github.com/iiic/StyleSwitch-wordpress#readme', __( 'documentation of StyleSwitch', 'style-switch' ) )
			)
		);
	}

	/**
	 * Section "Troubleshooting".
	 */
	private static function render_troubleshooting(): void {
		$light_dark = self::code( 'light-dark()' );

		self::subheading( __( 'The switch changes nothing, or only form fields and scroll bars', 'style-switch' ) );
		/* translators: %s: CSS function light-dark() */
		self::paragraph( sprintf( __( 'The theme does not write its colors with %s. You can:', 'style-switch' ), $light_dark ) );
		self::items(
			array(
				/* translators: %s: CSS function light-dark() */
				sprintf( __( 'ask the author of the theme for a dark mode with %s,', 'style-switch' ), $light_dark ),
				__( 'choose a theme which supports a dark mode,', 'style-switch' ),
				sprintf(
					/* translators: %s: link to the section "For theme developers" */
					__( 'or let a developer add the dark colors, see <a href="%s">For theme developers</a>.', 'style-switch' ),
					esc_url( self::anchor( 'developers' ) )
				),
			)
		);

		self::subheading( __( 'The site stays dark (or light) whatever the switch says', 'style-switch' ) );
		self::paragraph(
			sprintf(
				/* translators: 1: CSS media query prefers-color-scheme, 2: CSS function light-dark() */
				__( 'The theme sets the colors by the system of the visitor with %1$s. The widget cannot switch such colors, they have to be rewritten with %2$s.', 'style-switch' ),
				self::code( '@media (prefers-color-scheme: dark)' ),
				$light_dark
			)
		);

		self::subheading( __( 'The switch is not on the site', 'style-switch' ) );
		self::items(
			array(
				sprintf(
					/* translators: %s: link to the section "Status on this site" */
					__( 'Is the switch saved in a widget area, a template or a published page? See the row Switch on the site in <a href="%s">Status on this site</a>.', 'style-switch' ),
					esc_url( self::anchor( 'status' ) )
				),
				__( 'Does the theme show this widget area on the page? Some themes show the sidebar only with posts, or hide it on phones.', 'style-switch' ),
				sprintf(
					/* translators: %s: link to the section "What you need" */
					__( 'The switch needs JavaScript, a current browser and a site on HTTPS, see <a href="%s">What you need</a>.', 'style-switch' ),
					esc_url( self::anchor( 'requirements' ) )
				),
				__( 'A caching plugin may still send the old HTML: clear its cache.', 'style-switch' ),
			)
		);

		self::subheading( __( 'The page flashes in the other style when it loads', 'style-switch' ) );
		self::items(
			array(
				sprintf(
					/* translators: %s: link to the section "Page cache" */
					__( 'With a page cache, turn off applying the choice on the server, see <a href="%s">Page cache</a>.', 'style-switch' ),
					esc_url( self::anchor( 'cache' ) )
				),
				sprintf(
					/* translators: %s: folder of the plugin */
					__( 'Plugins which optimize CSS and JavaScript (combine, minify, defer or delay them) can break the switch. Exclude the plugin from it: everything in %s and its short script in the page.', 'style-switch' ),
					self::code( wp_make_link_relative( plugins_url( '/', PLUGIN_FILE ) ) )
				),
			)
		);

		self::subheading( __( 'The choice is forgotten', 'style-switch' ) );
		self::items(
			array(
				__( 'The browser deletes cookies when it is closed (a private window, or such a setting of the browser).', 'style-switch' ),
				__( 'The path of the cookie in Settings → StyleSwitch is not <code>/</code>, so the choice applies only to a part of the site.', 'style-switch' ),
				sprintf(
					/* translators: %s: link to the section "Static copy of the site" */
					__( 'On a static copy of the site the addresses of the style sheets are relative, see <a href="%s">Static copy of the site</a>.', 'style-switch' ),
					esc_url( self::anchor( 'static-copy' ) )
				),
			)
		);

		self::subheading( __( 'Other visitors see my style', 'style-switch' ) );
		self::paragraph(
			sprintf(
				/* translators: %s: link to the section "Page cache" */
				__( 'The page cache stored a page with your choice. Turn off applying the choice on the server and clear the cache, see <a href="%s">Page cache</a>.', 'style-switch' ),
				esc_url( self::anchor( 'cache' ) )
			)
		);
	}

	/**
	 * Searches the files of the active theme ( and of its parent theme ) and the additional CSS from the Customizer for
	 * the CSS function light-dark() and for prefers-color-scheme in style sheets. A guess for the status table only.
	 *
	 * @return array{light_dark: bool, media: bool}
	 */
	private static function scan_theme(): array {
		$custom_css = (string) preg_replace( '~/\*.*?\*/~s', '', wp_get_custom_css() );
		$found      = array(
			'light_dark' => false !== stripos( $custom_css, 'light-dark(' ),
			'media'      => false !== stripos( $custom_css, 'prefers-color-scheme' ),
		);
		$count = 0;
		foreach ( array_unique( array( get_stylesheet_directory(), get_template_directory() ) ) as $directory ) {
			if ( ! is_dir( $directory ) ) {
				continue;
			}
			$folders = new \RecursiveCallbackFilterIterator(
				new \RecursiveDirectoryIterator( $directory, \FilesystemIterator::SKIP_DOTS ),
				static function ( \SplFileInfo $file ): bool {
					return ! $file->isDir() || ! in_array( $file->getFilename(), self::SKIPPED_FOLDERS, true );
				}
			);
			try {
				foreach ( new \RecursiveIteratorIterator( $folders ) as $file ) {
					$extension = strtolower( $file->getExtension() );
					if ( ! $file->isFile() || $file->getSize() > self::MAX_SCANNED_SIZE || ! in_array( $extension, self::SCANNED_EXTENSIONS, true ) ) {
						continue;
					}
					if ( ++$count > self::MAX_SCANNED_FILES ) {
						break 2;
					}
					$code = file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file of the theme, only searched.
					if ( ! is_string( $code ) ) {
						continue;
					}
					if ( 'css' === $extension ) {
						$code = (string) preg_replace( '~/\*.*?\*/~s', '', $code ); // Commented out rules do not count.
					}
					$found['light_dark'] = $found['light_dark'] || false !== stripos( $code, 'light-dark(' );
					// Only in style sheets, PHP of a theme may name the media query for other reasons ( e.g. the filter style_switch_styles ).
					$found['media'] = $found['media'] || ( 'css' === $extension && false !== stripos( $code, 'prefers-color-scheme' ) );
				}
			} catch ( \UnexpectedValueException $exception ) {
				continue; // A folder which cannot be read, the result is only a guess anyway.
			}
		}

		return $found;
	}

	/**
	 * Short names of the form controls.
	 *
	 * @return array<string, string> Keyed by FORMATS.
	 */
	private static function get_format_labels(): array {
		return array(
			FORMAT_SWITCH => __( 'Switch', 'style-switch' ),
			FORMAT_SELECT => __( 'Drop-down list', 'style-switch' ),
			FORMAT_RADIOS => __( 'Radio buttons', 'style-switch' ),
		);
	}

	/**
	 * Text for fewer than two styles, also for the preview of the block in the editor.
	 */
	public static function get_too_few_styles_text(): string {
		return __( 'There are fewer than two styles, so there is nothing to switch between and the switch is not shown.', 'style-switch' );
	}

	/**
	 * One row of the status table.
	 *
	 * @param string $label Label, plain text.
	 * @param string $value Value, HTML ( ALLOWED_HTML ).
	 * @param string $state One of the STATE_ constants.
	 * @return array{label: string, value: string, state: string}
	 */
	private static function row( string $label, string $value, string $state ): array {
		return array(
			'label' => $label,
			'value' => $value,
			'state' => $state,
		);
	}

	/**
	 * Element name from the settings, if it is allowed.
	 *
	 * @param mixed    $name    Element name from the settings.
	 * @param string[] $allowed Allowed element names.
	 * @param string   $default Element name used otherwise.
	 */
	private static function element_name( $name, array $allowed, string $default ): string {
		return is_string( $name ) && in_array( $name, $allowed, true ) ? $name : $default;
	}

	/**
	 * Link target of a section of the help page.
	 *
	 * @param string $section Key from get_sections() or the id of a subheading.
	 */
	private static function anchor( string $section ): string {
		return '#' . self::ID_PREFIX . $section;
	}

	/**
	 * Escaped code inside a text.
	 *
	 * @param string $text Plain text.
	 */
	private static function code( string $text ): string {
		return '<code>' . esc_html( $text ) . '</code>';
	}

	/**
	 * Escaped emphasis inside a text ( name of a button, a setting, an area ).
	 *
	 * @param string $text Plain text.
	 */
	private static function strong( string $text ): string {
		return '<strong>' . esc_html( $text ) . '</strong>';
	}

	/**
	 * Link to another site: opens in a new tab, with an icon and a note for screen readers.
	 *
	 * @param string $url  URL.
	 * @param string $text Plain text.
	 */
	private static function external_link( string $url, string $text ): string {
		return sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span><span class="dashicons dashicons-external" aria-hidden="true"></span></a>',
			esc_url( $url ),
			esc_html( $text ),
			esc_html__( '(opens in a new tab)', 'style-switch' )
		);
	}

	/**
	 * Outputs a paragraph.
	 *
	 * @param string $html       Text, HTML ( ALLOWED_HTML ).
	 * @param string $class_name Optional class of the paragraph.
	 */
	private static function paragraph( string $html, string $class_name = '' ): void {
		echo '' !== $class_name ? '<p class="' . esc_attr( $class_name ) . '">' : '<p>';
		echo wp_kses( $html, self::ALLOWED_HTML );
		echo '</p>';
	}

	/**
	 * Outputs the heading of a section, with the id the contents link to.
	 *
	 * @param string $section Key from get_sections().
	 */
	private static function heading( string $section ): void {
		printf( '<h2 id="%1$s">%2$s</h2>', esc_attr( self::ID_PREFIX . $section ), esc_html( self::get_sections()[ $section ] ) );
	}

	/**
	 * Outputs a heading of a part of a section.
	 *
	 * @param string $title Plain text.
	 * @param string $id    Optional id ( without ID_PREFIX ) for links to it.
	 */
	private static function subheading( string $title, string $id = '' ): void {
		echo '' !== $id ? '<h3 id="' . esc_attr( self::ID_PREFIX . $id ) . '">' : '<h3>';
		echo esc_html( $title );
		echo '</h3>';
	}

	/**
	 * Outputs a list.
	 *
	 * @param string[] $items   Items, HTML ( ALLOWED_HTML ).
	 * @param bool     $ordered Numbered list ( steps ).
	 */
	private static function items( array $items, bool $ordered = false ): void {
		echo $ordered ? '<ol>' : '<ul>';
		foreach ( $items as $item ) {
			echo '<li>' . wp_kses( $item, self::ALLOWED_HTML ) . '</li>';
		}
		echo $ordered ? '</ol>' : '</ul>';
	}

	/**
	 * Outputs a list of settings with their explanation.
	 *
	 * @param array $definitions Each: array( names of the settings ( plain text ), explanation ( HTML ), optional list
	 *                           of items ( HTML ) ).
	 */
	private static function definitions( array $definitions ): void {
		echo '<dl class="style-switch-help-definitions">';
		foreach ( $definitions as $definition ) {
			foreach ( $definition[0] as $name ) {
				echo '<dt>' . esc_html( $name ) . '</dt>';
			}
			echo '<dd>' . wp_kses( $definition[1], self::ALLOWED_HTML );
			if ( ! empty( $definition[2] ) ) {
				self::items( $definition[2] );
			}
			echo '</dd>';
		}
		echo '</dl>';
	}

	/**
	 * Outputs a notice inside the text.
	 *
	 * @param string $html    Text, HTML ( ALLOWED_HTML ).
	 * @param bool   $warning A warning instead of a tip.
	 */
	private static function note( string $html, bool $warning = false ): void {
		echo '<div class="notice ' . ( $warning ? 'notice-warning' : 'notice-info' ) . ' inline"><p>' . wp_kses( $html, self::ALLOWED_HTML ) . '</p></div>';
	}

	/**
	 * Outputs code to copy.
	 *
	 * @param string $code Plain text.
	 */
	private static function code_block( string $code ): void {
		echo '<pre><code>' . esc_html( $code ) . '</code></pre>';
	}
}
