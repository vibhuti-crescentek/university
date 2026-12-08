<?php
/**
 * Program custom post type, program-type taxonomy and its default terms.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bump when rewrite rules change, so they are flushed once on the next request.
 */
const UNIVERSITY_REWRITE_VERSION = '1';

/**
 * Default program types: slug => name. Order here is the display order.
 *
 * @return string[]
 */
function university_default_program_types() {
	return array(
		'undergraduate' => __( 'Undergraduate', 'university' ),
		'postgraduate'  => __( 'Postgraduate', 'university' ),
	);
}

/**
 * Register the "program" post type and the "program-type" taxonomy.
 */
function university_register_program_type() {
	register_post_type(
		'program',
		array(
			'labels'        => array(
				'name'                  => __( 'Programs', 'university' ),
				'singular_name'         => __( 'Program', 'university' ),
				'menu_name'             => __( 'Programs', 'university' ),
				'all_items'             => __( 'All Programs', 'university' ),
				'add_new_item'          => __( 'Add New Program', 'university' ),
				'edit_item'             => __( 'Edit Program', 'university' ),
				'new_item'              => __( 'New Program', 'university' ),
				'view_item'             => __( 'View Program', 'university' ),
				'view_items'            => __( 'View Programs', 'university' ),
				'search_items'          => __( 'Search Programs', 'university' ),
				'not_found'             => __( 'No programs found.', 'university' ),
				'not_found_in_trash'    => __( 'No programs found in Trash.', 'university' ),
				'featured_image'        => __( 'Program image', 'university' ),
				'set_featured_image'    => __( 'Set program image', 'university' ),
				'remove_featured_image' => __( 'Remove program image', 'university' ),
				'use_featured_image'    => __( 'Use as program image', 'university' ),
				'archives'              => __( 'Programmes', 'university' ),
				'items_list'            => __( 'Programs list', 'university' ),
			),
			'public'        => true,
			'has_archive'   => 'programmes',
			'rewrite'       => array(
				'slug'       => 'programmes',
				'with_front' => false,
			),
			'show_in_rest'  => true,
			'rest_base'     => 'programs',
			'menu_position' => 20,
			'menu_icon'     => 'dashicons-welcome-learn-more',
			// custom-fields is required for register_post_meta() fields to appear in the REST API.
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
		)
	);

	register_taxonomy(
		'program-type',
		'program',
		array(
			'labels'            => array(
				'name'          => __( 'Program Types', 'university' ),
				'singular_name' => __( 'Program Type', 'university' ),
				'menu_name'     => __( 'Program Types', 'university' ),
				'all_items'     => __( 'All Program Types', 'university' ),
				'edit_item'     => __( 'Edit Program Type', 'university' ),
				'view_item'     => __( 'View Program Type', 'university' ),
				'add_new_item'  => __( 'Add New Program Type', 'university' ),
				'parent_item'   => __( 'Parent Program Type', 'university' ),
				'search_items'  => __( 'Search Program Types', 'university' ),
				'not_found'     => __( 'No program types found.', 'university' ),
				'back_to_items' => __( '&larr; Back to Program Types', 'university' ),
			),
			'hierarchical'      => true,
			'public'            => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rest_base'         => 'program-types',
			// A separate base for now, so term and program URLs cannot collide; /programmes/{type} comes with the custom rewrite rules of the frontend step.
			'rewrite'           => array(
				'slug'       => 'programme-type',
				'with_front' => false,
			),
		)
	);
}
add_action( 'init', 'university_register_program_type' );

/**
 * Create the default program types if they are missing. Runs once per terms version.
 */
function university_ensure_program_types() {
	if ( '1' === get_option( 'university_program_types_version' ) ) {
		return;
	}

	foreach ( university_default_program_types() as $slug => $name ) {
		if ( ! term_exists( $slug, 'program-type' ) ) {
			wp_insert_term( $name, 'program-type', array( 'slug' => $slug ) );
		}
	}

	update_option( 'university_program_types_version', '1', false );
}
add_action( 'init', 'university_ensure_program_types', 20 );

/**
 * Flush rewrite rules once after they change.
 *
 * Themes have no activation hook, so this covers after_switch_theme (via the deleted option)
 * and code updates on a theme that is already active (via the version constant).
 */
function university_maybe_flush_rewrites() {
	if ( UNIVERSITY_REWRITE_VERSION === get_option( 'university_rewrite_version' ) ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'university_rewrite_version', UNIVERSITY_REWRITE_VERSION, false );
}
add_action( 'init', 'university_maybe_flush_rewrites', 99 );

/**
 * Force a flush and term check when the theme is activated.
 */
function university_on_theme_switch() {
	delete_option( 'university_rewrite_version' );
	delete_option( 'university_program_types_version' );
}
add_action( 'after_switch_theme', 'university_on_theme_switch' );
