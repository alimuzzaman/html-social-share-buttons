'use strict';

/**
 * Glyphs of Simple Icons for the 16x16 grid of Bootstrap Icons. Their own grid is 24x24.
 *
 * The files of Flipboard and Y Combinator are a full square with the letter cut out.
 * Each tile is a square already, so only the letter stays, as large as the other glyphs.
 */
function onGrid(path, [left, top, width, height], size) {
	const scale = size / Math.max(width, height);
	const x = 8 - (left + width / 2) * scale;
	const y = 8 - (top + height / 2) * scale;
	const short = (value) => String(Number(value.toFixed(4)));

	return `<g transform="translate(${short(x)} ${short(y)}) scale(${short(scale)})"><path d="${path}"/></g>`;
}

function pathOf(glyph) {
	const match = glyph.match(/^<title>[^<]*<\/title><path d="([^"]+)"\/>$/);
	if (!match) {
		throw new Error('A glyph of Simple Icons must be a title and one path.');
	}

	return match[1];
}

const whole = (box, size) => (glyph) => onGrid(pathOf(glyph), box, size);

/**
 * @param {string} start    The start of the letter in the path of the file.
 * @param {string} absolute The same start for a path that has no square in front.
 */
const letter = (start, absolute, box, size) => (glyph) => {
	const parts = pathOf(glyph).split(start);
	if (parts.length !== 2) {
		throw new Error('The glyph must be a square and its letter.');
	}

	return onGrid(absolute + parts[1], box, size);
};

module.exports = {
	tumblr: whole([5.116, 0, 13.77, 24], 15),
	flipboard: letter('zm19.2 9.6', 'M19.2 9.6', [4.8, 4.8, 14.4, 14.4], 12.5),
	hackernews: letter('zM6.951 5.896', 'M6.951 5.896', [6.951, 5.896, 9.843, 12.772], 13.5),
	xing: whole([1.788, 0, 20.424, 24], 14.5),
};
