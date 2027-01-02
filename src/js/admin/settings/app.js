import { createButtonOrder } from '../button-order';
import { createSettingsComponents } from './components';
import { attachExcludeSelectorBehavior } from './exclude-selector-behavior';
import { attachModalBehavior } from './modal-behavior';
import { attachBackupBehavior } from './backup-behavior';
import { attachSettingsRenderer } from './settings-renderer';
import { mountSettingsApp } from './mount-settings-app';
import {
	ensureIconsetType,
	excludeToken,
	findIconsetById,
	normalizeForIconset as normalizeIconsetOptions,
	normalizeSettingsOptions,
	normalizeTemplateOverrides as normalizeOverrides,
	toBoolean,
	withNewOrder,
} from './settings-model';
import { attachTemplateEditorBehavior } from './template-editor-behavior';
import { attachTemplatePreviewBehavior } from './template-preview-behavior';

/* Bundled at build time through src/js/admin-react.js. */
(function (wp, $) {
	'use strict';

	if (!wp || !wp.element || !wp.element.createElement || !wp.element.Component || !wp.components) {
		return;
	}

	var data = window.zm_sh_react_settings || {};
	var iconsets = data.iconsets || [];
	var strings = data.strings || {};
	function text(key, fallback) {
		return strings[key] || fallback;
	}
	var e = wp.element.createElement;
	var Component = wp.element.Component;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var sharePlaceholders = [
		{ syntax: '%%title%%', label: text('postTitle', 'Post title'), description: text('postTitleDescription', 'The title of the shared post') },
		{ syntax: '%%permalink%%', label: text('permalink', 'Permalink'), description: text('permalinkDescription', 'The canonical post URL') },
		{ syntax: '%%description%%', label: text('postDescription', 'Share text or site tagline'), description: text('postDescriptionHelp', 'The post\'s own share text, or the tagline from Settings > General') },
		{ syntax: '%%imageurl%%', label: text('imageUrl', 'Image URL'), description: text('imageUrlDescription', 'The share image, featured image or first content image of the post, or the default share image') }
	];
	var defaults = {
		title: text('defaultTitle', 'Share this with your friends'),
		iconset: data.defaultIconset || 'bootstrap-solid',
		button_appearance: 'legacy',
		button_size: 'default',
		button_color: 'brand',
		button_own_color: '#1d2327',
		button_alignment: 'default',
		show_labels: 0,
		excludes: '',
		show_in: {
			show_left: 0,
			show_right: 0,
			show_before_post: 0,
			show_after_post: 0,
		},
		show_left: 0,
		show_right: 0,
		show_before_post: 0,
		show_after_post: 0,
		icons: {},
		share_templates: {},
		profile_links: {},
		profile_link_placements: {},
		placement_icons: {},
		g_analytics: 0,
		auto_hide_btn: 0,
		use_port: 0,
		nofollow: 0,
		use_browser_url: 0,
		campaign_name: '',
		default_share_image: '',
		post_types: [],
		mobile_floating_style: 'inline',
		floating_position: 'upper',
		floating_singular_only: 0,
		product_summary: 0,
		hide_on_customer_pages: 0,
		delete_data_on_uninstall: 0,
		use_betterlinks: 0,
		create_betterlinks: 0,
		social_preview_tags: 0,
		open_in_popup: 0,
		heading_tag: 'h3',
		announce_new_tab: 0,
		show_for_current_user: true,
		show_for_logged_in_user: true,
		show_for_logged_out_user: true,
	};

	function findIconset(id) {
		return findIconsetById(iconsets, id);
	}

	function normalizeOptions(raw) {
		return normalizeSettingsOptions($, defaults, raw);
	}

	function ensureType(iconset, value) {
		return ensureIconsetType($, iconset, value);
	}

	function normalizeTemplateOverrides(raw) {
		return normalizeOverrides(data.share_template_defaults || {}, raw);
	}

	function normalizeForIconset(options) {
		return normalizeIconsetOptions($, iconsets, options);
	}

	var settingsComponents = createSettingsComponents({
		createElement: e,
		SelectControl: SelectControl,
		TextControl: wp.components.TextControl,
		ToggleControl: ToggleControl,
		text: text,
		toBoolean: toBoolean,
		useState: wp.element.useState,
	});
	var SettingsLoader = settingsComponents.SettingsLoader;

	function App(props) {
		Component.call(this, props);
		var initialExcludeItems = (data.exclude_items || []).concat((data.exclude_custom || []).map(function (value) {
			return { id: value, token: value, custom: true };
		}));
		this.state = {
			options: normalizeForIconset(normalizeOptions(data.options || {})),
			shareTemplateOverrides: normalizeTemplateOverrides(data.share_template_overrides || {}),
			excludeItems: initialExcludeItems,
			excludeSuggestions: initialExcludeItems.filter(function (item) { return !item.custom; }).map(excludeToken),
			excludeSuggestionItems: initialExcludeItems.filter(function (item) { return !item.custom; }),
			modalOpen: false,
			modalMode: 'shortcode',
			modalType: 'square',
			modalCopied: false,
			isSaving: false,
			isDirty: false,
			notice: null,
			templateAutocomplete: null,
			templatePreviews: {},
		};
		this.noticeTimer = null;
		this.submitLabel = '';
		this.excludeSearchTimer = null;
		this.excludeSearchRequest = null;
		this.templateFields = {};
		this.activeTemplateField = {};
		this.templateSelections = {};
		this.templateEditors = {};
		this.templatePreviewRequests = {};
		this.changeRevision = 0;
	}

	App.prototype = Object.create(Component.prototype);
	App.prototype.constructor = App;
	attachTemplateEditorBehavior(App, {
		$: $,
		data: data,
		createElement: e,
		Component: Component,
		sharePlaceholders: sharePlaceholders,
		text: text,
	});
	attachExcludeSelectorBehavior(App, {
		$: $,
		data: data,
	});
	attachTemplatePreviewBehavior(App, {
		$: $, data: data, createElement: e, Button: wp.components.Button, text: text,
	});
	attachModalBehavior(App, {
		findIconset: findIconset,
		ensureType: ensureType,
	});
	attachBackupBehavior(App, {
		$: $,
		data: data,
		text: text,
	});
	attachSettingsRenderer(App, {
		createElement: e,
		ButtonOrder: createButtonOrder(wp.element),
		data: data,
		iconsets: iconsets,
		findIconset: findIconset,
		ensureType: ensureType,
		components: wp.components,
		settingsComponents: settingsComponents,
		text: text,
	});

	App.prototype.componentDidMount = function () {
		this.$form = $('#zm-social-share-settings');
		this.$form.find('#submit').prop('disabled', false);
		this.handleSubmitBound = this.handleSubmit.bind(this);
		if (data.ajax_url && data.nonce) {
			this.$form.on('submit.zmShareSettings', this.handleSubmitBound);
		}
		this.$form.toggleClass('is-dirty', !!this.state.isDirty);
		this.handleTemplateDocumentPointerDownBound = this.handleTemplateDocumentPointerDown.bind(this);
		if (document.addEventListener) {
			document.addEventListener('mousedown', this.handleTemplateDocumentPointerDownBound);
		}
	};

	App.prototype.componentDidUpdate = function (prevProps, prevState) {
		if (this.$form) {
			this.$form.toggleClass('is-dirty', !!this.state.isDirty);
		}
		if (this.state.modalOpen && !prevState.modalOpen && this.modalCloseButton) {
			this.modalCloseButton.focus();
		}
		this.restoreTemplateSelections();
	};

	App.prototype.componentWillUnmount = function () {
		this.disposeTemplatePreviews();
		this.setBodyLock(false);
		if (this.$form && this.handleSubmitBound) {
			this.$form.off('submit.zmShareSettings', this.handleSubmitBound);
		}
		if (this.noticeTimer) {
			window.clearTimeout(this.noticeTimer);
		}
		if (this.excludeSearchTimer) {
			window.clearTimeout(this.excludeSearchTimer);
		}
		if (this.excludeSearchRequest && this.excludeSearchRequest.abort) {
			this.excludeSearchRequest.abort();
			this.excludeSearchRequest = null;
		}
		if (document.removeEventListener && this.handleTemplateDocumentPointerDownBound) {
			document.removeEventListener('mousedown', this.handleTemplateDocumentPointerDownBound);
		}
	};

	App.prototype.showNotice = function (message, status) {
		var self = this;
		if (this.noticeTimer) {
			window.clearTimeout(this.noticeTimer);
		}
		this.setState({ notice: { message: message, status: status } });
		this.noticeTimer = window.setTimeout(function () {
			self.setState({ notice: null });
		}, 5000);
	};

	App.prototype.handleSubmit = function (event) {
		var self = this;
		var $submit;
		var submittedRevision;

		event.preventDefault();
		if (this.state.isSaving) {
			return;
		}

		$submit = this.$form.find('#submit');
		submittedRevision = this.changeRevision;
		this.submitLabel = $submit.val();
		$submit.prop('disabled', true).attr('aria-busy', 'true').addClass('is-busy').val(text('saving', 'Saving...'));
		this.setState({ isSaving: true, notice: null });

		$.ajax({
			url: data.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'zm_sh_save_settings',
				nonce: data.nonce,
				settings: this.$form.serialize()
			}
		}).done(function (response) {
			if (response && response.success) {
				self.showNotice((response.data && response.data.message) || text('saved', 'Settings saved.'), 'success');
				if (self.changeRevision === submittedRevision) {
					self.setState({ isDirty: false });
				}
				return;
			}
			self.showNotice((response && response.data && response.data.message) || text('saveError', 'Settings could not be saved. Try again.'), 'error');
		}).fail(function (request) {
			var response = request.responseJSON;
			self.showNotice((response && response.data && response.data.message) || text('saveError', 'Settings could not be saved. Try again.'), 'error');
		}).always(function () {
			$submit.prop('disabled', false).removeAttr('aria-busy').removeClass('is-busy').val(self.submitLabel || text('saveChanges', 'Save Changes'));
			self.setState({ isSaving: false });
		});
	};

	App.prototype.setBodyLock = function (locked) {
		$('body').css(locked ? { overflow: 'hidden', height: '100%' } : { overflow: 'initial', height: 'initial' });
	};

	App.prototype.update = function (path, value) {
		if (path.indexOf('share_templates.') === 0) {
			this.invalidateTemplatePreview(path.substring(16));
		}
		this.changeRevision += 1;
		this.setState({ isDirty: true });
		this.setState(function (prev) {
			var nextOptions = $.extend({}, prev.options);
			nextOptions.show_in = $.extend({}, prev.options.show_in || {});
			nextOptions.icons = $.extend({}, prev.options.icons || {});
			nextOptions.share_templates = $.extend({}, prev.options.share_templates || {});
			nextOptions.profile_links = $.extend({}, prev.options.profile_links || {});
			nextOptions.profile_link_placements = $.extend({}, prev.options.profile_link_placements || {});
			nextOptions.placement_icons = $.extend({}, prev.options.placement_icons || {});
			switch (path) {
				case 'title':
					nextOptions.title = value;
					break;
				case 'excludes':
					nextOptions.excludes = value;
					break;
				case 'iconset':
					nextOptions.iconset = value;
					nextOptions = normalizeForIconset(nextOptions);
					break;
				case 'button_order':
					nextOptions.icons = {};
					withNewOrder(Object.keys(prev.options.icons), function (id) {
						return prev.options.icons[id];
					}, value).forEach(function (id) {
						nextOptions.icons[id] = prev.options.icons[id];
					});
					break;
				case 'button_appearance':
					nextOptions.button_appearance = value;
					break;
				case 'button_size':
				case 'button_color':
				case 'button_own_color':
				case 'button_alignment':
				case 'mobile_floating_style':
				case 'floating_position':
				case 'campaign_name':
				case 'default_share_image':
				case 'heading_tag':
					nextOptions[path] = value;
					break;
				case 'post_types':
					nextOptions.post_types = Array.isArray(value) ? value.slice() : [];
					break;
				case 'show_left':
				case 'show_right':
				case 'show_before_post':
				case 'show_after_post':
					nextOptions[path] = value;
					break;
				case 'show_in.show_left':
					nextOptions.show_in.show_left = toBoolean(value);
					break;
				case 'show_in.show_right':
					nextOptions.show_in.show_right = toBoolean(value);
					break;
				case 'show_in.show_before_post':
					nextOptions.show_in.show_before_post = toBoolean(value);
					break;
				case 'show_in.show_after_post':
					nextOptions.show_in.show_after_post = toBoolean(value);
					break;
				case 'profile_link_placements.show_left':
				case 'profile_link_placements.show_right':
				case 'profile_link_placements.show_before_post':
				case 'profile_link_placements.show_after_post':
					nextOptions.profile_link_placements[path.substring(24)] = value === 'none' ? 'none' : 'inherit';
					break;
				case 'g_analytics':
				case 'auto_hide_btn':
				case 'use_port':
				case 'use_browser_url':
				case 'use_betterlinks':
				case 'create_betterlinks':
				case 'social_preview_tags':
				case 'open_in_popup':
				case 'announce_new_tab':
				case 'floating_singular_only':
				case 'product_summary':
				case 'hide_on_customer_pages':
				case 'nofollow':
				case 'show_labels':
				case 'delete_data_on_uninstall':
				case 'show_for_current_user':
				case 'show_for_logged_in_user':
				case 'show_for_logged_out_user':
					nextOptions[path] = toBoolean(value);
					break;
				default:
					if (path.indexOf('share_templates.') === 0) {
						nextOptions.share_templates[path.substring(16)] = value;
					} else if (path.indexOf('profile_links.') === 0) {
						nextOptions.profile_links[path.substring(14)] = value;
					} else if (path.indexOf('placement_icons.') === 0) {
						nextOptions.placement_icons[path.substring(16)] = value;
					} else if (path.indexOf('icon_') === 0) {
						nextOptions.icons[path.substring(5)] = toBoolean(value);
					}
			}
			var nextState = { options: nextOptions };
			if (path.indexOf('share_templates.') === 0) {
				nextState.shareTemplateOverrides = $.extend({}, prev.shareTemplateOverrides || {});
				nextState.shareTemplateOverrides[path.substring(16)] = value;
			}
			return nextState;
		});
	};


	mountSettingsApp({
		$: $,
		wp: wp,
		createElement: e,
		App: App,
		SettingsLoader: SettingsLoader,
	});
})(window.wp, jQuery);
