import { ownEntries } from '../own-entries';

export function normalizeProfileLinks(raw) {
	var normalized = {};
	Object.keys(raw || {}).forEach(function (networkId) {
		normalized[networkId] = typeof raw[networkId] === 'string' ? raw[networkId] : '';
	});
	return normalized;
}

export function renderProfileLinksSection(dependencies) {
	var e = dependencies.createElement;
	var TextControl = dependencies.TextControl;
	var SectionHeader = dependencies.SectionHeader;
	var values = ownEntries(dependencies.values);
	var activeIcons = dependencies.activeIcons || [];
	var networks = dependencies.networks || [];
	var activeById = ownEntries();
	var text = dependencies.text;
	// Every other network has "%s profile URL" and an address that starts with https://.
	var fields = ownEntries({
		mail: {
			label: text('emailDestination', 'Email destination'),
			placeholder: 'mailto:hello@example.com',
			help: text('emailDestinationHelp', 'Use one mailto: address without subject or body parameters.')
		},
		rss: {
			label: text('rssFeedUrl', 'RSS feed URL'),
			placeholder: 'https://example.com/feed/',
			help: text('httpsLinksOnly', 'HTTPS links only.')
		}
	});

	activeIcons.forEach(function (icon) {
		activeById[icon.id] = icon;
	});

	return e('section', { key: 'profiles', className: dependencies.sectionClassName }, [
		e(SectionHeader, {
			key: 'section-header',
				title: text('socialProfileLinks', 'Social profile links'),
				description: text('profileLinksDescription', 'Add direct profile or contact destinations beside the share buttons. Leave a field empty to hide it.')
		}),
		e('div', { key: 'profile-grid', className: 'hssb-profile-link-grid' }, networks.map(function (network) {
			var activeIcon = activeById[network.id];
			var preview = dependencies.getIconPreview(activeIcon, dependencies.previewType);
			var field = fields[network.id] || {
				label: text('profileUrl', '%s profile URL').replace('%s', network.name),
				placeholder: 'https://',
				help: text('httpsLinksOnly', 'HTTPS links only.')
			};
			return e('div', { key: network.id, className: 'hssb-profile-link-item' }, [
				e('div', { key: 'identity', className: 'hssb-profile-link-identity' }, [
					preview ? e('img', { key: 'icon', src: preview, alt: '' }) : null,
					e('span', { key: 'name' }, network.name)
				]),
				e(TextControl, {
					key: 'field',
					id: 'profile_link_' + network.id,
					label: field.label,
					name: dependencies.fieldName(network.id),
					type: 'url',
					value: values[network.id] || '',
					placeholder: field.placeholder,
					help: activeIcon ? field.help : field.help + ' ' + text('profileIconMissing', 'The chosen icon set has no icon for this network, so the link does not show.'),
					onChange: function (value) {
						dependencies.onChange(network.id, value);
					},
					__nextHasNoMarginBottom: true
				})
			]);
		}))
	]);
}
