/* An "&" right after the "?" stays in front of the parameters. The address of a text message needs it. */
function addressOf(template) {
	var match = /^[^?]*\?&*/.exec(template);
	return match ? match[0] : '';
}

export function splitShareTemplate(template, fallback) {
	var source = String(template || '');
	var address = addressOf(source);
	if (address) {
		return { prefix: address, query: source.substring(address.length) };
	}
	address = addressOf(String(fallback || ''));
	return address ? { prefix: address, query: source } : { prefix: source, query: '' };
}

export function parseShareTemplateParameters(query, fallbackQuery) {
	var source = String(query || '');
	var fallback = String(fallbackQuery || '');
	var parts;
	var parameters;

	/* Older broken overrides could contain only a value. Present it as the
	 * first known parameter so the next save repairs the stored URL. */
	if (source && source.indexOf('=') === -1 && fallback.indexOf('=') !== -1) {
		parameters = parseShareTemplateParameters(fallback);
		parameters[0].value = source;
		return parameters;
	}

	parts = source.split('&');
	parameters = [];
	for (var i = 0; i < parts.length; i++) {
		var equals = parts[i].indexOf('=');
		if (!parts[i] && parts.length > 1) {
			continue;
		}
		parameters.push({
			name: equals === -1 ? parts[i] : parts[i].substring(0, equals),
			value: equals === -1 ? '' : parts[i].substring(equals + 1),
			hasEquals: equals !== -1
		});
	}
	return parameters;
}

export function serializeShareTemplateParameters(parameters) {
	return (parameters || []).map(function (parameter) {
		return parameter.name + (parameter.hasEquals ? '=' + parameter.value : '');
	}).join('&');
}
