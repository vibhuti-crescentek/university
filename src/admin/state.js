/**
 * Shape of the meta box state, conversion to and from the saved format, and validation.
 */
import { __, sprintf } from '@wordpress/i18n';

let nextKey = 1;

/**
 * A new, empty content section. `key` and `open` exist only in the UI and are never saved.
 *
 * @param {Object} values Initial values.
 * @return {Object} Section.
 */
export function makeSection( values = {} ) {
	return {
		key: nextKey++,
		open: true,
		title: '',
		description: '',
		image: 0,
		imageUrl: '',
		imageAlt: '',
		...values,
	};
}

/**
 * Build the UI state from the data printed by PHP.
 *
 * @param {Object} data Initial data.
 * @return {Object} State.
 */
export function fromSaved( data ) {
	const sections = Array.isArray( data.sections ) ? data.sections : [];

	return {
		academicYear: String( data.academicYear || '' ),
		duration: String( data.duration || '' ),
		// Saved sections start collapsed so long programs stay scannable.
		sections: sections.map( ( section ) =>
			makeSection( {
				open: false,
				title: String( section.title || '' ),
				description: String( section.description || '' ),
				image: parseInt( section.image, 10 ) || 0,
				imageUrl: String( section.imageUrl || '' ),
				imageAlt: String( section.imageAlt || '' ),
			} )
		),
	};
}

/**
 * The JSON the save handler receives: only the fields that are stored.
 *
 * @param {Object} state State.
 * @return {string} JSON.
 */
export function toSaved( state ) {
	return JSON.stringify( {
		academicYear: state.academicYear.trim(),
		duration: state.duration.trim(),
		sections: state.sections.map( ( { title, description, image } ) => ( {
			title: title.trim(),
			description: description.trim(),
			image,
		} ) ),
	} );
}

/**
 * Whether a year looks like "2025-26", with the second part the following year.
 *
 * @param {string} value Academic year.
 * @return {boolean} Valid.
 */
export function isValidAcademicYear( value ) {
	const match = /^(\d{4})-(\d{2})$/.exec( value );
	return (
		!! match &&
		parseInt( match[ 2 ], 10 ) === ( parseInt( match[ 1 ], 10 ) + 1 ) % 100
	);
}

/**
 * Validate the state. Keys are field ids, values are messages.
 *
 * @param {Object} state State.
 * @return {Object} Errors.
 */
export function validate( state ) {
	const errors = {};
	const year = state.academicYear.trim();

	if ( year && ! isValidAcademicYear( year ) ) {
		errors.academicYear = sprintf(
			/* translators: %s: example academic year, typed with a plain hyphen. */
			__(
				'Use the format %s, where the second part is the next year.',
				'university'
			),
			'2025-26'
		);
	}

	if ( state.duration.trim().length > 50 ) {
		errors.duration = __(
			'Keep the duration under 50 characters.',
			'university'
		);
	}

	state.sections.forEach( ( section, index ) => {
		const hasContent = section.description.trim() || section.image;
		const id = `section-${ section.key }-title`;

		if ( ! section.title.trim() && hasContent ) {
			errors[ id ] = sprintf(
				/* translators: %d: section number. */
				__( 'Section %d needs a title.', 'university' ),
				index + 1
			);
		} else if ( section.title.length > 200 ) {
			errors[ id ] = __(
				'Keep the title under 200 characters.',
				'university'
			);
		}
	} );

	return errors;
}
