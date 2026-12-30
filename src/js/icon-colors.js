/*
 * The colors of the previews. IconColors.php paints the public page by the same rule, and both
 * have to give what tests/fixtures/icon-colors.json holds.
 */
const LIGHT = '#ffffff';
const DARK = '#1d2327';

/* SVG files by their address, and the requests for them. */
const files = {};
const requests = {};

/**
 * A typed color. The `#` can be missing.
 *
 * @param {string} text Text.
 * @return {string} Hex code with six digits, or an empty string for any other text.
 */
export function hexCode( text ) {
	const code = text.trim().toLowerCase().replace( /^#/, '' );
	if ( /^[0-9a-f]{3}$/.test( code ) ) {
		return '#' + code.replace( /./g, '$&$&' );
	}
	return /^[0-9a-f]{6}$/.test( code ) ? '#' + code : '';
}

function channels( color ) {
	return [ 1, 3, 5 ].map( ( start ) => parseInt( color.slice( start, start + 2 ), 16 ) );
}

function luminance( color ) {
	const [ red, green, blue ] = channels( color ).map( ( channel ) => {
		const share = channel / 255;
		return share > 0.04045 ? Math.pow( ( share + 0.055 ) / 1.055, 2.4 ) : share / 12.92;
	} );
	return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

/**
 * What a color choice paints the icons with, as in ButtonStyle::iconColors().
 *
 * @param {string} choice   Color choice of a block or of the settings.
 * @param {string} ownColor The one color of the site.
 * @return {Object|null} Ground and mark, or nothing for icons in the colors of their brands.
 */
export function iconColors( choice, ownColor ) {
	if ( choice === 'own' ) {
		return { ground: ownColor, mark: 1.05 / ( luminance( ownColor ) + 0.05 ) >= 3 ? LIGHT : DARK };
	}
	return choice === 'white' ? { ground: LIGHT, mark: DARK } : null;
}

/**
 * @param {string} svg    Text of an SVG file.
 * @param {Object} colors Ground and mark.
 * @return {string} The same file in these colors.
 */
export function paint( svg, colors ) {
	const { ground, mark } = colors;
	const shade =
		'#' +
		channels( ground )
			.map( ( channel ) => ( '0' + Math.round( channel * 0.75 ).toString( 16 ) ).slice( -2 ) )
			.join( '' );
	let brand = '';
	return svg.replace( /#(?:[0-9a-f]{6}|fff)\b/gi, ( code ) => {
		if ( code.toLowerCase() === '#fff' ) {
			return mark;
		}
		brand = brand || code;
		return brand === code ? ground : shade;
	} );
}

function load( file ) {
	if ( ! requests[ file ] ) {
		requests[ file ] = window
			.fetch( file )
			.then( ( response ) => ( response.ok ? response.text() : '' ) )
			.then( ( text ) => {
				files[ file ] = text;
			} )
			.catch( () => {} );
	}
	return requests[ file ];
}

/**
 * A link that shows an icon, in other colors when `colors` is set. The preview has only the
 * address of the icon, so it reads the file. Until then, and when that fails, the icon keeps
 * the colors of its brand.
 *
 * @param {Object} props Address of the icon, its colors, and the properties of the link.
 * @return {Object} Element.
 */
export function IconLink( props ) {
	const { createElement, useEffect, useState } = window.wp.element;
	const { icon, colors, children, ...link } = props;
	// An icon that is a PNG file has an SVG file of the same name beside it.
	const file = colors ? icon.replace( /\.png$/, '.svg' ) : '';
	// The value does not matter. A new one makes the element look at `files` again.
	const setLoaded = useState( '' )[ 1 ];
	useEffect( () => {
		let shown = true;
		if ( file && ! files[ file ] ) {
			load( file ).then( () => shown && setLoaded( file ) );
		}
		return () => {
			shown = false;
		};
	}, [ file, setLoaded ] );

	return createElement(
		'a',
		{
			...link,
			style: {
				backgroundImage:
					'url("' +
					( files[ file ] ? 'data:image/svg+xml,' + encodeURIComponent( paint( files[ file ], colors ) ) : icon ) +
					'")',
			},
		},
		children
	);
}
