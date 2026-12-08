<?php
/**
 * JSON-LD structured data on program pages: a schema.org Course and its BreadcrumbList.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Convert a duration such as "3 Years", "18 months" or "1 Year" to ISO 8601 (P3Y, P18M, P1Y).
 *
 * @param string $duration Duration as entered in the admin.
 * @return string Empty string when the text cannot be read.
 */
function university_iso8601_duration( $duration ) {
	if ( ! preg_match( '/(\d+(?:\.\d+)?)\s*(year|yr|month|mo|week|wk)/i', (string) $duration, $match ) ) {
		return '';
	}

	$units = array(
		'y' => 'Y',
		'm' => 'M',
		'w' => 'W',
	);
	$unit  = $units[ strtolower( $match[2][0] ) ];
	$value = (float) $match[1];

	// ISO 8601 allows a decimal only in the smallest unit; turn 1.5 years into 18 months.
	if ( 'Y' === $unit && floor( $value ) !== $value ) {
		$value = $value * 12;
		$unit  = 'M';
	}

	return 'P' . ( floor( $value ) === $value ? (int) $value : $value ) . $unit;
}

/**
 * Structured data for a program.
 *
 * @param int $post_id Program ID.
 * @return array[] JSON-LD graph nodes.
 */
function university_program_schema( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'program' !== $post->post_type ) {
		return array();
	}

	$url         = get_permalink( $post );
	$meta        = university_get_program_meta( $post->ID );
	$type        = university_get_program_primary_type( $post->ID );
	$description = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40, '…' );

	$provider = array(
		'@type' => 'CollegeOrUniversity',
		'@id'   => home_url( '/#organization' ),
		'name'  => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
		'url'   => home_url( '/' ),
	);
	$logo     = get_site_icon_url( 512 );
	if ( $logo ) {
		$provider['logo'] = $logo;
	}

	$course = array(
		'@type'       => 'Course',
		'@id'         => $url . '#course',
		'url'         => $url,
		'name'        => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
		'description' => html_entity_decode( $description, ENT_QUOTES, 'UTF-8' ),
		'provider'    => $provider,
		'inLanguage'  => get_bloginfo( 'language' ),
	);

	$image = get_the_post_thumbnail_url( $post, 'large' );
	if ( $image ) {
		$course['image'] = $image;
	}

	if ( $type ) {
		$course['educationalLevel'] = $type->name;
	}

	$instance = array(
		'@type'      => 'CourseInstance',
		'courseMode' => 'Onsite',
	);
	$iso      = university_iso8601_duration( $meta['duration'] );
	if ( $iso ) {
		$course['timeRequired'] = $iso; // Length of the programme (courseWorkload would mean effort).
	}
	if ( $meta['academic_year'] ) {
		$instance['name'] = sprintf(
			/* translators: %s: academic year, e.g. 2026-27. */
			__( 'Academic year %s', 'university' ),
			$meta['academic_year']
		);
	}
	$course['hasCourseInstance'] = array( $instance );

	$crumbs = array(
		array( __( 'Home', 'university' ), home_url( '/' ) ),
		array( __( 'Programmes', 'university' ), get_post_type_archive_link( 'program' ) ),
	);
	if ( $type ) {
		$crumbs[] = array( $type->name, get_term_link( $type ) );
	}
	$crumbs[] = array( $course['name'], $url );

	$items = array();
	foreach ( $crumbs as $index => $crumb ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $index + 1,
			'name'     => $crumb[0],
			'item'     => $crumb[1],
		);
	}

	/**
	 * Filters the JSON-LD nodes printed on a program page.
	 *
	 * @param array[] $graph   Nodes (Course, BreadcrumbList).
	 * @param int     $post_id Program ID.
	 */
	return (array) apply_filters(
		'university_program_schema',
		array(
			$course,
			array(
				'@type'           => 'BreadcrumbList',
				'@id'             => $url . '#breadcrumb',
				'itemListElement' => $items,
			),
		),
		$post->ID
	);
}

/**
 * Print the JSON-LD in the <head> of program pages.
 */
function university_print_program_schema() {
	if ( ! is_singular( 'program' ) ) {
		return;
	}

	$graph = university_program_schema( get_queried_object_id() );
	if ( ! $graph ) {
		return;
	}

	// JSON_HEX_TAG turns < and > into < / >, so the data cannot close the script element.
	$json = wp_json_encode(
		array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		),
		JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	);

	if ( $json ) {
		echo "<script type=\"application/ld+json\">\n" . $json . "\n</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG.
	}
}
add_action( 'wp_head', 'university_print_program_schema' );
