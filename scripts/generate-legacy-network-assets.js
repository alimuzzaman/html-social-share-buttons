#!/usr/bin/env node

'use strict';

/**
 * Build the tiles of the networks below for the four historical icon packs
 * (Default, Flat, Long Shadows, Prajin).
 *
 * Each tile places a glyph read from the pinned MIT-licensed Bootstrap Icons
 * v1.13.1 sources vendored under scripts/iconsets/upstream. Networks that
 * Bootstrap Icons does not have use Simple Icons 16.42.0 (CC0 1.0). Source
 * checksums are verified before use; no network fetch is performed. Telegram
 * and Bluesky keep the glyphs of the first tiles, which were made by hand.
 *
 * IconColors paints a tile in another color. It changes the hex codes in the
 * file: `#fff` is the mark, the first other one is the ground, and any later
 * one is a shade of the ground.
 *
 * Run `node scripts/generate-legacy-network-assets.js` to write the files, or
 * pass `--check` to verify that every committed file matches its generated
 * bytes.
 */

const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const rssWaves = require('./iconsets/rss-waves');
const simpleGlyphs = require('./iconsets/simple-glyphs');

const repositoryRoot = path.resolve(__dirname, '..');
const sourceRoot = path.join(__dirname, 'iconsets', 'upstream');
const checkOnly = process.argv.includes('--check');
const bootstrapIcons = {
	directory: 'bootstrap-icons-v1.13.1',
	credit: (file) => `Bootstrap Icons v1.13.1 ${file}; https://github.com/twbs/icons; MIT licensed.`,
};
const simpleIcons = {
	directory: 'simple-icons-16.42.0',
	credit: (file) => `Simple Icons 16.42.0 ${file}; https://github.com/simple-icons/simple-icons; CC0 1.0.`,
};

const networks = {
	/*
	 * These five are PNG files in the historical packs. Only a button in another color uses the SVG file,
	 * which stands beside the PNG file and has its name.
	 */
	facebook: {
		label: 'Facebook',
		color: '#1877F2',
		shadow: '#1259b5',
		png: 'facebook',
		source: ['facebook.svg', 'fccefddbce24b7acef96fcdb75aa9bc37dc1d6e725efa8b32eca6b619ff153ff'],
	},
	x: {
		label: 'X',
		color: '#111111',
		shadow: '#000000',
		png: 'twitter',
		source: ['twitter-x.svg', '173e37e584ccb49cb87242a2e5444201da2d779cee1b1464732893302975950d'],
	},
	linkedin: {
		label: 'LinkedIn',
		color: '#0A66C2',
		shadow: '#084d92',
		png: 'linkedin',
		source: ['linkedin.svg', 'ddcbb2735eea12f090ea0ee371d1b9a3462531dc11efd0e944adc2d38c71e2df'],
	},
	pinterest: {
		label: 'Pinterest',
		color: '#BD081C',
		shadow: '#8e0615',
		png: 'pinterest',
		source: ['pinterest.svg', '083f12722ed3e07f560e156fd6b836985ee6ded90446998d7754ac2e091eed3c'],
	},
	mail: {
		label: 'Email',
		color: '#5F6368',
		shadow: '#474a4e',
		png: 'mail',
		source: ['envelope.svg', '46354ede34e6acffd9828377884007ae3090db3b892e4b4a8fb8eec3e1017d63'],
	},
	telegram: {
		label: 'Telegram',
		color: '#229ED9',
		shadow: '#126f98',
		credit: 'Font Awesome Free 6 paper-plane path, CC BY 4.0.',
		glyph: '<path d="M498.1 5.6c10.1 7 15.4 19.1 13.5 31.2l-64 416c-1.5 9.7-7.4 18.2-16 23s-18.9 5.4-28 1.6L284 427.7l-68.5 74.1c-8.9 9.7-22.9 12.9-35.2 8.1S160 493.2 160 480l0-83.6c0-4 1.5-7.8 4.2-10.8L331.8 202.8c5.8-6.3 5.6-16-.4-22s-15.7-6.4-22-.7L106 360.8 17.7 316.6C7.1 311.3.3 300.7 0 288.9s5.9-22.8 16.1-28.7l448-256c10.7-6.1 23.9-5.5 34 1.4z"/>',
		places: {
			tile: 'translate(29 29) scale(.137)',
			longShadow: 'translate(31 31) scale(.129)',
			prajinSquare: 'translate(34 22) scale(.074)',
		},
	},
	bluesky: {
		label: 'Bluesky',
		color: '#1185FE',
		shadow: '#075bad',
		credit: 'Simple Icons Bluesky path, CC0 1.0.',
		glyph: '<path d="M5.202 2.857C7.954 4.922 10.913 9.11 12 11.358c1.087-2.247 4.046-6.436 6.798-8.501C20.783 1.366 24 .213 24 3.883c0 .732-.42 6.156-.667 7.037-.856 3.061-3.978 3.842-6.755 3.37 4.854.826 6.089 3.562 3.422 6.299-5.065 5.196-7.28-1.304-7.847-2.97-.104-.305-.152-.448-.153-.327 0-.121-.05.022-.153.327-.568 1.666-2.782 8.166-7.847 2.97-2.667-2.737-1.432-5.473 3.422-6.3-2.777.473-5.899-.308-6.755-3.369C.42 10.04 0 4.615 0 3.883c0-3.67 3.217-2.517 5.202-1.026"/>',
		places: {
			tile: 'translate(25 29) scale(3.25)',
			longShadow: 'translate(27 31) scale(3.08)',
			prajinSquare: 'translate(33 22) scale(1.67)',
		},
	},
	native: {
		label: 'Native share',
		color: '#2563EB',
		shadow: '#1e40af',
		source: ['share-fill.svg', 'bd7f81833491298ac8ff047f5c10396bd0dee6477d9f2f42804c10d2481f505e'],
	},
	whatsapp: {
		label: 'WhatsApp',
		color: '#25D366',
		shadow: '#1a9c4b',
		source: ['whatsapp.svg', 'dc1de80c69f87f91ff4570e40baf8ff824a6fb81e617a9e054c26907cd608647'],
	},
	reddit: {
		label: 'Reddit',
		color: '#FF4500',
		shadow: '#c23600',
		source: ['reddit.svg', 'fa867c4e8587e8e274a42871f168625250aa7abb1e6efbb9cec5178b7bae3a3e'],
	},
	threads: {
		label: 'Threads',
		color: '#111111',
		shadow: '#000000',
		source: ['threads.svg', 'cd1edaf590df39e1af54b5283c26073a7ca7f8c5ab05aef51c8180ad6dca5c19'],
	},
	mastodon: {
		label: 'Mastodon',
		color: '#6364FF',
		shadow: '#4344cc',
		source: ['mastodon.svg', '402b36dec72003e6994f514e9a1c0c6bfdf42e5e54b7219aeb2631a56c0451f5'],
	},
	line: {
		label: 'LINE',
		color: '#06C755',
		shadow: '#04943f',
		source: ['line.svg', 'd2561b60eed34aebf53834b46d25ac0a9ef839329d1b718f277da0a77df62527'],
	},
	teams: {
		label: 'Microsoft Teams',
		color: '#5059C9',
		shadow: '#383f94',
		source: ['microsoft-teams.svg', '2feae4c10bcdbaa77dc97359ec8ec85fdd56a7fa51e6d38f7133d1f093b3c9b8'],
	},
	tumblr: {
		label: 'Tumblr',
		color: '#36465D',
		shadow: '#273343',
		source: ['tumblr.svg', '25c6d78e5606fab85d0d3a8424108be7ddd70bee872cb9cff472568107a34bfc', simpleGlyphs.tumblr, simpleIcons],
	},
	flipboard: {
		label: 'Flipboard',
		color: '#E12828',
		shadow: '#a81d1d',
		source: ['flipboard.svg', '4228e16faf25b9c3eb1fd0ab0dfd37d7f04019a6fc999b46ecd3e93c5cc2ddb6', simpleGlyphs.flipboard, simpleIcons],
	},
	hackernews: {
		label: 'Hacker News',
		color: '#FF6600',
		shadow: '#c24e00',
		source: ['ycombinator.svg', '436dba1269c2a8211434ee3eb454f4fd97e414caedfbf590fe2de07f36319028', simpleGlyphs.hackernews, simpleIcons],
	},
	xing: {
		label: 'XING',
		color: '#006567',
		shadow: '#004648',
		source: ['xing.svg', 'b3ee876088bbf73b12d0b46baffa1291ba50949debeb2eb34fe226ab8ef9bdbf', simpleGlyphs.xing, simpleIcons],
	},
	print: {
		label: 'Print',
		color: '#374151',
		shadow: '#1f2937',
		source: ['printer-fill.svg', '57053920229f57678b2a1b4904b5090d77ed872333a037ddb2196c1f47060ab9'],
	},
	sms: {
		label: 'Text message',
		color: '#15803D',
		shadow: '#0f5c2c',
		source: ['chat-left-dots-fill.svg', 'b4a41be81838fb98d6a618446f4fa17323a309381e9e2daba2b21b7c52141687'],
	},
	copy: {
		label: 'Copy link',
		color: '#4B5563',
		shadow: '#2f3744',
		source: ['link-45deg.svg', '3a58b899539e6e96a8a279c4dcc603a562627e733484aa72f721cda06b60c1f8'],
	},
	instagram: {
		label: 'Instagram',
		color: '#E1306C',
		shadow: '#a92451',
		source: ['instagram.svg', '19e53b107d19b81cc92217e9389b5d1cf98a7637ed965a5d07d6e84e8d200cb0'],
	},
	youtube: {
		label: 'YouTube',
		color: '#FF0000',
		shadow: '#bf0000',
		source: ['youtube.svg', 'c0b162de4d7b47a90a67b518d7890a94b65d8eefab11a05cb8d68ac7505d891f'],
	},
	tiktok: {
		label: 'TikTok',
		color: '#111111',
		shadow: '#000000',
		source: ['tiktok.svg', '0647764edf4ee235bb49ffd6860dc2c0bf3b3e1bdace49469a8c0c0bc07f8ca6'],
	},
	github: {
		label: 'GitHub',
		color: '#24292F',
		shadow: '#1b1f23',
		source: ['github.svg', '419c5de58f4bfeb06ed2e15e475965bd39cfb040d1c8627eed00bcba5f59ae96'],
	},
	rss: {
		label: 'RSS',
		color: '#E85D04',
		shadow: '#ae4603',
		source: ['rss.svg', 'e1a8339008b350b6b61c71623205e02d6e89318497497eb918b835b07ec746d9', rssWaves],
	},
};

// Where a glyph of the 16x16 grid of Bootstrap Icons stands on a tile.
const PLACES = {
	tile: 'translate(24 24) scale(5)',
	longShadow: 'translate(27 27) scale(4.625)',
	prajinSquare: 'translate(33 21.5) scale(2.5)',
};
const LONG_SHADOW_LAYERS = 64;
const PRAJIN_SHADOW_LAYERS = 14;

function sourceGlyph(network) {
	if (network.glyph) {
		return network.glyph;
	}
	const [file, checksum, adapt, { directory } = bootstrapIcons] = network.source;
	const source = fs.readFileSync(path.join(sourceRoot, directory, file), 'utf8');
	const digests = [
		crypto.createHash('sha256').update(source).digest('hex'),
		crypto.createHash('sha256').update(source.replace(/\n$/, '')).digest('hex'),
	];
	if (!digests.includes(checksum)) {
		throw new Error(`Upstream icon checksum mismatch: ${directory}/${file}`);
	}
	const match = source.match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/i);
	if (!match) {
		throw new Error(`Upstream icon is malformed: ${directory}/${file}`);
	}
	const glyph = match[1].replace(/<!--[\s\S]*?-->/g, '').replace(/>\s+</g, '><').replace(/\s+/g, ' ').trim();

	return adapt ? adapt(glyph) : glyph;
}

function creditOf({ credit, source }) {
	return credit || (source[3] || bootstrapIcons).credit(source[0]);
}

function placeOn(tile, { places = PLACES }) {
	return places[tile];
}

function document(network, viewBox, body) {
	return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${viewBox}" role="img">` +
		`<title>${network.label}</title>` +
		`<!-- ${creditOf(network)} -->` +
		`${body}</svg>\n`;
}

function inlineGlyph(network, glyph) {
	return `<g fill="#fff" transform="${placeOn('tile', network)}">${glyph}</g>`;
}

/**
 * Copies of the glyph in a diagonal line, `count` of them. Each group draws the one before it twice, so
 * 64 copies need six groups.
 *
 * @return {Object} The groups for <defs>, and the elements that draw all copies.
 */
function shadowLayers(count, stepX, stepY, place) {
	const draw = (size, offset) => `<use href="#s${size}"${offset ? ` x="${offset * stepX}" y="${offset * stepY}"` : ''}/>`;
	const sizes = [1];
	let groups = `<g id="s1" transform="translate(${stepX} ${stepY})"><use href="#glyph" transform="${place}"/></g>`;
	while (sizes[0] * 2 < count) {
		const half = sizes[0];
		groups += `<g id="s${half * 2}">${draw(half, 0)}${draw(half, half)}</g>`;
		sizes.unshift(half * 2);
	}

	let copies = '';
	for (let drawn = 0; drawn < count;) {
		const size = sizes.find((candidate) => candidate <= count - drawn);
		copies += draw(size, drawn);
		drawn += size;
	}

	return { groups, copies };
}

function defaultSquare(network, glyph) {
	return document(
		network,
		'0 0 128 128',
		`<rect x="5" y="5" width="118" height="118" fill="${network.color}"/>` +
		'<rect x="10" y="10" width="108" height="108" fill="none" stroke="#fff" stroke-width="2" stroke-dasharray="6 4"/>' +
		inlineGlyph(network, glyph)
	);
}

function flatSquare(network, glyph) {
	return document(network, '0 0 128 128', `<rect width="128" height="128" fill="${network.color}"/>${inlineGlyph(network, glyph)}`);
}

function plainCircle(network, glyph) {
	return document(network, '0 0 128 128', `<circle cx="64" cy="64" r="64" fill="${network.color}"/>${inlineGlyph(network, glyph)}`);
}

function longShadow(network, glyph, shape) {
	const outline = shape === 'circle' ? '<circle cx="64" cy="64" r="64"/>' : '<rect width="128" height="128" rx="18"/>';
	const background = shape === 'circle'
		? `<circle cx="64" cy="64" r="64" fill="${network.color}"/>`
		: `<rect width="128" height="128" rx="18" fill="${network.color}"/>`;
	const place = placeOn('longShadow', network);
	const { groups, copies } = shadowLayers(LONG_SHADOW_LAYERS, -2, 2, place);
	return document(
		network,
		'0 0 128 128',
		`<defs><clipPath id="clip">${outline}</clipPath><g id="glyph">${glyph}</g>${groups}</defs>${background}` +
		`<g clip-path="url(#clip)" fill="${network.shadow}" opacity=".72">${copies}</g>` +
		`<use href="#glyph" fill="#fff" transform="${place}"/>`
	);
}

function prajinSquare(network, glyph) {
	const place = placeOn('prajinSquare', network);
	const { groups, copies } = shadowLayers(PRAJIN_SHADOW_LAYERS, 1, 1, place);
	// The shadow is the same on every ground. It has no hex code, so IconColors leaves it alone.
	return document(
		network,
		'0 0 106 83',
		'<defs><clipPath id="clip"><rect width="106" height="83" rx="4"/></clipPath>' +
		'<filter id="soft" x="-20%" y="-20%" width="160%" height="160%"><feGaussianBlur stdDeviation=".8"/></filter>' +
		`<g id="glyph">${glyph}</g>${groups}</defs>` +
		`<rect width="106" height="83" rx="4" fill="${network.color}"/>` +
		`<g clip-path="url(#clip)" fill="rgb(31,41,55)" opacity=".22" filter="url(#soft)">${copies}</g>` +
		`<use href="#glyph" fill="#fff" transform="${place}"/>`
	);
}

const builders = [
	['iconset/default/square', defaultSquare],
	['iconset/flat/square', flatSquare],
	['iconset/flat/circle', plainCircle],
	['iconset/long_shadow/square', (network, glyph) => longShadow(network, glyph, 'square')],
	['iconset/long_shadow/circle', (network, glyph) => longShadow(network, glyph, 'circle')],
	['iconset/prajin/square', prajinSquare],
	['iconset/prajin/circle', plainCircle],
];

/**
 * The Flat pack starts the names of its PNG files with a capital letter.
 */
function fileName(directory, networkId, { png }) {
	if (!png) {
		return networkId;
	}

	return directory.startsWith('iconset/flat/') ? png[0].toUpperCase() + png.slice(1) : png;
}

const expected = new Map();
for (const [networkId, network] of Object.entries(networks)) {
	const glyph = sourceGlyph(network);
	for (const [directory, build] of builders) {
		expected.set(`${directory}/${fileName(directory, networkId, network)}.svg`, build(network, glyph));
	}
}

let failures = 0;
for (const [relativePath, contents] of expected) {
	const target = path.join(repositoryRoot, relativePath);
	if (checkOnly) {
		if (!fs.existsSync(target) || fs.readFileSync(target, 'utf8') !== contents) {
			process.stderr.write(`Generated legacy network asset is missing or stale: ${relativePath}\n`);
			failures += 1;
		}
		continue;
	}
	fs.mkdirSync(path.dirname(target), { recursive: true });
	fs.writeFileSync(target, contents);
}

if (failures) {
	process.exit(1);
}
process.stdout.write(checkOnly
	? 'Generated tiles of the historical packs are current.\n'
	: 'Generated the tiles of the historical packs.\n');
