import { createButtonOrder } from '../../admin/button-order';
import { activeIconSet } from './appearance';
import { networkLabels } from './block-data';

const ButtonOrder = createButtonOrder( window.wp.element );

/**
 * The panel that moves the buttons of one block. A network without an icon, such
 * as one of an add-on that is off now, has no button. It keeps its place.
 *
 * @param {Object} localized Editor data.
 * @param {Object} props     Properties of the block's edit function.
 * @return {Object|null} Element, or nothing when there is nothing to move.
 */
export function orderPanel( localized, props ) {
	const el = window.wp.element.createElement;
	const { __, sprintf } = window.wp.i18n;
	const title = __( 'Button order', 'html-social-share-buttons' );
	const labels = networkLabels( localized );
	const selected = props.attributes.icons || [];
	const { icons, shape } = activeIconSet( localized, props.attributes );
	const hasButton = ( id ) => icons[ id ] && icons[ id ][ shape ];
	const shown = selected.filter( hasButton );

	return shown.length < 2
		? null
		: el(
				window.wp.components.PanelBody,
				{ key: 'order', title, initialOpen: false },
				el( ButtonOrder, {
					items: shown.map( ( id ) => ( { id, name: labels[ id ] || id } ) ),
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
					onChange( order ) {
						const next = order.slice();
						props.setAttributes( {
							icons: selected.map( ( id ) => ( hasButton( id ) ? next.shift() : id ) ),
						} );
					},
				} )
		  );
}
