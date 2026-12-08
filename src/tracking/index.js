/**
 * Click tracking.
 *
 * One delegated listener on the document: it finds the closest [data-track] element, parses
 * its JSON payload and sends it to POST /wp-json/programs/v1/track (see inc/rest-tracking.php).
 *
 * - Works for elements added later (cards rendered by the programme filter) without re-binding.
 * - Never blocks or delays navigation: the event is not cancelled, and the request is sent
 *   with navigator.sendBeacon(), or fetch() with keepalive as a fallback, so it survives the
 *   page unloading.
 * - Invalid JSON and failed requests are ignored.
 */

const config = window.universityTracking || {};

/**
 * Read the payload of a tracked element.
 *
 * @param {Element} element Element with data-track.
 * @return {Object|null} Payload, or null when the attribute is not a JSON object.
 */
function readPayload( element ) {
	try {
		const payload = JSON.parse( element.getAttribute( 'data-track' ) );
		return payload &&
			typeof payload === 'object' &&
			! Array.isArray( payload )
			? payload
			: null;
	} catch {
		return null;
	}
}

/**
 * Send a payload without waiting for the response.
 *
 * @param {Object} payload Click payload.
 */
function send( payload ) {
	const body = JSON.stringify( payload );

	try {
		if (
			typeof navigator.sendBeacon === 'function' &&
			navigator.sendBeacon(
				config.endpoint,
				new Blob( [ body ], { type: 'application/json' } )
			)
		) {
			return;
		}
	} catch {
		// Fall through to fetch.
	}

	try {
		window
			.fetch( config.endpoint, {
				method: 'POST',
				body,
				keepalive: true,
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json' },
			} )
			.catch( () => {} );
	} catch {
		// Tracking must never break the page.
	}
}

if ( config.endpoint ) {
	// Capture phase, so handlers that stop propagation cannot hide a click from tracking.
	document.addEventListener(
		'click',
		( event ) => {
			const target =
				event.target instanceof window.Element
					? event.target.closest( '[data-track]' )
					: null;
			if ( ! target ) {
				return;
			}

			const payload = readPayload( target );
			if ( payload ) {
				send( payload );
			}
		},
		{ capture: true }
	);
}
