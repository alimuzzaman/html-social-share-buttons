import { normalizeProfileLinks } from '../profile-links';

export function toBoolean(value) {
	return !(value === false || value === 0 || value === '0' || value === '' || value === null || typeof value === 'undefined' || value === 'false');
}

export function findIconsetById(iconsets, id) {
	for (var i = 0; i < iconsets.length; i++) {
		if (iconsets[i].id === id) {
			return iconsets[i];
		}
	}
	return iconsets[0] || null;
}

export function normalizeSettingsOptions($, defaults, raw) {
	var options = $.extend({}, defaults, raw || {});
	options.show_in = $.extend({}, defaults.show_in, options.show_in || {});
	options.icons = $.extend({}, options.icons || {});
	options.share_templates = $.extend({}, options.share_templates || {});
	options.profile_links = normalizeProfileLinks(options.profile_links);
	options.profile_link_placements = $.extend({}, options.profile_link_placements || {});
	options.placement_icons = $.extend({}, options.placement_icons || {});
	options.show_in.show_left = toBoolean(options.show_in.show_left);
	options.show_in.show_right = toBoolean(options.show_in.show_right);
	options.show_in.show_before_post = toBoolean(options.show_in.show_before_post);
	options.show_in.show_after_post = toBoolean(options.show_in.show_after_post);
	options.show_left = options.show_left || 0;
	options.show_right = options.show_right || 0;
	options.show_before_post = options.show_before_post || 0;
	options.show_after_post = options.show_after_post || 0;
	options.g_analytics = toBoolean(options.g_analytics);
	options.auto_hide_btn = toBoolean(options.auto_hide_btn);
	options.use_port = toBoolean(options.use_port);
	options.nofollow = toBoolean(options.nofollow);
	options.show_labels = toBoolean(options.show_labels);
	options.use_browser_url = toBoolean(options.use_browser_url);
	options.campaign_name = options.campaign_name || '';
	options.default_share_image = options.default_share_image || '';
	options.delete_data_on_uninstall = toBoolean(options.delete_data_on_uninstall);
	options.post_types = Array.isArray(options.post_types) ? options.post_types.slice() : [];
	options.mobile_floating_style = ['fixed_bottom', 'hidden'].indexOf(options.mobile_floating_style) === -1 ? 'inline' : options.mobile_floating_style;
	options.floating_position = ['top', 'middle', 'bottom'].indexOf(options.floating_position) === -1 ? 'upper' : options.floating_position;
	options.floating_singular_only = toBoolean(options.floating_singular_only);
	options.product_summary = toBoolean(options.product_summary);
	options.hide_on_customer_pages = toBoolean(options.hide_on_customer_pages);
	options.use_betterlinks = toBoolean(options.use_betterlinks);
	options.create_betterlinks = toBoolean(options.create_betterlinks);
	options.social_preview_tags = toBoolean(options.social_preview_tags);
	options.open_in_popup = toBoolean(options.open_in_popup);
	options.announce_new_tab = toBoolean(options.announce_new_tab);
	options.show_for_current_user = toBoolean(options.show_for_current_user);
	options.show_for_logged_in_user = toBoolean(options.show_for_logged_in_user);
	options.show_for_logged_out_user = toBoolean(options.show_for_logged_out_user);
	options.excludes = options.excludes || '';
	options.button_appearance = normalizeButtonAppearance(options.button_appearance);
	options.button_size = ['small', 'large'].indexOf(options.button_size) === -1 ? 'default' : options.button_size;
	options.button_color = ['mono', 'own', 'white'].indexOf(options.button_color) === -1 ? 'brand' : options.button_color;
	options.button_alignment = ['left', 'center', 'right'].indexOf(options.button_alignment) === -1 ? 'default' : options.button_alignment;
	return options;
}

export function normalizeButtonAppearance(value) {
	return ['legacy', 'minimal', 'framed', 'soft-shadow'].indexOf(value) === -1
		? 'legacy'
		: value;
}

export function ensureIconsetType($, iconset, value) {
	if (!iconset || !iconset.types || !iconset.types.length) {
		return 'square';
	}
	if ($.inArray(value, iconset.types) === -1) {
		return iconset.types[0];
	}
	return value;
}

export function getIconPreview(icon, type) {
	if (icon && icon.preview_urls && icon.preview_urls[type]) {
		return icon.preview_urls[type];
	}
	return icon && icon.preview_url ? icon.preview_url : '';
}

export function buildIconState(iconset, existing) {
	var nextIcons = {};
	var ids = ((iconset && iconset.icons) || []).map(function (icon) {
		return icon.id;
	});
	// The stored order comes first.
	Object.keys(existing).filter(function (id) {
		return ids.indexOf(id) !== -1;
	}).concat(ids).forEach(function (id) {
		nextIcons[id] = toBoolean(existing[id]);
	});
	return nextIcons;
}

/* A list shows only some of the networks. The others keep their place. */
export function withNewOrder(ids, isShown, shownInOrder) {
	var next = 0;
	return ids.map(function (id) {
		return isShown(id) ? shownInOrder[next++] : id;
	});
}

export function excludeToken(item) {
	return item.token || ('#' + item.id);
}

export function excludeIds(items) {
	return (items || []).map(function (item) {
		return String(item.id || item.token);
	}).join(',');
}

export function hasOwn(object, key) {
	return Object.prototype.hasOwnProperty.call(object || {}, key);
}

export function normalizeTemplateOverrides(templateDefaults, raw) {
	var overrides = {};
	Object.keys(raw || {}).forEach(function (platform) {
		var value = raw[platform];
		if (typeof value === 'string' && value.trim() && value !== templateDefaults[platform]) {
			overrides[platform] = value;
		}
	});
	return overrides;
}

export function normalizeForIconset($, iconsets, options) {
	var iconset = findIconsetById(iconsets, options.iconset);
	var next = $.extend({}, options);
	next.show_in = $.extend({}, options.show_in || {});
	next.icons = buildIconState(iconset, options.icons || {});
	next.show_left = ensureIconsetType($, iconset, next.show_left);
	next.show_right = ensureIconsetType($, iconset, next.show_right);
	next.show_before_post = ensureIconsetType($, iconset, next.show_before_post);
	next.show_after_post = ensureIconsetType($, iconset, next.show_after_post);
	return next;
}
