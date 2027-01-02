import { buildCode } from './code-generator';
import {
	excludeIds,
	excludeToken,
	getIconPreview,
	hasOwn,
	toBoolean,
} from './settings-model';
import {
	parseShareTemplateParameters,
	serializeShareTemplateParameters,
	splitShareTemplate,
} from '../share-template';
import { renderProfileLinksSection } from '../profile-links';
import { IconLink, iconColors } from '../../icon-colors';
import { createPlacementButtons } from './placement-buttons';

export function attachSettingsRenderer(App, dependencies) {
	var e = dependencies.createElement;
	var ButtonOrder = dependencies.ButtonOrder;
	var data = dependencies.data;
	var iconsets = dependencies.iconsets;
	var findIconset = dependencies.findIconset;
	var ensureType = dependencies.ensureType;
	var Button = dependencies.components.Button;
	var FormTokenField = dependencies.components.FormTokenField;
	var SelectControl = dependencies.components.SelectControl;
	var Snackbar = dependencies.components.Snackbar;
	var TextControl = dependencies.components.TextControl;
	var ExpandableTogglePanel = dependencies.settingsComponents.ExpandableTogglePanel;
	var SectionHeader = dependencies.settingsComponents.SectionHeader;
	var PlacementInput = dependencies.settingsComponents.PlacementInput;
	var CheckboxInput = dependencies.settingsComponents.CheckboxInput;
	var ImageInput = dependencies.settingsComponents.ImageInput;
	var ColorInput = dependencies.settingsComponents.ColorInput;
	var text = dependencies.text;
	var PlacementButtons = createPlacementButtons({
		createElement: e,
		SelectControl: SelectControl,
		ButtonOrder: ButtonOrder,
		FrontendJsBadge: dependencies.settingsComponents.FrontendJsBadge,
		text: text
	});

	/* The buttons that work on the page itself. Each needs a script, and none has a share template. */
	var pageActions = {
		copy: {
			feature: 'copy_link',
			description: text('copyLinkDescription', 'Copy the shared page link to the clipboard.'),
			badge: text('copyLinkBadgeHelp', 'Loads a small script on pages that show the Copy link button. Without JavaScript the button is a plain link to the page.'),
			help: text('copyLinkHelp', 'Copies the same URL the other buttons share. It has no share template.')
		},
		print: {
			feature: 'print_page',
			description: text('printPageDescription', 'Open the print dialog of the browser.'),
			badge: text('printPageBadgeHelp', 'Loads a small script on pages that show the Print button. Without JavaScript the button is a plain link to the page.'),
			help: text('printPageHelp', 'Prints the page in front of the visitor, without the buttons. It has no share template.')
		},
		native: {
			feature: 'native_share',
			description: text('nativeShareDescription', 'Open the device sharing menu, with a Copy link fallback.'),
			badge: text('nativeShareBadgeHelp', 'Loads a local script only where Native share is shown. Unsupported browsers use Copy link.'),
			help: text('nativeShareHelp', 'Shares the resolved page URL. Without JavaScript a page link is available. It has no share template.')
		}
	};

	/* What the badge beside a network says when its button needs a script on the page. */
	function scriptOf(icon) {
		var action = pageActions[icon.kind];
		var feature = (action && (data.frontend_features || {})[action.feature]) || {};
		return feature.requires_frontend_js ? {
			label: text('frontendJsBadge', 'Adds frontend JavaScript'),
			description: action.badge,
			id: feature.id || action.feature,
			setting: feature.setting || ('icons.' + icon.id)
		} : null;
	}

	function shareDescription(icon) {
		if (icon.kind === 'message') {
			return text('shareByTextMessage', 'Share the current page by text message. Phones have an app for it, many computers do not.');
		}
		return icon.id === 'mail' ? text('shareByEmail', 'Share the current page by email.') : format(text('shareOnNetwork', 'Share the current page on %s.'), [icon.name]);
	}

	/* The panel of a network that is off here stays open while a placement with a list of its own shows it. */
	function networkDescription(description, enabled, inPlacement) {
		return enabled || !inPlacement ? description : description + ' ' + text('networkInPlacement', 'Only a placement with its own choice shows this button.');
	}

	function format(template, values) {
		var nextIndex = 0;
		return template.replace(/%(?:(\d+)\$)?s/g, function (match, position) {
			var index = position ? Number(position) - 1 : nextIndex++;
			return typeof values[index] === 'undefined' ? match : values[index];
		});
	}

	App.prototype.render = function () {
		var self = this;
		var options = this.state.options;
		var currentIconset = findIconset(options.iconset);
		var generated = buildCode(options, this.state.modalType);
		var modalOutput = this.state.modalMode === 'php' ? generated.php : generated.shortcode;
		var modalTitle = this.state.modalMode === 'php' ? '<\\?> ' + text('getPhpCode', 'Get PHP Code') : '[] ' + text('getShortcode', 'Get Shortcode');
		var socialNetworkColumns = [[], []];
		var networkPreviewType = ensureType(currentIconset, options.show_before_post || options.show_after_post || options.show_left || options.show_right);
		var frontendFeatures = data.frontend_features || {};
		var browserFeature = frontendFeatures.browser_url || {};
		var popupFeature = frontendFeatures.share_popup || {};
		var buttonAppearances = data.button_appearances || [];
		var availablePostTypes = data.available_post_types || [];
		var mobileFloatingStyles = data.mobile_floating_styles || [];
		// The stored values decide, so the group does not vanish while someone turns it off.
		var showWooCommerce = data.woocommerce_active || toBoolean(data.options.product_summary) || toBoolean(data.options.hide_on_customer_pages);
		var selectedPostTypes = Array.isArray(options.post_types) ? options.post_types : [];
		var currentMobileFloatingStyle = mobileFloatingStyles.filter(function (style) {
			return style.value === options.mobile_floating_style;
		})[0] || mobileFloatingStyles[0] || { value: 'inline', label: 'Inline row at bottom (default)', help: '' };
		var currentAppearance = buttonAppearances.filter(function (appearance) {
			return appearance.value === options.button_appearance;
		})[0] || buttonAppearances[0] || { value: 'legacy', label: 'Legacy (current)', help: '' };
		function styleSelect(key, label, choices, help) {
			return e(SelectControl, {
				key: key,
				id: key,
				label: label,
				name: 'zm_shbt_fld[' + key + ']',
				value: options[key],
				options: choices || [],
				help: help,
				onChange: function (value) {
					self.update(key, value);
				},
				__nextHasNoMarginBottom: true
			});
		}

		function livePreview() {
			var modifiers = (options.button_appearance === 'legacy' ? '' : ' hssb-appearance--' + options.button_appearance) +
				(options.button_size === 'default' ? '' : ' hssb-size--' + options.button_size) +
				(options.button_color === 'brand' ? '' : ' hssb-color--' + options.button_color) +
				(options.show_labels ? ' hssb-labels' : '');
			if (!currentIconset || !modifiers) {
				// With its size known, the picture does not move the page when it arrives.
				var size = currentIconset && currentIconset.preview_size || [];
				return e('img', {
					key: 'image',
					width: size[0],
					height: size[1],
					src: currentIconset ? currentIconset.preview_img : '',
					alt: currentIconset ? currentIconset.name : ''
				});
			}

			var colors = currentIconset.paintable ? iconColors(options.button_color, options.button_own_color) : null;
			return (currentIconset.types || ['square']).map(function (shape) {
				return e('div', { key: shape, className: 'zm_appearance_preview_row' }, [
					e('span', { key: 'shape', className: 'zm_appearance_preview_shape' }, shape),
					e('div', {
						key: 'buttons',
						className: 'zmshbt in_block ' + currentIconset.id + ' ' + shape + modifiers,
						role: 'group',
						'aria-label': currentAppearance.label + ' ' + shape + ' ' + text('preview', 'Preview')
					}, (currentIconset.icons || []).slice(0, 3).map(function (icon) {
						return e(IconLink, {
							key: icon.id,
							href: '#',
							icon: getIconPreview(icon, shape),
							colors: colors,
							'aria-label': icon.name + ' ' + text('preview', 'Preview'),
							onClick: function (event) { event.preventDefault(); }
						}, options.show_labels ? e('span', { className: 'hssb-label' }, icon.name) : null);
					}))
				]);
			});
		}

		var iconsById = {};
		if (currentIconset && currentIconset.icons && currentIconset.icons.length) {
			currentIconset.icons.forEach(function (icon, index) {
				iconsById[icon.id] = icon;
				socialNetworkColumns[index % 2].push(icon);
			});
		}
		var orderedButtons = Object.keys(options.icons).filter(function (id) {
			return options.icons[id];
		}).map(function (id) {
			return { id: id, name: iconsById[id].name, icon: getIconPreview(iconsById[id], networkPreviewType) };
		});
		var orderNames = {
			earlier: function (name) {
				return format(text('moveEarlier', 'Move %s earlier'), [name]);
			},
			later: function (name) {
				return format(text('moveLater', 'Move %s later'), [name]);
			},
			moved: function (name, position, total) {
				return format(text('buttonMoved', '%1$s is now button %2$s of %3$s.'), [name, position, total]);
			}
		};
		var siteList = orderedButtons.map(function (button) { return button.id; }).join();
		var ownLists = Object.keys(options.placement_icons).filter(function (id) {
			return typeof options.placement_icons[id] === 'string';
		});
		// The row under the product summary shows the buttons of After post unless it has its own.
		var productList = ownLists.indexOf('product_summary') === -1 ? 'show_after_post' : 'product_summary';
		// A network that only a placement uses has its share address below too.
		var placementNetworks = ownLists.filter(function (id) {
			return options.show_in[id] || (options.product_summary && id === productList);
		}).map(function (id) { return options.placement_icons[id]; }).join().split(',');

		function placementButtons(id, shape, choice) {
			return e(PlacementButtons, {
				key: 'buttons',
				id: id,
				label: choice.label,
				place: choice.place,
				// "twitter" is the old name of X. A saved list has "x" in its place.
				networks: ((currentIconset && currentIconset.icons) || []).filter(function (icon) {
					return icon.id !== 'twitter';
				}).map(function (icon) {
					return { id: icon.id, name: icon.name, icon: getIconPreview(icon, shape), script: scriptOf(icon) };
				}),
				list: options.placement_icons[id],
				followed: choice.followed,
				followedLabel: choice.followedLabel,
				orderNames: orderNames,
				onChange: function (list) {
					self.update('placement_icons.' + id, list);
				}
			});
		}
		var placementColumns = [
			[
				{ id: 'show_left', label: text('leftSide', 'Left side'), description: text('leftSideDescription', 'A vertical rail on the left edge of the screen.') },
				{ id: 'show_before_post', label: text('beforePost', 'Before post'), description: text('beforePostDescription', 'A row of buttons placed above post content.') }
			],
			[
				{ id: 'show_right', label: text('rightSide', 'Right side'), description: text('rightSideDescription', 'A vertical rail on the right edge of the screen.') },
				{ id: 'show_after_post', label: text('afterPost', 'After post'), description: text('afterPostDescription', 'A row of buttons placed below post content.') }
			]
		];

		return e('div', { className: 'zm_settings_shell' + (this.state.isDirty ? ' is-dirty' : '') }, [
			e('div', { key: 'top-grid', className: 'zm_settings_top_grid' }, [
				e('section', { key: 'header', className: 'zm_settings_section zm_settings_section--intro' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('header', 'Header'),
					description: text('headerDescription', 'Set the text shown with the share buttons and choose pages where buttons should stay hidden.')
				}),
				e(TextControl, {
					key: 'title-field',
					id: 'title',
					label: text('enterTitle', 'Enter a title'),
					name: 'zm_shbt_fld[title]',
					value: options.title,
					onChange: function (value) {
						self.update('title', value);
					},
					__nextHasNoMarginBottom: true
				}),
				styleSelect('heading_tag', text('headingTag', 'Type of the title'), data.heading_tags, text('headingTagHelp', 'Choose the level that fits the headings of your posts. Plain text keeps the title out of an automatic table of contents. The titles of classic widgets follow your theme.')),
				e('div', { key: 'exclude-field', className: 'zm_exclude_control' }, [
					e(FormTokenField, {
						key: 'tokens',
						label: text('excludeContent', 'Exclude pages or posts'),
						value: this.state.excludeItems.map(excludeToken),
						suggestions: this.state.excludeSuggestions,
						help: text('excludeHelp', 'Search published pages and posts, or press Enter to add a custom value.'),
						placeholder: text('excludePlaceholder', 'Search pages, posts, or add a custom value'),
						tokenizeOnBlur: true,
						onInputChange: function (value) {
							self.searchExcludeContent(value);
						},
						onChange: function (values) {
							self.updateExcludeTokens(values);
						}
					}),
					e('input', {
						key: 'value',
						type: 'hidden',
						id: 'excludes',
						name: 'zm_shbt_fld[excludes]',
						value: excludeIds(this.state.excludeItems)
					})
				])
				]),
				e('section', { key: 'appearance', className: 'zm_settings_section' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('appearance', 'Appearance'),
					description: text('appearanceDescription', 'Choose the icon set and how the buttons are presented on your site. A block, shortcode, widget or builder element can choose its own size, color, names and alignment.')
				}),
				e('div', { key: 'icon-style-panel', className: 'zm_icon_style_panel' }, [
					e('div', { key: 'controls', className: 'zm_appearance_controls' }, [
						e(SelectControl, {
							key: 'iconset-field',
							id: 'iconset',
							label: text('iconSet', 'Icon set'),
							name: 'zm_shbt_fld[iconset]',
							value: options.iconset,
							options: iconsets.map(function (item) {
								return { label: item.name, value: item.id };
							}),
							onChange: function (value) {
								self.update('iconset', value);
							},
							__nextHasNoMarginBottom: true
						}),
						e(SelectControl, {
							key: 'appearance-field',
							id: 'button_appearance',
							label: text('buttonAppearance', 'Button appearance'),
							name: 'zm_shbt_fld[button_appearance]',
							value: options.button_appearance,
							help: currentAppearance.help,
							options: buttonAppearances.map(function (appearance) {
								return { label: appearance.label, value: appearance.value };
							}),
							onChange: function (value) {
								self.update('button_appearance', value);
							},
							__nextHasNoMarginBottom: true
						}),
						styleSelect('button_size', text('buttonSize', 'Button size'), data.button_sizes),
						styleSelect('button_color', text('buttonColor', 'Button color'), data.button_colors),
						// A block can use this color while the site shows brand colors, so the field is always here.
						e(ColorInput, {
							key: 'own-color',
							id: 'button_own_color',
							label: text('ownColor', 'Your own color'),
							pickLabel: text('pickOwnColor', 'Pick your own color'),
							name: 'zm_shbt_fld[button_own_color]',
							value: options.button_own_color,
							help: text('ownColorHelp', 'For buttons with the color "Your own color", here and in blocks, shortcodes and page builders. Write it as a hex code, such as #1d2327.'),
							onChange: function (value) {
								self.update('button_own_color', value);
							}
						}),
						styleSelect('button_alignment', text('buttonAlignment', 'Button alignment'), data.button_alignments, text('buttonAlignmentHelp', 'Moves the buttons and the heading above them. Floating rails and the titles of classic widgets stay where they are.')),
						e(CheckboxInput, {
							key: 'show-labels',
							id: 'show_labels',
							label: text('showLabels', 'Show network names'),
							name: 'zm_shbt_fld[show_labels]',
							checked: options.show_labels,
							help: text('showLabelsHelp', 'Adds the name beside each share icon.'),
							onChange: function (value) {
								self.update('show_labels', value);
							}
						})
					]),
					e('div', { key: 'preview', className: 'button-style-img' + (options.button_color === 'white' ? ' is-dark' : '') }, [
						e('span', { key: 'label' }, text('preview', 'Preview')),
						livePreview()
					])
					])
				])
			]),
			e('section', { key: 'placement', className: 'zm_settings_section' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('displayPlacement', 'Display placement'),
					description: text('displayPlacementDescription', 'Turn each placement on or off, and pick its shape and its buttons.')
				}),
				// Without this one, a save could not tell this page from one of an older version.
				e('input', { key: 'buttons-of-none', type: 'hidden', name: 'zm_shbt_fld[placement_icons][]', value: '' }),
				// A placement that is off keeps its list, so all of them are sent from here.
				ownLists.map(function (id) {
					return e('input', {
						key: 'buttons-of-' + id,
						type: 'hidden',
						name: 'zm_shbt_fld[placement_icons][' + id + ']',
						value: options.placement_icons[id]
					});
				}),
				e('div', { key: 'placement-columns', className: 'zm_network_columns zm_placement_columns' }, placementColumns.map(function (column, columnIndex) {
					return e('div', { key: 'placement-column-' + columnIndex, className: 'zm_network_column zm_placement_column' }, column.map(function (placement) {
						var shape = ensureType(currentIconset, options[placement.id]);
						return e(PlacementInput, {
							key: placement.id,
							id: placement.id,
							label: placement.label,
							description: placement.description,
							iconset: currentIconset,
							type: shape,
								enabled: options.show_in[placement.id],
								// The row under the product summary uses these choices too.
								keepOpen: placement.id === 'show_after_post' && options.product_summary,
								profileLinkMode: options.profile_link_placements[placement.id],
								shareButtons: placementButtons(placement.id, shape, {
									label: text('shareButtons', 'Share buttons'),
									place: placement.label,
									followed: siteList,
									followedLabel: text('shareButtonsOfSite', 'Same as under Social Networks')
								}),
							onEnabled: function (value) {
								self.update('show_in.' + placement.id, value);
							},
								onType: function (type) {
									self.update(placement.id, type);
								},
								onProfileLinkMode: function (mode) {
									self.update('profile_link_placements.' + placement.id, mode);
								}
						});
					}));
				})),
				availablePostTypes.length ? (function () {
					var allSlugs = availablePostTypes.map(function (item) { return item.slug; });
					var isAllMode = selectedPostTypes.length === 0;
					var hiddenUnknownSlugs = selectedPostTypes.filter(function (slug) {
						return allSlugs.indexOf(slug) === -1;
					});
					return e('div', { key: 'post-types', className: 'zm_post_types_group' }, [
						e('h3', { key: 'label', className: 'zm_subsection_heading' }, text('postTypes', 'Automatic placement post types')),
						e('p', { key: 'help', className: 'components-base-control__help' }, text('postTypesHelp', 'Choose which public post types show automatic share buttons. Keeping "All public post types" selected also includes post types added later.')),
						e('label', { key: 'all-mode', className: 'zm_post_type_choice zm_post_type_choice--all' }, [
							e('input', {
								key: 'input',
								type: 'checkbox',
								checked: isAllMode,
								onChange: function (event) {
									if (event.target.checked) {
										self.update('post_types', []);
									} else if (allSlugs.length > 0) {
										self.update('post_types', [allSlugs[0]]);
									}
								}
							}),
							e('span', { key: 'text' }, text('allPostTypes', 'All public post types (recommended — includes future post types)'))
						]),
						e('div', { key: 'list', className: 'zm_network_grid zm_post_types_grid' }, availablePostTypes.map(function (postType) {
							var isChecked = isAllMode || selectedPostTypes.indexOf(postType.slug) !== -1;
							var inputProps = {
								key: 'input',
								type: 'checkbox',
								value: postType.slug,
								checked: isChecked,
								onChange: function (event) {
									var current = selectedPostTypes.length ? selectedPostTypes.slice() : allSlugs.slice();
									if (event.target.checked) {
										if (current.indexOf(postType.slug) === -1) {
											current.push(postType.slug);
										}
									} else {
										current = current.filter(function (slug) { return slug !== postType.slug; });
									}
									var matchesAllVisible = hiddenUnknownSlugs.length === 0 && allSlugs.every(function (slug) {
										return current.indexOf(slug) !== -1;
									});
									self.update('post_types', (current.length === 0 || matchesAllVisible) ? [] : current);
								}
							};
							if (!isAllMode && isChecked) {
								inputProps.name = 'zm_shbt_fld[post_types][]';
							}
							return e('label', { key: postType.slug, className: 'zm_post_type_choice' }, [
								e('input', inputProps),
								e('span', { key: 'text' }, postType.label)
							]);
						}))
					].concat(hiddenUnknownSlugs.map(function (slug) {
						return e('input', {
							key: 'hidden-post-type-' + slug,
							type: 'hidden',
							name: 'zm_shbt_fld[post_types][]',
							value: slug
						});
					})));
				}()) : null,
				mobileFloatingStyles.length ? e('div', { key: 'floating-style', className: 'zm_floating_controls' }, [
					styleSelect('floating_position', text('floatingPosition', 'Floating rail position'), data.floating_positions, text('floatingPositionHelp', 'Where the left and right rails stand on screens wider than 600px.')),
					e(SelectControl, {
						key: 'mobile_floating_style',
						id: 'mobile_floating_style',
						label: text('mobileFloatingStyle', 'Mobile floating rail layout'),
						name: 'zm_shbt_fld[mobile_floating_style]',
						value: options.mobile_floating_style || 'inline',
						help: currentMobileFloatingStyle.help || text('mobileFloatingStyleHelp', 'Choose how floating left/right rails behave on screens 600px and narrower (CSS-only, zero JavaScript).'),
						options: mobileFloatingStyles.map(function (style) {
							return { label: style.label, value: style.value };
						}),
						onChange: function (value) {
							self.update('mobile_floating_style', value);
						},
						__nextHasNoMarginBottom: true
					}),
					e(CheckboxInput, {
						key: 'floating_singular_only',
						id: 'floating_singular_only',
						label: text('floatingSingularOnly', 'Show floating rails only on single posts and pages'),
						name: 'zm_shbt_fld[floating_singular_only]',
						checked: options.floating_singular_only,
						help: text('floatingSingularOnlyHelp', 'Hides them on the blog page, archives, the shop page, search results and 404 pages.'),
						onChange: function (value) {
							self.update('floating_singular_only', value);
						}
					})
				]) : null,
				showWooCommerce ? e('div', { key: 'woocommerce', className: 'zm_floating_controls' }, [
					e('div', { key: 'heading' }, [
						e('h3', { key: 'label', className: 'zm_subsection_heading' }, 'WooCommerce'),
						data.woocommerce_active ? null : e('p', { key: 'inactive', className: 'components-base-control__help' }, text('wooCommerceInactive', 'WooCommerce is not active, so these options do nothing.'))
					]),
					e(CheckboxInput, {
						key: 'product_summary',
						id: 'product_summary',
						label: text('productSummary', 'Show the buttons under the product summary'),
						name: 'zm_shbt_fld[product_summary]',
						checked: options.product_summary,
						help: text('productSummaryHelp', 'On product pages, one row of buttons stands below the price and the cart button. It takes the place of the rows in the description. It has the shape and the profile links of After post, and also shows when products are off in the list above.'),
						onChange: function (value) {
							self.update('product_summary', value);
						}
					}),
					options.product_summary ? placementButtons('product_summary', ensureType(currentIconset, options.show_after_post), {
						label: text('productSummaryButtons', 'Share buttons under the product summary'),
						followed: ownLists.indexOf('show_after_post') === -1 ? siteList : options.placement_icons.show_after_post,
						followedLabel: text('shareButtonsOfAfterPost', 'Same as After post')
					}) : null,
					e(CheckboxInput, {
						key: 'hide_on_customer_pages',
						id: 'hide_on_customer_pages',
						label: text('hideOnCustomerPages', 'Hide automatic buttons on the cart, checkout and account pages'),
						name: 'zm_shbt_fld[hide_on_customer_pages]',
						checked: options.hide_on_customer_pages,
						help: text('hideOnCustomerPagesHelp', 'Blocks, shortcodes and widgets that you put on these pages stay.'),
						onChange: function (value) {
							self.update('hide_on_customer_pages', value);
						}
					})
				]) : null
			]),
			e('section', { key: 'social', className: 'zm_settings_section' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('socialNetworks', 'Social Networks'),
					description: text('socialNetworksDescription', 'Select the share buttons that should be available in the output.')
				}),
				// The switches below are sent column by column, so the order has its own field.
				e('input', {
					key: 'icon-order',
					type: 'hidden',
					name: 'zm_shbt_fld[icon_order]',
					value: Object.keys(options.icons).join()
				}),
				orderedButtons.length > 1 ? e('div', { key: 'button-order', className: 'zm_button_order' }, [
					e('h3', { key: 'label', className: 'zm_subsection_heading' }, text('buttonOrder', 'Button order')),
					e('p', { key: 'help', className: 'components-base-control__help' }, text('buttonOrderHelp', 'The automatic buttons and the code generator follow this order.')),
					e(ButtonOrder, {
						key: 'list',
						items: orderedButtons,
						label: text('buttonOrder', 'Button order'),
						names: orderNames,
						onChange: function (ids) {
							self.update('button_order', ids);
						}
					})
				]) : null,
					e('div', { key: 'network-columns', className: 'zm_network_columns' }, socialNetworkColumns.map(function (column, columnIndex) {
						return e('div', { key: 'network-column-' + columnIndex, className: 'zm_network_column' }, column.map(function (icon) {
					var enabled = toBoolean(options.icons[icon.id]);
					var keepOpen = placementNetworks.indexOf(icon.id) !== -1;
					if (pageActions[icon.kind]) {
						return self.renderPageActionPanel(icon, enabled, keepOpen, networkPreviewType);
					}
					var template = hasOwn(self.state.shareTemplateOverrides, icon.id) ? self.state.shareTemplateOverrides[icon.id] : '';
					var defaultTemplate = data.share_template_defaults && data.share_template_defaults[icon.id] ? data.share_template_defaults[icon.id] : (options.share_templates[icon.id] || '');
					var isCustomTemplate = String(template).trim().length > 0;
					var templateParts = splitShareTemplate(template || defaultTemplate, defaultTemplate);
					var defaultTemplateParts = splitShareTemplate(defaultTemplate);
					var templateParameters = parseShareTemplateParameters(templateParts.query, defaultTemplateParts.query);
					var serializedTemplate = isCustomTemplate ? templateParts.prefix + serializeShareTemplateParameters(templateParameters) : '';
					var autocomplete = self.state.templateAutocomplete;
					return e(ExpandableTogglePanel, {
						key: icon.id,
						className: 'zm_network_item',
						detailsClassName: 'zm_network_template',
							marker: e('span', { key: 'icon', className: 'zm_panel_marker zm_network_marker', 'aria-hidden': 'true' }, getIconPreview(icon, networkPreviewType) ? e('img', {
								key: 'image',
								src: getIconPreview(icon, networkPreviewType),
							alt: ''
						}) : icon.name.substring(0, 1)),
						title: icon.name,
						description: networkDescription(shareDescription(icon), enabled, keepOpen),
						label: enabled ? text('enabled', 'Enabled') : text('disabled', 'Disabled'),
						name: 'zm_shbt_fld[icons][' + icon.id + ']',
							checked: enabled,
							keepOpen: keepOpen,
							onChange: function (value) {
								self.update('icon_' + icon.id, value);
							},
							preservedControl: e('input', {
								key: 'preserved-template',
								type: 'hidden',
								name: 'zm_shbt_fld[share_templates][' + icon.id + ']',
								value: serializedTemplate
							})
						}, [
							e('div', { key: 'template-heading', className: 'zm_network_template_heading' }, [
								e('span', { key: 'label', className: 'zm_network_template_label' }, format(text('shareTemplate', '%s share template'), [icon.name])),
								e(Button, {
									key: 'reset',
									isLink: true,
									type: 'button',
									className: 'zm_template_reset',
									disabled: !isCustomTemplate,
									onClick: function () { self.resetShareTemplate(icon.id); }
								}, text('restoreDefaults', 'Restore defaults'))
							]),
							e('p', { key: 'prefix-row', className: 'zm_template_prefix_row' }, [
								e('span', { key: 'prefix-label' }, text('shareUrl', 'Share URL')),
								e('code', { key: 'prefix', className: 'zm_template_prefix', title: templateParts.prefix }, templateParts.prefix)
							]),
							e('fieldset', { key: 'parameters', className: 'zm_template_parameters' }, [
								e('legend', { key: 'legend' }, [
									e('span', { key: 'label' }, text('shareParameters', 'Share parameters')),
									e('span', { key: 'hint', className: 'zm_template_parameters_hint' }, text('parameterNamesManaged', 'Parameter names are managed automatically'))
								]),
								e('div', { key: 'parameter-list', className: 'zm_template_parameter_list' + (autocomplete && autocomplete.platform === icon.id ? ' is-autocomplete-active' : '') }, templateParameters.map(function (parameter, parameterIndex) {
									var inputId = 'share_template_' + icon.id + '_' + parameterIndex;
									var fieldKey = self.templateFieldKey(icon.id, parameterIndex);
									var isAutocompleteActive = autocomplete && autocomplete.platform === icon.id && autocomplete.index === parameterIndex;
									var listboxId = 'share_template_suggestions_' + icon.id + '_' + parameterIndex;
									var activeOptionId = isAutocompleteActive ? listboxId + '_option_' + autocomplete.selectedIndex : null;
									return e('div', { key: inputId, className: 'zm_template_parameter' }, [
										e('span', { key: 'name', className: 'zm_template_parameter_name' }, parameter.name || text('parameter', 'Parameter')),
										e('div', {
											key: self.templateEditorKey(fieldKey, parameter.value),
											id: inputId,
											className: 'zm_template_parameter_editor',
											contentEditable: true,
											suppressContentEditableWarning: true,
											role: 'combobox',
											'aria-label': format(text('parameterValueLabel', '%1$s %2$s value'), [icon.name, parameter.name || text('parameter', 'Parameter')]),
											'aria-autocomplete': 'list',
											'aria-haspopup': 'listbox',
											'aria-controls': isAutocompleteActive ? listboxId : null,
											'aria-expanded': !!isAutocompleteActive,
											'aria-activedescendant': activeOptionId,
											ref: function (node) { self.templateFields[fieldKey] = node; },
											onFocus: function () { self.setActiveTemplateField(icon.id, parameterIndex); },
											onInput: function (event) { self.handleTemplateInput(icon.id, parameterIndex, event); },
											onKeyDown: function (event) { self.handleTemplateKeyDown(icon.id, parameterIndex, event); },
											onBlur: function () { self.handleTemplateBlur(); },
											onPaste: function (event) { self.handleTemplatePaste(icon.id, parameterIndex, event); },
											onDrop: function (event) { event.preventDefault(); }
										}, self.renderTemplateValue(parameter.value)),
										isAutocompleteActive ? self.renderTemplateAutocomplete(icon.id, parameterIndex, autocomplete) : null
									]);
								}))
							]),
							e('input', {
								key: 'serialized-template',
								type: 'hidden',
								name: 'zm_shbt_fld[share_templates][' + icon.id + ']',
								value: serializedTemplate
							}),
								e('p', { key: 'help', className: 'components-base-control__help' }, isCustomTemplate ? text('customTemplateSaved', 'Custom template saved for this platform.') : text('canonicalTemplateUsed', 'Using the canonical template shown as the placeholder.')),
								self.renderTemplatePreview(icon.id)
						]);
						}));
					}))
			]),
			renderProfileLinksSection({
				createElement: e,
				TextControl: TextControl,
				SectionHeader: SectionHeader,
				values: options.profile_links,
				networks: data.profile_networks,
				activeIcons: currentIconset ? currentIconset.icons.concat(currentIconset.profile_icons) : [],
				previewType: networkPreviewType,
				getIconPreview: getIconPreview,
				text: text,
				sectionClassName: 'zm_settings_section zm_profile_links_section',
				fieldName: function (networkId) {
					return 'zm_shbt_fld[profile_links][' + networkId + ']';
				},
				onChange: function (networkId, value) {
					self.update('profile_links.' + networkId, value);
				}
			}),
			e('section', { key: 'audience', className: 'zm_settings_section zm_settings_section--audience' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('audience', 'Audience'),
					description: text('audienceDescription', 'Choose which visitors can see share buttons across automatic placements, blocks, shortcodes, widgets, and builder integrations.')
				}),
				e('div', { key: 'audience-grid', className: 'zm_network_grid' }, [
					audienceControl('show_for_current_user', text('currentUser', 'Current user (content author)')),
					audienceControl('show_for_logged_in_user', text('loggedInUser', 'Other logged-in users')),
					audienceControl('show_for_logged_out_user', text('loggedOutUser', 'Logged-out users'))
				]),
				e('p', { key: 'audience-cache-notice', className: 'components-base-control__help zm_audience_cache_notice' }, text('audienceCacheNotice', 'Note: Audience rules are evaluated on the server. Sites using full-page caching (WP Rocket, LiteSpeed, Cloudflare APO, Nginx FastCGI) serve cached HTML unless logged-in users bypass page cache.'))
			]),
			e('section', { key: 'advanced', className: 'zm_settings_section zm_settings_section--advanced' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('advancedOptions', 'Advanced options'),
					description: text('advancedOptionsDescription', 'Fine tune behavior and link output.')
				}),
					e('div', { key: 'advanced-grid', className: 'zm_network_grid' }, [
						e('p', { key: 'g-analytics', className: 'components-base-control__help' }, text('analyticsRetired', 'Google Social analytics has been retired. The plugin no longer adds tracking scripts.')),
						e(CheckboxInput, {
							key: 'auto-hide',
							id: 'auto_hide_btn',
							label: text('autoHide', 'Auto hide button'),
							name: 'zm_shbt_fld[auto_hide_btn]',
							checked: options.auto_hide_btn,
							onChange: function (value) {
								self.update('auto_hide_btn', value);
							}
						}),
						e('p', { key: 'use-port', className: 'components-base-control__help' }, text('canonicalUrls', 'Sharing uses WordPress canonical URLs, including any configured port.')),
						e(CheckboxInput, {
							key: 'use-browser-url',
							id: 'use_browser_url',
							label: text('useBrowserUrl', 'Use browser URL for sharing'),
							name: 'zm_shbt_fld[use_browser_url]',
							checked: options.use_browser_url,
							help: text('useBrowserUrlHelp', 'Adds JavaScript to public pages so eligible automatic share links use the exact browser address at click time, including query strings and fragments. Custom, post-specific, and archive links keep their server-generated URL. So do links on the cart, checkout and account pages of WooCommerce.'),
							frontendJsFeature: browserFeature.requires_frontend_js ? {
								label: text('frontendJsBadge', 'Adds frontend JavaScript'),
								description: text('useBrowserUrlBadgeHelp', 'Uses the browser address for page-level sharing. Includes query parameters and fragments. Custom URLs and post-specific links keep their existing targets.'),
								id: browserFeature.id || 'browser_url',
								setting: browserFeature.setting || 'use_browser_url'
							} : null,
							onChange: function (value) {
								self.update('use_browser_url', value);
							}
						}),
						e(TextControl, {
							key: 'campaign-name',
							id: 'campaign_name',
							className: 'zm_campaign_name',
							label: text('campaignName', 'Campaign name for shared links'),
							name: 'zm_shbt_fld[campaign_name]',
							value: options.campaign_name,
							maxLength: 60,
							help: text('campaignNameHelp', 'Type a name, such as Share buttons, to see in your statistics which button brought a visitor. Each share link then gets the tags utm_source (the network), utm_medium and utm_campaign (this name). They take the place of the utm_ tags and ad click IDs that a visitor arrived with. Copy link, Native share, BetterLinks short links and custom URLs get no tags. LinkedIn and Facebook can share your page without the tags. Leave the name empty to add nothing.'),
							onChange: function (value) {
								self.update('campaign_name', value);
							},
							__nextHasNoMarginBottom: true
						}),
						e(CheckboxInput, {
							key: 'open-in-popup',
							id: 'open_in_popup',
							label: text('openInPopup', 'Open share links in a small window'),
							name: 'zm_shbt_fld[open_in_popup]',
							checked: options.open_in_popup,
							help: text('openInPopupHelp', 'Visitors stay on your page while they share. Phones and tablets keep opening a new tab.'),
							frontendJsFeature: popupFeature.requires_frontend_js ? {
								label: text('frontendJsBadge', 'Adds frontend JavaScript'),
								description: text('openInPopupBadgeHelp', 'Loads a small script on pages that show share buttons. Without JavaScript the links open in a new tab.'),
								id: popupFeature.id,
								setting: popupFeature.setting
							} : null,
							onChange: function (value) {
								self.update('open_in_popup', value);
							}
						}),
						e(CheckboxInput, {
							key: 'announce-new-tab',
							id: 'announce_new_tab',
							label: text('announceNewTab', 'Tell screen readers that a link opens in a new tab'),
							name: 'zm_shbt_fld[announce_new_tab]',
							checked: options.announce_new_tab,
							help: text('announceNewTabHelp', 'Adds "(opens in a new tab)" to the name of these share and profile links. Nothing changes for visitors who see the page.'),
							onChange: function (value) {
								self.update('announce_new_tab', value);
							}
						}),
						e(CheckboxInput, {
							key: 'social-preview-tags',
							id: 'social_preview_tags',
							label: text('socialPreviewTags', 'Add social preview tags'),
							name: 'zm_shbt_fld[social_preview_tags]',
							checked: options.social_preview_tags,
							help: data.social_tags_provider
								? format(text('socialPreviewTagsProvider', '%s already adds these tags. This option does nothing while that plugin is active.'), [data.social_tags_provider])
								: text('socialPreviewTagsHelp', 'Adds Open Graph and X card tags, so a shared link shows a title, text and image.'),
							onChange: function (value) {
								self.update('social_preview_tags', value);
							}
						}),
						e(ImageInput, {
							key: 'default-share-image',
							id: 'default_share_image',
							label: text('defaultShareImage', 'Default share image URL'),
							name: 'zm_shbt_fld[default_share_image]',
							value: options.default_share_image,
							help: text('defaultShareImageHelp', 'For a page without a share image, a featured image and an image in its content. Social preview tags and the Pinterest button use it. A size of 1200 by 630 pixels fits most networks.'),
							onChange: function (value) {
								self.update('default_share_image', value);
							}
						}),
						e(CheckboxInput, {
							key: 'use-betterlinks',
							id: 'use_betterlinks',
							label: text('useBetterLinks', 'Share BetterLinks short links'),
							name: 'zm_shbt_fld[use_betterlinks]',
							checked: options.use_betterlinks,
							help: data.betterlinks_active
								? text('useBetterLinksHelp', 'Share buttons use the BetterLinks short link of the post when it has a published one.')
								: text('betterLinksInactive', 'Needs the BetterLinks plugin, Free or Pro.'),
							onChange: function (value) {
								self.update('use_betterlinks', value);
							}
						}),
						e(CheckboxInput, {
							key: 'create-betterlinks',
							id: 'create_betterlinks',
							label: text('createBetterLinks', 'Create missing BetterLinks short links'),
							name: 'zm_shbt_fld[create_betterlinks]',
							checked: options.create_betterlinks,
							help: text('createBetterLinksHelp', 'Creates a short link when a post without one is published or updated. Requires the option above and BetterLinks 3.1.1 or newer.'),
							onChange: function (value) {
								self.update('create_betterlinks', value);
							}
						}),
						e(CheckboxInput, {
							key: 'nofollow',
							id: 'nofollow',
							label: text('noFollow', 'No follow social link'),
							name: 'zm_shbt_fld[nofollow]',
							checked: options.nofollow,
							onChange: function (value) {
								self.update('nofollow', value);
							}
						}),
						e(CheckboxInput, {
							key: 'delete-data-on-uninstall',
							id: 'delete_data_on_uninstall',
							label: text('deleteDataOnUninstall', 'Remove plugin data on uninstall'),
							name: 'zm_shbt_fld[delete_data_on_uninstall]',
							checked: options.delete_data_on_uninstall,
							help: text('deleteDataOnUninstallHelp', 'When enabled, deleting this plugin from WordPress also deletes its saved settings, classic widget instances, and per-post disable metadata.'),
							onChange: function (value) {
								self.update('delete_data_on_uninstall', value);
							}
						})
				])
			]),
			e('section', { key: 'generator', className: 'zm_settings_section' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('codeGenerator', 'Code generator'),
					description: text('codeGeneratorDescription', 'Generate embed code from the same icon set and selected networks.')
				}),
					e('div', { key: 'generator-actions', className: 'zm_settings_generator_actions' }, [
						e('button', {
							key: 'php',
							type: 'button',
							className: 'get_phpcode button button-default',
							onClick: function (event) {
							self.openModal('php', event.currentTarget);
							}
						}, '<\\?> ' + text('getPhpCode', 'Get PHP Code')),
						e('button', {
							key: 'shortcode',
							type: 'button',
							className: 'get_shortcode button button-default',
							onClick: function (event) {
							self.openModal('shortcode', event.currentTarget);
							}
						}, '[] ' + text('getShortcode', 'Get Shortcode'))
				])
			]),
			e('section', { key: 'backup', className: 'zm_settings_section' }, [
				e(SectionHeader, {
					key: 'section-header',
					title: text('backup', 'Export, import and reset'),
					description: text('backupDescription', 'Move these settings to another site. Per-post options are not included.')
				}),
				e('div', { key: 'backup-actions', className: 'zm_settings_generator_actions' }, [
					e('button', {
						key: 'export',
						type: 'button',
						className: 'button button-default',
						onClick: function () { self.exportSettings(); }
					}, text('exportSettings', 'Export settings')),
					e('button', {
						key: 'import',
						type: 'button',
						className: 'button button-default',
						onClick: function () { self.importInput.click(); }
					}, text('importSettings', 'Import settings')),
					e('button', {
						key: 'reset',
						type: 'button',
						className: 'button button-default',
						onClick: function () { self.resetSettings(); }
					}, text('resetSettings', 'Reset settings')),
					e('input', {
						key: 'file',
						type: 'file',
						id: 'hssb-import-file',
						accept: '.json,application/json',
						hidden: true,
						'aria-label': text('importSettings', 'Import settings'),
						ref: function (node) { self.importInput = node; },
						onChange: function (event) { self.importSettings(event.target); }
					})
				]),
				e('p', { key: 'backup-help', className: 'components-base-control__help' }, text('exportHelp', 'Export downloads the saved settings. Save your changes first.')),
				e('p', { key: 'reset-help', className: 'components-base-control__help' }, text('resetHelp', 'Reset gives every setting on this page the value it has on a new site. Posts, widgets, blocks and shortcodes keep their own choices.'))
			]),
			this.state.notice ? e('div', {
				key: 'toaster',
				className: 'zm_settings_toaster is-' + this.state.notice.status
			}, e(Snackbar, {
				onRemove: function () {
					self.setState({ notice: null });
				}
			}, this.state.notice.message)) : null,
			e('div', {
				key: 'code-modal',
				className: 'zm-sh-thick-box',
				id: 'zm-sh-thick-box',
				role: 'dialog',
				'aria-modal': 'true',
				'aria-labelledby': 'zm-sh-code-modal-title',
				style: {
					display: this.state.modalOpen ? 'block' : 'none',
					position: 'fixed',
					top: 0,
					left: 0,
					right: 0,
					bottom: 0,
					zIndex: 99999
				}
			}, [
				e('div', { key: 'backdrop', className: 'backdrop', 'aria-hidden': 'true', onClick: function () { self.closeModal(); } }),
				e('div', { key: 'panel', className: 'zm-tabs', onMouseDown: function (event) { event.stopPropagation(); }, onKeyDown: function (event) { self.handleModalKeyDown(event); } }, [
					e('h3', { key: 'title', id: 'zm-sh-code-modal-title', className: 'title' }, modalTitle),
					e('button', { key: 'close', type: 'button', className: 'close', ref: function (node) { self.modalCloseButton = node; }, onClick: function () { self.closeModal(); } }, text('close', 'Close')),
					e(SelectControl, {
						key: 'type-picker',
						id: 'shortcode-iconset-type',
						label: text('buttonShape', 'Button shape'),
						value: self.state.modalType,
						options: ((currentIconset && currentIconset.types) || ['square']).map(function (type) {
							return { label: type, value: type };
						}),
						onChange: function (value) {
							self.setState({ modalType: value });
						},
						__nextHasNoMarginBottom: true
					}),
					e('div', { key: 'output', className: 'tab', id: 'tab-2' },
						e('textarea', {
							id: 'copy_shortcode',
							style: { width: '100%', height: '200px' },
							value: modalOutput,
							readOnly: true
						}, [])
					),
					e('div', { key: 'modal-actions', className: 'zm_code_modal_actions' }, [
						e('button', {
							key: 'copy-code',
							type: 'button',
							className: 'button button-primary',
							onClick: function () {
								var markCopied = function () {
									self.setState({ modalCopied: true });
									window.setTimeout(function () { self.setState({ modalCopied: false }); }, 2000);
								};
								var fallbackCopy = function () {
									var textarea = document.getElementById('copy_shortcode');
									if (!textarea || typeof textarea.select !== 'function') {
										return;
									}
									textarea.focus();
									textarea.select();
									try {
										if (typeof document.execCommand === 'function' && document.execCommand('copy')) {
											markCopied();
										}
									} catch {
										// Clipboard unavailable; leave code selected for manual copy.
									}
								};
								if (window.navigator && window.navigator.clipboard && typeof window.navigator.clipboard.writeText === 'function') {
									window.navigator.clipboard.writeText(modalOutput).then(markCopied, fallbackCopy);
								} else {
									fallbackCopy();
								}
							}
						}, self.state.modalCopied ? text('codeCopied', 'Copied!') : text('copyCode', 'Copy code'))
					])
				])
			])
		]);

		function audienceControl(key, label) {
			return e('div', { key: key, className: 'zm_audience_control' }, [
				e('input', {
					key: 'false-value',
					type: 'hidden',
					name: 'zm_shbt_fld[' + key + ']',
					value: '0'
				}),
				e(CheckboxInput, {
					key: 'toggle',
					id: key,
					label: label,
					name: 'zm_shbt_fld[' + key + ']',
					checked: options[key],
					onChange: function (value) {
						self.update(key, value);
					}
				})
			]);
		}
	};

	App.prototype.renderPageActionPanel = function (icon, enabled, keepOpen, networkPreviewType) {
		var self = this;
		var preview = getIconPreview(icon, networkPreviewType);
		return e(ExpandableTogglePanel, {
			key: icon.id,
			id: 'icon_' + icon.id,
			className: 'zm_network_item',
			detailsClassName: 'zm_network_template',
			marker: e('span', { key: 'icon', className: 'zm_panel_marker zm_network_marker', 'aria-hidden': 'true' }, preview ? e('img', {
				key: 'image',
				src: preview,
				alt: ''
			}) : icon.name.substring(0, 1)),
			title: icon.name,
			description: networkDescription(pageActions[icon.kind].description, enabled, keepOpen),
			label: enabled ? text('enabled', 'Enabled') : text('disabled', 'Disabled'),
			name: 'zm_shbt_fld[icons][' + icon.id + ']',
			checked: enabled,
			keepOpen: keepOpen,
			frontendJsFeature: scriptOf(icon),
			onChange: function (value) {
				self.update('icon_' + icon.id, value);
			}
		}, [
			e('p', { key: 'help', className: 'components-base-control__help' }, pageActions[icon.kind].help)
		]);
	};
}
