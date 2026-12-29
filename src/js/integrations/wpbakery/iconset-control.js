/* Bundled at build time through src/js/vc-scripts.js. */
(function ($) {
	'use strict';

	var latestRequestId = 0;

	$(document).ready(function () {
		$(document).on('change', '.iconset', function () {
			var trigger = this;
			var panel = trigger && typeof trigger.closest === 'function'
				? trigger.closest('.vc_edit-form-tab, .vc_ui-panel-window, form')
				: null;
			// Only the share buttons element has this field and offers every network of an icon set. The
			// list of a share quote is shorter, and the list of the profile links element holds links.
			if (panel && !panel.querySelector('[name="profile_links_mode"]')) {
				return;
			}
			var iconsetId = $(trigger).val();
			var requestId = ++latestRequestId;
			if (panel) {
				panel._hssbIconsetRequestId = requestId;
			}

			$.post(
				window.ajaxurl,
				{
					action: 'get_iconset_details',
					iconset: iconsetId,
					nonce: window.zm_sh ? window.zm_sh.nonce : ''
				},
				function (response) {
					if (panel ? panel._hssbIconsetRequestId !== requestId : latestRequestId !== requestId) {
						return;
					}
					var icons = response;
					if (typeof response === 'string') {
						try {
							icons = JSON.parse(response);
						} catch {
							// A plain-text refusal such as "Unauthorized": keep the current choices.
							return;
						}
					}
					var container = panel && typeof panel.querySelector === 'function'
						? (panel.querySelector('[data-vc-shortcode-param-name="icons"] .edit_form_line') || panel.querySelector('.wpb_el_type_checkbox .edit_form_line'))
						: document.querySelector('[data-vc-shortcode-param-name="icons"] .edit_form_line, .wpb_el_type_checkbox .edit_form_line');

					if (!container || !icons || typeof icons !== 'object') {
						return;
					}

					var previouslyChecked = {};
					if (typeof container.querySelectorAll === 'function') {
						var existing = container.querySelectorAll('input[type="checkbox"]');
						for (var i = 0; i < existing.length; i++) {
							if (existing[i].checked && existing[i].value) {
								previouslyChecked[existing[i].value] = true;
							}
						}
					}

					container.textContent = '';
					Object.keys(icons).forEach(function (id) {
						var input = document.createElement('input');
						var label = document.createElement('label');

						input.id = 'icons-' + id;
						input.value = id;
						input.className = 'wpb_vc_param_value icons checkbox';
						input.type = 'checkbox';
						input.name = 'icons';
						if (previouslyChecked[id]) {
							input.checked = true;
						}
						label.htmlFor = input.id;
						label.appendChild(input);
						label.appendChild(document.createTextNode(String(icons[id])));
						container.appendChild(label);
					});
				}
			);
		});
	});
})(window.jQuery);
