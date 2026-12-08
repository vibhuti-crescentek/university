/**
 * Stop the post from saving while the meta box has errors.
 *
 * Block editor: locks saving through the core/editor store (read from the wp global, so the
 * classic editor does not need to load it). Classic editor: cancels the #post form submit.
 */
import { useEffect, useRef } from '@wordpress/element';

const LOCK_NAME = 'university-program-meta';

function getEditorDispatch() {
	const data = window.wp && window.wp.data;
	if ( ! data || ! data.select( 'core/editor' ) ) {
		return null;
	}
	return data.dispatch( 'core/editor' );
}

/**
 * @param {boolean}    hasErrors Whether saving should be blocked.
 * @param {() => void} onBlocked Called when a classic-editor submit was blocked.
 */
export default function useSaveGuard( hasErrors, onBlocked ) {
	const onBlockedRef = useRef( onBlocked );
	onBlockedRef.current = onBlocked;

	// Block editor.
	useEffect( () => {
		const editor = getEditorDispatch();
		if ( ! editor || ! editor.lockPostSaving ) {
			return undefined;
		}

		if ( hasErrors ) {
			editor.lockPostSaving( LOCK_NAME );
		} else {
			editor.unlockPostSaving( LOCK_NAME );
		}

		return () => editor.unlockPostSaving( LOCK_NAME );
	}, [ hasErrors ] );

	// Classic editor.
	useEffect( () => {
		const form = document.getElementById( 'post' );
		if ( ! form || ! hasErrors ) {
			return undefined;
		}

		const onSubmit = ( event ) => {
			event.preventDefault();
			event.stopImmediatePropagation();
			onBlockedRef.current();
		};

		form.addEventListener( 'submit', onSubmit, true );
		return () => form.removeEventListener( 'submit', onSubmit, true );
	}, [ hasErrors ] );
}
