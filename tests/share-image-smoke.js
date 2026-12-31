#!/usr/bin/env node
const assert = require('assert');
const fs = require('fs');
const vm = require('vm');

const source = fs.readFileSync('build/share-image.js', 'utf8');

function editorBox({ media = true } = {}) {
	const events = [];
	const frames = [];
	const field = {
		value: 'https://example.org/old.jpg',
		getAttribute: (name) => (name === 'data-hssb-choose-image' ? 'Choose image' : null),
		insertAdjacentElement: (place, element) => { events.push(place); field.button = element; },
		dispatchEvent: (event) => events.push(`${event.type}: ${field.value}, bubbles ${event.bubbles}`),
		focus: () => events.push('focus'),
	};
	const document = {
		querySelectorAll: (selector) => (selector === '[data-hssb-choose-image]' ? [field] : []),
		createElement: (tag) => ({ tag, style: {}, addEventListener(name, callback) { this[name] = callback; } }),
	};
	const window = { Event: class { constructor(type, options) { Object.assign(this, { type }, options); } }, wp: {} };
	if (media) {
		window.wp.media = (options) => {
			const frame = { options, on(name, callback) { this[name] = callback; }, open() { this.opened = true; } };
			frame.pick = (image) => {
				frame.state = () => ({ get: (name) => (name === 'selection' ? { first: () => ({ toJSON: () => image }) } : null) });
				frame.select();
			};
			frames.push(frame);
			return frame;
		};
	}
	vm.runInNewContext(source, { window, document });
	return { events, field, frames };
}

const box = editorBox();
const { button } = box.field;
assert.deepEqual([button.tag, button.type, button.className, button.textContent], ['button', 'button', 'button', 'Choose image']);
assert.deepEqual(box.events, ['afterend']);
assert.equal(box.frames.length, 0);

const pictures = {
	'small picture': [{ url: 'full.jpg', width: 800, sizes: { large: { url: 'large.jpg' } } }, 'full.jpg'],
	'widest picture that stays as it is': [{ url: 'full.jpg', width: 1200, sizes: { large: { url: 'large.jpg' } } }, 'full.jpg'],
	'wide picture': [{ url: 'full.jpg', width: 1201, sizes: { large: { url: 'large.jpg' } } }, 'large.jpg'],
	'wide picture without other sizes': [{ url: 'full.jpg', width: 5000 }, 'full.jpg'],
	'wide picture without a large size': [{ url: 'full.jpg', width: 5000, sizes: { medium: { url: 'medium.jpg' } } }, 'full.jpg'],
};
for (const [name, [image, expected]] of Object.entries(pictures)) {
	button.click();
	const frame = box.frames.pop();
	assert.equal(frame.opened, true, name);
	assert.equal(JSON.stringify(frame.options), '{"library":{"type":"image"},"multiple":false}', name);
	frame.pick(image);
	assert.equal(box.field.value, expected, name);
	assert.deepEqual(box.events.splice(-2), [`change: ${expected}, bubbles true`, 'focus'], name);
}

// Without the media window the address field stays as it is.
assert.equal(editorBox({ media: false }).field.button, undefined);

console.log('Share image script passed.');
