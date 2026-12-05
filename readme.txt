=== StyleSwitch ===
Contributors: iiic
Tags: dark mode, color scheme, style switcher, alternate stylesheet, widget
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later OR CC-BY-SA-4.0
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

A block, widget and shortcode for switching the site between a light and a dark color scheme. Follows the operating system until visitors choose.

== Description ==

StyleSwitch adds a switch ( or a drop-down list, or radio buttons ) for the color scheme of the site: a block for the header or footer of a block theme and for the content, a widget for classic themes, and the shortcode `[style_switch]` for anywhere else.

* Without a choice the site follows the color scheme of the operating system ( `prefers-color-scheme` ).
* The visitor's choice is stored in a cookie and used on every page and on the next visit.
* The style changes at once, without reloading the page, also in other open tabs.
* The chosen style is applied already in the HTML from the server, so the page does not flash in the default style. With a full page cache or on a static copy of the site a short inline script applies it before the page is shown.
* It uses the browser's native alternate style sheets, so Firefox users can also switch in View → Page Style.
* Settings → StyleSwitch offers the settings of the StyleSwitch library: the default style, names of the styles, all texts, the cookie, the page without CSS ( also automatically for the CSS Naked Day ) and the markup of the form control.
* A help page for beginners ( the link "Help" at the plugin on the Plugins screen ): how to put the switch on the site step by step, what each setting means, troubleshooting, a preview of the form controls with your texts and the status of your site – where the switch is, whether the colors of your theme switch, whether the site runs on HTTPS, whether a page cache needs a different setting.
* Translated into Czech, the language follows the language of WordPress ( of the site, in the administration of the user ).
* No external requests, no tracking, no dependencies.

The plugin is a WordPress wrapper of the [StyleSwitch](https://github.com/iiic/StyleSwitch-wordpress) library ( version 1.4.2, bundled without changes ).

= What changes on the page =

The default style sheets of the plugin set only the CSS property `color-scheme` of the page ( `light` or `dark` ). Your theme decides what the colors are:

* Themes which define their colors with the CSS function `light-dark()`, for example `--color-background: light-dark(#ffffff, #1b1b1b);`, switch completely.
* Themes which use system colors ( `Canvas`, `CanvasText` ) or leave the colors to the browser switch too.
* For other themes the browser switches only its own parts ( form controls, scroll bars ). Such a theme can offer its own style sheets with the filter `style_switch_styles` ( see below ).

= For theme developers =

Filter `style_switch_styles` – the style sheets to switch between, in the order they are offered:

`add_filter( 'style_switch_styles', function ( $styles ) {
	$styles['dark']['src'] = get_theme_file_uri( 'css/dark.css' );
	$styles['dark']['title'] = 'Night';
	return $styles;
} );`

Each style sheet has `title`, `src` ( keep the URL stable, it is stored in the cookie ), an optional `media` query ( the style is used automatically while it matches, by default `(prefers-color-scheme: dark)` for the dark style ) and `default` ( the style used when nothing else applies ). More than two styles are offered in a drop-down list or as radio buttons. The filter gets the styles already adjusted by the settings page and can override them.

Filter `style_switch_settings` – settings for the StyleSwitch library built from the settings page and the widget, block or shortcode, see `StyleSwitch.DEFAULT_SETTINGS` in `assets/js/style-switch.js`. Only the settings which differ from the defaults of the library are written into the page.

Filter `style_switch_apply_choice_on_server` – whether the choice of the visitor is applied already in the HTML, default from the settings page. Return false when the HTML is the same for all visitors ( for example while generating a static copy of the site ), a short inline script after the style sheets of the plugin then applies the choice in the browser.

Action `style_switch_rendered` – fires when the switch is output, with its title and format. Only the first switch on a page is output.

A block theme can put the block into its templates and template parts as `<!-- wp:style-switch/switch /-->`, a classic theme can print the switch with `do_shortcode( '[style_switch]' )`.

== Installation ==

1. Install and activate the plugin.
2. Put the switch on the site:
	* Block themes: in Appearance → Editor open the header or the footer template part and add the block "StyleSwitch – light / dark".
	* Classic themes: in Appearance → Widgets add the block "StyleSwitch – light / dark" to a widget area ( on the classic widget screen it is a widget of the same name ).
	* Anywhere else: add the block to the content of a page, or write the shortcode `[style_switch]`.
3. Optionally set the title and the form control ( switch, drop-down list or radio buttons ) in the block or the widget. The shortcode has the same as attributes: `[style_switch title="Dark mode" format="select"]`, format is `switch` ( default ), `select` or `radios`.
4. Optionally adjust the other settings in Settings → StyleSwitch ( also the link "Settings" at the plugin on the Plugins screen ).

The link "Help" at the plugin on the Plugins screen opens a step by step guide with the status of your site.

== Frequently Asked Questions ==

= The switch changes nothing on my site =

The theme sets its colors without `light-dark()`. See "What changes on the page" above – the theme can define its colors with `light-dark()`, or offer its own style sheets with the filter `style_switch_styles`.

= Why is the switch not shown? =

The form control is built by JavaScript with the Cookie Store API. Browsers offer it only on secure pages: the site has to run on HTTPS ( addresses of your own computer such as `localhost` are an exception ). The browser has to be current: Chrome and Edge 87+, Firefox 140+, Safari 18.4+. Only one switch is shown on a page – widget, block and shortcode together.

= Does it work with block themes? =

Yes, with the block. Put it into the header or the footer template part in Appearance → Editor. The widget is for classic themes with widget areas, the shortcode for places where blocks cannot be used.

= Does the plugin set cookies? =

Only when the visitor chooses a color scheme: the cookie `stylesheets` with the addresses of the style sheets of the site and whether each of them is turned on, for one year by default ( Settings → StyleSwitch → Cookie ). It is a functional cookie, it does not identify or track the visitor. The plugin suggests a paragraph for your privacy policy ( Settings → Privacy ).

= Does it work with page caching? =

Yes. With a full page cache turn off "Apply the choice of the visitor already in the HTML of the page" in Settings → StyleSwitch, otherwise one visitor's choice could be cached in the HTML for others. A short inline script after the style sheets of the plugin then applies the choice before the page is shown, so the page does not flash in the default style either.

= Does it work on a static copy of the site? =

Yes, with two conditions. Return false from the filter `style_switch_apply_choice_on_server` while the copy is generated. Keep the addresses of the plugin's style sheets the same on every page: absolute, or from the root of the site. StyleSwitch stores them in the cookie exactly as they are written in the page, so addresses relative to the page ( `../wp-content/…` ) would make the choice work only on pages in the same folder.

= How do I translate the plugin? =

On [translate.wordpress.org](https://translate.wordpress.org/), translations from there are installed automatically and take precedence. The plugin also bundles translations in the folder `languages` ( Czech ), `languages/style-switch.pot` is the template for new ones.

= Why are some settings of StyleSwitch missing? =

The plugin depends on a few of them ( the id of the settings element, the container element, the cookie name and others ). The settings page lists them with the reason at the bottom.

== Screenshots ==

1. Settings → StyleSwitch: the style before the visitor chooses, names of the styles, the behavior and the cookie.
2. The widget on a site whose theme defines its colors with `light-dark()`: the light style, and the dark style after a click on the switch.

== Changelog ==

= 1.0.0 =
* First version, StyleSwitch library 1.4.2: block, widget and shortcode, settings page, help page for beginners with the status of the site, the choice applied on the server ( or by an inline script when the HTML is cached ), Czech translation.

== License ==

The plugin is dual-licensed: GPL-2.0-or-later OR CC-BY-SA-4.0. You may use, modify and distribute it under the terms of either of the two licenses. See `license.txt`, full texts are in the folder `licenses`.

== Credits ==

The bundled files `assets/js/style-switch.js` ( `style-switch.mjs` in the library, here with the extension `.js`, which every server sends as JavaScript ) and `assets/js/style-switch-cookie-listener-example.js` are the [StyleSwitch](https://github.com/iiic/StyleSwitch-wordpress) library 1.4.2 by ic, the author of this plugin, bundled without changes. The library is published under CC BY-SA 4.0. The copies in this plugin are also licensed under the GPL version 2 or later, like the rest of the plugin. `assets/css/switch.css` is adapted from `example-css/switch.css` of the same library.
