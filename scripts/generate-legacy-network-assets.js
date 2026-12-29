#!/usr/bin/env node

'use strict';

/**
 * Build the tiles of the networks below for the four historical icon packs
 * (Default, Flat, Long Shadows, Prajin).
 *
 * Each tile reproduces the wrapper of the pack's existing hand-adapted
 * Telegram/Bluesky SVGs and places a glyph read from the pinned MIT-licensed
 * Bootstrap Icons v1.13.1 sources vendored under scripts/iconsets/upstream.
 * Source checksums are verified before use; no network fetch is performed.
 *
 * Run `node scripts/generate-legacy-network-assets.js` to write the files, or
 * pass `--check` to verify that every committed file matches its generated
 * bytes.
 */

const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const rssWaves = require('./iconsets/rss-waves');

const repositoryRoot = path.resolve(__dirname, '..');
const sourceDirectory = path.join(__dirname, 'iconsets', 'upstream', 'bootstrap-icons-v1.13.1');
const checkOnly = process.argv.includes('--check');

const networks = {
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

// Bootstrap glyphs use a 16x16 grid.
const TILE_GLYPH = 'translate(24 24) scale(5)';
const LONG_SHADOW_GLYPH = 'translate(27 27) scale(4.625)';
const PRAJIN_SQUARE_GLYPH = 'translate(33 21.5) scale(2.5)';
const LONG_SHADOW_LAYERS = 64;
const PRAJIN_SHADOW_LAYERS = 14;

function sourceGlyph(network) {
	const [file, checksum, adapt] = network.source;
	const source = fs.readFileSync(path.join(sourceDirectory, file), 'utf8');
	const digests = [
		crypto.createHash('sha256').update(source).digest('hex'),
		crypto.createHash('sha256').update(source.replace(/\n$/, '')).digest('hex'),
	];
	if (!digests.includes(checksum)) {
		throw new Error(`Upstream icon checksum mismatch: bootstrap-icons-v1.13.1/${file}`);
	}
	const match = source.match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/i);
	if (!match) {
		throw new Error(`Upstream icon is malformed: bootstrap-icons-v1.13.1/${file}`);
	}
	const glyph = match[1].replace(/<!--[\s\S]*?-->/g, '').replace(/>\s+</g, '><').replace(/\s+/g, ' ').trim();

	return adapt ? adapt(glyph) : glyph;
}

function document(network, viewBox, body) {
	return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${viewBox}" role="img">` +
		`<title>${network.label}</title>` +
		`<!-- Bootstrap Icons v1.13.1 ${network.source[0]}; https://github.com/twbs/icons; MIT licensed. -->` +
		`${body}</svg>\n`;
}

function inlineGlyph(glyph, transform) {
	return `<g fill="#fff" transform="${transform}">${glyph}</g>`;
}

function defaultSquare(network, glyph) {
	return document(
		network,
		'0 0 128 128',
		`<rect x="5" y="5" width="118" height="118" fill="${network.color}"/>` +
		'<rect x="10" y="10" width="108" height="108" fill="none" stroke="#fff" stroke-width="2" stroke-dasharray="6 4"/>' +
		inlineGlyph(glyph, TILE_GLYPH)
	);
}

function flatSquare(network, glyph) {
	return document(network, '0 0 128 128', `<rect width="128" height="128" fill="${network.color}"/>${inlineGlyph(glyph, TILE_GLYPH)}`);
}

function plainCircle(network, glyph) {
	return document(network, '0 0 128 128', `<circle cx="64" cy="64" r="64" fill="${network.color}"/>${inlineGlyph(glyph, TILE_GLYPH)}`);
}

function longShadow(network, glyph, shape) {
	const outline = shape === 'circle' ? '<circle cx="64" cy="64" r="64"/>' : '<rect width="128" height="128" rx="18"/>';
	const background = shape === 'circle'
		? `<circle cx="64" cy="64" r="64" fill="${network.color}"/>`
		: `<rect width="128" height="128" rx="18" fill="${network.color}"/>`;
	let layers = '';
	for (let step = 1; step <= LONG_SHADOW_LAYERS; step += 1) {
		layers += `<g transform="translate(-${step * 2} ${step * 2})"><use href="#glyph" transform="${LONG_SHADOW_GLYPH}"/></g>`;
	}
	return document(
		network,
		'0 0 128 128',
		`<defs><clipPath id="clip">${outline}</clipPath><g id="glyph">${glyph}</g></defs>${background}` +
		`<g clip-path="url(#clip)" fill="${network.shadow}" opacity=".72">${layers}</g>` +
		`<use href="#glyph" fill="#fff" transform="${LONG_SHADOW_GLYPH}"/>`
	);
}

function prajinSquare(network, glyph) {
	let layers = '';
	for (let step = 1; step <= PRAJIN_SHADOW_LAYERS; step += 1) {
		layers += `<g transform="translate(${step} ${step})"><use href="#glyph" transform="${PRAJIN_SQUARE_GLYPH}"/></g>`;
	}
	return document(
		network,
		'0 0 106 83',
		'<defs><clipPath id="clip"><rect width="106" height="83" rx="4"/></clipPath>' +
		'<filter id="soft" x="-20%" y="-20%" width="160%" height="160%"><feGaussianBlur stdDeviation=".8"/></filter>' +
		`<g id="glyph">${glyph}</g></defs>` +
		`<rect width="106" height="83" rx="4" fill="${network.color}"/>` +
		`<g clip-path="url(#clip)" fill="#1f2937" opacity=".22" filter="url(#soft)">${layers}</g>` +
		`<use href="#glyph" fill="#fff" transform="${PRAJIN_SQUARE_GLYPH}"/>`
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

const expected = new Map();
for (const [networkId, network] of Object.entries(networks)) {
	const glyph = sourceGlyph(network);
	for (const [directory, build] of builders) {
		expected.set(`${directory}/${networkId}.svg`, build(network, glyph));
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
