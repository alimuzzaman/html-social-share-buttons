import { canChooseImage, chooseImage } from './admin/choose-image';

/* Adds a button to each address field of the editor box that can take a picture from the media library. */
(function () {
	'use strict';
	if (!canChooseImage()) {
		return;
	}
	Array.prototype.forEach.call(document.querySelectorAll('[data-hssb-choose-image]'), function (field) {
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'button';
		button.style.cssText = 'display:block;margin:6px 0';
		button.textContent = field.getAttribute('data-hssb-choose-image');
		button.addEventListener('click', function () {
			chooseImage(function (url) {
				field.value = url;
				field.dispatchEvent(new window.Event('change', { bubbles: true }));
				field.focus();
			});
		});
		field.insertAdjacentElement('afterend', button);
	});
}());
