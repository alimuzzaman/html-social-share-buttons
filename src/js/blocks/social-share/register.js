import metadata from '../../../../block.json';
import { activeIconSet, buttonRow, heading, stylePanel } from '../shared/appearance';
import { editorData } from '../shared/block-data';
import { orderPanel } from '../shared/button-order';
import { networks } from '../shared/networks';

/* Bundled at build time through src/js/social-share.js. */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const InspectorControls = blockEditor.InspectorControls;
	const PanelBody = components.PanelBody;
	const SelectControl = components.SelectControl;
	const TextControl = components.TextControl;
	const CheckboxControl = components.CheckboxControl;
	const __ = i18n.__;
	const localized = editorData( 'hssbShareBlock' );
	const iconsets = Object.keys( localized.iconsets ).length
		? localized.iconsets
		: {
				inherit: __(
					'Inherit from plugin settings',
					'html-social-share-buttons'
				),
				'bootstrap-solid': __(
					'Bootstrap Solid',
					'html-social-share-buttons'
				),
		  };
	const availableNetworks = networks( __ );
	const supportsBlockApiV3 =
		localized.apiVersion === 3 &&
		typeof blockEditor.useBlockProps === 'function';

	blocks.registerBlockType( metadata.name, {
		...metadata,
		apiVersion: supportsBlockApiV3 ? metadata.apiVersion : 1,
		edit( props ) {
			const selected = props.attributes.icons || [];
			const selectedProfiles =
				props.attributes.profile_links_mode === 'none'
					? []
					: localized.profileNetworks.filter( function ( network ) {
							return !! localized.profileLinks[ network.id ];
					  } );
			const selectableIconsets = Object.assign( {}, iconsets );
			if ( localized.legacyIconsets[ props.attributes.iconset ] ) {
				selectableIconsets[ props.attributes.iconset ] =
					localized.legacyIconsets[ props.attributes.iconset ];
			}
			const { supportedTypes } = activeIconSet( localized, props.attributes );
			const blockProps = Object.assign(
				{ key: 'preview' },
				supportsBlockApiV3
					? blockEditor.useBlockProps( {
							className: 'hssb-block-preview',
					  } )
					: { className: 'hssb-block-preview' }
			);
			return el( Fragment, {}, [
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: __(
								'Share buttons',
								'html-social-share-buttons'
							),
							initialOpen: true,
						},
						[
							el( TextControl, {
								key: 'title',
								label: __(
									'Title',
									'html-social-share-buttons'
								),
								value: props.attributes.title,
								onChange( value ) {
									props.setAttributes( { title: value } );
								},
							} ),
							el( CheckboxControl, {
								key: 'show-title',
								label: __(
									'Show the title above the buttons',
									'html-social-share-buttons'
								),
								checked: !! props.attributes.show_title,
								onChange( checked ) {
									props.setAttributes( {
										show_title: !! checked,
									} );
								},
							} ),
							el( SelectControl, {
								key: 'iconset',
								label: __(
									'Icon set',
									'html-social-share-buttons'
								),
								value: props.attributes.iconset,
								options: Object.keys( selectableIconsets ).map(
									function ( id ) {
										return {
											label: selectableIconsets[ id ],
											value: id,
										};
									}
								),
								onChange( value ) {
									props.setAttributes( { iconset: value } );
								},
							} ),
							el( SelectControl, {
								key: 'shape',
								label: __(
									'Button shape',
									'html-social-share-buttons'
								),
								value: props.attributes.iconset_type,
								options: supportedTypes.map( function ( type ) {
									return {
										label:
											type === 'circle'
												? __(
														'Circle',
														'html-social-share-buttons'
												  )
												: __(
														'Square',
														'html-social-share-buttons'
												  ),
										value: type,
									};
								} ),
								onChange( value ) {
									props.setAttributes( {
										iconset_type: value,
									} );
								},
							} ),
							el( SelectControl, {
								key: 'profile-links-mode',
								label: __(
									'Profile links after share buttons',
									'html-social-share-buttons'
								),
								value:
									props.attributes.profile_links_mode ||
									'inherit',
								options: [
									{
										label: __(
											'Show configured profile links',
											'html-social-share-buttons'
										),
										value: 'inherit',
									},
									{
										label: __(
											'Hide profile links in this block',
											'html-social-share-buttons'
										),
										value: 'none',
									},
								],
								onChange( value ) {
									props.setAttributes( {
										profile_links_mode: value,
									} );
								},
							} ),
							el( CheckboxControl, {
								key: 'respect-exclusions',
								label: __(
									'Respect post exclusions',
									'html-social-share-buttons'
								),
								help: __(
									'Hide this block on posts excluded in Settings or the page metabox (useful in Site Editor templates).',
									'html-social-share-buttons'
								),
								checked: !! props.attributes.respect_exclusions,
								onChange( checked ) {
									props.setAttributes( {
										respect_exclusions: !! checked,
									} );
								},
							} ),
							availableNetworks.map( function ( network ) {
								return el( CheckboxControl, {
									key: network.id,
									label: network.label,
									help:
										[ 'copy', 'print', 'native' ].includes( network.id )
											? __(
													'Adds frontend JavaScript on pages that show this button.',
													'html-social-share-buttons'
											  )
											: undefined,
									checked:
										selected.indexOf( network.id ) !== -1,
									disabled:
										selected.length === 1 &&
										selected[ 0 ] === network.id,
									onChange( checked ) {
										props.setAttributes( {
											icons: checked
												? selected.concat( [
														network.id,
												  ] )
												: selected.filter(
														function ( id ) {
															return (
																id !==
																network.id
															);
														}
												  ),
										} );
									},
								} );
							} ),
						]
					),
					orderPanel( localized, props ),
					stylePanel( localized, props )
				),
				el(
					'div',
					blockProps,
					[
						props.attributes.show_title && heading( localized, props.attributes ),
						selected.length || selectedProfiles.length
							? buttonRow(
									localized,
									props.attributes,
									selected,
									selectedProfiles.map( ( network ) => network.id )
							  )
							: el(
									'span',
									{ key: 'empty', className: 'hssb-block-preview__empty' },
									__(
										'Select share networks',
										'html-social-share-buttons'
									)
							  ),
					]
				),
			] );
		},
		save() {
			return null;
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n
);
