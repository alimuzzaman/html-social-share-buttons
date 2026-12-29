#!/usr/bin/env node
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const source = fs.readFileSync('src/js/share-popup.js', 'utf8').replace(/export\s+\{\};?\s*$/, '');

function click({ href = 'https://x.com/intent/tweet?url=1', matches = true, coarse = false, event = {}, screen = {} } = {}) {
	let listener;
	let prevented = false;
	const opened = [];
	const selectors = [];
	const window = Object.assign({
		screenX: 100, screenY: 50, outerWidth: 1440, outerHeight: 900,
		matchMedia: (query) => ({ matches: query === '(pointer: coarse)' && coarse }),
		open: (...args) => { opened.push(args); return null; },
	}, screen);
	const document = { addEventListener: (name, callback) => { assert.equal(name, 'click'); listener = callback; } };
	vm.runInNewContext(source, { window, document });
	listener(Object.assign({
		target: { closest: (selector) => { selectors.push(selector); return matches ? { href } : null; } },
		button: 0, defaultPrevented: false, metaKey: false, ctrlKey: false, shiftKey: false, altKey: false,
		preventDefault: () => { prevented = true; },
	}, event));
	return { opened, prevented, selectors };
}

const plain = click();
assert.equal(plain.prevented, true);
assert.deepEqual(plain.opened, [[
	'https://x.com/intent/tweet?url=1',
	'_blank',
	'popup=yes,noopener,noreferrer,width=640,height=640,left=500,top=180',
]]);
assert.match(plain.selectors[0], /\[data-hssb-popup="1"\] a\[target="_blank"\]:not\(\[data-zmshbt-kind="profile"\]\)/);

const untouched = {
	'another link': { matches: false },
	'touch device': { coarse: true },
	'custom scheme': { href: 'sms:?body=1' },
	'script scheme': { href: 'javascript:alert(1)' },
	'middle click': { event: { button: 1 } },
	'handled click': { event: { defaultPrevented: true } },
	'text target': { event: { target: {} } },
};
for (const key of ['metaKey', 'ctrlKey', 'shiftKey', 'altKey']) {
	untouched[key] = { event: { [key]: true } };
}
for (const [name, options] of Object.entries(untouched)) {
	const result = click(options);
	assert.equal(result.prevented, false, name);
	assert.equal(result.opened.length, 0, name);
}

// A window smaller than the share window, or a browser without these values, starts at the edge.
assert.match(click({ screen: { screenX: undefined, screenY: undefined, outerWidth: 400, outerHeight: 0, matchMedia: undefined } }).opened[0][2], /left=0,top=0$/);

console.log('Share window script passed.');
