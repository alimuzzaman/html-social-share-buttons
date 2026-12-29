import { createButtonOrder } from '../../admin/button-order';
import { networkLabels } from './block-data';

const ButtonOrder = createButtonOrder( window.wp.element );

/**
 * The panel that moves the buttons of one block.
 *
 * @param {Object}                   localized Editor data.
 * @param {string[]}                 selected  Networks of the block, in their order.
 * @param {function(string[]): void} onChange  Receives the networks in the new order.
 * @return {Object|null} Element, or nothing when there is nothing to move.
 */
export function orderPanel( localized, selected, onChange ) {
	const el = window.wp.element.createElement;
	const { __, sprintf } = window.wp.i18n;
	const title = __( 'Button order', 'html-social-share-buttons' );
	const labels = networkLabels( localized );

	return selected.length < 2
		? null
		: el(
				window.wp.components.PanelBody,
				{ key: 'order', title, initialOpen: false },
				el( ButtonOrder, {
					items: selected.map( ( id ) => ( { id, name: labels[ id ] || id } ) ),
					label: title,
					names: {
						earlier: ( name ) =>
							sprintf(
								/* translators: %s is the social network name. */
								__( 'Move %s earlier', 'html-social-share-buttons' ),
								name
							),
						later: ( name ) =>
							sprintf(
								/* translators: %s is the social network name. */
								__( 'Move %s later', 'html-social-share-buttons' ),
								name
							),
						moved: ( name, position, total ) =>
							sprintf(
								/* translators: 1: social network name, 2: position, 3: number of buttons. */
								__( '%1$s is now button %2$s of %3$s.', 'html-social-share-buttons' ),
								name,
								position,
								total
							),
					},
					vertical: true,
					onChange,
				} )
		  );
}
