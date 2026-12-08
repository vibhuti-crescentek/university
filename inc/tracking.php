<?php
/**
 * Click tracking: the data-track helper, payload validation and the front-end script.
 *
 * Every clickable element carries data-track with a JSON click payload:
 *
 *     { "type": "click", "event": "link", "link": { "label": "apply-now" },
 *       "content_data": { "sectionName": "programme-overview", "uiComponent": "componentLink" } }
 *
 * src/tracking/index.js sends it to POST /wp-json/programs/v1/track (inc/rest-tracking.php),
 * which validates it with university_validate_track_payload() and appends it to the daily
 * log (inc/logger.php).
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Events a payload may use. The event name is also the key of the label object.
 *
 * @return string[]
 */
function university_track_events() {
	return array( 'link', 'button' );
}

/**
 * Normalise a label to a short slug: lowercase letters, digits and hyphens, at most 64 characters.
 *
 * @param mixed $label Label.
 * @return string Empty string when nothing usable is left.
 */
function university_track_label( $label ) {
	if ( ! is_scalar( $label ) ) {
		return '';
	}

	return trim( substr( sanitize_title( (string) $label ), 0, 64 ), '-' );
}

/**
 * Normalise a content_data value (section or component name): letters, digits, "_" and "-",
 * at most 64 characters. Case is kept, so camelCase names like componentLink stay readable.
 *
 * @param mixed $value Value.
 * @return string Empty string when nothing usable is left.
 */
function university_track_name( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	return substr( (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value ), 0, 64 );
}

/**
 * Build a click payload.
 *
 * @param string $event     "link" or "button".
 * @param string $label     What was clicked, e.g. "apply-now".
 * @param string $section   Page section, e.g. "programme-overview".
 * @param string $component UI component, e.g. "componentLink".
 * @return array
 */
function university_track_payload( $event, $label, $section, $component ) {
	$event = in_array( $event, university_track_events(), true ) ? $event : 'link';

	return array(
		'type'         => 'click',
		'event'        => $event,
		$event         => array(
			'label' => university_track_label( $label ),
		),
		'content_data' => array(
			'sectionName' => university_track_name( $section ),
			'uiComponent' => university_track_name( $component ),
		),
	);
}

/**
 * The payload as JSON, not escaped. Only for places that escape attributes themselves,
 * such as the nav_menu_link_attributes filter; templates use program_track_attr().
 *
 * @param string $event     "link" or "button".
 * @param string $label     Label slug.
 * @param string $section   Section name.
 * @param string $component Component name.
 * @return string
 */
function university_track_json( $event, $label, $section, $component ) {
	return (string) wp_json_encode( university_track_payload( $event, $label, $section, $component ) );
}

/**
 * The data-track attribute value, encoded and escaped:
 *
 *     <a href="…" data-track="<?php echo program_track_attr( 'link', 'apply-now', 'programme-overview', 'componentLink' ); ?>">
 *
 * @param string $event     "link" or "button".
 * @param string $label     Label slug.
 * @param string $section   Section name.
 * @param string $component Component name.
 * @return string Safe to print inside a double-quoted attribute.
 */
function program_track_attr( $event, $label, $section, $component ) {
	return esc_attr( university_track_json( $event, $label, $section, $component ) );
}

/**
 * Validate a payload received from the browser and rebuild it from the known keys only.
 *
 * Rules: type must be "click"; event must be "link" or "button"; the label is read from the
 * object named after the event and must already be a slug of at most 64 characters;
 * content_data must contain sectionName and uiComponent, which are sanitized to short names
 * (letters, digits, "_" and "-"). Anything else is dropped.
 *
 * @param mixed $data Decoded JSON body.
 * @return array|WP_Error Clean payload, or an error with status 400.
 */
function university_validate_track_payload( $data ) {
	$invalid = static function ( $message ) {
		return new WP_Error( 'university_track_invalid', $message, array( 'status' => 400 ) );
	};

	if ( ! is_array( $data ) ) {
		return $invalid( __( 'The payload must be a JSON object.', 'university' ) );
	}

	if ( ! isset( $data['type'] ) || 'click' !== $data['type'] ) {
		return $invalid( __( 'type must be "click".', 'university' ) );
	}

	$event = isset( $data['event'] ) && is_string( $data['event'] ) ? $data['event'] : '';
	if ( ! in_array( $event, university_track_events(), true ) ) {
		return $invalid( __( 'event must be "link" or "button".', 'university' ) );
	}

	$label = isset( $data[ $event ]['label'] ) && is_array( $data[ $event ] ) ? $data[ $event ]['label'] : null;
	if ( ! is_string( $label ) || strlen( $label ) > 64 ) {
		return $invalid( __( 'The label is missing or too long.', 'university' ) );
	}

	// program_track_attr() only ever prints slugs, so anything else did not come from the page.
	if ( ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $label ) ) {
		return $invalid( __( 'The label must be a slug.', 'university' ) );
	}

	$content = isset( $data['content_data'] ) && is_array( $data['content_data'] ) ? $data['content_data'] : array();
	$clean   = array();
	foreach ( array( 'sectionName', 'uiComponent' ) as $key ) {
		$value = isset( $content[ $key ] ) && is_string( $content[ $key ] ) && strlen( $content[ $key ] ) <= 64 ? university_track_name( $content[ $key ] ) : '';
		if ( '' === $value ) {
			/* translators: %s: field name. */
			return $invalid( sprintf( __( 'content_data.%s is missing or invalid.', 'university' ), $key ) );
		}
		$clean[ $key ] = $value;
	}

	return array(
		'type'         => 'click',
		'event'        => $event,
		$event         => array( 'label' => $label ),
		'content_data' => $clean,
	);
}

/**
 * Track primary menu links (menus built in Appearance → Menus).
 *
 * Core escapes link attributes itself, so this passes the raw JSON.
 *
 * @param array    $atts Link attributes.
 * @param WP_Post  $item Menu item.
 * @param stdClass $args wp_nav_menu() arguments.
 * @return array
 */
function university_track_menu_links( $atts, $item, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
		$atts['data-track'] = university_track_json( 'link', $item->title, 'header-navigation', 'componentNavLink' );
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'university_track_menu_links', 10, 3 );

/**
 * Load the click listener on every front-end page.
 */
function university_enqueue_tracking() {
	$asset_file = get_theme_file_path( 'build/tracking.asset.php' );
	if ( ! file_exists( $asset_file ) ) {
		return;
	}

	$asset = require $asset_file;

	wp_enqueue_script(
		'university-tracking',
		get_theme_file_uri( 'build/tracking.js' ),
		$asset['dependencies'],
		$asset['version'],
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	// sendBeacon cannot set headers, so the REST nonce travels in the URL.
	$config = array(
		'endpoint' => add_query_arg( '_wpnonce', wp_create_nonce( 'wp_rest' ), rest_url( 'programs/v1/track' ) ),
	);

	wp_add_inline_script( 'university-tracking', 'window.universityTracking = ' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'university_enqueue_tracking' );
