<?php
/**
 * REST route for the programme filter: GET /wp-json/programs/v1/listing?type={all|type-slug}.
 *
 * Public and read-only: it returns only published programs, rendered by the same card
 * template as the page (see inc/programmes.php), so the filter can swap the cards without
 * a page reload. Unknown types are rejected with 400.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the route.
 */
function university_register_listing_route() {
	register_rest_route(
		'programs/v1',
		'/listing',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'args'                => array(
				'type' => array(
					'type'              => 'string',
					'default'           => 'all',
					'sanitize_callback' => 'sanitize_key',
					'validate_callback' => static function ( $value ) {
						return array_key_exists( sanitize_key( $value ), university_programme_filters() );
					},
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				$filter  = $request->get_param( 'type' );
				$results = university_render_programme_results( $filter );

				return rest_ensure_response(
					array(
						'type'  => $filter,
						'html'  => $results['html'],
						'count' => $results['count'],
					)
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'university_register_listing_route' );
