// One descriptor calculation for the browser-URL and native-share runtimes.
// HookedShareUrlResolver::SAFE_PROTOCOLS in PHP has the same list.
function isSafeShareUrl(url) {
	if (typeof url !== 'string') {
		return false;
	}
	var trimmed = url.trim();
	if (!trimmed || /[\u0000-\u001F\u007F]/.test(trimmed)) {
		return false;
	}
	return /^(?:https?|mailto|sms):/i.test(trimmed);
}

var oldTags = /^(?:utm_|(?:gclid|gclsrc|dclid|gbraid|wbraid|msclkid|fbclid|li_fat_id|epik|rdt_cid|ttclid|twclid)$)/i;

// The same rule as CampaignTags::apply() in PHP. Both are tested with tests/fixtures/campaign-tags.json.
function withCampaignTags(url, tags) {
	var hash = url.indexOf('#');
	var fragment = hash === -1 ? '' : url.slice(hash);
	var address = hash === -1 ? url : url.slice(0, hash);
	var mark = address.indexOf('?');
	var query = mark === -1 ? [] : address.slice(mark + 1).split('&').filter(function (argument) {
		// A name can be encoded, as in utm%5Fsource.
		var name = argument.split('=')[0].replace(/%([0-7][0-9a-f])/gi, function (match, code) {
			return String.fromCharCode(parseInt(code, 16));
		});
		return argument && !oldTags.test(name);
	});
	if (tags) {
		query.push(tags);
	}
	return (mark === -1 ? address : address.slice(0, mark)) + (query.length ? '?' + query.join('&') : '') + fragment;
}

export function resolvedBrowserUrl(link) {
	var fallback = link.getAttribute('data-hssb-server-href') || link.getAttribute('href') || link.getAttribute('data-hssb-native-url') || '';
	var safeFallback = isSafeShareUrl(fallback) ? fallback : '';
	var parent = link.parentNode;
	while (parent && parent !== document && (!parent.getAttribute || parent.getAttribute('data-hssb-browser-url') !== '1')) {
		parent = parent.parentNode;
	}
	if (!parent || parent === document) {
		return safeFallback;
	}
	try {
		var descriptor = JSON.parse(link.getAttribute('data-hssb-browser-descriptor'));
		var url = window.location.href;
		if (!descriptor || typeof descriptor.template !== 'string' || descriptor.permalink_slot !== '%%permalink%%' || descriptor.template.indexOf(descriptor.permalink_slot) === -1 || typeof url !== 'string' || !url) {
			return safeFallback;
		}
		if (typeof descriptor.tags === 'string') {
			url = withCampaignTags(url, descriptor.tags);
		}
		var value = descriptor.encoding === 'raw' ? url : encodeURIComponent(url).replace(/[!'()*]/g, function (character) {
			return '%' + character.charCodeAt(0).toString(16).toUpperCase();
		});
		var resolved = descriptor.template.split(descriptor.permalink_slot).join(value);
		return isSafeShareUrl(resolved) ? resolved : safeFallback;
	} catch {
		return safeFallback;
	}
}
