/**
 * Appearance → Import Demo Data: asks before removing, and shows a busy state while
 * the import runs so the form is not sent twice. Plain JavaScript, no dependencies.
 * Without JavaScript the forms still work; they just skip the confirm and the busy state.
 */
( function () {
	'use strict';

	document.querySelectorAll( '.udi-form' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			const button = form.querySelector( 'button[type="submit"]' );

			// A second submit while the first is still running.
			if ( button && button.getAttribute( 'aria-disabled' ) === 'true' ) {
				event.preventDefault();
				return;
			}

			const question = form.getAttribute( 'data-udi-confirm' );
			// eslint-disable-next-line no-alert -- A native confirm is enough for a destructive admin action.
			if ( question && ! window.confirm( question ) ) {
				event.preventDefault();
				return;
			}

			// aria-disabled, not disabled: a disabled button would not be sent with the form.
			if ( button ) {
				button.setAttribute( 'aria-disabled', 'true' );
			}

			const busy = form.querySelector( '.udi-form__busy' );
			if ( busy ) {
				busy.textContent = form.getAttribute( 'data-udi-busy' ) || '';
			}
		} );
	} );
} )();
