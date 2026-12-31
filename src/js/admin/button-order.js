/**
 * The chosen networks in their order, with two arrows for each. The settings
 * screen and the block sidebar share this list.
 *
 * @param {Object} element The wp.element package.
 * @return {function(Object): Object} Component.
 */
export function createButtonOrder( element ) {
	const { createElement: el, useState } = element;

	return function ButtonOrder( { items, label, names, vertical, onChange } ) {
		const [ message, setMessage ] = useState( '' );

		function arrow( from, to, icon, name ) {
			const atEnd = to < 0 || to === items.length;

			return el(
				'button',
				{
					type: 'button',
					className: 'button' + ( atEnd ? ' disabled' : '' ),
					style: {
						display: 'flex',
						alignItems: 'center',
						justifyContent: 'center',
						minWidth: '30px',
						padding: 0,
					},
					'aria-label': name( items[ from ].name ),
					// Not "disabled", because the last move would then lose the focus.
					'aria-disabled': atEnd,
					onClick() {
						if ( atEnd ) {
							return;
						}
						const ids = items.map( ( item ) => item.id );
						ids.splice( to, 0, ...ids.splice( from, 1 ) );
						onChange( ids );
						setMessage( names.moved( items[ from ].name, to + 1, ids.length ) );
					},
				},
				el( 'span', {
					className: 'dashicons dashicons-arrow-' + icon + '-alt2',
					// WordPress gives an icon inside a button a taller line, which moves the arrow down.
					style: { lineHeight: 1 },
					'aria-hidden': true,
				} )
			);
		}

		return el(
			'div',
			{ className: 'hssb-button-order' },
			el(
				'ol',
				{
					role: 'list',
					'aria-label': label,
					style: {
						display: 'flex',
						flexFlow: vertical ? 'column' : 'wrap',
						gap: '8px',
						margin: 0,
						padding: 0,
						listStyle: 'none',
					},
				},
				items.map( ( { id, name, icon }, index ) =>
					el(
						'li',
						{
							key: id,
							style: { display: 'flex', alignItems: 'center', gap: '4px', margin: 0 },
						},
						icon && el( 'img', { src: icon, alt: '', width: 20, height: 20 } ),
						el( 'span', { style: { flex: 1 } }, name ),
						arrow( index, index - 1, vertical ? 'up' : 'left', names.earlier ),
						arrow( index, index + 1, vertical ? 'down' : 'right', names.later )
					)
				)
			),
			el( 'p', { role: 'status', className: 'screen-reader-text' }, message )
		);
	};
}
