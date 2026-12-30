#!/usr/bin/env node
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const source = fs.readFileSync('src/js/print-page.js', 'utf8').replace(/export\s+\{\};?\s*$/, '');

function element(attributes, parentNode) {
	return { parentNode, getAttribute: (name) => (name in attributes ? attributes[name] : null) };
}

function click({ target, event = {}, canPrint = true } = {}) {
	let listener;
	let prevented = false;
	let printed = 0;
	const document = {};
	const window = {
		// Page builders stop the links of their preview at the document, which gets a click before the window.
		addEventListener(name, callback) {
			assert.equal(name, 'click');
			listener = callback;
		},
	};
	if (canPrint) {
		window.print = () => { printed += 1; };
	}
	const row = element({ class: 'zmshbt' }, document);
	const link = element({ class: 'hssb-print', href: 'https://site.example/post/', 'data-hssb-print': '1' }, row);
	const targets = {
		link,
		label: element({ class: 'hssb-label' }, link),
		text: { parentNode: link },
		'another link': element({ href: 'https://site.example/' }, row),
		'a link that says no': element({ 'data-hssb-print': '0' }, row),
		page: document,
	};
	vm.runInNewContext(source, { window, document });
	listener(Object.assign({
		target: targets[target],
		button: 0, defaultPrevented: false, metaKey: false, ctrlKey: false, shiftKey: false, altKey: false,
		preventDefault: () => { prevented = true; },
	}, event));
	return { printed, prevented };
}

// The link, the name beside its icon and the text in it all open the print dialog once.
for (const target of ['link', 'label', 'text']) {
	assert.deepEqual(click({ target }), { printed: 1, prevented: true }, target);
}

const untouched = {
	'another link': { target: 'another link' },
	'a link that says no': { target: 'a link that says no' },
	'the page': { target: 'page' },
	'middle click': { target: 'link', event: { button: 1 } },
	'handled click': { target: 'link', event: { defaultPrevented: true } },
	// Some browsers of phones cannot print. There the link opens the page.
	'browser without print': { target: 'link', canPrint: false },
};
for (const key of ['metaKey', 'ctrlKey', 'shiftKey', 'altKey']) {
	untouched[key] = { target: 'link', event: { [key]: true } };
}
for (const [name, options] of Object.entries(untouched)) {
	assert.deepEqual(click(options), { printed: 0, prevented: false }, name);
}

console.log('Print script passed.');
