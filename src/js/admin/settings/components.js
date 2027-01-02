import { hexCode } from '../../icon-colors';
import { canChooseImage, chooseImage } from '../choose-image';

export function createSettingsComponents(runtime) {
	var e = runtime.createElement;
	var SelectControl = runtime.SelectControl;
	var TextControl = runtime.TextControl;
	var ToggleControl = runtime.ToggleControl;
	var text = runtime.text;
	var toBoolean = runtime.toBoolean;
	var useState = runtime.useState;

	/* Before WordPress 7.0, ToggleControl does not pass these on to its checkbox. A checkbox without a name is not saved. */
	function completeCheckbox(toggle, props) {
		var checkbox = toggle && toggle.querySelector('input[type="checkbox"]');
		if (!checkbox) {
			return;
		}
		checkbox.setAttribute('name', props.name);
		checkbox.setAttribute('value', '1');
		if (props['aria-describedby']) {
			checkbox.setAttribute('aria-describedby', props['aria-describedby']);
		}
	}

	function ToggleInput(props) {
		var label = props.label;
		var feature = props.frontendJsFeature;
		if (feature) {
			label = e('span', { className: 'zm_checkbox_label_with_badge' }, [
				e('span', { key: 'label' }, props.label),
				e(FrontendJsBadge, {
					key: 'badge',
					id: props.id || feature.id,
					label: feature.label,
					description: feature.description
				})
			]);
		}

		return e('div', {
			className: 'zm_native_toggle' + (props.className ? ' ' + props.className : ''),
			ref: function (toggle) {
				completeCheckbox(toggle, props);
			}
		}, [
			props.headerContent || null,
			e(ToggleControl, {
				key: 'control',
				label: label,
				name: props.name,
				value: '1',
				checked: toBoolean(props.checked),
				onChange: function (checked) {
					props.onChange(checked ? 1 : 0);
				},
				'aria-describedby': props['aria-describedby'],
				disabled: !!props.disabled,
				__nextHasNoMarginBottom: true
			})
		]);
	}

	function ExpandableTogglePanel(props) {
		var enabled = toBoolean(props.checked);
		var open = enabled || toBoolean(props.keepOpen);
		var headerContent = props.headerContent;
		var descriptionId = props.title && props.description ? props.name.replace(/\W+/g, '-') + 'description' : null;

		if (props.title) {
			headerContent = e('div', { key: 'identity', className: 'zm_panel_identity' }, [
				props.marker || null,
				e('div', { key: 'copy', className: 'zm_panel_copy' }, [
					e('h3', { key: 'title' }, props.title),
					props.description ? e('p', { key: 'description', id: descriptionId }, props.description) : null
				])
			]);
		}

		return e('div', { className: 'zm_expandable_toggle_panel' + (props.className ? ' ' + props.className : '') + (open ? ' is-enabled' : '') }, [
			e(ToggleInput, {
				key: 'toggle',
				className: 'zm_panel_toggle' + (props.headerClassName ? ' ' + props.headerClassName : ''),
				headerContent: headerContent,
				id: props.id,
				// "Enabled" alone does not say what the switch controls.
				label: props.title ? e('span', null, [
					e('span', { key: 'subject', className: 'screen-reader-text' }, props.title + ': '),
					props.label
				]) : props.label,
				name: props.name,
				checked: enabled,
				onChange: props.onChange,
				frontendJsFeature: props.frontendJsFeature,
				'aria-describedby': descriptionId,
				disabled: props.disabled
			}),
			open ? e('div', { key: 'details', className: 'zm_expandable_toggle_panel_details' + (props.detailsClassName ? ' ' + props.detailsClassName : '') }, props.children) : (props.preservedControl || null)
		]);
	}

	function SettingsLoader() {
		return e('div', {
			className: 'zm_settings_loader zm_settings_loader--react',
			role: 'status',
			'aria-live': 'polite'
		}, [
			e('span', { key: 'spinner', className: 'zm_settings_loader_spinner', 'aria-hidden': 'true' }),
			e('span', { key: 'label' }, text('loading', 'Loading settings...'))
		]);
	}

	function SectionHeader(props) {
		return e('div', { className: 'zm_section_header' }, [
			e('h2', { key: 'title' }, props.title),
			props.description ? e('p', { key: 'description' }, props.description) : null
		]);
	}

	function FrontendJsBadge(props) {
		var badgeId = (props.id || 'feature') + '-frontend-js-help';
		var label = props.label || text('frontendJsBadge', 'Adds frontend JavaScript');
		var description = props.description || text('frontendJsBadgeHelp', 'Enabling this feature adds JavaScript to public pages on your site.');
		var state = useState(false);
		var isOpen = state[0];
		var setOpen = state[1];
		return e('span', {
			className: 'zm_frontend_js_badge' + (isOpen ? ' is-tooltip-open' : ''),
			tabIndex: 0,
			role: 'button',
			'aria-label': label,
			'aria-describedby': badgeId,
			'aria-expanded': isOpen,
			title: description,
			'data-tooltip': description,
			onMouseEnter: function () { setOpen(true); },
			onMouseLeave: function () { setOpen(false); },
			onFocus: function () { setOpen(true); },
			onBlur: function () { setOpen(false); },
			onClick: function (event) { event.preventDefault(); event.stopPropagation(); setOpen(!isOpen); },
			onKeyDown: function (event) {
				if (event.key === 'Escape') {
					event.preventDefault();
					setOpen(false);
				}
			}
		}, [
			e('span', { key: 'text', 'aria-hidden': 'true' }, 'JS'),
			e('span', { key: 'help', id: badgeId, className: 'screen-reader-text' }, description)
		]);
	}

	function PlacementInput(props) {
		var iconset = props.iconset || { types: [] };
		var types = iconset.types || [];
		var profileLinkMode = props.profileLinkMode === 'none' ? 'none' : 'inherit';
		return e(ExpandableTogglePanel, {
			className: 'zm_placement_item',
			detailsClassName: 'zm_placement_details',
			marker: e('span', { key: 'diagram', className: 'zm_panel_marker zm_placement_diagram zm_placement_diagram--' + props.id, 'aria-hidden': 'true' }, [
				e('span', { key: 'copy', className: 'zm_placement_diagram_copy' }),
				e('span', { key: 'buttons', className: 'zm_placement_diagram_buttons' })
			]),
			title: props.label,
			description: props.description,
			label: props.enabled ? text('enabled', 'Enabled') : text('disabled', 'Disabled'),
			name: 'zm_shbt_fld[show_in][' + props.id + ']',
			checked: props.enabled,
			keepOpen: props.keepOpen,
			onChange: function (checked) {
				props.onEnabled(checked ? 1 : 0);
			},
			preservedControl: e('div', { key: 'preserved-controls' }, [
				e('input', {
					key: 'preserved-type',
					type: 'hidden',
					name: 'zm_shbt_fld[' + props.id + ']',
					value: props.type
				}),
				e('input', {
					key: 'preserved-profiles',
					type: 'hidden',
					name: 'zm_shbt_fld[profile_link_placements][' + props.id + ']',
					value: profileLinkMode
				})
			])
		}, [
			e(SelectControl, {
				key: 'type',
				label: text('buttonShape', 'Button shape'),
				name: 'zm_shbt_fld[' + props.id + ']',
				value: props.type,
				options: types.map(function (type) {
					return { label: type, value: type };
				}),
				onChange: props.onType,
				__nextHasNoMarginBottom: true
			}),
			e(SelectControl, {
				key: 'profile-links',
				label: text('profileLinks', 'Profile links'),
				name: 'zm_shbt_fld[profile_link_placements][' + props.id + ']',
				value: profileLinkMode,
				options: [
					{ label: text('profileLinksInherit', 'Show configured profile links'), value: 'inherit' },
					{ label: text('profileLinksNone', 'Hide profile links in this placement'), value: 'none' }
				],
				onChange: props.onProfileLinkMode,
				__nextHasNoMarginBottom: true
			}),
			props.shareButtons
		]);
	}

	function CheckboxInput(props) {
		var feature = props.frontendJsFeature;
		var helpId = null;
		if (props.help && props.id) {
			helpId = feature ? (feature.id || props.id) + '-frontend-js-warning' : props.id + '-help';
		}
		return e('div', { className: 'zm_checkbox_input' }, [e(ToggleInput, {
			key: 'toggle',
			id: props.id,
			label: props.label,
			name: props.name,
			checked: props.checked,
			onChange: props.onChange,
			dataId: props.dataId,
			frontendJsFeature: feature,
			'aria-describedby': helpId
		}), props.help ? e('p', { key: 'help', id: helpId, className: 'components-base-control__help' }, props.help) : null]);
	}

	function ImageInput(props) {
		// The picture follows a finished address. While somebody types one, it would load each half of it.
		var state = useState(props.value);
		var shown = state[0];
		var show = state[1];
		return e('div', { className: 'zm_image_input' }, [
			e(TextControl, {
				key: 'address',
				id: props.id,
				type: 'url',
				label: props.label,
				name: props.name,
				value: props.value,
				help: props.help,
				onChange: props.onChange,
				onBlur: function () { show(props.value); },
				__nextHasNoMarginBottom: true
			}),
			canChooseImage() ? e('button', {
				key: 'choose',
				type: 'button',
				className: 'button button-default',
				onClick: function () {
					chooseImage(function (url) {
						props.onChange(url);
						show(url);
					});
				}
			}, text('chooseImage', 'Choose image')) : null,
			shown && shown === props.value ? e('img', {
				key: 'picture',
				src: shown,
				alt: '',
				onError: function () { show(''); }
			}) : null
		]);
	}

	function ColorInput(props) {
		// The form sends the color of the picker, because the text can be half a code while somebody types.
		var state = useState(null);
		var shown = state[0] === null ? props.value : state[0];
		var show = state[1];
		function take(color) {
			if (color && color !== props.value) {
				props.onChange(color);
			}
		}
		function finish() {
			take(hexCode(shown));
			show(null);
		}
		return e('div', { className: 'zm_color_input' }, [
			e(TextControl, {
				key: 'code',
				id: props.id,
				label: props.label,
				value: shown,
				help: props.help,
				onChange: function (value) {
					show(value);
					// Three digits can be the start of six.
					take(/\w{6}/.test(value) && hexCode(value));
				},
				onBlur: finish,
				onKeyDown: function (event) {
					if (event.key === 'Enter') {
						finish();
					}
				},
				__nextHasNoMarginBottom: true
			}),
			e('input', {
				key: 'picker',
				type: 'color',
				name: props.name,
				value: hexCode(shown) || props.value,
				'aria-label': props.pickLabel,
				onChange: function (event) {
					take(event.target.value);
				}
			})
		]);
	}

	return {
		ToggleInput: ToggleInput,
		ExpandableTogglePanel: ExpandableTogglePanel,
		SettingsLoader: SettingsLoader,
		SectionHeader: SectionHeader,
		PlacementInput: PlacementInput,
		CheckboxInput: CheckboxInput,
		ImageInput: ImageInput,
		ColorInput: ColorInput,
		FrontendJsBadge: FrontendJsBadge,
	};
}
