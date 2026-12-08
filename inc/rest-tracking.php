<?php
/**
 * REST route for click events: POST /wp-json/programs/v1/track.
 *
 * The route is public, because visitors are not logged in. It is protected by:
 * - a REST nonce (wp_rest), printed on the page and sent in the URL, so requests must come
 *   from a page of this site;
 * - a per-visitor rate limit (the IP is only used, hashed, as a short-lived counter key; it is
 *   never logged);
 * - a 2 KB body limit and strict validation that rebuilds the payload from known keys only.
 *
 * Responses: 204 logged, 400 invalid, 403 bad nonce, 413 too large, 429 too many, 500 write failed.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Largest accepted body in bytes. A real payload is about 200 bytes.
 */
const UNIVERSITY_TRACK_MAX_BYTES = 2048;

/**
 * Register the route.
 */
function university_register_track_route() {
	register_rest_route(
		'programs/v1',
		'/track',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'university_track_endpoint',
			'permission_callback' => 'university_track_permission',
		)
	);
}
add_action( 'rest_api_init', 'university_register_track_route' );

/**
 * Permission: a valid REST nonce, within the rate limit.
 *
 * @param WP_REST_Request $request Request.
 * @return true|WP_Error
 */
function university_track_permission( WP_REST_Request $request ) {
	$nonce = $request->get_header( 'X-WP-Nonce' );
	if ( ! $nonce ) {
		$nonce = $request->get_param( '_wpnonce' );
	}

	if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
		return new WP_Error( 'university_track_forbidden', __( 'Invalid or missing nonce.', 'university' ), array( 'status' => 403 ) );
	}

	if ( university_track_rate_limited() ) {
		return new WP_Error( 'university_track_rate_limited', __( 'Too many events. Try again later.', 'university' ), array( 'status' => 429 ) );
	}

	return true;
}

/**
 * Count this visitor's events in the current minute and say whether they are over the limit.
 *
 * @return bool
 */
function university_track_rate_limited() {
	/**
	 * Filters how many events one visitor may send per minute.
	 *
	 * @param int $limit Default 120.
	 */
	$limit = (int) apply_filters( 'university_track_rate_limit', 120 );
	if ( $limit <= 0 ) {
		return false;
	}

	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'university_track_' . substr( hash_hmac( 'sha256', $ip . '|' . gmdate( 'YmdHi' ), wp_salt( 'nonce' ) ), 0, 24 );
	$count = (int) get_transient( $key ) + 1;

	set_transient( $key, $count, MINUTE_IN_SECONDS );

	return $count > $limit;
}

/**
 * Page path of the click, taken from the Referer of this site (query string dropped, so no
 * personal data in URLs ends up in the log).
 *
 * @param WP_REST_Request $request Request.
 * @return string
 */
function university_track_page_url( WP_REST_Request $request ) {
	$referer = (string) $request->get_header( 'referer' );
	if ( '' === $referer ) {
		return '';
	}

	$host = wp_parse_url( $referer, PHP_URL_HOST );
	if ( ! $host || strtolower( $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
		return '';
	}

	$path = trim( (string) wp_parse_url( $referer, PHP_URL_PATH ), '/' );

	return substr( esc_url_raw( '/' . $path ), 0, 200 );
}

/**
 * Handle an event: size and JSON checks, validation, then log.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function university_track_endpoint( WP_REST_Request $request ) {
	$body = (string) $request->get_body();

	if ( strlen( $body ) > UNIVERSITY_TRACK_MAX_BYTES ) {
		return new WP_Error( 'university_track_too_large', __( 'The payload is too large.', 'university' ), array( 'status' => 413 ) );
	}

	$data = json_decode( $body, true, 4 );
	if ( JSON_ERROR_NONE !== json_last_error() ) {
		return new WP_Error( 'university_track_malformed', __( 'The body is not valid JSON.', 'university' ), array( 'status' => 400 ) );
	}

	$payload = university_validate_track_payload( $data );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}

	$logged = university_track_log( $payload, university_track_page_url( $request ) );
	if ( is_wp_error( $logged ) ) {
		return $logged;
	}

	return new WP_REST_Response( null, 204 );
}
