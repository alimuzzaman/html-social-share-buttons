(function () {
	'use strict';
	var SELECTOR = '[data-hssb-popup="1"] a[target="_blank"]:not([data-zmshbt-kind="profile"])';
	var SIZE = 640;

	function centered(start, length) {
		return Math.max(0, Math.round((start || 0) + ((length || SIZE) - SIZE) / 2));
	}

	document.addEventListener('click', function (event) {
		var link = event.target && event.target.closest ? event.target.closest(SELECTOR) : null;
		if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}
		// Touch devices show a small window as a normal tab, so keep the link there.
		if (window.matchMedia && window.matchMedia('(pointer: coarse)').matches) {
			return;
		}
		if (!/^https?:/i.test(link.href)) {
			return;
		}
		event.preventDefault();
		window.open(link.href, '_blank', [
			'popup=yes',
			'noopener',
			'noreferrer',
			'width=' + SIZE,
			'height=' + SIZE,
			'left=' + centered(window.screenX, window.outerWidth),
			'top=' + centered(window.screenY, window.outerHeight)
		].join(','));
	});
}());

export {};
