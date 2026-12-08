/**
 * Programme filter (All / Undergraduate / Postgraduate) on /programmes/.
 *
 * The page is rendered on the server for the current URL and every filter is a normal link,
 * so it works without JavaScript. With JavaScript a click:
 *  - updates the heading, breadcrumb, active filter and document title at once,
 *  - loads the cards from GET /wp-json/programs/v1/listing (cached per filter),
 *  - pushes the filter URL with history.pushState; Back and Forward restore the filter.
 * If the request fails the browser simply follows the link.
 *
 * Derived state getters mirror the closures in template-parts/programmes-listing.php.
 */
import { store, getContext, withSyncEvent } from '@wordpress/interactivity';

const RESULTS_ID = 'programme-results';
const cache = new Map();
let latestRequest = 0;
let renderedHtml = null;

/**
 * Status text for screen readers.
 *
 * @param {number} count Number of programmes.
 * @return {string} Text.
 */
function describeCount( count ) {
	const { i18n } = store( 'university/programmes' ).state;
	if ( count === 0 ) {
		return i18n.none;
	}
	return ( count === 1 ? i18n.one : i18n.many ).replace(
		'%d',
		String( count )
	);
}

const { state, actions } = store( 'university/programmes', {
	state: {
		get heading() {
			return state.filters[ state.filter ]?.heading ?? '';
		},
		get isAll() {
			return state.filter === 'all';
		},
		get typeLabel() {
			return state.isAll
				? ''
				: ( state.filters[ state.filter ]?.label ?? '' );
		},
		get allCrumbCurrent() {
			return state.isAll ? 'page' : null;
		},
		get isItemActive() {
			return getContext().filter === state.filter;
		},
		get itemCurrent() {
			return state.isItemActive ? 'page' : null;
		},
		get isEmpty() {
			return ! state.isLoading && state.count === 0;
		},
	},

	actions: {
		/**
		 * Click on a filter link. Modified clicks (new tab, etc.) are left to the browser.
		 *
		 * @param {MouseEvent} event Click event.
		 */
		select: withSyncEvent( function* ( event ) {
			if (
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}

			const { filter } = getContext();
			if ( ! state.filters[ filter ] ) {
				return;
			}

			event.preventDefault();

			if ( filter === state.filter && ! state.isLoading ) {
				return;
			}

			yield actions.load( filter, true );
		} ),

		/**
		 * Show a filter: update the page at once, then load its cards.
		 *
		 * @param {string}  filter Filter key.
		 * @param {boolean} push   Whether to add a history entry.
		 */
		*load( filter, push ) {
			const target = state.filters[ filter ];
			const requestId = ++latestRequest;

			state.filter = filter;
			document.title = target.title;

			if ( push ) {
				// Keep the runtime's wpInteractivityId: without it, Back reloads the page.
				window.history.pushState(
					{ ...window.history.state, programmesFilter: filter },
					'',
					target.url
				);
			}

			let data = cache.get( filter );

			if ( ! data ) {
				state.isLoading = true;
				state.statusText = state.i18n.loading;

				try {
					const url = new URL( state.restUrl, window.location.href );
					url.searchParams.set( 'type', filter );

					const response = yield window.fetch( url, {
						headers: { Accept: 'application/json' },
						credentials: 'same-origin',
					} );
					if ( ! response.ok ) {
						throw new Error( `HTTP ${ response.status }` );
					}

					data = yield response.json();
					cache.set( filter, data );
				} catch {
					// Fall back to a normal page load of the filter's URL.
					window.location.assign( target.url );
					return;
				}
			}

			if ( requestId !== latestRequest ) {
				return; // A newer click won.
			}

			state.count = Number( data.count ) || 0;
			state.html = data.html;
			state.isLoading = false;
			state.statusText = describeCount( state.count );
		},
	},

	callbacks: {
		/**
		 * Seed the cache with the server-rendered cards and tag the first history entry.
		 */
		init() {
			const results = document.getElementById( RESULTS_ID );
			if ( results && ! cache.has( state.filter ) ) {
				renderedHtml = results.innerHTML.trim();
				cache.set( state.filter, {
					html: renderedHtml,
					count: state.count,
				} );
			}

			window.history.replaceState(
				{
					...( window.history.state || {} ),
					programmesFilter: state.filter,
				},
				'',
				window.location.href
			);
		},

		/**
		 * Back / Forward between filters.
		 *
		 * @param {PopStateEvent} event Event.
		 */
		onPopState( event ) {
			let filter = event.state?.programmesFilter;

			if ( ! filter ) {
				const path = window.location.pathname.replace( /\/?$/, '/' );
				filter = Object.keys( state.filters ).find(
					( key ) =>
						new URL(
							state.filters[ key ].url,
							window.location.href
						).pathname.replace( /\/?$/, '/' ) === path
				);
			}

			if ( ! filter || ! state.filters[ filter ] ) {
				window.location.reload();
				return;
			}

			if ( filter !== state.filter ) {
				actions.load( filter, false );
			}
		},

		/**
		 * Keep the results container in step with the state. The container is outside the
		 * interactive regions, so replacing its HTML does not fight with hydration.
		 */
		renderResults() {
			const results = document.getElementById( RESULTS_ID );
			const { html, isLoading } = state;

			if ( ! results ) {
				return;
			}

			results.setAttribute( 'aria-busy', isLoading ? 'true' : 'false' );

			if ( html !== null && ! isLoading && html !== renderedHtml ) {
				results.innerHTML = html;
				renderedHtml = html;
			}
		},
	},
} );
