<?php
/**
 * Programme URLs.
 *
 *   /programmes/                  Program archive (all programs, grouped by type)
 *   /programmes/{type-slug}/      Program-type archive, e.g. /programmes/undergraduate/
 *   /programmes/{program-slug}/   Single program
 *
 * Program types and programs share the /programmes/ base. One rewrite rule captures the
 * segment, and university_resolve_programmes_request() decides what it is: term slugs are
 * checked first, then program slugs. Slug filters below make sure a program and a term can
 * never share a slug, so neither URL can hide the other.
 *
 * Rules are flushed through university_maybe_flush_rewrites() in inc/cpt-program.php.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slugs that /programmes/{slug}/ must not capture, because WordPress uses them for archive
 * feeds, pagination and embeds. Programs and terms cannot use them either.
 *
 * @return string[]
 */
function university_reserved_programme_slugs() {
	return array( 'feed', 'rdf', 'rss', 'rss2', 'atom', 'page', 'embed', 'trackback' );
}

/**
 * Add the /programmes/{slug}/ rule ahead of the post type's own rules.
 */
function university_add_programme_rewrite_rules() {
	$reserved = implode( '|', array_map( 'preg_quote', university_reserved_programme_slugs() ) );

	add_rewrite_rule(
		'^programmes/(?!(?:' . $reserved . ')/?$)([^/]+)/?$',
		'index.php?university_programmes_slug=$matches[1]',
		'top'
	);
}
add_action( 'init', 'university_add_programme_rewrite_rules' );

/**
 * Register the query var used by the rule.
 *
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function university_programmes_query_var( $vars ) {
	$vars[] = 'university_programmes_slug';
	return $vars;
}
add_filter( 'query_vars', 'university_programmes_query_var' );

/**
 * Turn /programmes/{slug}/ into a program-type archive or a single program.
 *
 * @param array $vars Parsed query vars.
 * @return array
 */
function university_resolve_programmes_request( $vars ) {
	if ( empty( $vars['university_programmes_slug'] ) ) {
		return $vars;
	}

	$slug = sanitize_title( $vars['university_programmes_slug'] );
	unset( $vars['university_programmes_slug'] );

	$term = get_term_by( 'slug', $slug, 'program-type' );

	if ( $term instanceof WP_Term ) {
		$vars['program-type'] = $term->slug;
		return $vars;
	}

	$vars['post_type'] = 'program';
	$vars['program']   = $slug;
	$vars['name']      = $slug;

	return $vars;
}
add_filter( 'request', 'university_resolve_programmes_request' );

/**
 * Program-type term links point at /programmes/{slug}/.
 *
 * @param string  $url      Term link.
 * @param WP_Term $term     Term.
 * @param string  $taxonomy Taxonomy.
 * @return string
 */
function university_program_type_link( $url, $term, $taxonomy ) {
	if ( 'program-type' !== $taxonomy ) {
		return $url;
	}

	return user_trailingslashit( home_url( '/programmes/' . $term->slug ) );
}
add_filter( 'term_link', 'university_program_type_link', 10, 3 );

/**
 * Whether a slug is taken by a program-type term or reserved.
 *
 * @param string $slug Slug.
 * @return bool
 */
function university_slug_taken_by_type( $slug ) {
	return in_array( $slug, university_reserved_programme_slugs(), true ) || (bool) term_exists( $slug, 'program-type' );
}

/**
 * Whether a published or draft program uses a slug.
 *
 * @param string $slug        Slug.
 * @param int    $exclude_id  Post to ignore.
 * @return bool
 */
function university_slug_taken_by_program( $slug, $exclude_id = 0 ) {
	$found = get_posts(
		array(
			'post_type'      => 'program',
			'name'           => $slug,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'post__not_in'   => $exclude_id ? array( $exclude_id ) : array(),
			'no_found_rows'  => true,
		)
	);

	return ! empty( $found );
}

/**
 * Give a program a different slug when a program type (or a reserved word) already uses it.
 *
 * @param string $slug        Unique slug chosen by WordPress.
 * @param int    $post_id     Post ID.
 * @param string $post_status Post status.
 * @param string $post_type   Post type.
 * @return string
 */
function university_unique_program_slug( $slug, $post_id, $post_status, $post_type ) {
	if ( 'program' !== $post_type || ! university_slug_taken_by_type( $slug ) ) {
		return $slug;
	}

	$suffix = 2;
	do {
		$candidate = $slug . '-' . $suffix;
		++$suffix;
	} while ( university_slug_taken_by_type( $candidate ) || university_slug_taken_by_program( $candidate, $post_id ) );

	return $candidate;
}
add_filter( 'wp_unique_post_slug', 'university_unique_program_slug', 10, 4 );

/**
 * Give a program type a different slug when a program (or a reserved word) already uses it.
 *
 * @param array  $data     Term data about to be saved.
 * @param string $taxonomy Taxonomy.
 * @return array
 */
function university_unique_program_type_slug( $data, $taxonomy ) {
	if ( 'program-type' !== $taxonomy || empty( $data['slug'] ) ) {
		return $data;
	}

	$slug = $data['slug'];
	if ( ! in_array( $slug, university_reserved_programme_slugs(), true ) && ! university_slug_taken_by_program( $slug ) ) {
		return $data;
	}

	$suffix = 2;
	do {
		$candidate = $slug . '-' . $suffix;
		++$suffix;
	} while ( university_slug_taken_by_program( $candidate ) || term_exists( $candidate, 'program-type' ) );

	$data['slug'] = $candidate;
	return $data;
}
add_filter( 'wp_insert_term_data', 'university_unique_program_type_slug', 10, 2 );

/**
 * Same check when a program type is edited.
 *
 * @param array  $data     Term data.
 * @param int    $term_id  Term ID.
 * @param string $taxonomy Taxonomy.
 * @return array
 */
function university_unique_program_type_slug_on_update( $data, $term_id, $taxonomy ) {
	return university_unique_program_type_slug( $data, $taxonomy );
}
add_filter( 'wp_update_term_data', 'university_unique_program_type_slug_on_update', 10, 3 );
