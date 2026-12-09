<?php
/**
 * Program meta fields: academic year, duration and the content-sections repeater.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Most content sections a program can hold.
 */
const UNIVERSITY_MAX_SECTIONS = 20;

/**
 * Register the program meta fields for the REST API and the meta box.
 */
function university_register_program_meta() {
	$auth = static function ( $allowed, $meta_key, $post_id ) {
		return current_user_can( 'edit_post', $post_id );
	};

	foreach ( array( 'academic_year', 'duration' ) as $key ) {
		register_post_meta(
			'program',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'university_sanitize_short_text',
				'auth_callback'     => $auth,
			)
		);
	}

	register_post_meta(
		'program',
		'content_sections',
		array(
			'type'              => 'array',
			'single'            => true,
			'default'           => array(),
			'show_in_rest'      => array(
				'schema' => array(
					'type'     => 'array',
					'maxItems' => UNIVERSITY_MAX_SECTIONS,
					'items'    => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'title'       => array( 'type' => 'string' ),
							'description' => array( 'type' => 'string' ),
							'image'       => array(
								'type'    => 'integer',
								'minimum' => 0,
							),
						),
					),
				),
			),
			'sanitize_callback' => 'university_sanitize_content_sections',
			'auth_callback'     => $auth,
		)
	);
}
add_action( 'init', 'university_register_program_meta' );

/**
 * Sanitize a short single-line meta value (academic year, duration).
 *
 * @param mixed $value Raw value.
 * @return string
 */
function university_sanitize_short_text( $value ) {
	return is_scalar( $value ) ? mb_substr( sanitize_text_field( (string) $value ), 0, 50 ) : '';
}

/**
 * Whether an academic year looks like "2025-26": a four-digit year, a dash and the next year's last two digits.
 *
 * @param string $value Academic year.
 * @return bool
 */
function university_is_valid_academic_year( $value ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})$/', (string) $value, $matches ) ) {
		return false;
	}

	return ( (int) $matches[1] + 1 ) % 100 === (int) $matches[2];
}

/**
 * Sanitize the content-sections repeater.
 *
 * Keeps only title, description and image; drops empty rows and images that are not image attachments.
 *
 * @param mixed $sections Raw value.
 * @return array[]
 */
function university_sanitize_content_sections( $sections ) {
	if ( ! is_array( $sections ) ) {
		return array();
	}

	$clean = array();

	foreach ( $sections as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		$title       = isset( $section['title'] ) && is_scalar( $section['title'] ) ? sanitize_text_field( (string) $section['title'] ) : '';
		$description = isset( $section['description'] ) && is_scalar( $section['description'] ) ? wp_kses_post( (string) $section['description'] ) : '';
		$image       = isset( $section['image'] ) ? absint( $section['image'] ) : 0;

		if ( $image && ! wp_attachment_is_image( $image ) ) {
			$image = 0;
		}

		if ( '' === $title && '' === trim( wp_strip_all_tags( $description ) ) && ! $image ) {
			continue;
		}

		$clean[] = array(
			'title'       => mb_substr( $title, 0, 200 ),
			'description' => $description,
			'image'       => $image,
		);

		if ( count( $clean ) >= UNIVERSITY_MAX_SECTIONS ) {
			break;
		}
	}

	return $clean;
}

/**
 * All program meta for one post, with defaults filled in.
 *
 * @param int $post_id Program ID.
 * @return array{academic_year: string, duration: string, content_sections: array[]}
 */
function university_get_program_meta( $post_id ) {
	$sections = get_post_meta( $post_id, 'content_sections', true );

	return array(
		'academic_year'    => (string) get_post_meta( $post_id, 'academic_year', true ),
		'duration'         => (string) get_post_meta( $post_id, 'duration', true ),
		'content_sections' => is_array( $sections ) ? $sections : array(),
	);
}
