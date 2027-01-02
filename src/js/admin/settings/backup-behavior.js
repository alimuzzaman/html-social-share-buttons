export function attachBackupBehavior(App, dependencies) {
	var $ = dependencies.$;
	var data = dependencies.data;
	var text = dependencies.text;

	function request(action, fields) {
		return $.ajax({
			url: data.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: $.extend({ action: action, nonce: data.nonce }, fields || {})
		});
	}

	function errorMessage(response, fallback) {
		return (response && response.data && response.data.message) || fallback;
	}

	// The form holds the old values until the page is built again.
	function replace(self, action, fields, fallback) {
		request(action, fields).done(function (response) {
			if (response && response.success) {
				window.location.reload();
				return;
			}
			self.showNotice(errorMessage(response, fallback), 'error');
		}).fail(function (xhr) {
			self.showNotice(errorMessage(xhr.responseJSON, fallback), 'error');
		});
	}

	App.prototype.exportSettings = function () {
		var self = this;
		var fallback = text('exportError', 'Settings could not be exported. Try again.');
		request('hssb_export_settings').done(function (response) {
			var link;
			var url;
			if (!response || !response.success) {
				self.showNotice(errorMessage(response, fallback), 'error');
				return;
			}
			url = window.URL.createObjectURL(
				new window.Blob([JSON.stringify(response.data, null, 2)], { type: 'application/json' })
			);
			link = document.createElement('a');
			link.href = url;
			link.download = 'html-social-share-buttons-settings.json';
			document.body.appendChild(link);
			link.click();
			document.body.removeChild(link);
			window.setTimeout(function () { window.URL.revokeObjectURL(url); }, 1000);
		}).fail(function (xhr) {
			self.showNotice(errorMessage(xhr.responseJSON, fallback), 'error');
		});
	};

	App.prototype.importSettings = function (input) {
		var self = this;
		var file = input.files && input.files[0];
		var fallback;
		var reader;
		// Let the same file be chosen again after an error.
		function reset() {
			input.value = '';
		}
		// eslint-disable-next-line no-alert
		if (!file || !window.confirm(text('importConfirm', 'Replace the current settings with this file?'))) {
			reset();
			return;
		}
		fallback = text('importError', 'Settings could not be imported. Try again.');
		reader = new window.FileReader();
		reader.onerror = function () {
			reset();
			self.showNotice(fallback, 'error');
		};
		reader.onload = function () {
			reset();
			replace(self, 'hssb_import_settings', { file: String(reader.result) }, fallback);
		};
		reader.readAsText(file);
	};

	App.prototype.resetSettings = function () {
		// eslint-disable-next-line no-alert
		if (!window.confirm(text('resetConfirm', 'Reset all settings on this page? You can export them first to get them back later.'))) {
			return;
		}
		replace(this, 'hssb_reset_settings', {}, text('resetError', 'Settings could not be reset. Try again.'));
	};
}
