'use strict';

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );

// What BlockRegistrar::editorConfig() sends, with a network of an add-on, networks that are
// only profile links, and some without an icon. JavaScript finds "at" on every array and
// "constructor" on every object. The constructor has a property called "name".
const icons = { facebook: { square: 'facebook.svg' }, pixelfed: { square: 'pixelfed.svg' } };
const profileIcons = { youtube: { square: 'youtube.svg' }, rss: { square: 'rss.svg' } };
const shareNetworks = [ { id: 'facebook', label: 'Facebook' }, { id: 'pixelfed', label: 'Pixelfed' } ];
const editorData = {
	apiVersion: 3,
	networks: shareNetworks,
	profileNetworks: [
		...shareNetworks,
		{ id: 'youtube', label: 'YouTube' },
		{ id: 'github', label: 'GitHub' },
		{ id: 'rss', label: 'RSS' },
		{ id: 'at', label: 'At' },
		{ id: 'constructor', label: 'Builders' },
	],
	iconsetAssets: {
		default: { types: [ 'square' ], icons, profileIcons },
		// An empty list comes from PHP as an array.
		older: { types: [ 'square' ], icons: { pixelfed: icons.pixelfed }, profileIcons: [] },
		follow: { types: [ 'square' ], icons: [], profileIcons },
		named: { types: [ 'name' ], icons: { facebook: { name: 'facebook.svg' } }, profileIcons: {} },
		built: { types: [ 'square' ], icons: { constructor: { square: 'builders.svg' } }, profileIcons: {} },
	},
	buttonStyle: { labels: 'show' },
	styleFields: {
		size: { options: { inherit: '', default: '', large: '' } },
		color: { options: { inherit: '', brand: '', mono: '' } },
		labels: { options: { inherit: '', hide: '', show: '' } },
		alignment: { options: { inherit: '', default: '', center: '' } },
	},
	profileLinks: {
		facebook: 'https://example.com/',
		youtube: 'https://example.com/channel',
		github: 'https://example.com/code',
		rss: 'https://example.com/feed/',
	},
};

// Runs a built block script and returns the name and the text of each button in the
// preview, the classes of their row and of the title, whether the row has a divider, the
// arrows of the sidebar by their name, what the arrows change and announce, the label, the
// help and the value of each address field, and the message of a block without buttons.
function preview( script, attributes ) {
	let edit;
	const changes = [];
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
				useState: ( value ) => [ value, ( message ) => changes.push( message ) ],
			},
			blockEditor: { InspectorControls: 'aside', PlainText: 'textarea', useBlockProps: ( props ) => props },
			components: new Proxy( {}, { get: ( target, name ) => name } ),
			i18n: { __: ( text ) => text, sprintf: ( text, ...words ) => text.replace( /%(\d\$)?s/g, () => words.shift() ) },
		},
	};
	vm.runInNewContext( fs.readFileSync( path.join( __dirname, '../build', `${ script }.js` ), 'utf8' ), { window } );

	const buttons = [];
	const classes = [];
	const arrows = {};
	const fields = {};
	const values = [];
	let divider = false;
	let message = '';
	( function visit( node ) {
		if ( Array.isArray( node ) ) {
			node.forEach( visit );
		} else if ( node?.type === 'a' ) {
			const [ label ] = node.children;
			buttons.push( [ node.props[ 'aria-label' ], label ? label.children[ 0 ] : '' ] );
		} else if ( node?.type === 'button' ) {
			arrows[ node.props[ 'aria-label' ] ] = node.props.onClick;
		} else if ( node?.props?.type === 'url' ) {
			fields[ node.props.label ] = node.props.help;
			values.push( node.props.value );
		} else if ( node?.props?.key === 'empty' ) {
			[ message ] = node.children;
		} else if ( node?.type ) {
			divider = divider || node.props?.className === 'zmshbt-profile-separator';
			if ( node.type === 'h3' || node.props?.key === 'buttons' ) {
				classes.push( node.props.className );
			}
			visit( node.children );
		}
	} )(
		edit( {
			attributes: { iconset: 'default', ...attributes },
			setAttributes: ( change ) => changes.push( [ ...change.icons ] ),
		} )
	);
	return { buttons, classes, divider, arrows, changes, fields, values, message };
}

const shares = [ [ 'Facebook', 'Facebook' ], [ 'Pixelfed', 'Pixelfed' ] ];
const selected = { icons: [ 'facebook', 'pixelfed' ] };
const profiles = [ [ 'Facebook profile', '' ], [ 'YouTube profile', '' ], [ 'RSS feed', '' ] ];
const links = { title: 'Follow us', profile_links_mode: 'inherit' };
assert.deepEqual( preview( 'social-share', selected ).buttons, [ ...shares, ...profiles ] );
assert.deepEqual( preview( 'share-quote', selected ).buttons, shares );
assert.deepEqual( preview( 'social-links', links ).buttons, profiles );

// A network without a share address is never a share button, also not in a block written by hand.
const byHand = { icons: [ 'facebook', 'youtube' ], profile_links_mode: 'none' };
assert.deepEqual( preview( 'social-share', byHand ).buttons, [ shares[ 0 ] ] );
assert.deepEqual( preview( 'share-quote', byHand ).buttons, [ shares[ 0 ] ] );

const noIcon = 'The chosen icon set has no icon for this network, so the link does not show.';
assert.deepEqual( preview( 'social-links', links ).fields, {} );
assert.deepEqual( preview( 'social-links', { ...links, profile_links_mode: 'custom' } ).fields, {
	'Facebook profile URL': undefined,
	'Pixelfed profile URL': undefined,
	'YouTube profile URL': undefined,
	'GitHub profile URL': noIcon,
	'RSS feed URL': undefined,
	'At profile URL': noIcon,
	'Builders profile URL': noIcon,
} );

// The preview leaves out what the page leaves out: a link without an icon in the chosen
// set, the divider beside it, and a row with nothing in it.
const older = { iconset: 'older' };
assert.equal( preview( 'social-share', selected ).divider, true );
assert.equal( preview( 'social-share', byHand ).divider, false );
const alone = preview( 'social-share', { ...selected, ...older } );
assert.deepEqual( [ alone.buttons, alone.divider ], [ [ shares[ 1 ] ], false ] );
const follow = preview( 'social-share', { ...selected, iconset: 'follow' } );
assert.deepEqual( [ follow.buttons, follow.divider ], [ profiles.slice( 1 ), false ] );
const empty = preview( 'social-links', { ...links, ...older } );
assert.deepEqual( [ empty.buttons, empty.classes ], [ [], [ undefined ] ] );
assert.equal( empty.message, 'The chosen icon set has no icons for your profile links.' );
for ( const mode of [ 'custom', 'none' ] ) {
	const { message } = preview( 'social-links', { ...links, profile_links_mode: mode } );
	assert.equal( message, 'Add profile links in the plugin settings or choose custom links.' );
}
assert.deepEqual( preview( 'social-links', { ...links, ...older, profile_links_mode: 'custom' } ).fields, {
	'Facebook profile URL': noIcon,
	'Pixelfed profile URL': undefined,
	'YouTube profile URL': noIcon,
	'GitHub profile URL': noIcon,
	'RSS feed URL': noIcon,
	'At profile URL': noIcon,
	'Builders profile URL': noIcon,
} );
const builders = { profile_links_mode: 'custom', profile_links: { constructor: 'https://example.com/builders' } };
const named = preview( 'social-links', { ...links, ...builders, iconset: 'named', iconset_type: 'name' } );
assert.deepEqual( [ named.buttons, named.fields[ 'Builders profile URL' ] ], [ [], noIcon ] );
const built = preview( 'social-links', { ...links, ...builders, iconset: 'built' } );
assert.deepEqual( [ built.buttons, built.fields[ 'Builders profile URL' ] ], [ [ [ 'Builders profile', '' ] ], undefined ] );
const unset = preview( 'social-links', { ...links, iconset: 'built', profile_links_mode: 'custom' } );
assert.deepEqual( [ unset.buttons, unset.values ], [ [], [ '', '', '', '', '', '', '' ] ] );
for ( const mode of [ 'inherit', 'none' ] ) {
	const shown = { ...links, iconset: 'built', profile_links_mode: mode };
	assert.deepEqual( preview( 'social-links', shown ).buttons, [] );
	assert.deepEqual( preview( 'social-share', shown ).buttons, [] );
}

// Each block has the classes that HtmlRenderer prints for the same choices.
const plain = 'zmshbt in_block default square hssb-labels';
const choices = { size: 'large', color: 'mono', labels: 'hide', alignment: 'center' };
const chosen = 'zmshbt in_block default square hssb-size--large hssb-color--mono hssb-align--center';
for ( const [ script, attributes ] of [ [ 'social-share', selected ], [ 'share-quote', selected ] ] ) {
	assert.deepEqual( preview( script, attributes ).classes, [ plain ] );
	assert.deepEqual( preview( script, { ...attributes, ...choices } ).classes, [ chosen ] );
}
assert.deepEqual( preview( 'social-links', links ).classes, [ undefined, plain ] );
assert.deepEqual( preview( 'social-links', { ...links, ...choices } ).classes, [ 'hssb-align--center', chosen ] );

// The list in the sidebar that moves the buttons. A network of an add-on that is off now
// has no button, so the list leaves it out and the block keeps its place.
const withLost = { icons: [ 'facebook', 'lost', 'pixelfed' ] };
for ( const script of [ 'social-share', 'share-quote' ] ) {
	for ( const attributes of [ selected, withLost ] ) {
		assert.deepEqual( Object.keys( preview( script, attributes ).arrows ), [
			'Move Facebook earlier',
			'Move Facebook later',
			'Move Pixelfed earlier',
			'Move Pixelfed later',
		] );
	}
	assert.deepEqual( preview( script, { icons: [ 'facebook', 'lost' ] } ).arrows, {} );
	const { arrows, changes } = preview( script, withLost );
	arrows[ 'Move Pixelfed later' ]();
	assert.deepEqual( changes, [] );
	arrows[ 'Move Pixelfed earlier' ]();
	assert.deepEqual( changes, [ [ 'pixelfed', 'lost', 'facebook' ], 'Pixelfed is now button 1 of 2.' ] );
}
console.log( 'Block preview smoke passed: names of the plugin and of an add-on, and the style choices, in all three blocks.' );
