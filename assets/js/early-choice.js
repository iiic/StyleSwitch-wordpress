/**
 * StyleSwitch for WordPress – applies the style chosen by the visitor before the page is shown, in the browser.
 *
 * Used when the server does not apply the choice, because the HTML of the page is the same for all visitors ( full
 * page cache, a static copy of the site ). The plugin prints it inline right after its link elements, see
 * get_early_choice_script() in style-switch.php. It changes them the same way as the server does
 * ( apply_choice_to_link() ), the cookie listener of StyleSwitch takes over after the page loads.
 *
 * Settings: JSON in the attribute data-settings of this script element.
 * - cookie   Name of the cookie with the visitor's choice.
 * - ids      Ids of the link elements of the plugin, the default ( persistent ) style sheet first.
 * - naked    Whether the page without CSS can be chosen.
 * - nakedDay Month ( 1–12 ) and day of the CSS Naked Day.
 */
( () => {
	const script = document.currentScript;
	let settings;
	try {
		settings = JSON.parse( script ? script.dataset.settings : '' );
	} catch {
		return;
	}

	const prefix = settings.cookie + '=';
	const pair = document.cookie.split( ';' ).map( ( part ) => part.trim() ).find( ( part ) => part.startsWith( prefix ) );
	if ( !pair ) {
		return;
	}
	let cookie;
	try {
		cookie = JSON.parse( pair.slice( prefix.length ) ); // written by StyleSwitch, e.g. {"/…/dark.css":{"disabled":false},…}
	} catch {
		return;
	}
	if ( !cookie || typeof cookie !== 'object' ) {
		return;
	}

	// The first enabled style sheet is the chosen one, '' is the page without CSS.
	let chosen = null;
	for ( const [ path, state ] of Object.entries( cookie ) ) {
		if ( state && state.disabled === false ) {
			if ( path !== '' ) {
				chosen = path;
			} else if ( settings.naked ) {
				// The page without CSS set automatically for the CSS Naked Day ends with the day ( as in StyleSwitch ).
				const today = new Date();
				const isNakedDay = today.getMonth() + 1 === settings.nakedDay.month && today.getDate() === settings.nakedDay.day;
				if ( !state.byNakedDay || isNakedDay ) {
					chosen = path;
				}
			}
			break;
		}
	}
	if ( chosen === null ) {
		return;
	}

	const links = settings.ids.map( ( id ) => document.getElementById( id ) ).filter( ( link ) => link instanceof HTMLLinkElement );
	if ( chosen !== '' && !links.some( ( link ) => link.getAttribute( 'title' ) && link.getAttribute( 'href' ) === chosen ) ) {
		return; // a style sheet the site does not offer ( any more )
	}
	for ( const link of links ) {
		const title = link.getAttribute( 'title' );
		if ( !title ) { // the default ( persistent ) style sheet, turned off only by the page without CSS
			if ( chosen === '' ) {
				link.setAttribute( 'disabled', '' );
			}
			continue;
		}
		if ( link.getAttribute( 'href' ) !== chosen ) {
			link.setAttribute( 'disabled', '' );
			continue;
		}
		// The chosen style sheet: hide the attributes which would stop the browser from using it.
		if ( link.relList.contains( 'alternate' ) ) {
			link.rel = 'stylesheet';
			link.setAttribute( 'data-alternate', '' );
		}
		link.setAttribute( 'data-title', title );
		link.removeAttribute( 'title' );
		const media = link.getAttribute( 'media' );
		if ( media ) {
			link.setAttribute( 'data-media', media );
			link.removeAttribute( 'media' );
		}
	}
	if ( chosen === '' ) { // the page without CSS: also the other style sheets loaded so far, the cookie listener does the rest
		for ( const link of document.querySelectorAll( 'link[rel=stylesheet]:not([title])' ) ) {
			link.setAttribute( 'disabled', '' );
		}
	}
} )();
