'use strict';

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );

// What BlockRegistrar::editorConfig() sends, with a network of an add-on.
const icons = { facebook: { square: 'facebook.svg' }, pixelfed: { square: 'pixelfed.svg' } };
const editorData = {
	apiVersion: 3,
	networks: [ { id: 'facebook', label: 'Facebook' }, { id: 'pixelfed', label: 'Pixelfed' } ],
	iconsetAssets: { default: { types: [ 'square' ], icons } },
	buttonStyle: { labels: 'show' },
	profileLinks: { facebook: 'https://example.com/' },
};

// Runs a built block script and returns the name and the text of each button in the preview.
function preview( script, attributes ) {
	let edit;
	const window = {
		hssbShareBlock: editorData,
		hssbSocialLinksBlock: editorData,
		hssbShareQuoteBlock: editorData,
		wp: {
			blocks: { registerBlockType: ( name, settings ) => ( { edit } = settings ) },
			element: {
				Fragment: 'fragment',
				createElement: ( type, props, ...children ) =>
					typeof type === 'function' ? type( props ) : { type, props, children },
				useState: ( value ) => [ value ],
			},
			blockEditor: { InspectorControls: 'aside', PlainText: 'textarea', useBlockProps: ( props ) => props },
			components: new Proxy( {}, { get: ( target, name ) => name } ),
			i18n: { __: ( text ) => text, sprintf: ( text, ...words ) => text.replace( /%(\d\$)?s/g, () => words.shift() ) },
		},
	};
	vm.runInNewContext( fs.readFileSync( path.join( __dirname, '../build', `${ script }.js` ), 'utf8' ), { window } );

	const buttons = [];
	( function visit( node ) {
		if ( Array.isArray( node ) ) {
			node.forEach( visit );
		} else if ( node?.type === 'a' ) {
			const [ label ] = node.children;
			buttons.push( [ node.props[ 'aria-label' ], label ? label.children[ 0 ] : '' ] );
		} else if ( node?.type ) {
			visit( node.children );
		}
	} )( edit( { attributes: { iconset: 'default', ...attributes }, setAttributes() {} } ) );
	return buttons;
}

const shares = [ [ 'Facebook', 'Facebook' ], [ 'Pixelfed', 'Pixelfed' ] ];
const selected = { icons: [ 'facebook', 'pixelfed' ] };
const profiles = [ [ 'Facebook profile', '' ] ];
assert.deepEqual( preview( 'social-share', selected ), [ ...shares, ...profiles ] );
assert.deepEqual( preview( 'share-quote', selected ), shares );
assert.deepEqual( preview( 'social-links', { profile_links_mode: 'inherit' } ), profiles );
console.log( 'Block preview smoke passed: names of the plugin and of an add-on in all three blocks.' );
