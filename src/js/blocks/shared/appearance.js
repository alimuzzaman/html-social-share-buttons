import { IconLink, iconColors } from '../../icon-colors';
import { ownEntries } from '../../own-entries';
import { networkLabels } from './block-data';

/**
 * The choices of one block over the plugin settings. Any other word keeps the
 * setting, as in ButtonStyle::with().
 *
 * @param {Object} localized  Editor data.
 * @param {Object} attributes Block attributes.
 * @return {Object} Size, color, the site's own color, labels and alignment.
 */
function styleOf( localized, attributes ) {
	const style = Object.assign( {}, localized.buttonStyle );
	Object.keys( localized.styleFields ).forEach( ( name ) => {
		const words = Object.keys( localized.styleFields[ name ].options );
		if ( attributes[ name ] !== 'inherit' && words.includes( attributes[ name ] ) ) {
			style[ name ] = attributes[ name ];
		}
	} );
	return style;
}

/**
 * The icon set, shape and icons that a block shows. An unknown icon set shows
 * the default one, as on the public page.
 *
 * @param {Object} localized  Editor data.
 * @param {Object} attributes Block attributes.
 * @return {Object} Identifier, icons, icons that only a profile link has, whether other colors can
 *                  replace those of the icons, supported types and shape.
 */
export function activeIconSet( localized, attributes ) {
	const requested =
		attributes.iconset === 'inherit' ? localized.inheritedIconset : attributes.iconset;
	const id = localized.iconsetAssets[ requested ] ? requested : 'default';
	const { types = [], icons, profileIcons, paintable } = localized.iconsetAssets[ id ] || {};
	const supportedTypes = types.length ? types : [ 'square' ];

	return {
		id,
		icons: ownEntries( icons ),
		profileIcons: ownEntries( profileIcons ),
		paintable,
		supportedTypes,
		shape: supportedTypes.includes( attributes.iconset_type )
			? attributes.iconset_type
			: supportedTypes[ 0 ],
	};
}

/**
 * Whether the icon set of a block has an icon for the profile link of a network.
 * Without one the public page leaves the link out.
 *
 * @param {Object} localized  Editor data.
 * @param {Object} attributes Block attributes.
 * @param {string} networkId  Network.
 * @return {boolean} True with an icon.
 */
export function hasProfileIcon( localized, attributes, networkId ) {
	const { icons, profileIcons, shape } = activeIconSet( localized, attributes );
	const icon = icons[ networkId ] || profileIcons[ networkId ];
	return !! ( icon && icon[ shape ] );
}

/**
 * The class that a row of buttons and its heading share.
 *
 * @param {Object} localized  Editor data.
 * @param {Object} attributes Block attributes.
 * @return {string|undefined} Class name, or nothing when the theme decides.
 */
function alignmentClass( localized, attributes ) {
	const { alignment } = styleOf( localized, attributes );
	return alignment === 'default' ? undefined : 'hssb-align--' + alignment;
}

/**
 * The title above the buttons, with the element and classes of HtmlRenderer.
 *
 * @param {Object} localized  Editor data.
 * @param {Object} attributes Block attributes.
 * @return {Object|null} Element, or nothing without a title.
 */
export function heading( localized, attributes ) {
	const { title } = attributes;
	return typeof title === 'string' && title.trim()
		? window.wp.element.createElement(
				localized.headingTag,
				{
					key: 'title',
					className: [ 'hssb-heading', alignmentClass( localized, attributes ) ]
						.filter( Boolean )
						.join( ' ' ),
				},
				title
		  )
		: null;
}

/**
 * The buttons with the elements and classes of HtmlRenderer, so the stylesheets
 * of the public page draw them.
 *
 * @param {Object}   localized  Editor data.
 * @param {Object}   attributes Block attributes.
 * @param {string[]} shares     Networks with a share button.
 * @param {string[]} profiles   Networks with a profile link.
 * @return {Object} Element.
 */
export function buttonRow( localized, attributes, shares, profiles = [] ) {
	const { createElement: el, Fragment } = window.wp.element;
	const { __, sprintf } = window.wp.i18n;
	const { id: iconSetId, icons, profileIcons, paintable, shape } = activeIconSet( localized, attributes );
	const style = styleOf( localized, attributes );
	const colors = paintable ? iconColors( style.color, style.ownColor ) : null;
	const labels = networkLabels( localized );
	const profileLabels = ownEntries( {
		mail: __( 'Contact email', 'html-social-share-buttons' ),
		rss: __( 'RSS feed', 'html-social-share-buttons' ),
	} );
	const button = ( id, icon, props, name ) =>
		el(
			Fragment,
			{ key: id },
			el(
				IconLink,
				{ role: 'img', icon: icon[ shape ], colors, ...props },
				name && el( 'span', { className: 'hssb-label' }, name )
			),
			// The public page has a line break here. It is a gap between the buttons.
			'\n'
		);
	const shownShares = shares.filter( ( id ) => icons[ id ] && icons[ id ][ shape ] );
	const shownProfiles = profiles.filter( ( id ) => hasProfileIcon( localized, attributes, id ) );

	return el(
		'div',
		{
			key: 'buttons',
			className: [
				'zmshbt in_block',
				iconSetId,
				shape,
				localized.buttonAppearance !== 'legacy' && 'hssb-appearance--' + localized.buttonAppearance,
				style.size !== 'default' && 'hssb-size--' + style.size,
				style.color !== 'brand' && 'hssb-color--' + style.color,
				style.labels === 'show' && 'hssb-labels',
				alignmentClass( localized, attributes ),
			]
				.filter( Boolean )
				.join( ' ' ),
		},
		shownShares.map( ( id ) =>
			button(
				id,
				icons[ id ],
				{ 'aria-label': labels[ id ] },
				// The browser script gives Native share this name.
				style.labels === 'show' &&
					( id === 'native' ? __( 'Share…', 'html-social-share-buttons' ) : labels[ id ] )
			)
		),
		shownShares.length > 0 &&
			shownProfiles.length > 0 &&
			el(
				Fragment,
				{},
				el( 'span', { className: 'zmshbt-profile-separator', 'aria-hidden': true } ),
				'\n'
			),
		shownProfiles.map( ( id ) =>
			button( id, icons[ id ] || profileIcons[ id ], {
				className: 'zmshbt-profile-link',
				'aria-label':
					profileLabels[ id ] ||
					sprintf(
						/* translators: %s is the social network name. */
						__( '%s profile', 'html-social-share-buttons' ),
						labels[ id ]
					),
			} )
		)
	);
}

/**
 * Size, color, names and alignment of one block. BuilderLabels::styleFields()
 * holds the words. A block without one of the attributes has no field for it.
 *
 * @param {Object} localized Editor data.
 * @param {Object} props     Properties of the block's edit function.
 * @return {Object} Element.
 */
export function stylePanel( localized, props ) {
	const el = window.wp.element.createElement;
	const { PanelBody, SelectControl } = window.wp.components;
	const { __ } = window.wp.i18n;

	return el(
		PanelBody,
		{
			key: 'appearance',
			title: __( 'Appearance', 'html-social-share-buttons' ),
			initialOpen: false,
		},
		Object.keys( localized.styleFields )
			.filter( ( name ) => name in props.attributes )
			.map( ( name ) => {
				const { label, options } = localized.styleFields[ name ];
				return el( SelectControl, {
					key: name,
					label,
					value: props.attributes[ name ],
					options: Object.keys( options ).map( ( value ) => ( {
						label: options[ value ],
						value,
					} ) ),
					onChange: ( value ) => props.setAttributes( { [ name ]: value } ),
				} );
			} )
	);
}
