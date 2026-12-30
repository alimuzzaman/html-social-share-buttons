/* Print button: a plain click opens the print dialog of the browser. */
(function () {
	'use strict';
	function findLink(target) {
		while (target && target !== document) {
			if (target.getAttribute && target.getAttribute('data-hssb-print') === '1') {
				return target;
			}
			target = target.parentNode;
		}
		return null;
	}

	// A page builder stops the links of its preview at the document. The window comes after that.
	window.addEventListener('click', function (event) {
		if (!findLink(event.target) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}
		// Some browsers of phones cannot print. There the link opens the page.
		if (typeof window.print !== 'function') {
			return;
		}
		event.preventDefault();
		window.print();
	});
}());

export {};
