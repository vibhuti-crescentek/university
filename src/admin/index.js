/**
 * Entry point for the "Program details" meta box.
 */
import { createRoot } from '@wordpress/element';

import ProgramMetaApp from './components/ProgramMetaApp';
import { fromSaved } from './state';
import './admin.scss';

function mount() {
	const root = document.getElementById( 'university-program-meta-root' );
	if ( ! root ) {
		return;
	}

	let initial = {};
	try {
		initial = JSON.parse( root.dataset.initial || '{}' );
	} catch {
		initial = {};
	}

	createRoot( root ).render(
		<ProgramMetaApp
			initial={ fromSaved( initial ) }
			inputName={ initial.inputName || 'university_program_meta' }
			maxSections={ initial.maxSections || 20 }
			serverErrors={
				Array.isArray( initial.errors ) ? initial.errors : []
			}
		/>
	);
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mount );
} else {
	mount();
}
