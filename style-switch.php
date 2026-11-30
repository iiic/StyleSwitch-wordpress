<?php
/**
 * Plugin Name:       StyleSwitch
 * Plugin URI:        https://iiic.dev/style-switch
 * Description:       A widget, a block and a shortcode that let visitors switch the site between a light and a dark color scheme. Built on the StyleSwitch library: alternate style sheets, prefers-color-scheme and a cookie with the visitor's choice.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            ic
 * Author URI:        https://iiic.dev/
 * License:           GPL-2.0-or-later OR CC-BY-SA-4.0
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain:       style-switch
 * Domain Path:       /languages
 *
 * @package StyleSwitch
 *
 * @todo : [2026-11-22] Vydání na wordpress.org – před nahráním ZIPu ( https://wordpress.org/plugins/developers/add/ ):
 *         1. Plugin URI vracela 404 – po zveřejnění stránky ověřit, že odpovídá a je o pluginu.
 *         2. ZIP: php bin/build-zip.php → dist/style-switch-{verze}.zip, bez souborů z .distignore ( vývojové soubory,
 *            assets/img – bannery, ikony a screenshoty patří do SVN /assets/ ) a bez těchto @todo.
 *         3. Licence: přibalená knihovna assets/js/style-switch.js má v hlavičce jen CC-BY-SA-4.0, ta je jen
 *            jednosměrně kompatibilní s GPLv3 – recenzent se může ptát. Odpověď je v readme.txt → Credits; dotaz by
 *            odpadl, kdyby byla knihovna StyleSwitch duálně licencovaná i v upstream repozitáři.
 * @todo : [2026-11-30] Vydání na wordpress.org – hned po nahrání ZIPu: slug se tvoří z Plugin Name, ze „StyleSwitch“
 *         vznikne „styleswitch“. Na stránce odeslaného pluginu ho ( jednou, dokud nezačne recenze ) změnit na
 *         „style-switch“ – musí se shodovat s Text Domain, jinak plugin nepůjde překládat na translate.wordpress.org.
 *         Když už odkaz na změnu nebude, napsat o změnu v odpovědi na e-mail z recenze ( po schválení už nejde ).
 * @todo : [2026-11-22] Vydání na wordpress.org – po schválení:
 *         1. SVN klient ( TortoiseSVN nebo svn z příkazové řádky ), SVN heslo z profilu na wordpress.org
 *            a zapnuté dvoufázové ověření ( povinné pro účty s přístupem do SVN ).
 *         2. SVN: trunk/ = obsah ZIPu z bin/build-zip.php, tags/1.0.0/ = kopie trunku, assets/ = obsah assets/img.
 *         3. U obrázků v SVN svn propset svn:mime-type image/png *.png, jinak se v katalogu stahují místo zobrazení.
 */

namespace StyleSwitch;

defined( 'ABSPATH' ) || exit;

/** Version of this plugin. */
const VERSION = '1.0.0';

/** Main file of the plugin. */
const PLUGIN_FILE = __FILE__;

/** Version of the bundled StyleSwitch library ( LIBRARY_FILE ), used as ?ver of its files. */
const LIBRARY_VERSION = '1.4.2';

/**
 * The StyleSwitch library, style-switch.mjs in the library. Bundled with the extension .js, because some servers do not
 * send .mjs files as JavaScript and browsers refuse such a module.
 */
const LIBRARY_FILE = 'assets/js/style-switch.js';

/** Handle of the StyleSwitch script module. */
const HANDLE = 'style-switch';

/** Handle of the script module which switches the style sheets live when the cookie changes. */
const LISTENER_HANDLE = 'style-switch-cookie-listener';

/** Handle of the style sheet with the look of the "switch" output format. */
const SWITCH_STYLE_HANDLE = 'style-switch-switch';

/** Handle of the default style sheet, always loaded ( "persistent" in StyleSwitch ). */
const PERSISTENT_STYLE_HANDLE = 'style-switch-persistent';

/** Prefix of the handles of the switchable style sheets, the key from style_switch_styles is appended. */
const STYLE_HANDLE_PREFIX = 'style-switch-style-';

/** WordPress appends it to the handle of a style sheet to get the id of its link element. */
const STYLE_ID_SUFFIX = '-css';

/** Script which applies the visitor's choice in the browser when the server does not, inlined into the page. */
const EARLY_CHOICE_SCRIPT = 'assets/js/early-choice.js';

/** Keys of the default styles. */
const STYLE_LIGHT = 'light';
const STYLE_DARK  = 'dark';

/** Cookie with the visitor's choice, default cookie.name of StyleSwitch, also hard-coded in the cookie listener. */
const COOKIE_NAME = 'stylesheets';

/** Key of the naked style ( page without any CSS ) in the cookie. */
const NAKED_STYLE_PATH = '';

/** Id of the JSON element StyleSwitch reads its settings from ( settingsIdentifier ). */
const SETTINGS_ELEMENT_ID = 'styleSwitchSettings';

/** Element StyleSwitch fills with the form control ( customElementName ). */
const CONTAINER_ELEMENT = 'style-switch';

/** Class of the label of the "switch" output format, instead of the default "switch" which themes often style. */
const SWITCH_CLASS_NAME = 'style-switch-toggle';

/** Id base of the widget, its instances are stored in the option widget_style_switch. */
const WIDGET_ID_BASE = 'style_switch';

/** Name of the block ( blocks/switch/block.json ). */
const BLOCK_NAME = 'style-switch/switch';

/** Tag of the shortcode. */
const SHORTCODE = 'style_switch';

/** Action fired when the switch is output, StyleSwitch fills only the first one on a page. */
const RENDERED_ACTION = 'style_switch_rendered';

/** Output formats of StyleSwitch ( StyleSwitch.OUTPUT_FORMATS ). */
const FORMAT_SWITCH = 'switch';
const FORMAT_SELECT = 'select';
const FORMAT_RADIOS = 'radioList';
const FORMATS       = array( FORMAT_SWITCH, FORMAT_SELECT, FORMAT_RADIOS );

/** Media query of the dark style, used automatically when the operating system prefers dark colors. */
const DARK_MEDIA = '(prefers-color-scheme: dark)';

/**
 * StyleSwitch.DEFAULT_SETTINGS of the bundled library ( only the keys the plugin sets ). Only the settings which differ
 * from them are written into the page.
 */
const LIBRARY_DEFAULTS = array(
	'customElementName'       => 'style-switch',
	'cookie'                  => array(
		'name'             => 'stylesheets',
		'timeBeforeExpire' => 365 * 24 * 60 * 60 * 1000,
		'partitioned'      => true,
		'path'             => '/',
		'sameSite'         => 'strict',
	),
	'texts'                   => array(
		'caption'           => 'Style switch',
		'nakedStyleCaption' => 'Without style (naked HTML)',
		'switch'            => array(
			'caption'               => '',
			'title'                 => '',
			'versusDividerForRadio' => ' / ',
			'stateOnCaption'        => 'on',
			'stateOffCaption'       => 'off',
		),
		'select'            => array(
			'caption'                => '',
			'optGroupLabelForStyles' => '',
			'otpGroupLabelForNaked'  => '',
		),
		'radioList'         => array(
			'caption' => '',
		),
	),
	'nakedStyle'              => array(
		'use'               => false,
		'celebrateNakedDay' => array(
			'switchAutomatically' => false,
			'monthNumber'         => 3,
			'dayNumber'           => 9,
		),
	),
	'resultSnippetAppearance' => array(
		'idPrefix'                           => 'style-switch-result-',
		'outputFormat'                       => 'select',
		'preferredColorSchemeChangeBehavior' => 'onlyWithoutCookie',
		'reverseOrder'                       => false,
		'switch'                             => array(
			'useRolesAsTitle'       => true,
			'labelClassName'        => 'switch',
			'captionElementName'    => 'strong',
			'visualSwitchClassName' => 'visual',
			'stateClassName'        => 'state',
			'statusElementName'     => 'small',
		),
		'select'                             => array(
			'useRoleAsOptionTitle' => true,
			'captionElementName'   => 'strong',
		),
		'radioList'                          => array(
			'captionElementName' => 'h3',
			'useRoleAsItemTitle' => true,
		),
	),
);

require_once __DIR__ . '/includes/class-settings.php';
require_once __DIR__ . '/includes/class-widget.php';
require_once __DIR__ . '/includes/class-block.php';
require_once __DIR__ . '/includes/class-shortcode.php';
require_once __DIR__ . '/includes/class-placements.php';
require_once __DIR__ . '/includes/class-help.php';

Settings::init();
Block::init();
Shortcode::init();
Help::init();

/**
 * Loads the translations bundled in the folder languages ( style-switch-{locale}.l10n.php or .mo ).
 *
 * Translations from translate.wordpress.org ( wp-content/languages/plugins ) take precedence, the bundled ones are
 * used for languages without them. Hooked before widgets_init ( init, priority 1 ), the widget translates its name.
 */
function load_textdomain(): void {
	load_plugin_textdomain( 'style-switch', false, dirname( plugin_basename( PLUGIN_FILE ) ) . '/languages' ); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- bundled translations.
}
add_action( 'init', __NAMESPACE__ . '\\load_textdomain', 0 );

/**
 * Style sheets the visitor can switch between, in the order they are offered in the widget.
 *
 * The default style sheets only set the CSS property color-scheme. Colors follow it in themes which use
 * light-dark() or system colors. Other themes can offer their own style sheets with the filter style_switch_styles.
 *
 * @return array<string, array{title: string, src: string, media: string, default: bool}> Keyed by a style key.
 */
function get_styles(): array {
	static $styles = null;

	if ( null !== $styles ) {
		return $styles;
	}

	$default_style = Settings::get( 'default_style' );
	$light_title   = Settings::get( 'light_title' );
	$dark_title    = Settings::get( 'dark_title' );
	$defaults      = array(
		STYLE_LIGHT => array(
			'title'   => '' !== $light_title ? $light_title : __( 'Light', 'style-switch' ),
			'src'     => plugins_url( 'assets/css/light.css', __FILE__ ),
			'media'   => '',
			'default' => Settings::DEFAULT_STYLE_DARK !== $default_style,
		),
		STYLE_DARK  => array(
			'title'   => '' !== $dark_title ? $dark_title : __( 'Dark', 'style-switch' ),
			'src'     => plugins_url( 'assets/css/dark.css', __FILE__ ),
			'media'   => Settings::DEFAULT_STYLE_SYSTEM === $default_style ? DARK_MEDIA : '',
			'default' => Settings::DEFAULT_STYLE_DARK === $default_style,
		),
	);

	/**
	 * Filters the style sheets the StyleSwitch widget switches between.
	 *
	 * Each style sheet is an array with:
	 * - title   (string) Name shown in the widget, required.
	 * - src     (string) URL of the style sheet, required. Keep it stable ( no changing version parameter ),
	 *                    the URL is stored in the visitor's cookie.
	 * - media   (string) Optional media query. While it matches and the visitor has not chosen a style yet,
	 *                    the style sheet is used automatically, e.g. '(prefers-color-scheme: dark)'.
	 * - default (bool)   The style used when nothing else applies, it is always loaded first. Exactly one style
	 *                    should be the default one, otherwise the first one is used.
	 *
	 * @param array $styles Style sheets keyed by a style key ( used in handles, sanitize_key() is applied ).
	 */
	$filtered = apply_filters( 'style_switch_styles', $defaults );

	$styles      = array();
	$has_default = false;
	if ( is_array( $filtered ) ) {
		foreach ( $filtered as $key => $style ) {
			$key = sanitize_key( (string) $key );
			if (
				'' === $key
				|| ! is_array( $style )
				|| empty( $style['title'] ) || ! is_string( $style['title'] )
				|| empty( $style['src'] ) || ! is_string( $style['src'] )
			) {
				continue;
			}
			$is_default     = ! $has_default && ! empty( $style['default'] );
			$has_default    = $has_default || $is_default;
			$media          = isset( $style['media'] ) && is_string( $style['media'] ) ? trim( $style['media'] ) : '';
			$styles[ $key ] = array(
				'title'   => $style['title'],
				'src'     => $style['src'],
				'media'   => $is_default ? '' : $media,
				'default' => $is_default,
			);
		}
	}
	if ( $styles && ! $has_default ) {
		$first                        = array_key_first( $styles );
		$styles[ $first ]['default'] = true;
		$styles[ $first ]['media']   = '';
	}

	return $styles;
}

/**
 * Registers the style sheet with the look of the "switch" output format, also used by the block in the editor.
 */
function register_assets(): void {
	wp_register_style( SWITCH_STYLE_HANDLE, plugins_url( 'assets/css/switch.css', __FILE__ ), array(), VERSION );
}
add_action( 'init', __NAMESPACE__ . '\\register_assets', 5 ); // Before the block is registered ( init, 10 ).

/**
 * Output formats of the switches known before the page is printed: in the widget areas and in the content of the
 * current post or page. Empty when there is none.
 *
 * Other switches ( in the templates of a block theme, a shortcode in a template of a classic theme ) enqueue the assets
 * themselves when they are rendered, see render_switch().
 *
 * @return string[] Values of FORMATS.
 */
function get_formats_on_page(): array {
	$formats = array();
	foreach ( array_merge( Placements::get_widget_areas(), Placements::get_in_queried_content() ) as $placed ) {
		$formats[] = Widget::get_format( $placed['instance'] );
	}
	return array_values( array_unique( $formats ) );
}

/**
 * Enqueues the switchable style sheets and both scripts, only on pages with the switch.
 *
 * Output order: the default style sheet ( persistent ), then every style sheet with a title in the order of
 * get_styles() – with a media query as "preferred", without it as "alternate", the default one again as
 * "alternate ( clone of persistent )". This is the markup StyleSwitch expects. The style sheets go late in the
 * head so that they come after the style sheets of the theme.
 */
function enqueue_assets(): void {
	$formats = get_formats_on_page();
	if ( ! $formats ) {
		return;
	}
	enqueue_switch_assets();
	if ( in_array( FORMAT_SWITCH, $formats, true ) ) {
		enqueue_switch_style();
	}
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_assets', 100 );

/**
 * Enqueues the look of the "switch" output format, when it is turned on in the settings.
 */
function enqueue_switch_style(): void {
	if ( Settings::get( 'switch_css' ) && count( get_styles() ) >= 2 ) {
		wp_enqueue_style( SWITCH_STYLE_HANDLE );
	}
}

/**
 * Enqueues the style sheets and the scripts of the switch, see enqueue_assets(). Also called by render_switch(),
 * when the switch was not known before the page was printed – in a classic theme WordPress then prints them in the
 * footer, in a block theme the templates are rendered before the head, so they still go to the head.
 */
function enqueue_switch_assets(): void {
	$styles = get_styles();
	if ( count( $styles ) < 2 ) {
		return; // Nothing to switch between.
	}

	foreach ( $styles as $style ) {
		if ( $style['default'] ) {
			// Without a version: the URL must be the same as the URL of the clone below and it is stored in the cookie.
			wp_enqueue_style( PERSISTENT_STYLE_HANDLE, $style['src'], array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			break;
		}
	}
	foreach ( $styles as $key => $style ) {
		$handle = STYLE_HANDLE_PREFIX . $key;
		// Without a version: the URL is stored in the visitor's cookie and has to stay the same.
		wp_enqueue_style( $handle, $style['src'], array( PERSISTENT_STYLE_HANDLE ), null, '' !== $style['media'] ? $style['media'] : 'all' ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_style_add_data( $handle, 'title', $style['title'] );
		if ( '' === $style['media'] ) {
			wp_style_add_data( $handle, 'alt', true );
		}
	}

	wp_enqueue_script_module( LISTENER_HANDLE, plugins_url( 'assets/js/style-switch-cookie-listener-example.js', __FILE__ ), array(), LIBRARY_VERSION );
	wp_enqueue_script_module( HANDLE, plugins_url( LIBRARY_FILE, __FILE__ ), array(), LIBRARY_VERSION );
}

/**
 * Whether today ( in the time zone of the site ) is the CSS Naked Day from the settings.
 */
function is_naked_day(): bool {
	return (int) current_time( 'n' ) === (int) Settings::get( 'naked_day_month' )
		&& (int) current_time( 'j' ) === (int) Settings::get( 'naked_day_day' );
}

/**
 * Whether the style chosen by the visitor is applied on the server, already in the HTML of the page. Otherwise the
 * script from get_early_choice_script() applies it in the browser.
 */
function is_choice_applied_on_server(): bool {
	static $apply = null;

	if ( null === $apply ) {
		/**
		 * Filters whether the style chosen by the visitor is applied already in the HTML of the page.
		 *
		 * Return false when the HTML of the pages is the same for all visitors ( full page cache, a static copy of the
		 * site ). A short inline script after the style sheets of the plugin then applies the choice in the browser,
		 * before the page is shown.
		 *
		 * @param bool $apply Apply the choice on the server, default from the settings page ( on ).
		 */
		$apply = (bool) apply_filters( 'style_switch_apply_choice_on_server', (bool) Settings::get( 'apply_on_server' ) );
	}

	return $apply;
}

/**
 * Path of the style sheet chosen by the visitor ( NAKED_STYLE_PATH for the page without CSS ), or null when the visitor
 * has not chosen yet, the cookie points to a style sheet this plugin does not offer, the switch is not on the page
 * ( its assets are not enqueued, at least not yet ) or the choice is not applied on the server.
 *
 * The cookie is written by StyleSwitch, e.g. {"https://example.com/…/dark.css":{"disabled":false},…}.
 */
function get_chosen_path(): ?string {
	static $chosen = false;

	// Not cached: the assets of a switch found only while the page is printed are enqueued later, see render_switch().
	if ( ! wp_style_is( PERSISTENT_STYLE_HANDLE ) || ! is_choice_applied_on_server() ) {
		return null;
	}
	if ( false !== $chosen ) {
		return $chosen;
	}
	$chosen = null;

	if ( ! isset( $_COOKIE[ COOKIE_NAME ] ) || ! is_string( $_COOKIE[ COOKIE_NAME ] ) ) {
		return $chosen;
	}
	// The value is JSON: it is decoded, its structure checked and the path is only compared with known URLs below.
	$cookie = json_decode( wp_unslash( $_COOKIE[ COOKIE_NAME ] ), true, 3 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( ! is_array( $cookie ) ) {
		return $chosen;
	}
	foreach ( $cookie as $path => $state ) {
		if ( is_array( $state ) && isset( $state['disabled'] ) && false === $state['disabled'] ) {
			$path = (string) $path;
			if ( NAKED_STYLE_PATH === $path ) {
				// The naked style set automatically for the CSS Naked Day ends with the day ( StyleSwitch then deletes the cookie ).
				$is_over = ! empty( $state['byNakedDay'] ) && ! is_naked_day();
				if ( Settings::get( 'naked_use' ) && ! $is_over ) {
					$chosen = $path;
				}
			} elseif ( in_array( $path, array_column( get_styles(), 'src' ), true ) ) {
				$chosen = $path;
			}
			break;
		}
	}

	return $chosen;
}

/**
 * Applies the style chosen by the visitor to one link element of the plugin, the same way as example-usage.php from
 * StyleSwitch ( and its cookie listener ) does it.
 *
 * @param \WP_HTML_Tag_Processor $processor Processor at the link element.
 * @param string                 $chosen    Path of the chosen style sheet, NAKED_STYLE_PATH for the naked style.
 */
function apply_choice_to_link( \WP_HTML_Tag_Processor $processor, string $chosen ): void {
	$title = $processor->get_attribute( 'title' );
	if ( ! is_string( $title ) || '' === $title ) { // Persistent style sheet, disabled only by the naked style.
		if ( NAKED_STYLE_PATH === $chosen ) {
			$processor->set_attribute( 'disabled', true );
		}
		return;
	}
	if ( $processor->get_attribute( 'href' ) !== $chosen ) {
		$processor->set_attribute( 'disabled', true );
		return;
	}
	// The chosen style sheet: hide the attributes which would stop the browser from using it.
	if ( false !== strpos( (string) $processor->get_attribute( 'rel' ), 'alternate' ) ) {
		$processor->set_attribute( 'rel', 'stylesheet' );
		$processor->set_attribute( 'data-alternate', '' );
	}
	$processor->set_attribute( 'data-title', $title );
	$processor->remove_attribute( 'title' );
	$media = $processor->get_attribute( 'media' );
	if ( is_string( $media ) && '' !== $media ) {
		$processor->set_attribute( 'data-media', $media );
		$processor->remove_attribute( 'media' );
	}
}

/**
 * Inline script which applies the style chosen by the visitor in the browser, before the page is shown. It changes the
 * link elements of the plugin the same way as apply_choice_to_link() does on the server. Used instead of it when the
 * choice is not applied on the server ( is_choice_applied_on_server() ).
 *
 * @return string The script element, empty when the script file cannot be read.
 */
function get_early_choice_script(): string {
	$code = file_get_contents( __DIR__ . '/' . EARLY_CHOICE_SCRIPT ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file of the plugin, inlined into the page.
	if ( ! is_string( $code ) || '' === trim( $code ) ) {
		return '';
	}
	$code = (string) preg_replace( '~^\s*/\*\*.*?\*/~s', '', $code, 1 ); // The leading doc comment of the file is not needed in every page.

	$ids = array( PERSISTENT_STYLE_HANDLE . STYLE_ID_SUFFIX );
	foreach ( array_keys( get_styles() ) as $key ) {
		$ids[] = STYLE_HANDLE_PREFIX . $key . STYLE_ID_SUFFIX;
	}
	$settings = array(
		'cookie'   => COOKIE_NAME,
		'ids'      => $ids,
		'naked'    => (bool) Settings::get( 'naked_use' ),
		'nakedDay' => array(
			'month' => (int) Settings::get( 'naked_day_month' ),
			'day'   => (int) Settings::get( 'naked_day_day' ),
		),
	);

	return wp_get_inline_script_tag( $code, array( 'data-settings' => (string) wp_json_encode( $settings ) ) );
}

/**
 * Adjusts the link elements of style sheets.
 *
 * - Style sheets of the plugin: removes media="all" ( StyleSwitch takes every link with a matching media attribute for
 *   the one preferred by media ) and applies the style chosen by the visitor, so the page is shown in the chosen style
 *   from the first paint. When the choice is not applied on the server, the script from get_early_choice_script()
 *   follows the last of them and applies it in the browser.
 * - Other style sheets: with the naked style chosen every persistent style sheet is disabled, as the cookie listener
 *   does it after the page loads.
 *
 * @param string $tag    The link tag.
 * @param string $handle The style's handle.
 * @return string
 */
function filter_style_tag( $tag, $handle ) {
	$is_own = PERSISTENT_STYLE_HANDLE === $handle || 0 === strpos( (string) $handle, STYLE_HANDLE_PREFIX );
	$chosen = get_chosen_path();

	if ( $is_own || NAKED_STYLE_PATH === $chosen ) {
		$processor = new \WP_HTML_Tag_Processor( (string) $tag );
		while ( $processor->next_tag( 'link' ) ) {
			if ( $is_own ) {
				if ( in_array( $processor->get_attribute( 'media' ), array( 'all', '' ), true ) ) {
					$processor->remove_attribute( 'media' );
				}
				if ( null !== $chosen ) {
					apply_choice_to_link( $processor, $chosen );
				}
			} else {
				$rel   = strtolower( trim( (string) $processor->get_attribute( 'rel' ) ) );
				$title = $processor->get_attribute( 'title' );
				if ( 'stylesheet' === $rel && ( ! is_string( $title ) || '' === $title ) ) {
					$processor->set_attribute( 'disabled', true );
				}
			}
		}
		$tag = $processor->get_updated_html();
	}

	// The switchable style sheets are printed in the order of get_styles(), the script needs all of them before it.
	if ( $is_own && ! is_choice_applied_on_server() && STYLE_HANDLE_PREFIX . array_key_last( get_styles() ) === $handle ) {
		$tag .= get_early_choice_script();
	}

	return $tag;
}
add_filter( 'style_loader_tag', __NAMESPACE__ . '\\filter_style_tag', 10, 2 );

/**
 * Only the settings which differ from the defaults.
 *
 * @param array $settings Settings.
 * @param array $defaults Default settings of the same structure.
 * @return array
 */
function diff_settings( array $settings, array $defaults ): array {
	$diff = array();
	foreach ( $settings as $key => $value ) {
		if ( is_array( $value ) && isset( $defaults[ $key ] ) && is_array( $defaults[ $key ] ) ) {
			$nested = diff_settings( $value, $defaults[ $key ] );
			if ( $nested ) {
				$diff[ $key ] = $nested;
			}
		} elseif ( ! array_key_exists( $key, $defaults ) || $defaults[ $key ] !== $value ) {
			$diff[ $key ] = $value;
		}
	}
	return $diff;
}

/**
 * Settings for StyleSwitch from the settings page and the widget instance ( only the keys which differ from
 * StyleSwitch.DEFAULT_SETTINGS ).
 *
 * @param array $instance Settings of the widget instance.
 * @return array
 */
function get_library_settings( array $instance ): array {
	return diff_settings( get_full_library_settings( $instance ), LIBRARY_DEFAULTS );
}

/**
 * All settings for StyleSwitch which the plugin sets, from the settings page and the widget instance, after the filter
 * style_switch_settings. Also used by the preview of the form controls on the help page.
 *
 * @param array $instance Settings of the widget instance.
 * @return array Of the structure of LIBRARY_DEFAULTS, LIBRARY_DEFAULTS when the filter returns something else.
 */
function get_full_library_settings( array $instance ): array {
	$titles = array_column( get_styles(), 'title' );
	if ( Settings::get( 'reverse_order' ) ) {
		$titles = array_reverse( $titles );
	}
	$caption = Widget::get_title( $instance );
	if ( '' === $caption ) {
		$caption = '' !== Settings::get( 'text_caption' ) ? Settings::get( 'text_caption' ) : __( 'Color scheme', 'style-switch' );
	}
	// The switch shows the name of the current style instead of "on" / "off" ( only two styles can be a switch ).
	$state_off = Settings::get( 'switch_off' );
	$state_on  = Settings::get( 'switch_on' );
	if ( '' === $state_off ) {
		$state_off = 2 === count( $titles ) ? $titles[0] : __( 'off', 'style-switch' );
	}
	if ( '' === $state_on ) {
		$state_on = 2 === count( $titles ) ? $titles[1] : __( 'on', 'style-switch' );
	}

	$settings = array(
		'customElementName'       => CONTAINER_ELEMENT,
		'cookie'                  => array(
			'name'             => COOKIE_NAME,
			'timeBeforeExpire' => (int) Settings::get( 'cookie_days' ) * DAY_IN_SECONDS * 1000,
			'partitioned'      => (bool) Settings::get( 'cookie_partitioned' ),
			'path'             => Settings::get( 'cookie_path' ),
			'sameSite'         => Settings::get( 'cookie_same_site' ),
		),
		'texts'                   => array(
			'caption'           => $caption,
			'nakedStyleCaption' => '' !== Settings::get( 'naked_caption' ) ? Settings::get( 'naked_caption' ) : __( 'Without style (naked HTML)', 'style-switch' ),
			'switch'            => array(
				'caption'               => Settings::get( 'switch_caption' ),
				'title'                 => Settings::get( 'switch_title' ),
				'versusDividerForRadio' => '' !== Settings::get( 'switch_divider' ) ? Settings::get( 'switch_divider' ) : ' / ',
				'stateOnCaption'        => $state_on,
				'stateOffCaption'       => $state_off,
			),
			'select'            => array(
				'caption'                => Settings::get( 'select_caption' ),
				'optGroupLabelForStyles' => Settings::get( 'select_group_styles' ),
				'otpGroupLabelForNaked'  => Settings::get( 'select_group_naked' ), // Sic, the key in StyleSwitch.
			),
			'radioList'         => array(
				'caption' => Settings::get( 'radios_caption' ),
			),
		),
		'nakedStyle'              => array(
			'use'               => (bool) Settings::get( 'naked_use' ),
			'celebrateNakedDay' => array(
				'switchAutomatically' => (bool) Settings::get( 'naked_day_auto' ),
				'monthNumber'         => (int) Settings::get( 'naked_day_month' ) - 1, // StyleSwitch counts months from 0.
				'dayNumber'           => (int) Settings::get( 'naked_day_day' ),
			),
		),
		'resultSnippetAppearance' => array(
			'idPrefix'                           => Settings::get( 'id_prefix' ),
			'outputFormat'                       => Widget::get_format( $instance ),
			'preferredColorSchemeChangeBehavior' => Settings::get( 'color_scheme_change' ),
			'reverseOrder'                       => (bool) Settings::get( 'reverse_order' ),
			'switch'                             => array(
				'useRolesAsTitle'       => (bool) Settings::get( 'switch_roles_title' ),
				'labelClassName'        => Settings::get( 'switch_label_class' ),
				'captionElementName'    => Settings::get( 'switch_caption_element' ),
				'visualSwitchClassName' => Settings::get( 'switch_visual_class' ),
				'stateClassName'        => Settings::get( 'switch_state_class' ),
				'statusElementName'     => Settings::get( 'switch_status_element' ),
			),
			'select'                             => array(
				'useRoleAsOptionTitle' => (bool) Settings::get( 'select_roles_title' ),
				'captionElementName'   => Settings::get( 'select_caption_element' ),
			),
			'radioList'                          => array(
				'captionElementName' => Settings::get( 'radios_caption_element' ),
				'useRoleAsItemTitle' => (bool) Settings::get( 'radios_roles_title' ),
			),
		),
	);

	/**
	 * Filters the settings passed to StyleSwitch, see StyleSwitch.DEFAULT_SETTINGS in assets/js/style-switch.js.
	 *
	 * Do not change cookie.name, the cookie listener and the server side expect the default one.
	 *
	 * @param array $settings Settings merged by StyleSwitch into its default settings.
	 * @param array $instance Settings of the widget instance.
	 */
	$settings = apply_filters( 'style_switch_settings', $settings, $instance );

	return is_array( $settings ) ? $settings : LIBRARY_DEFAULTS;
}

/**
 * Markup of the switch: the settings for StyleSwitch and the element StyleSwitch fills with the form control. Shared by
 * the widget, the block and the shortcode.
 *
 * StyleSwitch reads one set of settings and fills only the first container on a page, so only the first switch on
 * a page is output. Enqueues the assets when they are not enqueued yet ( the switch was not known before the page
 * was printed, see enqueue_assets() ).
 *
 * @param array $instance Title and format: a widget instance, or the same from the block or the shortcode.
 * @return string Empty when there is nothing to switch between or a switch is already on the page.
 */
function render_switch( array $instance ): string {
	if ( did_action( RENDERED_ACTION ) || count( get_styles() ) < 2 ) {
		return '';
	}

	if ( ! wp_style_is( PERSISTENT_STYLE_HANDLE ) ) {
		enqueue_switch_assets();
	}
	if ( FORMAT_SWITCH === Widget::get_format( $instance ) ) {
		enqueue_switch_style();
	}

	$html = wp_get_inline_script_tag(
		(string) wp_json_encode( get_library_settings( $instance ) ),
		array(
			'type' => 'application/json',
			'id'   => SETTINGS_ELEMENT_ID,
		)
	) . '<' . CONTAINER_ELEMENT . '></' . CONTAINER_ELEMENT . '>';

	/**
	 * Fires when the switch is output. Only the first switch on a page is output, the widgets, blocks and shortcodes
	 * after it output nothing.
	 *
	 * @param array $instance Title and format of the switch.
	 */
	do_action( RENDERED_ACTION, $instance );

	return $html;
}

/**
 * Registers the widget.
 */
function register_widgets(): void {
	register_widget( Widget::class );
}
add_action( 'widgets_init', __NAMESPACE__ . '\\register_widgets' );

/**
 * Suggests a paragraph about the cookie for the privacy policy of the site.
 */
function add_privacy_policy_content(): void {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}
	$content = sprintf(
		/* translators: %s: name of the cookie */
		__( 'When you choose a color scheme of this site, your choice is saved in the cookie "%s" in your browser, so that the site is shown in the same color scheme on your next visit. The cookie contains only the addresses of the style sheets of this site and whether each of them is turned on. It is not used to identify or track you.', 'style-switch' ),
		COOKIE_NAME
	);
	wp_add_privacy_policy_content( 'StyleSwitch', wp_kses_post( wpautop( $content, false ) ) );
}
add_action( 'admin_init', __NAMESPACE__ . '\\add_privacy_policy_content' );
