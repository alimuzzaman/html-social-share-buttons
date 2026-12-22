import metadata from '../../../../blocks/share-quote/block.json';
import { editorData } from '../shared/block-data';
import { networks } from '../shared/networks';

/* Bundled at build time through src/js/share-quote.js. */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	const el = element.createElement;
	const Fragment = element.Fragment;
	const InspectorControls = blockEditor.InspectorControls;
	const PlainText = blockEditor.PlainText;
	const PanelBody = components.PanelBody;
	const SelectControl = components.SelectControl;
	const CheckboxControl = components.CheckboxControl;
	const __ = i18n.__;
	const localized = editorData( 'hssbShareQuoteBlock' );
	// Only networks that accept text can carry the quote.
	const availableNetworks = networks( __ ).filter(
		( network ) => ! [ 'facebook', 'linkedin', 'copy' ].includes( network.id )
	);
	const supportsBlockApiV3 =
		localized.apiVersion === 3 &&
		typeof blockEditor.useBlockProps === 'function';

	blocks.registerBlockType( metadata.name, {
		...metadata,
		apiVersion: supportsBlockApiV3 ? metadata.apiVersion : 1,
		edit( props ) {
			const attributes = props.attributes;
			const selected = attributes.icons || [];
			const iconsets = Object.assign( {}, localized.iconsets );
			if ( localized.legacyIconsets[ attributes.iconset ] ) {
				iconsets[ attributes.iconset ] =
					localized.legacyIconsets[ attributes.iconset ];
			}
			const activeIconset = localized.iconsetAssets[
				attributes.iconset === 'inherit'
					? localized.inheritedIconset
					: attributes.iconset
			] || { types: [ 'square' ], icons: {} };
			const shape =
				activeIconset.types.indexOf( attributes.iconset_type ) !== -1
					? attributes.iconset_type
					: activeIconset.types[ 0 ];
			const blockProps = supportsBlockApiV3
				? blockEditor.useBlockProps( { className: 'hssb-quote' } )
				: { className: 'hssb-quote' };

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{ key: 'controls' },
					el(
						PanelBody,
						{
							title: __( 'Share buttons', 'html-social-share-buttons' ),
							initialOpen: true,
						},
						el( SelectControl, {
							label: __( 'Icon set', 'html-social-share-buttons' ),
							value: attributes.iconset,
							options: Object.keys( iconsets ).map( ( id ) => ( {
								label: iconsets[ id ],
								value: id,
							} ) ),
							onChange: ( value ) =>
								props.setAttributes( { iconset: value } ),
						} ),
						el( SelectControl, {
							label: __( 'Button shape', 'html-social-share-buttons' ),
							value: shape,
							options: activeIconset.types.map( ( type ) => ( {
								label:
									type === 'circle'
										? __( 'Circle', 'html-social-share-buttons' )
										: __( 'Square', 'html-social-share-buttons' ),
								value: type,
							} ) ),
							onChange: ( value ) =>
								props.setAttributes( { iconset_type: value } ),
						} ),
						availableNetworks.map( ( network ) =>
							el( CheckboxControl, {
								key: network.id,
								label: network.label,
								help:
									network.id === 'native'
										? __(
												'Adds frontend JavaScript on pages that show this button.',
												'html-social-share-buttons'
										  )
										: undefined,
								checked: selected.indexOf( network.id ) !== -1,
								onChange: ( checked ) =>
									props.setAttributes( {
										icons: checked
											? selected.concat( [ network.id ] )
											: selected.filter(
													( id ) => id !== network.id
											  ),
									} ),
							} )
						)
					)
				),
				el(
					'figure',
					blockProps,
					el(
						'blockquote',
						{ className: 'wp-block-quote' },
						el( PlainText, {
							value: attributes.quote,
							placeholder: __( 'Write the quote…', 'html-social-share-buttons' ),
							'aria-label': __( 'Quote', 'html-social-share-buttons' ),
							onChange: ( value ) =>
								props.setAttributes( { quote: value } ),
						} ),
						el( PlainText, {
							value: attributes.citation,
							placeholder: __( 'Add a source (optional)', 'html-social-share-buttons' ),
							'aria-label': __( 'Quote source', 'html-social-share-buttons' ),
							onChange: ( value ) =>
								props.setAttributes( { citation: value } ),
						} )
					),
					el(
						'div',
						{ style: { display: 'flex', flexWrap: 'wrap', gap: '8px' } },
						selected.map( ( id ) => {
							const icon = activeIconset.icons[ id ];
							const network = availableNetworks.find(
								( item ) => item.id === id
							);
							return icon && icon[ shape ]
								? el( 'img', {
										key: id,
										src: icon[ shape ],
										alt: network ? network.label : id,
										style: { width: '34px', height: '34px' },
								  } )
								: null;
						} )
					)
				)
			);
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
