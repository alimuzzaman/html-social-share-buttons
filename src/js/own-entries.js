/**
 * A copy without the properties that every object and array has. An add-on can give its
 * network an ID such as "constructor".
 *
 * @param {Object|Array|undefined} values Values by network ID.
 * @return {Object} Copy.
 */
export function ownEntries( values ) {
	return Object.assign( Object.create( null ), values );
}
