'use strict';

/**
 * The Bootstrap RSS glyph stands in a square frame of its own, and each tile is
 * a frame already. Keep the waves, and let them fill the 16x16 grid.
 */
module.exports = function rssWaves(glyph) {
	const paths = glyph.match(/<path\b[^>]*\/>/g) || [];
	if (paths.length !== 2) {
		throw new Error('The RSS glyph must be a frame and its waves.');
	}

	return `<g transform="translate(-2.9 -2.9) scale(1.3625)">${paths[1]}</g>`;
};
