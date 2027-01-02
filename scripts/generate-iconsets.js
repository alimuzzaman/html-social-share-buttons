#!/usr/bin/env node

'use strict';

const crypto = require('crypto');
const fs = require('fs');
const path = require('path');
const rssWaves = require('./iconsets/rss-waves');
const simpleGlyphs = require('./iconsets/simple-glyphs');

const repositoryRoot = path.resolve(__dirname, '..');
const assetRoot = path.join(repositoryRoot, 'assets', 'iconsets');
const sourceRoot = path.join(__dirname, 'iconsets', 'upstream');
const checkOnly = process.argv.includes('--check');
const networkColors = {
	facebook: '#1877f2',
	x: '#111111',
	linkedin: '#0a66c2',
	pinterest: '#bd081c',
	telegram: '#229ed9',
	bluesky: '#1185fe',
	whatsapp: '#25d366',
	reddit: '#ff4500',
	threads: '#111111',
	mastodon: '#6364ff',
	line: '#06c755',
	teams: '#5059c9',
	tumblr: '#36465d',
	flipboard: '#e12828',
	hackernews: '#ff6600',
	xing: '#006567',
	copy: '#4b5563',
	print: '#374151',
	native: '#2563eb',
	mail: '#5f6368',
	sms: '#15803d',
};
// These have a profile link and no share button.
const profileColors = {
	instagram: '#e1306c',
	youtube: '#ff0000',
	tiktok: '#111111',
	github: '#24292f',
	rss: '#e85d04',
};
const tileColors = { ...networkColors, ...profileColors };
// The settings show the preview 300 pixels wide. With more networks the tiles would be too small.
const previewIds = [
	'facebook',
	'x',
	'linkedin',
	'pinterest',
	'telegram',
	'bluesky',
	'whatsapp',
	'reddit',
	'threads',
	'mastodon',
	'line',
	'teams',
	'copy',
	'native',
	'mail',
];
// Bootstrap Icons has no glyph for these networks.
const simpleIcons = {
	sourceDirectory: 'simple-icons-16.42.0',
	sourceName: 'Simple Icons 16.42.0',
	sourceUrl: 'https://github.com/simple-icons/simple-icons/tree/16.42.0/icons',
	license: 'CC0 1.0',
};

const iconSets = {
	'bootstrap-solid': {
		sourceDirectory: 'bootstrap-icons-v1.13.1',
		sourceName: 'Bootstrap Icons v1.13.1',
		sourceUrl: 'https://github.com/twbs/icons/tree/v1.13.1/icons',
		license: 'MIT licensed',
		transform: 'translate(32 32) scale(4)',
		mode: 'solid',
		files: {
			facebook: ['facebook.svg', 'fccefddbce24b7acef96fcdb75aa9bc37dc1d6e725efa8b32eca6b619ff153ff'],
			x: ['twitter-x.svg', '173e37e584ccb49cb87242a2e5444201da2d779cee1b1464732893302975950d'],
			linkedin: ['linkedin.svg', 'ddcbb2735eea12f090ea0ee371d1b9a3462531dc11efd0e944adc2d38c71e2df'],
			pinterest: ['pinterest.svg', '083f12722ed3e07f560e156fd6b836985ee6ded90446998d7754ac2e091eed3c'],
			telegram: ['telegram.svg', 'c56e6919d63e25681ead8615fb50e80d5de5be0466cac9d2790611030af97cce'],
			bluesky: ['bluesky.svg', '3bccd3889db609418f95baab25107a0beb8b7642d49d90c0fb1f872b2a313d37'],
			whatsapp: ['whatsapp.svg', 'dc1de80c69f87f91ff4570e40baf8ff824a6fb81e617a9e054c26907cd608647'],
			reddit: ['reddit.svg', 'fa867c4e8587e8e274a42871f168625250aa7abb1e6efbb9cec5178b7bae3a3e'],
			threads: ['threads.svg', 'cd1edaf590df39e1af54b5283c26073a7ca7f8c5ab05aef51c8180ad6dca5c19'],
			mastodon: ['mastodon.svg', '402b36dec72003e6994f514e9a1c0c6bfdf42e5e54b7219aeb2631a56c0451f5'],
			line: ['line.svg', 'd2561b60eed34aebf53834b46d25ac0a9ef839329d1b718f277da0a77df62527'],
			teams: ['microsoft-teams.svg', '2feae4c10bcdbaa77dc97359ec8ec85fdd56a7fa51e6d38f7133d1f093b3c9b8'],
			tumblr: ['tumblr.svg', '25c6d78e5606fab85d0d3a8424108be7ddd70bee872cb9cff472568107a34bfc', simpleGlyphs.tumblr, simpleIcons],
			flipboard: ['flipboard.svg', '4228e16faf25b9c3eb1fd0ab0dfd37d7f04019a6fc999b46ecd3e93c5cc2ddb6', simpleGlyphs.flipboard, simpleIcons],
			hackernews: ['ycombinator.svg', '436dba1269c2a8211434ee3eb454f4fd97e414caedfbf590fe2de07f36319028', simpleGlyphs.hackernews, simpleIcons],
			xing: ['xing.svg', 'b3ee876088bbf73b12d0b46baffa1291ba50949debeb2eb34fe226ab8ef9bdbf', simpleGlyphs.xing, simpleIcons],
			copy: ['link-45deg.svg', '3a58b899539e6e96a8a279c4dcc603a562627e733484aa72f721cda06b60c1f8'],
			print: ['printer-fill.svg', '57053920229f57678b2a1b4904b5090d77ed872333a037ddb2196c1f47060ab9'],
			native: ['share-fill.svg', 'bd7f81833491298ac8ff047f5c10396bd0dee6477d9f2f42804c10d2481f505e'],
			mail: ['envelope.svg', '46354ede34e6acffd9828377884007ae3090db3b892e4b4a8fb8eec3e1017d63'],
			sms: ['chat-left-dots-fill.svg', 'b4a41be81838fb98d6a618446f4fa17323a309381e9e2daba2b21b7c52141687'],
			instagram: ['instagram.svg', '19e53b107d19b81cc92217e9389b5d1cf98a7637ed965a5d07d6e84e8d200cb0'],
			youtube: ['youtube.svg', 'c0b162de4d7b47a90a67b518d7890a94b65d8eefab11a05cb8d68ac7505d891f'],
			tiktok: ['tiktok.svg', '0647764edf4ee235bb49ffd6860dc2c0bf3b3e1bdace49469a8c0c0bc07f8ca6'],
			github: ['github.svg', '419c5de58f4bfeb06ed2e15e475965bd39cfb040d1c8627eed00bcba5f59ae96'],
			rss: ['rss.svg', 'e1a8339008b350b6b61c71623205e02d6e89318497497eb918b835b07ec746d9', rssWaves],
		},
	},
	'tabler-outline': {
		sourceDirectory: 'tabler-icons-v3.46.0',
		sourceName: 'Tabler Icons v3.46.0',
		sourceUrl: 'https://github.com/tabler/tabler-icons/tree/v3.46.0/icons/outline',
		license: 'MIT licensed',
		transform: 'translate(28 28) scale(3)',
		mode: 'outline',
		files: {
			facebook: ['brand-facebook.svg', '53dacd220215b24e91f7c34ec5c13ee6053678cfa36c49483af0d396ac2d3da0'],
			x: ['brand-x.svg', '780d5b422ad633c95020593b4e3daeb4a8f71a2f3640d5aac5dd4410d5a9b4bb'],
			linkedin: ['brand-linkedin.svg', '88c0934596b27c394e5f221f6dc30903e97d30a3ea0b2063c766485143a8ee75'],
			pinterest: ['brand-pinterest.svg', '810bca7fa4780d5fb5305b683b1999f23c7fcb1b30d6f916797b5c4d8098bfb8'],
			telegram: ['brand-telegram.svg', '4a1023bb65efb2a268a3e4740225c369fbdaae87fba3d48c87ea2dd526c4cfbe'],
			bluesky: ['brand-bluesky.svg', '9387998373350399524767e7369b1805bf21573cede4ebdfb4fb15d91b4dc9f6'],
			whatsapp: ['brand-whatsapp.svg', '9bbaad3b257a124accd91dda575ea1a3e32318faa925a280879cb1a2dcd417dc'],
			reddit: ['brand-reddit.svg', 'c4e35cb92bc535e45e19b35ecaaef4a01eb4d6da4db59dc8877e8aca8f85d4b5'],
			threads: ['brand-threads.svg', '545ce5294d0dfee17d4d82d6ea084dd62b760af301ffb59314a1ef0d7f06958e'],
			mastodon: ['brand-mastodon.svg', '1efb885f40ffb6dc78b838df8bb86d16eb9114ff1d015cec89adc09b6c0b59b9'],
			line: ['brand-line.svg', '30237c8eb21863bccc7f2c9a3a655c636e0cc4d6690c9160042f54bba9352b39'],
			teams: ['brand-teams.svg', '7721e13b0cb4c39cea5ac14e3bea7b513e87fc260c8d58a0b5b14c9736e59075'],
			tumblr: ['brand-tumblr.svg', '519fd14ec47cd6d1c183dd3b2923f462734239802b8a85435d5fd8b96a57940a'],
			flipboard: ['brand-flipboard.svg', '4209f2e5fda4c22e1a0a90913ecc191486743ed051702c2e3846726a4caacaa9'],
			hackernews: ['brand-ycombinator.svg', '6a5966eff33572f6612cd8164c7158d26de4a4ac1946205262f4155aa80bb4cd'],
			xing: ['brand-xing.svg', '1b40d9cf658657d1e38cdb260ee3acb2204daa342cf89358a163d8c5b465e375'],
			copy: ['link.svg', '0c1448dddf85857b80da2c51ddb5a27399013d3830eb756654cce2eef93fff33'],
			print: ['printer.svg', '103cf34903e75696eae774c3fca56049280401123a35b2e851b04445a846210c'],
			native: ['share.svg', 'e156e3233dedc6b4e94e7b4ed6b516e21220f94c6ca2f904cec20a0c3005c738'],
			mail: ['mail.svg', '5f27eaf548faab23f994093fa56cc9011b8457a1f2b26dc50e7ed5afe95727df'],
			sms: ['message-dots.svg', '0ffef7f282380da58f8c50fe0c30690b4f0e196fb30e675d7401ea2bc51c7bf6'],
			instagram: ['brand-instagram.svg', '71d89029fa621118b36333fa076c47c62b8dfef60fede5fb0ec2538636ad8907'],
			youtube: ['brand-youtube.svg', 'c696638a0475e291a0f3fef2f9cf4275b25b8d48b13ce660a563516e9acb7813'],
			tiktok: ['brand-tiktok.svg', '3c86be3bc3abf73f4d2e3c1e81bfef431e7a93fd634c28f258f127782596d878'],
			github: ['brand-github.svg', '5c6d0d81f0b91ead71db4a145d2446a33ef5f775434b2f84f173921a9c386e3a'],
			rss: ['rss.svg', '8db6e66d83a74dc6f8078f7385b19c8fa5b70566da5f082d15da3db4f3a65c8b'],
		},
	},
};

/**
 * The project that a glyph comes from. A set can fill its gaps from another one.
 */
function sourceOf(set, networkId) {
	return set.files[networkId][3] || set;
}

function credit(source) {
	return `${source.sourceName}; ${source.sourceUrl}; ${source.license}.`;
}

function sourceGlyph(set, networkId) {
	const metadata = set.files[networkId];
	const { sourceDirectory } = sourceOf(set, networkId);
	const source = fs.readFileSync(path.join(sourceRoot, sourceDirectory, metadata[0]), 'utf8');
	const digests = [
		crypto.createHash('sha256').update(source).digest('hex'),
		crypto.createHash('sha256').update(source.replace(/\n$/, '')).digest('hex'),
	];
	if (!digests.includes(metadata[1])) {
		throw new Error(`Upstream icon checksum mismatch: ${sourceDirectory}/${metadata[0]}`);
	}
	const match = source.match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/i);
	if (!match) {
		throw new Error(`Upstream icon is malformed: ${sourceDirectory}/${metadata[0]}`);
	}
	const glyph = match[1].replace(/<!--[\s\S]*?-->/g, '').replace(/\s+/g, ' ').trim();

	return metadata[2] ? metadata[2](glyph) : glyph;
}

function tile(set, networkId, shape) {
	const color = tileColors[networkId];
	const background = set.mode === 'solid'
		? shape === 'circle'
			? `<circle cx="64" cy="64" r="60" fill="${color}"/>`
			: `<rect x="4" y="4" width="120" height="120" rx="24" fill="${color}"/>`
		: shape === 'circle'
			? `<circle cx="64" cy="64" r="58" fill="#fff" stroke="${color}" stroke-width="6"/>`
			: `<rect x="7" y="7" width="114" height="114" rx="22" fill="#fff" stroke="${color}" stroke-width="6"/>`;
	const glyphColor = set.mode === 'solid' ? '#fff' : color;
	const glyphAttributes = set.mode === 'solid'
		? 'fill="#fff"'
		: `fill="none" stroke="${color}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"`;
	// Some upstream glyphs paint details with currentColor, which resolves to
	// black inside an <img>/background SVG; bind it to the tile's glyph color.
	const glyph = sourceGlyph(set, networkId).replace(/currentColor/g, glyphColor);
	return `${background}<g transform="${set.transform}" ${glyphAttributes}>${glyph}</g>`;
}

function svg(set, networkId, shape) {
	return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128">\n<!-- ${credit(sourceOf(set, networkId))} -->\n${tile(set, networkId, shape)}\n</svg>\n`;
}

function preview(set) {
	const tiles = previewIds.map((networkId, index) =>
		`<g transform="translate(${index * 72 + 4} 4) scale(.5)">${tile(set, networkId, 'square')}</g>`
	).join('\n');
	const width = previewIds.length * 72;
	return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${width} 72">\n<!-- ${credit(set)} -->\n${tiles}\n</svg>\n`;
}

function stylesheet(id) {
	const css = `.zmshbt.${id}.left,.zmshbt.${id}.right{position:fixed;top:30%;z-index:9999}\n` +
		`.zmshbt.${id}.left{left:0}.zmshbt.${id}.right{right:0}\n` +
		`.zmshbt.${id}.in_widget a,.zmshbt.${id}.in_shortcode a,.zmshbt.${id}.in_block a,.zmshbt.${id}.in_elementor a,.zmshbt.${id}.in_php_function a{display:inline-block}\n` +
		`.zmshbt.${id} a{display:block;width:36px;height:36px;margin:7px;background-position:center;background-repeat:no-repeat;background-size:cover;transition:transform .16s ease,filter .16s ease}\n` +
		`.zmshbt.${id} a:hover{filter:brightness(1.06);transform:translateY(-2px) scale(1.06)}\n` +
		`.zmshbt.${id} a:focus-visible{outline:3px solid #2271b1;outline-offset:3px}\n` +
		`.zmshbt.${id} .zmshbt-profile-separator{display:inline-block;width:1px;height:28px;margin:11px 14px;vertical-align:top;background:#c3c4c7}\n` +
		`.zmshbt.${id}.left .zmshbt-profile-separator,.zmshbt.${id}.right .zmshbt-profile-separator{display:block;width:28px;height:1px;margin:14px 11px}\n` +
		`@media (max-width:600px){.zmshbt.left,.zmshbt.right{position:static!important;display:flex;flex-wrap:wrap;justify-content:center}.zmshbt.left a,.zmshbt.right a{margin:5px!important}}\n` +
		`@media (max-width:600px){.zmshbt.${id}.left .zmshbt-profile-separator,.zmshbt.${id}.right .zmshbt-profile-separator{display:inline-block;width:1px;height:28px;margin:9px 12px}}\n` +
		`@media (prefers-reduced-motion:reduce){.zmshbt.${id} a{transition:none}.zmshbt.${id} a:hover{transform:none}}\n`;
	return css;
}

const expected = new Map();
for (const [id, set] of Object.entries(iconSets)) {
	expected.set(path.join(id, 'preview.svg'), preview(set));
	expected.set(path.join(id, 'style.css'), stylesheet(id));
	for (const shape of ['square', 'circle']) {
		for (const networkId of Object.keys(tileColors)) {
			expected.set(path.join(id, shape, `${networkId}.svg`), svg(set, networkId, shape));
		}
	}
}

let failures = 0;
for (const [relativePath, contents] of expected) {
	const target = path.join(assetRoot, relativePath);
	if (checkOnly) {
		if (!fs.existsSync(target) || fs.readFileSync(target, 'utf8') !== contents) {
			process.stderr.write(`Generated icon asset is missing or stale: ${relativePath}\n`);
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
process.stdout.write(checkOnly ? 'Generated icon assets are current.\n' : 'Generated complete SVG icon sets.\n');
