import metadata from '../../../../blocks/social-links/block.json';
import {
	activeIconSet,
	alignmentClass,
	buttonRow,
	hasProfileIcon,
	stylePanel,
} from '../shared/appearance';
import { editorData } from '../shared/block-data';
import { ownEntries } from '../../own-entries';

/* Bundled at build time through src/js/social-links.js. */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const InspectorControls = blockEditor.InspectorControls;
	const PanelBody = components.PanelBody;
	const SelectControl = components.SelectControl;
	const TextControl = components.TextControl;
	const __ = i18n.__;
	const sprintf = i18n.sprintf;
	const localized = editorData( 'hssbSocialLinksBlock' );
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
	// Every other network has "%s profile URL" and an address that starts with https://.
	const fields = ownEntries( {
		mail: {
			label: __( 'Email destination', 'html-social-share-buttons' ),
			placeholder: 'mailto:hello@example.com',
		},
		rss: {
			label: __( 'RSS feed URL', 'html-social-share-buttons' ),
			placeholder: 'https://example.com/feed/',
		},
	} );
	const supportsBlockApiV3 =
		localized.apiVersion === 3 &&
		typeof blockEditor.useBlockProps === 'function';

	function profileLinksForPreview( attributes ) {
		if ( attributes.profile_links_mode === 'none' ) {
			return ownEntries();
		}

		if ( attributes.profile_links_mode === 'custom' ) {
			return ownEntries( attributes.profile_links );
		}

		return localized.profileLinks;
	}

	blocks.registerBlockType( metadata.name, {
		...metadata,
		apiVersion: supportsBlockApiV3 ? metadata.apiVersion : 1,
		edit( props ) {
			const attributes = props.attributes;
			const selectableIconsets = Object.assign( {}, iconsets );
			if ( localized.legacyIconsets[ attributes.iconset ] ) {
				selectableIconsets[ attributes.iconset ] =
					localized.legacyIconsets[ attributes.iconset ];
			}
			const { supportedTypes } = activeIconSet( localized, attributes );
			const profileLinks = profileLinksForPreview( attributes );
			const linkedNetworks = localized.profileNetworks.filter( function ( network ) {
				return profileLinks[ network.id ];
			} );
			const selectedNetworks = linkedNetworks.filter( function ( network ) {
				return hasProfileIcon( localized, attributes, network.id );
			} );
			const blockProps = Object.assign(
				{ key: 'preview' },
				supportsBlockApiV3
					? blockEditor.useBlockProps( {
							className: 'hssb-social-links-block-preview',
					  } )
					: { className: 'hssb-social-links-block-preview' }
			);

			return el( Fragment, {}, [
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: __(
								'Social links',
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
								value: attributes.title,
								onChange( value ) {
									props.setAttributes( { title: value } );
								},
							} ),
							el( SelectControl, {
								key: 'iconset',
								label: __(
									'Icon set',
									'html-social-share-buttons'
								),
								value: attributes.iconset,
								options: Object.keys( selectableIconsets ).map( function ( id ) {
									return { label: selectableIconsets[ id ], value: id };
								} ),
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
								value: attributes.iconset_type,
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
									props.setAttributes( { iconset_type: value } );
								},
							} ),
							el( SelectControl, {
								key: 'profile-links-mode',
								label: __(
									'Profile links',
									'html-social-share-buttons'
								),
								value: attributes.profile_links_mode,
								options: [
									{
										label: __(
											'Inherit from plugin settings',
											'html-social-share-buttons'
										),
										value: 'inherit',
									},
									{
										label: __(
											'Use custom profile links',
											'html-social-share-buttons'
										),
										value: 'custom',
									},
									{
										label: __(
											'Do not display profile links',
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
							attributes.profile_links_mode === 'custom'
								? localized.profileNetworks.map( function ( network ) {
										const field = fields[ network.id ] || {
											label: sprintf(
												/* translators: %s is the social network name. */
												__(
													'%s profile URL',
													'html-social-share-buttons'
												),
												network.label
											),
											placeholder: 'https://',
										};
										return el( TextControl, {
											...field,
											key: network.id,
											type: 'url',
											value: profileLinks[ network.id ] || '',
											help: hasProfileIcon( localized, attributes, network.id )
												? undefined
												: __(
														'The chosen icon set has no icon for this network, so the link does not show.',
														'html-social-share-buttons'
												  ),
											onChange( value ) {
													const updatedProfileLinks = Object.assign(
													{},
													attributes.profile_links || {}
												);
													updatedProfileLinks[ network.id ] = value;
													props.setAttributes( {
														profile_links: updatedProfileLinks,
												} );
											},
										} );
									  } )
								: null,
						]
					),
					stylePanel( localized, props )
				),
				el(
					'div',
					blockProps,
					[
						attributes.title
							? el(
									'h3',
									{
										key: 'title',
										className: alignmentClass( localized, attributes ),
									},
									attributes.title
							  )
							: null,
						selectedNetworks.length
							? buttonRow(
									localized,
									attributes,
									[],
									selectedNetworks.map( ( network ) => network.id )
							  )
							: el(
									'span',
									{
										key: 'empty',
										className:
											'hssb-social-links-block-preview__empty',
									},
									linkedNetworks.length
										? __(
												'The chosen icon set has no icons for your profile links.',
												'html-social-share-buttons'
										  )
										: __(
												'Add profile links in the plugin settings or choose custom links.',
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
