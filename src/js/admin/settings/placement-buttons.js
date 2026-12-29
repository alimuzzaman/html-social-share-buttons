import { withNewOrder } from './settings-model';

/**
 * The share buttons of one automatic placement: those that it follows, or a list of its own.
 *
 * A list is a text such as "facebook,x,copy". An empty text means no share button. A network that
 * the icon set does not have stays in the text and does not show.
 *
 * @param {Object} runtime createElement, SelectControl, ButtonOrder, FrontendJsBadge and text of the settings screen.
 * @return {function(Object): Object} Component.
 */
export function createPlacementButtons( runtime ) {
	const { createElement: el, SelectControl, ButtonOrder, FrontendJsBadge, text } = runtime;

	return function PlacementButtons( {
		id,
		label,
		place,
		networks,
		list,
		followed,
		followedLabel,
		orderNames,
		onChange,
	} ) {
		const isOwn = typeof list === 'string';
		const ids = isOwn && list ? list.split( ',' ) : [];
		const find = ( network ) => networks.find( ( item ) => item.id === network );
		const chosen = ids.map( find ).filter( Boolean );

		function toggle( network ) {
			const others = ids.filter( ( item ) => item !== network );

			onChange( ( others.length === ids.length ? [ ...ids, network ] : others ).join() );
		}

		return el(
			'div',
			{ className: 'zm_placement_buttons' },
			el( SelectControl, {
				id: 'placement_icons_' + id,
				label,
				value: isOwn ? 'own' : 'followed',
				options: [
					{ label: followedLabel, value: 'followed' },
					{ label: text( 'shareButtonsOwn', 'Choose for this placement' ), value: 'own' },
				],
				onChange( choice ) {
					onChange( choice === 'own' ? followed : null );
				},
				__nextHasNoMarginBottom: true,
			} ),
			isOwn &&
				el(
					'fieldset',
					{ className: 'zm_placement_networks' },
					el(
						'legend',
						{ className: 'screen-reader-text' },
						place ? place + ': ' + label : label
					),
					networks.map( ( { id: network, name, icon, script } ) =>
						el(
							'span',
							{ key: network, className: 'zm_placement_network' },
							el(
								'label',
								{ className: 'zm_post_type_choice' },
								el( 'input', {
									type: 'checkbox',
									checked: ids.includes( network ),
									onChange() {
										toggle( network );
									},
								} ),
								icon && el( 'img', { src: icon, alt: '', width: 20, height: 20 } ),
								el( 'span', null, name )
							),
							script &&
								el( FrontendJsBadge, {
									id: id + '-' + network,
									label: script.label,
									description: script.description,
								} )
						)
					)
				),
			isOwn &&
				! chosen.length &&
				el(
					'p',
					{ className: 'components-base-control__help' },
					text( 'shareButtonsNone', 'No share button is chosen, so only profile links can show here.' )
				),
			chosen.length > 1 &&
				el(
					'div',
					{ className: 'zm_button_order' },
					// The list has a longer name of its own.
					el(
						'p',
						{ className: 'zm_placement_order_label', 'aria-hidden': true },
						text( 'buttonOrder', 'Button order' )
					),
					el( ButtonOrder, {
						items: chosen,
						label: ( place || label ) + ': ' + text( 'buttonOrder', 'Button order' ),
						names: orderNames,
						onChange( order ) {
							onChange( withNewOrder( ids, find, order ).join() );
						},
					} )
				)
		);
	};
}
