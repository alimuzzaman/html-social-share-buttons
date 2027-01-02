import { ownEntries } from '../../own-entries';

/**
 * Read editor data supplied by the server registration without requiring
 * browser APIs that are newer than the WordPress 5.3 support floor.
 *
 * @param {string} globalName Localized data object name.
 * @return {Object} Editor data.
 */
export function editorData( globalName ) {
	const localized = window[ globalName ] || {};

	return {
		apiVersion: Number( localized.apiVersion ) || 1,
		networks: localized.networks || [],
		profileNetworks: localized.profileNetworks || [],
		iconsets: localized.iconsets || {},
		legacyIconsets: localized.legacyIconsets || {},
		iconsetAssets: localized.iconsetAssets || {},
		inheritedIconset: localized.inheritedIconset || 'bootstrap-solid',
		headingTag: localized.headingTag || 'h3',
		buttonAppearance: [ 'minimal', 'framed', 'soft-shadow' ].indexOf( localized.buttonAppearance ) === -1
			? 'legacy'
			: localized.buttonAppearance,
		buttonStyle: Object.assign(
			{ size: 'default', color: 'brand', ownColor: '#1d2327', labels: 'hide', alignment: 'default' },
			localized.buttonStyle
		),
		styleFields: localized.styleFields || {},
		profileLinks: ownEntries( localized.profileLinks ),
	};
}

/**
 * The names of all networks, with those that an add-on registers.
 *
 * @param {Object} localized Editor data.
 * @return {Object} Names by network ID.
 */
export function networkLabels( localized ) {
	const labels = {};
	localized.networks.concat( localized.profileNetworks ).forEach( ( { id, label } ) => {
		labels[ id ] = label;
	} );
	return labels;
}
