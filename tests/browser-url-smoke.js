#!/usr/bin/env node
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const shared = fs.readFileSync('src/js/share-browser-url.js', 'utf8').replace(/export function/g, 'function');
const source = shared + '\n' + fs
	.readFileSync('src/js/browser-url.js', 'utf8')
	.replace(/^import[^\n]+\n/gm, '').replace(/export\s+\{\};?\s*$/, '');

function createElement(attributes, parentNode) {
	const values = Object.assign({}, attributes);
	return {
		parentNode: parentNode || null,
		getAttribute(name) {
			return Object.prototype.hasOwnProperty.call(values, name) ? values[name] : null;
		},
		setAttribute(name, value) {
			values[name] = String(value);
		},
		value(name) {
			return values[name];
		},
	};
}

function run(attributes, locationHref) {
	const listeners = {};
	const documentListeners = {};
	const root = createElement({ 'data-hssb-browser-url': '1' });
	const link = createElement(attributes, root);
	const document = {
		readyState: 'complete',
		documentElement: {},
		addEventListener(name, callback) {
			documentListeners[name] = callback;
		},
		querySelectorAll() {
			return [link];
		},
	};
	const window = {
		location: { href: locationHref },
		MutationObserver: class {
			observe() {}
		},
		addEventListener(name, callback) {
			listeners[name] = callback;
		},
	};

	vm.runInNewContext(source, { window, document, encodeURIComponent, JSON });

	return { link, listeners, documentListeners };
}

const repeated = run({
	'data-hssb-browser-descriptor': JSON.stringify({
		permalink_slot: '%%permalink%%',
		template: 'https://example.test/?first=%%permalink%%&second=%%permalink%%',
	}),
	'data-hssb-server-href': 'https://fallback.example/',
	}, 'https://site.example/article/?q=a%2Bb#part');

assert.strictEqual(
	repeated.link.value('href'),
	'https://example.test/?first=https%3A%2F%2Fsite.example%2Farticle%2F%3Fq%3Da%252Bb%23part&second=https%3A%2F%2Fsite.example%2Farticle%2F%3Fq%3Da%252Bb%23part'
);

// Links that open an app get the address of the page too. A scheme that runs a script does not.
Object.entries({
	'sms:?&body=Tea%20': 'sms:?&body=Tea%20https%3A%2F%2Fsite.example%2Farticle%2F',
	'mailto:?subject=Tea&body=': 'mailto:?subject=Tea&body=https%3A%2F%2Fsite.example%2Farticle%2F',
	'javascript:': 'sms:?&body=fallback',
}).forEach(([start, expected]) => {
	const { link } = run({
		'data-hssb-browser-descriptor': JSON.stringify({ permalink_slot: '%%permalink%%', template: start + '%%permalink%%' }),
		'data-hssb-server-href': 'sms:?&body=fallback',
	}, 'https://site.example/article/');
	assert.strictEqual(link.value('href'), expected, start);
});

const invalid = run({
	'data-hssb-browser-descriptor': JSON.stringify({
		permalink_slot: '%%permalink%%',
		template: 'https://example.test/?title=%%title%%',
	}),
	'data-hssb-server-href': 'https://fallback.example/',
}, 'https://site.example/article/');
assert.strictEqual(invalid.link.value('href'), 'https://fallback.example/');

const malformed = run({
	'data-hssb-browser-descriptor': '{broken',
	'data-hssb-server-href': 'https://fallback.example/malformed',
}, 'https://site.example/article/');
assert.strictEqual(malformed.link.value('href'), 'https://fallback.example/malformed');

const history = run({
	'data-hssb-browser-descriptor': JSON.stringify({
		permalink_slot: '%%permalink%%',
		template: 'https://example.test/?url=%%permalink%%',
	}),
	'data-hssb-server-href': 'https://fallback.example/history',
}, 'https://site.example/one');
history.listeners.popstate();
assert.strictEqual(history.link.value('href'), 'https://example.test/?url=https%3A%2F%2Fsite.example%2Fone');

const raw = run({
	'data-hssb-browser-descriptor': JSON.stringify({
		permalink_slot: '%%permalink%%',
		template: '%%permalink%%',
		encoding: 'raw',
	}),
	'data-hssb-server-href': 'https://fallback.example/raw',
}, 'https://site.example/article/?q=a%2Bb&x=1#part');
assert.strictEqual(raw.link.value('href'), 'https://site.example/article/?q=a%2Bb&x=1#part');

// The tags of a campaign name. PHPUnit reads the same cases for the links that the server prints.
const campaign = JSON.parse(fs.readFileSync('tests/fixtures/campaign-tags.json', 'utf8'));
Object.entries(campaign.addresses).forEach(([name, [address, expected]]) => {
	const results = [[campaign.tags, expected.replace('TAGS', campaign.tags)], ['', expected.replace(/[?&]TAGS/, '')], [undefined, address]];
	results.forEach(([tags, shared]) => {
		const link = (encoding) => run({
			'data-hssb-browser-descriptor': JSON.stringify({ permalink_slot: '%%permalink%%', template: encoding ? '%%permalink%%' : 'https://share.example/?u=%%permalink%%', encoding, tags }),
			'data-hssb-server-href': 'https://fallback.example/',
		}, address).link.value('href');
		assert.strictEqual(link('raw'), shared, `${name}, tags: ${tags}`);
		assert.strictEqual(link(), 'https://share.example/?u=' + encodeURIComponent(shared), `${name}, encoded`);
	});
});

(function verifyButtonSkipAndScopedObserver() {
	let observerCallback = null;
	let queryCalls = 0;
	const root = createElement({ 'data-hssb-browser-url': '1' });
	const descriptor = JSON.stringify({
		permalink_slot: '%%permalink%%',
		template: 'https://example.test/?url=%%permalink%%',
	});
	const anchor = Object.assign(createElement({
		'data-hssb-browser-descriptor': descriptor,
		'data-hssb-server-href': 'https://fallback.example/a',
	}, root), { tagName: 'a' });
	const button = Object.assign(createElement({
		'data-hssb-browser-descriptor': descriptor,
		'data-hssb-native-share': '1',
	}, root), { tagName: 'button' });
	const document = {
		readyState: 'complete',
		documentElement: {},
		addEventListener() {},
		querySelectorAll() {
			queryCalls++;
			return [anchor, button];
		},
	};
	const window = {
		location: { href: 'https://site.example/scoped/' },
		MutationObserver: class {
			constructor(callback) {
				observerCallback = callback;
			}
			observe() {}
		},
		addEventListener() {},
	};

	vm.runInNewContext(source, { window, document, encodeURIComponent, JSON });

	assert.strictEqual(anchor.value('href'), 'https://example.test/?url=https%3A%2F%2Fsite.example%2Fscoped%2F');
	assert.strictEqual(button.value('href'), undefined, 'browser-url must never write href onto a <button>');
	assert.strictEqual(queryCalls, 1);

	observerCallback([{
		addedNodes: [{
			nodeType: 1,
			getAttribute() { return null; },
			querySelector() { return null; },
		}],
	}]);
	assert.strictEqual(queryCalls, 1, 'unrelated DOM mutations must not rescan links');

	observerCallback([{
		addedNodes: [{
			nodeType: 1,
			getAttribute(name) { return name === 'data-hssb-browser-url' ? '1' : null; },
			querySelector() { return null; },
		}],
	}]);
	assert.strictEqual(queryCalls, 2, 'relevant DOM mutations must update browser URL links');

	let selectorCalls = 0;
	observerCallback([{
		addedNodes: [{
			nodeType: 1,
			getAttribute() { return null; },
			querySelector(selector) {
				selectorCalls++;
				return selector === '[data-hssb-browser-descriptor]' ? anchor : null;
			},
		}],
	}]);
	assert.strictEqual(selectorCalls, 1, 'container mutation check should query descriptor selector once');
	assert.strictEqual(queryCalls, 3, 'nested descriptor mutation must update browser URL links');
}());

console.log('Browser URL smoke passed.');
