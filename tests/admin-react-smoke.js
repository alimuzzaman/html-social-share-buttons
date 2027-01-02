#!/usr/bin/env node
const fs = require('fs');
const vm = require('vm');

const scriptPath = 'build/admin-react.js';
const code = fs.readFileSync(scriptPath, 'utf8');
function sourceFilesIn(directory) {
	return fs
		.readdirSync(directory, { recursive: true })
		.filter((file) => file.endsWith('.js'))
		.sort()
		.map((file) => `${directory}/${file}`);
}

const sourceFiles = sourceFilesIn('src/js/admin');
const sourceCode = sourceFiles.map((file) => fs.readFileSync(file, 'utf8')).join('\n');
const adminCss = fs.readFileSync('assets/admin.css', 'utf8');
const settingsPageCode = fs.readFileSync(
	'src/Presentation/Admin/SettingsPageController.php',
	'utf8'
);
const settingsImplementationCode = [
	settingsPageCode,
	...fs
		.readdirSync('src/Presentation/Admin')
		.filter((file) => file.endsWith('.php'))
		.sort()
		.map((file) => fs.readFileSync(`src/Presentation/Admin/${file}`, 'utf8')),
].join('\n');
const settingsSchema = JSON.parse(fs.readFileSync('tests/fixtures/settings-schema-baseline.json', 'utf8'));
const schemaIconIds = Object.keys(settingsSchema.share_template_defaults);
const enabledSchemaIconIds = schemaIconIds.filter((id) => id !== 'telegram');
const kindOf = (id) => ({ copy: 'copy', print: 'print', native: 'native', sms: 'message' }[id] || 'share');
const roots = {
	'zmsh-react-settings-root': {},
};
const animationFrames = [];

function jqueryMock(arg) {
	if (typeof arg === 'function') {
		arg();
	}

	return {
		css() {
			return this;
		},
		ready(callback) {
			callback();
			return this;
		},
	};
}

jqueryMock.extend = (target, ...sources) => Object.assign(target, ...sources);
jqueryMock.inArray = (value, values) => values.indexOf(value);

const context = {
	console,
	jQuery: jqueryMock,
	window: {
	requestAnimationFrame(callback) {
		animationFrames.push(callback);
		return animationFrames.length;
	},
	setTimeout(callback) {
		callback();
		return 1;
	},
	clearTimeout() {},
	},
	document: {
		getElementById(id) {
			return roots[id] || null;
		},
	},
};

context.window.zm_sh_react_settings = {
	ajax_url: '/wp-admin/admin-ajax.php',
	nonce: 'test-preview-nonce',
	defaultIconset: 'bootstrap-solid',
	button_appearances: [
		{ value: 'legacy', label: 'Legacy (current)', help: 'Keep current presentation.' },
		{ value: 'minimal', label: 'Minimal (recommended)', help: 'Use consistent targets.' },
		{ value: 'framed', label: 'Framed', help: 'Add an outline.' },
		{ value: 'soft-shadow', label: 'Soft shadow', help: 'Add a shadow.' },
	],
	button_sizes: [{ value: 'default', label: 'Default' }, { value: 'small', label: 'Small' }, { value: 'large', label: 'Large' }],
	button_colors: [{ value: 'brand', label: 'Brand' }, { value: 'mono', label: 'Gray' }, { value: 'own', label: 'Own' }, { value: 'white', label: 'White' }],
	button_alignments: [{ value: 'default', label: 'Theme' }, { value: 'center', label: 'Center' }],
	mobile_floating_styles: [{ value: 'inline', label: 'Row' }, { value: 'fixed_bottom', label: 'Bar' }, { value: 'hidden', label: 'Hide', help: 'No rails here.' }],
	floating_positions: [{ value: 'upper', label: 'Upper' }, { value: 'bottom', label: 'Bottom' }],
	woocommerce_active: true,
	assets_img: '/assets/image/',
	iconsets: [
		{
			id: 'bootstrap-solid',
			name: 'Bootstrap Solid',
			preview_img: '/preview.png',
			preview_size: [244, 104],
			types: ['square', 'circle'],
			icons: schemaIconIds.map((id) => ({
				id,
				kind: kindOf(id),
				name: id,
				preview_url: `/${id}.png`,
			})),
			// This set has no icon for the RSS link.
			profile_icons: [{ id: 'youtube', name: 'YouTube', preview_url: '/youtube.png' }],
		},
		{
			id: 'reversed',
			name: 'Reversed',
			preview_img: '/reversed.png',
			preview_size: [244, 104],
			types: ['square', 'circle'],
			icons: schemaIconIds.map((id) => ({ id, kind: kindOf(id), name: id, preview_url: `/${id}.png` })).reverse(),
			profile_icons: [],
		},
	],
	profile_networks: schemaIconIds.filter((id) => kindOf(id) === 'share').map((id) => ({ id, name: id })).concat([
		{ id: 'youtube', name: 'YouTube' },
		{ id: 'rss', name: 'RSS' },
		// Every object has a property with this name.
		{ id: 'constructor', name: 'Builders' },
	]),
	options: Object.assign({}, settingsSchema.default_options, {
		button_appearance: 'minimal',
		excludes: '42,43,44',
		show_in: {
			show_left: 'square',
			show_right: false,
			show_before_post: false,
			show_after_post: true,
		},
		show_left: 'square',
		show_right: 'circle',
		show_before_post: 'square',
		show_after_post: 'circle',
		placement_icons: { show_right: 'mail' },
		icons: Object.fromEntries(
			schemaIconIds.map((id) => [id, id === 'telegram' ? 0 : 1])
		),
		share_templates: settingsSchema.share_template_defaults,
		profile_links: {
			facebook: 'https://www.facebook.com/example',
			x: 'https://x.com/example',
		},
		g_analytics: 0,
		auto_hide_btn: 0,
		use_port: 0,
		nofollow: 0,
		show_for_current_user: 0,
		show_for_logged_in_user: 1,
		show_for_logged_out_user: 1,
	}),
	share_template_defaults: settingsSchema.share_template_defaults,
	share_template_overrides: {
		facebook: 'https://www.facebook.com/sharer/sharer.php?u=%%permalink%%',
		x: 'https://example.com/custom?url=%%permalink%%',
		telegram: 'https://t.me/share/url?url=%%permalink%%',
	},
	exclude_items: [
		{ id: '42', token: '#42 - About (page)' },
		{ id: '43', token: '#43 - Contact (page)' },
		{ id: '44', token: '#44 - Sample page (page)' },
	],
	exclude_custom: ['aefs'],
};

let appInstance = null;
// What stands in the text field of the color, or null while nobody types. No other state starts with null.
let typedColor = null;

const element = {
	createElement(type, props, ...children) {
		if (typeof type === 'function' && type.prototype && typeof type.prototype.render === 'function') {
			const instance = new type(props || {});
			if (typeof instance.handleSubmit === 'function' && typeof instance.openModal === 'function') {
				appInstance = instance;
			}
			return instance.render();
		}

		if (typeof type === 'function') {
			return type(Object.assign({}, props, { children }));
		}

		return {
			type,
			props: props || {},
			children,
		};
	},
	useState(initialValue) {
		return initialValue === null ? [typedColor, (value) => { typedColor = value; }] : [initialValue, () => {}];
	},
	useEffect(callback) {
		callback();
	},
	useMemo(callback) {
		return callback();
	},
	render(tree, root) {
		root.tree = tree;
	},
};

element.Component = function Component(props) {
	this.props = props || {};
};

element.Component.prototype.setState = function setState(update) {
	const next = typeof update === 'function' ? update(this.state || {}, this.props || {}) : update;
	this.state = Object.assign({}, this.state || {}, next || {});
};

function componentContainer(props) {
	return element.createElement('div', props, props.children);
}

function componentSelect(props) {
	return element.createElement('select', props, props.children);
}

function componentText(props) {
	return element.createElement('input', props);
}

function componentTokenField(props) {
	return element.createElement('div', Object.assign({}, props, { className: 'mock-form-token-field' }), props.children);
}

function componentToggle(props) {
	return element.createElement('input', Object.assign({}, props, { type: 'checkbox' }));
}

context.window.wp = {
	element,
	components: {
		Card: componentContainer,
		CardBody: componentContainer,
		Button: componentContainer,
		FormTokenField: componentTokenField,
		SelectControl: componentSelect,
		Snackbar: componentContainer,
		TextControl: componentText,
		ToggleControl: componentToggle,
	},
};
context.wp = context.window.wp;

vm.createContext(context);
vm.runInContext(code, context, { filename: scriptPath });

const initialTree = roots['zmsh-react-settings-root'].tree;
if (!initialTree || !initialTree.props || !String(initialTree.props.className).includes('zm_settings_loader--react')) {
	throw new Error('React settings loader did not render before the app.');
}

if (!settingsPageCode.includes('zm_settings_loader--html')) {
	throw new Error('Server-rendered settings loader is missing.');
}

if (animationFrames.length !== 1) {
	throw new Error('React app mount was not scheduled after the loader.');
}

animationFrames.shift()();

if (!roots['zmsh-react-settings-root'].tree) {
	throw new Error('React settings root did not mount.');
}

function collectNodes(tree) {
	const items = [];
	function walk(node) {
		if (!node || typeof node !== 'object') {
			return;
		}

		items.push(node);
		(node.children || []).flat(Infinity).forEach(walk);
	}
	walk(tree);
	return items;
}

function collectText(tree) {
	if (typeof tree === 'string' || typeof tree === 'number') {
		return String(tree);
	}
	if (Array.isArray(tree)) {
		return tree.map(collectText).join('');
	}
	if (!tree || typeof tree !== 'object') {
		return '';
	}
	return collectText(tree.children || []);
}

const nodes = collectNodes(roots['zmsh-react-settings-root'].tree);
if (!nodes.some((node) => node.props && node.props.className === 'zm_settings_top_grid')) {
	throw new Error('Responsive settings top grid did not render.');
}
const names = new Set();
nodes.forEach((node) => {
	if (!node || typeof node !== 'object') {
		return;
	}

	if (node.props && node.props.name) {
		names.add(node.props.name);
	}
});

// ToggleControl drops the name of a switch before WordPress 7.0. Then the settings have to put it on the checkbox.
const switches = nodes.filter((node) => node.props && String(node.props.className).startsWith('zm_native_toggle'));
switches.forEach((node) => {
	const expected = collectNodes(node).find((child) => child.props && child.props.type === 'checkbox').props;
	const attributes = {};
	node.props.ref(null);
	node.props.ref({ querySelector: () => ({ setAttribute(name, value) { attributes[name] = String(value); } }) });
	if (!attributes.name || ['name', 'value', 'aria-describedby'].some((name) => (attributes[name] || null) !== (expected[name] || null))) {
		throw new Error(`The checkbox of ${expected.name} should get its own name, value and description. Got ${JSON.stringify(attributes)}.`);
	}
});
if (switches.length < 20) {
	throw new Error(`Expected the switches of all networks and placements. Got ${switches.length}.`);
}

const phpGenerator = nodes.find((node) => node.props && String(node.props.className).includes('get_phpcode'));
const shortcodeGenerator = nodes.find((node) => node.props && String(node.props.className).includes('get_shortcode'));
const codeModal = nodes.find((node) => node.props && node.props.id === 'zm-sh-thick-box');
const modalTitle = nodes.find((node) => node.props && node.props.id === 'zm-sh-code-modal-title');
const modalClose = nodes.find((node) => node.props && node.props.className === 'close');
if (!phpGenerator || phpGenerator.type !== 'button' || phpGenerator.props.type !== 'button' || !shortcodeGenerator || shortcodeGenerator.type !== 'button' || !codeModal || codeModal.props.role !== 'dialog' || codeModal.props['aria-modal'] !== 'true' || codeModal.props['aria-labelledby'] !== 'zm-sh-code-modal-title' || !modalTitle || !modalClose || modalClose.children.join('') !== 'Close') {
	throw new Error('Code generator modal controls should use accessible buttons and dialog semantics.');
}
if (!sourceCode.includes('this.modalTrigger = trigger || null') || !sourceCode.includes('this.modalTrigger.focus()') || !sourceCode.includes('this.modalCloseButton.focus()') || !sourceCode.includes('handleModalKeyDown') || !sourceCode.includes("event.key === 'Escape'")) {
	throw new Error('Code generator modal should restore focus to its trigger.');
}
if (adminCss.includes('.zm_frontend_js_badge:hover::after') || adminCss.includes('.zm_frontend_js_badge:focus::after') || !adminCss.includes('.zm_frontend_js_badge.is-tooltip-open::after')) {
	throw new Error('Frontend JavaScript badges must close on Escape while focus remains.');
}
const frontendBadgeUses = sourceCode.match(/e\(FrontendJsBadge/g) || [];
if (frontendBadgeUses.length !== 1 || !sourceCode.includes('frontendJsFeature: feature') || !sourceCode.includes('frontendJsFeature: props.frontendJsFeature')) {
	throw new Error('Frontend JavaScript badges must be owned by the shared toggle components without duplicate checkbox rendering.');
}

const retiredNames = ['zm_shbt_fld[g_analytics]', 'zm_shbt_fld[use_port]'];
const requiredNames = settingsSchema.field_names.filter((name) => !retiredNames.includes(name));
if (retiredNames.some((name) => names.has(name))) {
	throw new Error('Retired controls must not submit replacement values.');
}

const missing = requiredNames.filter((name) => !names.has(name));
if (missing.length > 0) {
	throw new Error(`Missing legacy field names: ${missing.join(', ')}`);
}

const appearanceField = nodes.find(
	(node) => node.props && node.props.name === 'zm_shbt_fld[button_appearance]'
);
const appearancePreview = nodes.find(
	(node) => node.props && String(node.props.className || '').includes('hssb-appearance--minimal')
);
if (!appearanceField || appearanceField.props.value !== 'minimal' || appearanceField.props.options.length !== 4 || !appearancePreview) {
	throw new Error('Button appearance control and shared-CSS live preview did not render.');
}
appearanceField.props.onChange('framed');
if (appInstance.state.options.button_appearance !== 'framed') {
	throw new Error('Button appearance changes should update canonical settings state.');
}

[
	[ 'button_size', 'large' ], [ 'button_color', 'own' ], [ 'button_color', 'white' ], [ 'button_color', 'mono' ],
	[ 'button_alignment', 'center' ], [ 'show_labels', true ],
	[ 'mobile_floating_style', 'hidden' ], [ 'floating_position', 'bottom' ], [ 'floating_singular_only', true ],
	[ 'product_summary', true ], [ 'hide_on_customer_pages', true ], [ 'campaign_name', 'Share buttons' ],
	[ 'default_share_image', 'https://example.org/share.jpg' ], [ 'heading_tag', 'p' ], [ 'announce_new_tab', true ],
].forEach(([key, value]) => {
	nodes.find((node) => node.props && node.props.name === `zm_shbt_fld[${key}]`).props.onChange(value);
	if (appInstance.state.options[key] !== value) {
		throw new Error(`${key} changes should update canonical settings state.`);
	}
});
const styledPreview = collectNodes(appInstance.render()).find(
	(node) => node.props && String(node.props.className || '').includes('hssb-size--large hssb-color--mono hssb-labels')
);
if (!collectNodes(appInstance.render()).some((node) => node.props && node.props.id === 'mobile_floating_style' && node.props.help === 'No rails here.')) {
	throw new Error('The small-screen choice should explain itself.');
}
if (!styledPreview || !collectText(styledPreview).includes('facebook')) {
	throw new Error('The live preview should show the size, color and label choices.');
}

// The media window belongs to users who may upload files. The others type the address.
const imageField = () => collectNodes(appInstance.render()).find((node) => node.props && node.props.className === 'zm_image_input');
const chooseButton = () => collectNodes(imageField()).find((node) => node.type === 'button');
if (chooseButton() || collectNodes(imageField()).find((node) => node.props && node.props.name === 'zm_shbt_fld[default_share_image]').props.type !== 'url') {
	throw new Error('Without the media window the default image is an address field.');
}
const mediaFrames = [];
context.window.wp.media = (options) => {
	const frame = { options, on(name, callback) { this[name] = callback; }, open() { mediaFrames.push(this); } };
	return frame;
};
chooseButton().props.onClick();
mediaFrames[0].state = () => ({ get: () => ({ first: () => ({ toJSON: () => ({ url: 'https://example.org/chosen.jpg', width: 1200 }) }) }) });
mediaFrames[0].select();
delete context.window.wp.media;
if (mediaFrames.length !== 1 || mediaFrames[0].options.library.type !== 'image' || appInstance.state.options.default_share_image !== 'https://example.org/chosen.jpg') {
	throw new Error('A picture of the media library should fill the address field.');
}
const shownPicture = collectNodes(imageField()).find((node) => node.type === 'img');
if (!shownPicture || shownPicture.props.src !== 'https://example.org/chosen.jpg' || shownPicture.props.alt !== '') {
	throw new Error('The settings should show the picture behind the address.');
}
appInstance.state.options.default_share_image = '';
if (collectNodes(imageField()).some((node) => node.type === 'img')) {
	throw new Error('Without an address there is no picture.');
}

// A reset asks first. The form holds the old values, so the page loads again.
const resetButton = () => collectNodes(appInstance.render()).find((node) => node.type === 'button' && collectText(node) === 'Reset settings');
const sentRequests = [];
const ajaxBefore = jqueryMock.ajax;
const noticeBefore = appInstance.showNotice;
[
	{ agreed: false, requests: 0, reloads: 0, notice: null },
	{ agreed: true, response: { success: true }, requests: 1, reloads: 1, notice: null },
	{ agreed: true, response: { success: false, data: { message: 'No.' } }, requests: 1, reloads: 0, notice: 'No.' },
	{ agreed: true, failed: { responseJSON: { data: { message: 'Not written.' } } }, requests: 1, reloads: 0, notice: 'Not written.' },
	{ agreed: true, failed: {}, requests: 1, reloads: 0, notice: 'Settings could not be reset. Try again.' },
].forEach(({ agreed, response, failed, requests, reloads, notice }, index) => {
	let loads = 0;
	let shown = null;
	sentRequests.length = 0;
	context.window.confirm = (question) => question.startsWith('Reset all settings') && agreed;
	context.window.location = { reload() { loads++; } };
	appInstance.showNotice = (message, kind) => { shown = kind === 'error' ? message : `${kind}?`; };
	jqueryMock.ajax = (options) => {
		sentRequests.push(options);
		const promise = {
			done(callback) { if (response) { callback(response); } return promise; },
			fail(callback) { if (failed) { callback(failed); } return promise; },
		};
		return promise;
	};
	resetButton().props.onClick();
	if (sentRequests.length !== requests || loads !== reloads || shown !== notice) {
		throw new Error(`Reset, case ${index}: ${JSON.stringify([sentRequests.length, loads, shown])}`);
	}
	if (requests && (sentRequests[0].type !== 'POST' || JSON.stringify(sentRequests[0].data) !== JSON.stringify({ action: 'hssb_reset_settings', nonce: 'test-preview-nonce' }))) {
		throw new Error('A reset should send its action and the nonce.');
	}
});
jqueryMock.ajax = ajaxBefore;
appInstance.showNotice = noticeBefore;
delete context.window.confirm;
delete context.window.location;

// The choices for WooCommerce show in a shop, or while the stored settings hold one of them.
const settingsData = context.window.zm_sh_react_settings;
[
	{ active: true, stored: false, fields: 2, note: false },
	{ active: false, stored: false, fields: 0, note: false },
	{ active: false, stored: true, fields: 2, note: true },
].forEach(({ active, stored, fields, note }) => {
	settingsData.woocommerce_active = active;
	settingsData.options.hide_on_customer_pages = stored;
	appInstance.state.options.hide_on_customer_pages = false;
	const screen = collectNodes(appInstance.render());
	const shown = screen.filter((node) => node.props && /\[(product_summary|hide_on_customer_pages)\]$/.test(node.props.name || '')).length;
	const explained = screen.some((node) => node.type === 'p' && collectText(node).includes('WooCommerce is not active'));
	if (shown !== fields || explained !== note) {
		throw new Error(`WooCommerce ${active ? 'on' : 'off'}, stored ${stored}: ${shown} fields, note ${explained}.`);
	}
});

// The row under the product summary has the shape of After post, so that choice stays in reach.
[ false, true ].forEach((productSummary) => {
	appInstance.state.options.product_summary = productSummary;
	appInstance.state.options.show_in.show_after_post = false;
	const shapes = collectNodes(appInstance.render()).filter((node) => node.props && node.props.name === 'zm_shbt_fld[show_after_post]');
	if (shapes.length !== 1 || (shapes[0].type === 'select') !== productSummary) {
		throw new Error('After post, switched off, should offer its shape only while the product row uses it.');
	}
});

const audienceKeys = [
	'show_for_current_user',
	'show_for_logged_in_user',
	'show_for_logged_out_user',
];
audienceKeys.forEach((key) => {
	const audienceFields = nodes.filter(
		(node) =>
			node.props &&
			node.props.name === `zm_shbt_fld[${key}]`
	);
	const hidden = audienceFields.find((node) => node.props.type === 'hidden');
	const toggle = audienceFields.find((node) => node.props.type === 'checkbox');
	if (!hidden || hidden.props.value !== '0' || !toggle) {
		throw new Error(`Audience ${key} must serialize an explicit true or false value.`);
	}
});
const currentUserToggle = nodes.find(
	(node) =>
		node.props &&
		node.props.name === 'zm_shbt_fld[show_for_current_user]' &&
		node.props.type === 'checkbox'
);
if (!currentUserToggle || currentUserToggle.props.checked !== false) {
	throw new Error('Current-user audience setting did not retain its saved false value.');
}
currentUserToggle.props.onChange(true);
if (appInstance.state.options.show_for_current_user !== true) {
	throw new Error('Audience toggles should update canonical settings state.');
}

const profileFields = nodes.filter((node) => node.props && String(node.props.name || '').indexOf('zm_shbt_fld[profile_links][') === 0);
const facebookProfile = profileFields.find((node) => node.props.name === 'zm_shbt_fld[profile_links][facebook]');
const xProfile = profileFields.find((node) => node.props.name === 'zm_shbt_fld[profile_links][x]');
const mailProfile = profileFields.find((node) => node.props.name === 'zm_shbt_fld[profile_links][mail]');
if (profileFields.length !== context.window.zm_sh_react_settings.profile_networks.length || !facebookProfile || facebookProfile.props.value !== 'https://www.facebook.com/example' || !xProfile || xProfile.props.value !== 'https://x.com/example' || !mailProfile || mailProfile.props.placeholder !== 'mailto:hello@example.com') {
	throw new Error('Profile-link settings should render one independent destination for every canonical network.');
}
facebookProfile.props.onChange('https://www.facebook.com/updated');
if (appInstance.state.options.profile_links.facebook !== 'https://www.facebook.com/updated') {
	throw new Error('Profile-link edits should update the canonical nested settings state.');
}

const youtubeProfile = profileFields.find((node) => node.props.name === 'zm_shbt_fld[profile_links][youtube]');
const rssProfile = profileFields.find((node) => node.props.name === 'zm_shbt_fld[profile_links][rss]');
if (youtubeProfile.props.label !== 'YouTube profile URL' || youtubeProfile.props.help !== 'HTTPS links only.' || rssProfile.props.label !== 'RSS feed URL' || rssProfile.props.help !== 'HTTPS links only. The chosen icon set has no icon for this network, so the link does not show.') {
	throw new Error('A profile field should say when the chosen icon set has no icon for its network.');
}
const buildersProfile = profileFields.find((node) => node.props.name === 'zm_shbt_fld[profile_links][constructor]').props;
if (buildersProfile.label !== 'Builders profile URL' || buildersProfile.value !== '' || buildersProfile.help !== rssProfile.props.help) {
	throw new Error(`A network called "constructor" is one like the others. Got ${buildersProfile.label}, ${buildersProfile.value}, ${buildersProfile.help}`);
}
if (!nodes.some((node) => node.type === 'img' && node.props.src === '/youtube.png') || names.has('zm_shbt_fld[icons][youtube]') || names.has('zm_shbt_fld[share_templates][youtube]')) {
	throw new Error('A network without a share address should have a profile link and no share button.');
}

const placementProfileFields = nodes.filter((node) => node.props && String(node.props.name || '').indexOf('zm_shbt_fld[profile_link_placements][') === 0);
const leftPlacementProfiles = placementProfileFields.filter((node) => node.props.name === 'zm_shbt_fld[profile_link_placements][show_left]');
if (placementProfileFields.length !== 4 || leftPlacementProfiles.length !== 1 || leftPlacementProfiles[0].props.value !== 'inherit') {
	throw new Error('Each automatic placement should expose an additive profile-link inheritance control.');
}
leftPlacementProfiles[0].props.onChange('none');
if (appInstance.state.options.profile_link_placements.show_left !== 'none') {
	throw new Error('Placement profile-link controls should update their isolated nested setting.');
}

const profileGridCss = adminCss.match(/\.hssb-profile-link-grid\s*\{[^}]*\}/);
if (!profileGridCss || !profileGridCss[0].includes('grid-template-columns: repeat(2, minmax(0, 1fr))') || !adminCss.includes('@media screen and (max-width: 600px)')) {
	throw new Error('Profile-link settings should use a responsive two-column layout.');
}

const facebookTemplate = nodes.find((node) => node.props && node.props.id === 'share_template_facebook_0');
const xTemplate = nodes.find((node) => node.props && node.props.id === 'share_template_x_0');
const networkColumns = nodes.filter((node) => node.props && node.props.className === 'zm_network_column');
const facebookPrefix = nodes.find((node) => node.props && node.props.className === 'zm_template_prefix' && node.children && node.children[0].includes('facebook.com'));
const facebookSerializedTemplate = nodes.find((node) => node.props && node.props.name === 'zm_shbt_fld[share_templates][facebook]');
const xInitialSerializedTemplate = nodes.find((node) => node.props && node.props.name === 'zm_shbt_fld[share_templates][x]');
const telegramSerializedTemplate = nodes.find((node) => node.props && node.props.name === 'zm_shbt_fld[share_templates][telegram]');
const facebookPlaceholder = nodes.find((node) => node.props && node.props.className === 'zm_template_placeholder' && node.children && node.children[0] === '%%permalink%%');
if (!facebookTemplate || facebookTemplate.props.className !== 'zm_template_parameter_editor' || !facebookTemplate.props.contentEditable || !facebookPrefix || !facebookPlaceholder || !facebookSerializedTemplate || facebookSerializedTemplate.props.value !== '' || networkColumns.length !== 2) {
	throw new Error('Canonical templates should show a fixed URL and separately editable parameter values.');
}

if (!xTemplate || xTemplate.props.className !== 'zm_template_parameter_editor' || xTemplate.props.role !== 'combobox' || xTemplate.props['aria-autocomplete'] !== 'list' || xTemplate.props['aria-haspopup'] !== 'listbox') {
	throw new Error('Saved platform template override did not render.');
}
if (!xInitialSerializedTemplate || xInitialSerializedTemplate.props.value !== 'https://example.com/custom?url=%%permalink%%') {
	throw new Error('Hidden templates should retain the exact saved full URL.');
}
if (!telegramSerializedTemplate || telegramSerializedTemplate.props.value !== 'https://t.me/share/url?url=%%permalink%%') {
	throw new Error('Collapsed network panels should preserve saved template overrides.');
}

if (nodes.some((node) => node.props && node.props.className === 'zm_template_placeholders') || sourceCode.includes('Insert into selected value') || sourceCode.includes('zm_template_parameter_value')) {
	throw new Error('Retired placeholder insertion controls should not render.');
}

const parameterListCss = adminCss.match(/\.zm_template_parameter_list\s*\{[^}]*\}/);
if (!parameterListCss || !parameterListCss[0].includes('border: 1px solid #c3c4c7') || !adminCss.includes('.zm_template_parameter_list:focus-within') || !adminCss.includes('var(--zmsh-accent)')) {
	throw new Error('Template parameter editor should keep a neutral resting border and scheme-aware active state.');
}

const prefixCss = adminCss.match(/\.zm_template_prefix\s*\{[^}]*\}/);
if (!prefixCss || !prefixCss[0].includes('background: #f0f0f1') || !prefixCss[0].includes('border-left: 3px solid #c3c4c7') || prefixCss[0].includes('border: 1px solid')) {
	throw new Error('Share URL prefix should render as static code context, not as an input-like control.');
}

const networkColumnsCss = adminCss.match(/\.zm_network_columns\s*\{[^}]*\}/);
const networkColumnCss = adminCss.match(/\.zm_network_column\s*\{[^}]*\}/);
if (!networkColumnsCss || !networkColumnsCss[0].includes('grid-template-columns: repeat(2, minmax(0, 1fr))') || !networkColumnCss || !networkColumnCss[0].includes('display: flex') || !networkColumnCss[0].includes('flex-direction: column')) {
	throw new Error('Social networks should use independent desktop column stacks.');
}

const networkTemplateCss = adminCss.match(/\.zm_network_template\s*\{[^}]*\}/);
const sharedPanelToggleCss = adminCss.match(/\.zm_panel_toggle\s*\{[^}]*\}/);
const sharedPanelIdentityCss = adminCss.match(/\.zm_panel_identity\s*\{[^}]*\}/);
if (!networkTemplateCss || !sharedPanelToggleCss || !sharedPanelToggleCss[0].includes('min-height: 74px') || !sharedPanelIdentityCss) {
	throw new Error('Placement and social network cards should use the same identity header anatomy.');
}

const expandablePanelCss = adminCss.match(/\.zm_expandable_toggle_panel_details\s*\{[^}]*\}/);
if (!expandablePanelCss || !expandablePanelCss[0].includes('border: 1px solid var(--zmsh-inner-border)') || !expandablePanelCss[0].includes('border-top: 0') || !adminCss.includes('.zm_native_toggle.zm_panel_toggle') || adminCss.includes('background: #f7fbff')) {
	throw new Error('Enabled placements should use the shared joined inner-border detail panel, not a tinted selected card.');
}

const panelSwitches = nodes.filter((node) => node.props && String(node.props.name || '').match(/\[(?:show_in|icons)\]\[/) && 'checked' in node.props);
const switchText = (node) => typeof node === 'string' ? node : ((node && node.children) || []).flat(Infinity).map(switchText).join('');
panelSwitches.forEach((node) => {
	if (!/^\S.*: (?:Enabled|Disabled)/.test(switchText(node.props.label))) {
		throw new Error(`The ${node.props.name} switch does not say what it controls.`);
	}
	if (!nodes.some((candidate) => candidate.type === 'p' && candidate.props.id && candidate.props.id === node.props['aria-describedby'])) {
		throw new Error(`The ${node.props.name} switch is not connected to its description.`);
	}
});
if (panelSwitches.length !== 4 + schemaIconIds.length) {
	throw new Error(`Expected every placement and network switch, found ${panelSwitches.length}.`);
}

const expandablePanelUses = sourceCode.match(/e\(ExpandableTogglePanel/g) || [];
if (expandablePanelUses.length < 2 || !adminCss.includes('.zm_expandable_toggle_panel.is-enabled > .zm_native_toggle')) {
	throw new Error('Placement and social network items should share the expandable toggle-panel component.');
}

if (!settingsImplementationCode.includes("'preview_url'") || !settingsImplementationCode.includes("'preview_urls'") || !sourceCode.includes('function getIconPreview') || !sourceCode.includes('networkPreviewType') || !nodes.some((node) => node.props && node.props.className === 'zm_panel_marker zm_network_marker')) {
	throw new Error('Social network card headers should expose the active icon-set marker.');
}

if (!settingsImplementationCode.includes("strlen( $query ) < 2") || !/'posts_per_page'\s*=>\s*20/.test(settingsImplementationCode) || !/'no_found_rows'\s*=>\s*true/.test(settingsImplementationCode) || !sourceCode.includes("trim().length < 2")) {
	throw new Error('Exclude content search should reject short queries and keep the server query bounded.');
}

if (!sourceCode.includes('excludeSearchRequest') || !sourceCode.includes('excludeSearchRequest.abort') || !sourceCode.includes('request !== self.excludeSearchRequest')) {
	throw new Error('Exclude content search should prevent stale responses from replacing newer suggestions.');
}

const settingsSectionCss = adminCss.match(/\.zm_settings_section\s*\{[^}]*\}/);
if (!settingsSectionCss || !settingsSectionCss[0].includes('border-left: 3px solid var(--zmsh-accent-light)')) {
	throw new Error('Top-level settings sections should use the scheme-aware accent border.');
}

if (!sourceCode.includes("className: 'zm_network_columns zm_placement_columns'") || !sourceCode.includes('var placementColumns = [')) {
	throw new Error('Placement cards should use explicit independent columns so collapsed cards do not inherit a neighboring card height.');
}

xTemplate.props.onFocus();
appInstance.getTemplateSelection = function () { return { start: 0, end: 0 }; };
appInstance.insertSharePlaceholder('x', '%%imageurl%%');
if (appInstance.state.options.share_templates.x !== 'https://example.com/custom?url=%%imageurl%%%%permalink%%') {
	throw new Error('Template placeholder insertion did not preserve the selection offset.');
}

appInstance.getTemplateSelection = function () { return null; };
const editorAfterInsertion = collectNodes(appInstance.render()).find((node) => node.props && node.props.id === 'share_template_x_0');
// A field in a browser has an element for each placeholder and text nodes for the rest.
const asText = (textContent) => ({ nodeType: 3, textContent });
const inElement = (textContent) => ({ nodeType: 1, textContent });
const fieldOf = (...childNodes) => ({ childNodes, textContent: childNodes.map((node) => node.textContent).join('') });
const typedField = (...texts) => fieldOf(...texts.map((text) => (/^%%[a-z]+%%$/.test(text) ? inElement(text) : asText(text))));
const plainTextValue = 'ordinary text ';
appInstance.getTemplateSelection = function () { return { start: plainTextValue.length, end: plainTextValue.length }; };
editorAfterInsertion.props.onInput({ currentTarget: typedField(plainTextValue) });
if (appInstance.state.templateAutocomplete) {
	throw new Error('Ordinary spaces should not open the placeholder listbox.');
}

const triggerValue = 'ordinary text %%';
appInstance.getTemplateSelection = function () { return { start: triggerValue.length, end: triggerValue.length }; };
editorAfterInsertion.props.onInput({ currentTarget: typedField(triggerValue) });
if (!appInstance.state.templateAutocomplete) {
	throw new Error('Typing %% should open the placeholder listbox at the caret.');
}
const triggerEditor = collectNodes(appInstance.render()).find((node) => node.props && node.props.id === 'share_template_x_0');
if (!triggerEditor || triggerEditor.props.key !== editorAfterInsertion.props.key) {
	throw new Error('Normal typing should not remount the contenteditable editor.');
}

let compositionPrevented = false;
editorAfterInsertion.props.onKeyDown({
	key: 'Enter',
	isComposing: true,
	currentTarget: {},
	preventDefault() { compositionPrevented = true; },
});
if (compositionPrevented || !appInstance.state.templateAutocomplete || appInstance.state.options.share_templates.x !== 'https://example.com/custom?url=ordinary text %%') {
	throw new Error('IME composition Enter should not select an autocomplete option.');
}

editorAfterInsertion.props.onKeyDown({
	key: 'Enter',
	currentTarget: {},
	preventDefault() {},
});
if (appInstance.state.templateAutocomplete || appInstance.state.options.share_templates.x !== 'https://example.com/custom?url=ordinary text %%title%%') {
	throw new Error('Selecting a typed %% suggestion should replace the trigger characters exactly once.');
}
const normalizedEditorNodes = collectNodes(appInstance.render());
const normalizedEditor = normalizedEditorNodes.find((node) => node.props && node.props.id === 'share_template_x_0');
const normalizedPlaceholder = normalizedEditorNodes.find((node) => node.props && node.props.className === 'zm_template_placeholder' && node.children && node.children[0] === '%%title%%');
if (!normalizedEditor || normalizedEditor.props.key === triggerEditor.props.key || collectText(normalizedEditor) !== 'ordinary text %%title%%' || !normalizedPlaceholder) {
	throw new Error('Autocomplete insertion should remount the editor from safe styled state children.');
}

let prevented = false;
editorAfterInsertion.props.onKeyDown({
	ctrlKey: true,
	key: ' ',
	currentTarget: {},
	preventDefault() { prevented = true; },
});
if (!prevented || !appInstance.state.templateAutocomplete) {
	throw new Error('Ctrl+Space should open the placeholder listbox without inserting text.');
}

editorAfterInsertion.props.onKeyDown({
	key: 'Escape',
	currentTarget: {},
	preventDefault() {},
});
if (appInstance.state.templateAutocomplete) {
	throw new Error('Escape should close the placeholder listbox.');
}

editorAfterInsertion.props.onKeyDown({
	ctrlKey: true,
	key: ' ',
	currentTarget: {},
	preventDefault() {},
});

let autocompleteNodes = collectNodes(appInstance.render());
const listbox = autocompleteNodes.find((node) => node.props && node.props.role === 'listbox');
if (!listbox || listbox.props['aria-label'] !== 'Insert share parameter placeholder') {
	throw new Error('Placeholder suggestions should render as an accessible listbox.');
}
const activeEditor = autocompleteNodes.find((node) => node.props && node.props.id === 'share_template_x_0');
if (!activeEditor || activeEditor.props['aria-controls'] !== listbox.props.id || activeEditor.props['aria-expanded'] !== true) {
	throw new Error('The active editor should expose its combobox/listbox relationship.');
}

editorAfterInsertion.props.onKeyDown({
	key: 'ArrowDown',
	currentTarget: {},
	preventDefault() {},
});
if (appInstance.state.templateAutocomplete.selectedIndex !== 1) {
	throw new Error('ArrowDown should change the active placeholder suggestion.');
}

editorAfterInsertion.props.onKeyDown({
	key: 'ArrowUp',
	currentTarget: {},
	preventDefault() {},
});
if (appInstance.state.templateAutocomplete.selectedIndex !== 0) {
	throw new Error('ArrowUp should change the active placeholder suggestion.');
}

editorAfterInsertion.props.onKeyDown({
	key: 'ArrowDown',
	currentTarget: {},
	preventDefault() {},
});

appInstance.getTemplateSelection = function () {
	const value = appInstance.getShareTemplateParameters('x')[0].value;
	return { start: value.length, end: value.length };
};
editorAfterInsertion.props.onKeyDown({
	key: 'Enter',
	currentTarget: {},
	preventDefault() {},
});
if (appInstance.state.templateAutocomplete || !appInstance.state.options.share_templates.x.endsWith('%%permalink%%')) {
	throw new Error('Enter should insert the selected placeholder and close the listbox.');
}

const updatedTemplateNodes = collectNodes(appInstance.render());
const xSerializedTemplate = updatedTemplateNodes.find((node) => node.props && node.props.name === 'zm_shbt_fld[share_templates][x]');
if (!xSerializedTemplate || xSerializedTemplate.props.value !== appInstance.state.options.share_templates.x) {
	throw new Error('Template form serialization did not preserve the full URL contract.');
}

const xEditor = () => collectNodes(appInstance.render()).find((node) => node.props && node.props.id === 'share_template_x_0');
function typeIntoX(field, event) {
	appInstance.getTemplateSelection = () => ({ start: field.textContent.length, end: field.textContent.length });
	xEditor().props.onInput(Object.assign({ currentTarget: field }, event));
	return xEditor().props.key;
}
typeIntoX(typedField('see ', '%%title%%'));
if (appInstance.state.templateAutocomplete) {
	throw new Error('The end of a placeholder should not open the placeholder listbox.');
}
typeIntoX(typedField('see ', '%%title%%', '%%'));
if (!appInstance.state.templateAutocomplete) {
	throw new Error('Typing %% right after a placeholder should open the placeholder listbox.');
}
// Browsers put text that is typed next to a placeholder into its element.
const intoPlaceholder = fieldOf(asText('see '), inElement('%%title%%!'));
[
	intoPlaceholder,
	fieldOf(inElement('%%title%%!'), asText(' b')),
	fieldOf(inElement('%%title%')),
	fieldOf(asText('see '), inElement('')),
	fieldOf(asText('%%title%%')),
].forEach((field) => {
	const key = typeIntoX(typedField('plain'));
	if (typeIntoX(field) === key) {
		throw new Error(`"${field.textContent}" should remount the editor, because its elements do not match the text.`);
	}
});
const inOrderKey = typeIntoX(typedField('see ', '%%title%%'));
if (typeIntoX(intoPlaceholder, { nativeEvent: { isComposing: true } }) !== inOrderKey) {
	throw new Error('Text that an input method composes should not remount the editor.');
}
const newKey = typeIntoX(intoPlaceholder);
if (newKey === inOrderKey || collectText(xEditor()) !== 'see %%title%%!' || xEditor().children.flat(Infinity).length !== 3) {
	throw new Error('Text inside a placeholder should remount the editor with the text next to the placeholder.');
}
const focused = [];
const newField = { focus() { focused.push('focus'); } };
appInstance.setTemplateSelection = (field, start, end) => focused.push(field === newField, start, end);
appInstance.templateFields['x:0'] = newField;
appInstance.restoreTemplateSelections();
appInstance.restoreTemplateSelections();
if (focused.join() !== 'focus,true,14,14') {
	throw new Error(`A remounted editor should get the cursor of the old one, once. Got ${focused.join()}.`);
}
const fieldThatStays = typedField('see ', '%%title%%', '!?');
if (typeIntoX(fieldThatStays) !== newKey) {
	throw new Error('Text next to a placeholder should not remount the editor again.');
}
appInstance.templateFields['x:0'] = fieldThatStays;
appInstance.restoreTemplateSelections();
if (focused.length !== 4) {
	throw new Error('An editor that stays should keep its own cursor.');
}
appInstance.resetShareTemplate('x');
if (xEditor().props.key === newKey || collectText(xEditor()) !== '%%permalink%%') {
	throw new Error('Restore defaults should show the default template in the editor.');
}

const excludeTokenField = nodes.find((node) => node.props && node.props.className === 'mock-form-token-field');
if (!excludeTokenField || excludeTokenField.props.value.join('|') !== '#42 - About (page)|#43 - Contact (page)|#44 - Sample page (page)|aefs') {
	throw new Error('Exclude CSV value did not render as WordPress tokens.');
}

const legacyPlacement = nodes.find((node) => node.props && node.props.name === 'zm_shbt_fld[show_in][show_left]');
if (!legacyPlacement || legacyPlacement.props.checked !== true) {
	throw new Error('Legacy saved placement shape did not normalize to enabled.');
}

const beforePostShape = nodes.find((node) => node.type === 'select' && node.props && node.props.name === 'zm_shbt_fld[show_before_post]');
if (beforePostShape) {
	throw new Error('Disabled placement controls should remain collapsed.');
}

legacyPlacement.props.onChange(false);
const collapsedPlacementNodes = collectNodes(appInstance.render());
if (collapsedPlacementNodes.find((node) => node.type === 'select' && node.props && node.props.name === 'zm_shbt_fld[show_left]')) {
	throw new Error('Disabling a placement should collapse its button shape control.');
}

legacyPlacement.props.onChange(true);
const expandedPlacementNodes = collectNodes(appInstance.render());
if (!expandedPlacementNodes.find((node) => node.type === 'select' && node.props && node.props.name === 'zm_shbt_fld[show_left]')) {
	throw new Error('Enabling a placement should reveal its existing button shape control.');
}

excludeTokenField.props.onChange(['#42 - About (page)', '#44 - Sample page (page)']);
const excludeNodes = collectNodes(appInstance.render());
const excludeHiddenInput = excludeNodes.find((node) => node.props && node.props.name === 'zm_shbt_fld[excludes]');
if (!excludeHiddenInput || excludeHiddenInput.props.value !== '42,44') {
	throw new Error('Exclude tokens did not preserve the comma-separated saving format.');
}

const shortcodeTextarea = nodes.find((node) => node.type === 'textarea' && node.props && node.props.id === 'copy_shortcode');
if (!shortcodeTextarea) {
	throw new Error('Code generator textarea was not rendered.');
}

const expectedShortcode = `[zm_sh_btn iconset='bootstrap-solid' iconset_type='square' icons='${enabledSchemaIconIds.join(',')}']`;
if (shortcodeTextarea.props.value !== expectedShortcode) {
	throw new Error(`Unexpected shortcode output: ${shortcodeTextarea.props.value}`);
}

if (!sourceCode.includes("$options['icons']\\t\\t\\t= array( '")) {
	throw new Error('PHP code generator no longer matches the legacy icons assignment spacing.');
}

if (collectText(phpGenerator) !== '<\\?> Get PHP Code' || collectText(shortcodeGenerator) !== '[] Get Shortcode') {
	throw new Error('Code generator action labels were not rendered.');
}

const modal = nodes.find((node) => node.type === 'div' && node.props && node.props.id === 'zm-sh-thick-box');
if (!modal) {
	throw new Error('Legacy modal id #zm-sh-thick-box was not rendered.');
}

const phpGeneratorAction = nodes.find((node) => node.type === 'button' && node.props && String(node.props.className).includes('get_phpcode'));
if (!phpGeneratorAction || typeof phpGeneratorAction.props.onClick !== 'function') {
	throw new Error('PHP code generator click handler was not rendered.');
}

phpGeneratorAction.props.onClick({ currentTarget: { focus() {} } });
if (!appInstance) {
	throw new Error('React settings class instance was not captured.');
}
const rerenderedTree = appInstance.render();
const rerenderedNodes = collectNodes(rerenderedTree);
const phpTextarea = rerenderedNodes.find((node) => node.type === 'textarea' && node.props && node.props.id === 'copy_shortcode');
const expectedPhpFragment = `$options['icons']\t\t\t= array( '${enabledSchemaIconIds.join("', '")}' );`;

if (!phpTextarea || !phpTextarea.props.value.includes(expectedPhpFragment)) {
	throw new Error('PHP code generator output did not include the expected legacy icon assignment.');
}

// The arrows of the button order list move one button. A hidden field sends the order of all networks.
const screenNode = (matches) => collectNodes(appInstance.render()).find((node) => node.props && matches(node.props));
const sentOrder = () => screenNode((props) => props.name === 'zm_shbt_fld[icon_order]').props.value;
const arrow = (label) => screenNode((props) => props['aria-label'] === label).props;
const [firstId, secondId] = enabledSchemaIconIds;
const lastId = enabledSchemaIconIds[enabledSchemaIconIds.length - 1];
if (sentOrder() !== schemaIconIds.join(',')) {
	throw new Error(`The settings should send the stored order of all networks. Got ${sentOrder()}.`);
}
[`Move ${firstId} earlier`, `Move ${lastId} later`].forEach((label) => {
	arrow(label).onClick();
	if (arrow(label)['aria-disabled'] !== true || sentOrder() !== schemaIconIds.join(',')) {
		throw new Error(`"${label}" has nowhere to go and should change nothing.`);
	}
});
// A network that is off, here Telegram, keeps its place among the others.
const withTelegram = (ids) => schemaIconIds.map((id) => (id === 'telegram' ? id : ids.shift())).join();
arrow(`Move ${firstId} later`).onClick();
if (sentOrder() !== withTelegram([secondId, firstId, ...enabledSchemaIconIds.slice(2)])) {
	throw new Error(`The first button should be second now. Got ${sentOrder()}.`);
}
arrow(`Move ${firstId} earlier`).onClick();
enabledSchemaIconIds.slice(1).forEach(() => arrow(`Move ${firstId} later`).onClick());
if (sentOrder() !== withTelegram([...enabledSchemaIconIds.slice(1), firstId])) {
	throw new Error(`The first button should be last now. Got ${sentOrder()}.`);
}
phpGeneratorAction.props.onClick({ currentTarget: { focus() {} } });
if (!screenNode((props) => props.id === 'copy_shortcode').props.value.includes(`'${lastId}', '${firstId}' );`)) {
	throw new Error('The code generator should follow the button order.');
}
const chosenOrder = sentOrder();
['reversed', 'bootstrap-solid'].forEach((iconset) => {
	appInstance.update('iconset', iconset);
	if (sentOrder() !== chosenOrder) {
		throw new Error(`The icon set ${iconset} should not change the button order. Got ${sentOrder()}.`);
	}
	// Only the second set has an icon for YouTube.
	const hasIcon = iconset === 'bootstrap-solid';
	const { help } = screenNode((props) => props.name === 'zm_shbt_fld[profile_links][youtube]').props;
	if (!!screenNode((props) => props.src === '/youtube.png') !== hasIcon || help.includes('no icon for this network') === hasIcon) {
		throw new Error(`The YouTube field should follow the icon set ${iconset}. Its help is: ${help}`);
	}
});

// Each placement can have a list of its own. A hidden field sends it as a text.
function same(found, expected, message) {
	if (JSON.stringify(found) !== JSON.stringify(expected)) {
		throw new Error(`${message} Expected ${JSON.stringify(expected)}, got ${JSON.stringify(found)}.`);
	}
}
const choose = (values) => Object.entries(values).forEach(([path, value]) => appInstance.update(path, value));
const partWith = (className, matches) => collectNodes(
	collectNodes(appInstance.render()).find(
		(node) => node.props && String(node.props.className).includes(className) && collectNodes(node).some(({ props }) => props && matches(props))
	)
);
const buttonsOf = (id) => partWith('zm_placement_buttons', (props) => props.id === `placement_icons_${id}`);
const sourceOf = (id) => buttonsOf(id).find((node) => node.type === 'select');
const labelsOf = (id) => buttonsOf(id).filter((node) => node.type === 'label');
const boxOf = (id, network) => collectNodes(labelsOf(id).find((node) => collectText(node) === network)).find((node) => node.type === 'input').props;
const orderOf = (id) => buttonsOf(id).filter((node) => node.type === 'li').map(collectText);
const sentList = (id) => (screenNode((props) => props.name === `zm_shbt_fld[placement_icons][${id}]`) || { props: { value: null } }).props.value;
const saysNone = (id) => buttonsOf(id).some((node) => node.type === 'p' && collectText(node).startsWith('No share button is chosen'));

same([sentList('show_right'), sourceOf('show_right')], ['mail', undefined], 'A placement that is off keeps its stored list.');
choose({ iconset: 'reversed' });
same(sentList('show_right'), 'mail', 'Another icon set should keep the list.');
choose({ iconset: 'bootstrap-solid', 'placement_icons.show_right': null });
same([sentList(''), sentList('show_right')], ['', null], 'The page should always say that it knows the lists.');
choose({ 'placement_icons.show_right': 'mail' });
choose({ product_summary: false });
same(sourceOf('product_summary'), undefined, 'The row under the product summary is off.');
choose({ 'show_in.show_left': true, 'show_in.show_after_post': true, product_summary: true });
const siteList = sentOrder().split(',').filter((id) => id !== 'telegram').join();
same([sentList('show_left'), sourceOf('show_left').props.value, labelsOf('show_left').length], [null, 'followed', 0], 'A placement shows the buttons of the site at first.');
same(
	['show_left', 'show_right', 'product_summary'].map((id) => sourceOf(id) && sourceOf(id).props.options.map(({ label }) => label)),
	[['Same as under Social Networks', 'Choose for this placement'], undefined, ['Same as After post', 'Choose for this placement']],
	'A placement that is on should say whose buttons it shows.'
);
const optionsBefore = appInstance.state.options;
sourceOf('show_left').props.onChange('own');
same([sentList('show_left'), sourceOf('show_left').props.value], [siteList, 'own'], 'A list of its own starts with the buttons of the site.');
same(optionsBefore.placement_icons, { show_right: 'mail' }, 'A change should leave the last state as it was.');

const [firstButton, secondButton] = siteList.split(',');
same(['telegram', firstButton].map((id) => boxOf('show_left', id).checked), [false, true], 'The boxes should show the list.');
boxOf('show_left', 'telegram').onChange();
boxOf('show_left', secondButton).onChange();
same(sentList('show_left'), [firstButton, ...siteList.split(',').slice(2), 'telegram'].join(), 'A new button goes to the end.');
same(sentOrder().split(',').length, schemaIconIds.length, 'The buttons of the site stay as they are.');

choose({ 'placement_icons.show_left': 'add-on,x,facebook,copy' });
same(orderOf('show_left'), ['x', 'facebook', 'copy'], 'A network without an icon does not show.');
buttonsOf('show_left').find((node) => node.props && node.props['aria-label'] === 'Move facebook earlier').props.onClick();
same(sentList('show_left'), 'add-on,facebook,x,copy', 'A network without an icon keeps its place.');
boxOf('show_left', 'x').onChange();
same(sentList('show_left'), 'add-on,facebook,copy', 'Only the button without a tick goes away.');

const listNames = (id) => buttonsOf(id).filter((node) => ['legend', 'ol'].includes(node.type)).map((node) => node.props['aria-label'] || collectText(node));
choose({ 'placement_icons.show_after_post': 'mail,line' });
sourceOf('product_summary').props.onChange('own');
same(sentList('product_summary'), 'mail,line', 'The row under the product summary starts with the buttons of After post.');
same(listNames('show_left'), ['Left side: Share buttons', 'Left side: Button order'], 'Each list should name its placement.');
same(listNames('product_summary'), ['Share buttons under the product summary', 'Share buttons under the product summary: Button order'], 'The list of the row should name the row.');
choose({ 'placement_icons.show_after_post': null, 'placement_icons.product_summary': null });
sourceOf('product_summary').props.onChange('own');
same([sentList('show_after_post'), sentList('product_summary')], [null, siteList], 'After post can follow the site again.');

choose({ 'placement_icons.show_left': 'x' });
same([orderOf('show_left'), saysNone('show_left')], [[], false], 'One button has no order.');
boxOf('show_left', 'x').onChange();
same([sentList('show_left'), saysNone('show_left')], ['', true], 'A placement can have no share button.');
boxOf('show_left', 'copy').onChange();
same([sentList('show_left'), saysNone('show_left')], ['copy', false], 'An empty list can get a button.');
choose({ 'placement_icons.show_left': 'add-on' });
same(saysNone('show_left'), true, 'A network without an icon is no button.');
sourceOf('show_left').props.onChange('followed');
same([sentList('show_left'), saysNone('show_left')], [null, false], 'A placement can show the buttons of the site again.');

// The panel of a network that only a placement shows is open and says so.
const panelState = (id) => {
	const panel = partWith('zm_network_item', (props) => props.name === `zm_shbt_fld[icons][${id}]`);
	return [
		panel.some(({ props }) => props && String(props.className).includes('zm_expandable_toggle_panel_details')),
		collectText(panel[0]).includes('Only a placement with its own choice shows this button.'),
	];
};
const OFF = [false, false];
choose({ icon_reddit: 0, icon_copy: 0, 'placement_icons.product_summary': null });
same([panelState('reddit'), panelState('copy')], [OFF, OFF], 'A network that nothing shows has a closed panel.');
[
	{ list: 'show_left', on: { 'show_in.show_left': true }, off: { 'show_in.show_left': false } },
	{ list: 'product_summary', on: { product_summary: true }, off: { product_summary: false } },
	// The row under the product summary can show these too.
	{ list: 'show_after_post', on: { 'show_in.show_after_post': false, product_summary: true }, off: { product_summary: false } },
].forEach(({ list, on, off }) => {
	choose({ [`placement_icons.${list}`]: 'x,reddit,copy', ...on });
	same([panelState('reddit'), panelState('copy'), panelState('x')], [[true, true], [true, true], [true, false]], `${list} on:`);
	choose(off);
	same([panelState('reddit'), panelState('copy'), sentList(list)], [OFF, OFF, 'x,reddit,copy'], `${list} off:`);
	choose({ [`placement_icons.${list}`]: null });
});
choose({ 'show_in.show_after_post': false, product_summary: true, 'placement_icons.show_after_post': 'x,reddit', 'placement_icons.product_summary': 'x,copy' });
same([panelState('reddit'), panelState('copy')], [OFF, [true, true]], 'The row with its own buttons does not show those of After post.');
choose({ 'placement_icons.show_after_post': null });

choose({ 'show_in.show_left': true, product_summary: true, 'placement_icons.show_left': 'x', 'placement_icons.product_summary': 'x' });
const [firstIcon] = settingsData.iconsets[0].icons;
firstIcon.preview_urls = { square: '/square.png', circle: '/circle.png' };
settingsData.iconsets[0].icons.push({ id: 'twitter', kind: 'share', name: 'old name' });
settingsData.frontend_features = Object.fromEntries(['copy_link', 'print_page', 'native_share'].map((id) => [id, { requires_frontend_js: true }]));
const pictureOf = (id) => collectNodes(labelsOf(id).find((node) => collectText(node) === firstIcon.name)).find((node) => node.type === 'img').props.src;
same([pictureOf('show_left'), pictureOf('product_summary')], ['/square.png', '/circle.png'], 'The icons should have the shape of the placement.');
same(labelsOf('show_left').map(collectText), schemaIconIds, 'X should stand in the list once.');
same(
	buttonsOf('show_left').filter(({ props }) => props && String(props.className).startsWith('zm_frontend_js_badge')).map(({ props }) => props['aria-describedby']),
	['copy', 'print', 'native'].map((id) => `show_left-${id}-frontend-js-help`),
	'The buttons that need a script should say so.'
);
const saysScript = (id) => collectNodes(screenNode((props) => props.name === `zm_shbt_fld[icons][${id}]`).props.label)
	.some(({ props }) => props && String(props.className).startsWith('zm_frontend_js_badge'));
same(['copy', 'print', 'native', 'sms', 'reddit'].map(saysScript), [true, true, true, false, false], 'So should their switches for the site.');

// Each button says what it does. The buttons that work on the page itself have no template.
const panelText = (id) => {
	const panel = partWith('zm_network_item', (props) => props.name === `zm_shbt_fld[icons][${id}]`);
	return { text: collectText(panel[0]), hasTemplate: panel.some(({ props }) => props && props.name === `zm_shbt_fld[share_templates][${id}]`) };
};
Object.entries({
	copy: ['Copy the shared page link to the clipboard.', 'It has no share template.', false],
	print: ['Open the print dialog of the browser.', 'It has no share template.', false],
	native: ['Open the device sharing menu, with a Copy link fallback.', 'It has no share template.', false],
	mail: ['Share the current page by email.', 'mailto:?', true],
	sms: ['Share the current page by text message.', 'sms:?&', true],
	reddit: ['Share the current page on reddit.', 'https://www.reddit.com/submit?', true],
}).forEach(([id, [description, detail, hasTemplate]]) => {
	choose({ [`icon_${id}`]: 1 });
	const panel = panelText(id);
	same([panel.text.includes(description), panel.text.includes(detail), panel.hasTemplate], [true, true, hasTemplate], `The panel of ${id}: ${panel.text}`);
});
// The "&" of a text message stays in front, so nobody can lose it while editing the text.
same(appInstance.getShareTemplateParameters('sms').map(({ name, value }) => [name, value]), [['body', '%%title%%%20%%permalink%%']], 'The text message has one parameter.');
// An old version could store the parameters alone. The address of the network stands in front of them.
Object.entries({ reddit: 'https://www.reddit.com/submit?', sms: 'sms:?&' }).forEach(([id, prefix]) => {
	choose({ [`share_templates.${id}`]: 'text=%%title%%' });
	same(appInstance.getTemplateParts(id).current, { prefix, query: 'text=%%title%%' }, `The address of ${id} should not get lost.`);
	choose({ [`share_templates.${id}`]: '' });
});
settingsData.iconsets[0].icons.pop();
delete firstIcon.preview_urls;
delete settingsData.frontend_features;

// The picture of the icon set has its size from the start, so the page stays still while it loads.
Object.entries({ button_appearance: 'legacy', button_size: 'default', button_color: 'brand', show_labels: false }).forEach(([name, value]) => appInstance.update(name, value));
const picture = screenNode((props) => props.src === '/preview.png');
if (!picture || picture.props.width !== 244 || picture.props.height !== 104) {
	throw new Error('The preview picture should reserve its space.');
}

require('./template-preview-smoke')(appInstance.constructor, jqueryMock, collectNodes, collectText);

// A stored color choice comes back. A word that nobody knows is the choice of the brands.
Object.entries({ brand: 'brand', mono: 'mono', own: 'own', white: 'white', red: 'brand' }).forEach(([stored, shown]) => {
	settingsData.options.button_color = stored;
	const { button_color: color, button_own_color: ownColor } = new appInstance.constructor({}).state.options;
	same([color, ownColor], [shown, '#1d2327'], `The stored color ${stored}.`);
});

// The form sends the color of the picker, which always has a whole code: the typed one, or else the
// one before. The preview follows from the sixth digit on, or when the field is left.
const textField = () => screenNode(({ id, onBlur }) => id === 'button_own_color' && onBlur).props;
const picker = () => screenNode(({ name }) => name === 'zm_shbt_fld[button_own_color]').props;
const press = (key) => textField().onKeyDown({ key });
same([picker().type, picker()['aria-label'], textField().label], ['color', 'Pick your own color', 'Your own color'], 'The fields of the color.');
[
	['one color', () => textField().onChange('#0a7d5a'), '#0a7d5a', '#0a7d5a'],
	['', () => textField().onBlur(), '#0a7d5a', '#0a7d5a'],
	['an empty field', () => textField().onChange(''), '', '#0a7d5a'],
	['', () => textField().onBlur(), '#0a7d5a', '#0a7d5a'],
	['three digits', () => textField().onChange('#fc0'), '#fc0', '#ffcc00', '#0a7d5a'],
	['a key', () => press('Tab'), '#fc0', '#ffcc00', '#0a7d5a'],
	['the field is left', () => textField().onBlur(), '#ffcc00', '#ffcc00'],
	['capitals without the sign', () => textField().onChange(' E0A800 '), ' E0A800 ', '#e0a800'],
	['', () => textField().onBlur(), '#e0a800', '#e0a800'],
	['three capitals', () => textField().onChange('FFF'), 'FFF', '#ffffff', '#e0a800'],
	['Enter', () => press('Enter'), '#ffffff', '#ffffff'],
	['a word', () => textField().onChange('orange'), 'orange', '#ffffff'],
	['', () => textField().onBlur(), '#ffffff', '#ffffff'],
	['too many digits', () => textField().onChange('#0a7d5a0'), '#0a7d5a0', '#ffffff'],
	['', () => textField().onBlur(), '#ffffff', '#ffffff'],
	['the picker', () => picker().onChange({ target: { value: '#8e44ad' } }), '#8e44ad', '#8e44ad'],
].forEach(([what, act, text, sent, color = sent]) => {
	const changed = appInstance.state.options.button_own_color !== color;
	appInstance.state.isDirty = false;
	act();
	same(
		[textField().value, picker().value, appInstance.state.options.button_own_color, appInstance.state.isDirty],
		[text, sent, color, changed],
		`The color after ${what || 'the field is left'}:`
	);
});

// The preview shows the icons in the chosen colors. It reads their files for that, each one once.
// The dark box behind white buttons is only for them.
const examples = JSON.parse(fs.readFileSync('tests/fixtures/icon-colors.json', 'utf8'));
const requested = [];
context.window.fetch = async (file) => {
	requested.push(file);
	return { ok: true, text: async () => examples[0].svg };
};
const previewNow = () => {
	const box = screenNode(({ className }) => String(className).startsWith('button-style-img'));
	return [
		box.props.className,
		[...new Set(collectNodes(box).filter(({ type }) => type === 'a').map(({ props }) => props.style.backgroundImage))],
		[...new Set(collectNodes(box).map(({ props }) => (String(props.className).match(/hssb-color--\w+/) || [])[0]).filter(Boolean))],
	];
};
const firstThree = schemaIconIds.slice(0, 3);
const inBrandColors = firstThree.map((id) => `url("/${id}.png")`);
async function colorsOfThePreview() {
	// Without any choice the screen shows the picture of the icon set.
	choose({ button_size: 'large', button_color: 'own', button_own_color: examples[0].ownColor });
	same([previewNow(), requested], [['button-style-img', inBrandColors, ['hssb-color--own']], []], 'The icons of an add-on keep their colors.');
	settingsData.iconsets[0].paintable = true;
	same(previewNow()[1], inBrandColors, 'Until its file is here, an icon keeps its color.');
	await new Promise(setImmediate);
	for (const { color, ownColor, painted } of examples.filter(({ svg }) => svg === examples[0].svg)) {
		choose({ button_color: color, button_own_color: ownColor });
		same(previewNow(), [
			color === 'white' ? 'button-style-img is-dark' : 'button-style-img',
			painted ? [`url("data:image/svg+xml,${encodeURIComponent(painted)}")`] : inBrandColors,
			color === 'brand' ? [] : [`hssb-color--${color}`],
		], `The preview in the color ${color}, ${ownColor}:`);
	}
	same(requested, firstThree.map((id) => `/${id}.svg`), 'Each file is read once.');
}

colorsOfThePreview().then(() =>
	console.log(`Admin React smoke passed: ${requiredNames.length} active legacy fields present, shortcode and PHP generators intact.`)
);
