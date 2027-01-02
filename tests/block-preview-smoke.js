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
		color: { options: { inherit: '', brand: '', mono: '', own: '', white: '' } },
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
// preview, the pictures of the buttons, the classes of their row, the element, the classes and
// the text of the title, whether the row has a divider, the arrows and boxes of the sidebar by
// their name, what they change and announce, the label, the help and the value of each address
// field, the message of a block without buttons, the attributes that the block declares, and
// the files that it reads. The answers hold the text of a file, or an error of the network.
// The function look() draws the block again, and close() takes it away.
function preview( script, attributes, data = {}, answers = {} ) {
	let block;
	const changes = [];
	const requests = [];
	let effects = [];
	let cleanups = [];
	const localized = { ...editorData, ...data };
	const window = {
		hssbShareBlock: localized,
		hssbSocialLinksBlock: localized,
		hssbShareQuoteBlock: localized,
		fetch: async ( file ) => {
			requests.push( file );
			if ( answers[ file ] instanceof Error ) {
				throw answers[ file ];
			}
			return { ok: file in answers, text: async () => answers[ file ] || '<h1>Not found</h1>' };
		},
		wp: {
			blocks: { registerBlockType: ( name, settings ) => ( block = settings ) },
			element: {
				Fragment: 'fragment',
				createElement: ( type, props, ...children ) =>
					typeof type === 'function'
						? type( { ...props, children: children.length > 1 ? children : children[ 0 ] } )
						: { type, props, children },
				useEffect: ( effect ) => effects.push( effect ),
				useState: ( value ) => [ value, ( message ) => changes.push( message ) ],
			},
			blockEditor: { InspectorControls: 'aside', PlainText: 'textarea', useBlockProps: ( props ) => props },
			components: new Proxy( {}, { get: ( target, name ) => name } ),
			i18n: { __: ( text ) => text, sprintf: ( text, ...words ) => text.replace( /%(\d\$)?s/g, () => words.shift() ) },
		},
	};
	vm.runInNewContext( fs.readFileSync( path.join( __dirname, '../build', `${ script }.js` ), 'utf8' ), { window } );

	const close = () => cleanups.forEach( ( cleanup ) => cleanup() );
	const look = () => {
		const buttons = [];
		const pictures = [];
		const classes = [];
		const arrows = {};
		const boxes = {};
		const fields = {};
		const values = [];
		let title = null;
		let divider = false;
		let message = '';
		function visit( node ) {
			if ( Array.isArray( node ) ) {
				node.forEach( visit );
			} else if ( node?.type === 'a' ) {
				const [ label ] = node.children;
				buttons.push( [ node.props[ 'aria-label' ], label ? label.children[ 0 ] : '' ] );
				pictures.push( node.props.style.backgroundImage );
			} else if ( node?.type === 'button' ) {
				arrows[ node.props[ 'aria-label' ] ] = node.props.onClick;
			} else if ( node?.type === 'CheckboxControl' ) {
				boxes[ node.props.label ] = node.props;
			} else if ( node?.props?.type === 'url' ) {
				fields[ node.props.label ] = node.props.help;
				values.push( node.props.value );
			} else if ( node?.props?.key === 'empty' ) {
				[ message ] = node.children;
			} else if ( /\bhssb-heading\b/.test( node?.props?.className ) ) {
				title = [ node.type, node.props.className, ...node.children ];
			} else if ( node?.type ) {
				divider = divider || node.props?.className === 'zmshbt-profile-separator';
				if ( node.props?.key === 'buttons' ) {
					classes.push( node.props.className );
				}
				visit( node.children );
			}
		}
		effects = [];
		visit(
			block.edit( {
				attributes: { iconset: 'default', ...attributes },
				setAttributes: ( change ) => changes.push( change.icons ? [ ...change.icons ] : { ...change } ),
			} )
		);
		close();
		cleanups = effects.map( ( effect ) => effect() );
		return { buttons, pictures, classes, title, divider, arrows, boxes, fields, values, message };
	};
	return { ...look(), look, close, changes, requests, declared: block.attributes };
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
assert.deepEqual( [ empty.buttons, empty.classes, empty.title ], [ [], [], [ 'h3', 'hssb-heading', 'Follow us' ] ] );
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
	const without = { ...links, iconset: 'built', profile_links_mode: mode };
	assert.deepEqual( preview( 'social-links', without ).buttons, [] );
	assert.deepEqual( preview( 'social-share', without ).buttons, [] );
}

// Each block has the classes that HtmlRenderer prints for the same choices.
const plain = 'zmshbt in_block default square hssb-labels';
const choices = { size: 'large', color: 'mono', labels: 'hide', alignment: 'center' };
const chosen = 'zmshbt in_block default square hssb-size--large hssb-color--mono hssb-align--center';
for ( const [ script, attributes ] of [ [ 'social-share', selected ], [ 'share-quote', selected ] ] ) {
	assert.deepEqual( preview( script, attributes ).classes, [ plain ] );
	assert.deepEqual( preview( script, { ...attributes, ...choices } ).classes, [ chosen ] );
}
assert.deepEqual( preview( 'social-links', links ).classes, [ plain ] );
assert.deepEqual( preview( 'social-links', { ...links, ...choices } ).classes, [ chosen ] );
for ( const color of [ 'own', 'white' ] ) {
	assert.deepEqual( preview( 'social-links', { ...links, color } ).classes, [ `${ plain.replace( ' hssb-labels', '' ) } hssb-color--${ color } hssb-labels` ] );
}

// The title is the element that the settings choose. The share block shows its title only
// when that is chosen, because it had the field for years without showing it.
const titled = { ...selected, title: 'Share this' };
const shown = { ...titled, show_title: true };
for ( const [ script, attributes, words ] of [ [ 'social-share', shown, 'Share this' ], [ 'social-links', links, 'Follow us' ] ] ) {
	assert.deepEqual( preview( script, attributes ).title, [ 'h3', 'hssb-heading', words ] );
	for ( const headingTag of [ 'h2', 'p' ] ) {
		const { title } = preview( script, { ...attributes, ...choices }, { headingTag } );
		assert.deepEqual( title, [ headingTag, 'hssb-heading hssb-align--center', words ] );
	}
	for ( const title of [ ' ', '', null, undefined, 123 ] ) {
		assert.equal( preview( script, { ...attributes, title } ).title, null );
	}
}
for ( const attributes of [ titled, { ...titled, show_title: false }, shown ] ) {
	const { title, boxes, changes } = preview( 'social-share', attributes );
	const box = boxes[ 'Show the title above the buttons' ];
	assert.deepEqual( [ title !== null, box.checked ], [ attributes === shown, attributes === shown ] );
	box.onChange( ! box.checked );
	assert.deepEqual( changes, [ { show_title: attributes !== shown } ] );
}

// The editor forgets a choice that the block does not declare. A profile link never shows its name.
const { labels, ...linkChoices } = choices;
for ( const [ script, attributes ] of [
	[ 'social-share', { ...shown, ...choices, iconset: '', iconset_type: '', profile_links_mode: '' } ],
	[ 'social-links', { ...links, ...linkChoices, iconset: '', iconset_type: '', profile_links: {} } ],
	[ 'share-quote', { ...selected, ...choices, iconset: '', iconset_type: '', quote: '', citation: '' } ],
] ) {
	const { declared } = preview( script, attributes );
	assert.deepEqual( Object.keys( attributes ).filter( ( name ) => ! declared[ name ] ), [] );
}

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

// The switches in the sidebar have every share network of the plugin, in the order of printing, and
// those that need a script on the page say so. A quote goes only to the networks that take a text.
// The address of Native share has no place for one, but its script hands the text over.
const templates = JSON.parse( fs.readFileSync( path.join( __dirname, 'fixtures/settings-schema-baseline.json' ), 'utf8' ) ).share_template_defaults;
const takesText = ( id ) => id === 'native' || templates[ id ].includes( '%%title%%' );
for ( const [ script, ids ] of [
	[ 'social-share', Object.keys( templates ) ],
	[ 'share-quote', Object.keys( templates ).filter( takesText ) ],
] ) {
	const switches = Object.values( preview( script, selected ).boxes ).filter( ( { key } ) => key in templates );
	assert.deepEqual( switches.map( ( { key } ) => key ), ids );
	assert.deepEqual(
		switches.filter( ( { help } ) => help ).map( ( { key } ) => key ),
		ids.filter( ( id ) => [ 'copy', 'print', 'native' ].includes( id ) )
	);
}

// The preview reads an icon that it shows in other colors, and shows the one of the brand until
// then. An icon set of an add-on keeps its pictures, because nobody knows what its files hold.
const examples = JSON.parse( fs.readFileSync( path.join( __dirname, 'fixtures/icon-colors.json' ), 'utf8' ) );
const assets = ( facebook, paintable = true ) => ( {
	iconsetAssets: { default: { types: [ 'square' ], paintable, icons: { ...icons, facebook: { square: facebook } }, profileIcons } },
	buttonStyle: { labels: 'show', color: 'own', ownColor: examples[ 0 ].ownColor },
} );
const brand = ( ...files ) => files.map( ( file ) => `url("${ file }")` );
const inColor = ( svg ) => `url("data:image/svg+xml,${ encodeURIComponent( svg ) }")`;
const answered = () => new Promise( setImmediate );
const one = { icons: [ 'facebook' ], profile_links_mode: 'none' };

async function colors() {
	assert.ok( examples.length > 10 );
	for ( const { name, color, ownColor, svg, painted } of examples ) {
		// The color of the site comes from the settings, the choice from the settings or the block.
		for ( const [ setting, attributes ] of [ [ color, one ], [ 'mono', { ...one, color } ] ] ) {
			const data = { ...assets( 'facebook.svg' ), buttonStyle: { color: setting, ownColor, labels: 'hide' } };
			const { pictures, look, requests, changes } = preview( 'social-share', attributes, data, { 'facebook.svg': svg } );
			assert.deepEqual( pictures, brand( 'facebook.svg' ), name );
			await answered();
			assert.deepEqual( changes, painted ? [ 'facebook.svg' ] : [], name );
			assert.deepEqual( look().pictures, painted ? [ inColor( painted ) ] : brand( 'facebook.svg' ), name );
			await answered();
			assert.deepEqual( requests, painted ? [ 'facebook.svg' ] : [], name );
		}
	}

	// Every block, share buttons and profile links, with their names beside them. A file is read
	// once, and each button learns about it. An icon that is a PNG file has an SVG file beside it.
	const [ { svg, painted } ] = examples;
	const files = { 'a/Facebook.svg': svg, 'pixelfed.svg': svg, 'youtube.svg': svg };
	for ( const [ script, attributes, names, read ] of [
		[ 'social-share', selected, [ ...shares, ...profiles ], [ 'a/Facebook', 'pixelfed', 'youtube', 'rss' ] ],
		[ 'share-quote', selected, shares, [ 'a/Facebook', 'pixelfed' ] ],
		[ 'social-links', links, profiles, [ 'a/Facebook', 'youtube', 'rss' ] ],
	] ) {
		const { look, requests } = preview( script, attributes, assets( 'a/Facebook.png' ), files );
		await answered();
		assert.deepEqual( requests, read.map( ( file ) => `${ file }.svg` ) );
		const { buttons, pictures } = look();
		assert.deepEqual( buttons, names );
		// There is no file for the RSS feed here, so that link keeps its color.
		assert.deepEqual( pictures, names.map( ( [ name ] ) => ( name === 'RSS feed' ? brand( 'rss.svg' )[ 0 ] : inColor( painted ) ) ) );
		await answered();
		assert.equal( requests.length, read.length );
	}

	const without = preview( 'social-share', one, assets( 'facebook.svg', false ), { 'facebook.svg': svg } );
	await answered();
	assert.deepEqual( [ without.look().pictures, without.requests ], [ brand( 'facebook.svg' ), [] ] );
	const offline = preview( 'social-share', one, assets( 'facebook.svg' ), { 'facebook.svg': new Error( 'offline' ) } );
	await answered();
	assert.deepEqual( offline.look().pictures, brand( 'facebook.svg' ) );
	// Nobody waits for the answer when the block is gone.
	const closed = preview( 'social-share', one, assets( 'facebook.svg' ), { 'facebook.svg': svg } );
	closed.close();
	await answered();
	assert.deepEqual( [ closed.requests, closed.changes ], [ [ 'facebook.svg' ], [] ] );
}

colors().then( () =>
	console.log( 'Block preview smoke passed: names of the plugin and of an add-on, the style choices and the networks, in all three blocks.' )
);
