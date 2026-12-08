<?php
/**
 * Caching for the programme listing.
 *
 * Program ID lists and the rendered card HTML are stored in transients. Transients go to the
 * persistent object cache (Redis, Memcached) when the site has one, otherwise to the options
 * table.
 *
 * Every key contains a version number. Anything that can change a card bumps the version, so
 * all programme cache entries are invalidated at once:
 * - saving, trashing or deleting a program;
 * - its meta changing, which includes the featured image;
 * - its program types changing;
 * - a program type being created, edited or deleted;
 * - an image being edited;
 * - the permalink structure or the theme's rewrite rules changing.
 * Old entries simply expire. The site URL and locale are part of the key too.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Current cache version.
 *
 * @return string
 */
function university_programme_cache_version() {
	$version = get_option( 'university_programme_cache_version' );

	if ( ! $version ) {
		$version = (string) time();
		update_option( 'university_programme_cache_version', $version, true );
	}

	return (string) $version;
}

/**
 * Whether the version was already bumped and nothing has been cached since.
 *
 * Saving a program fires many hooks (post, terms, every meta field). One bump is enough until
 * something new is cached with the new version.
 *
 * @param bool|null $set New value, or null to read.
 * @return bool
 */
function university_programme_cache_is_fresh( $set = null ) {
	static $fresh = false;

	if ( null !== $set ) {
		$fresh = (bool) $set;
	}

	return $fresh;
}

/**
 * Invalidate every programme cache entry.
 */
function university_flush_programme_cache() {
	if ( university_programme_cache_is_fresh() ) {
		return;
	}

	university_programme_cache_is_fresh( true );
	update_option( 'university_programme_cache_version', str_replace( '.', '', (string) microtime( true ) ), true );
}

/**
 * How long entries live, in seconds. 0 turns the cache off.
 *
 * @return int
 */
function university_programme_cache_ttl() {
	/**
	 * Filters the programme cache lifetime in seconds. Return 0 to disable the cache.
	 *
	 * @param int $ttl Default one day.
	 */
	return max( 0, (int) apply_filters( 'university_programme_cache_ttl', DAY_IN_SECONDS ) );
}

/**
 * Transient name for a cache entry.
 *
 * @param string $name Entry name, e.g. "ids_undergraduate".
 * @return string
 */
function university_programme_cache_key( $name ) {
	return 'university_prg_' . md5( $name . '|' . university_programme_cache_version() . '|' . home_url() . '|' . determine_locale() );
}

/**
 * Read a cache entry.
 *
 * @param string $name Entry name.
 * @return mixed False when missing or when the cache is off.
 */
function university_programme_cache_get( $name ) {
	return university_programme_cache_ttl() ? get_transient( university_programme_cache_key( $name ) ) : false;
}

/**
 * Store a cache entry.
 *
 * @param string $name  Entry name.
 * @param mixed  $value Value (not false).
 */
function university_programme_cache_set( $name, $value ) {
	$ttl = university_programme_cache_ttl();

	if ( $ttl ) {
		set_transient( university_programme_cache_key( $name ), $value, $ttl );
		university_programme_cache_is_fresh( false ); // The next change must bump the version again.
	}
}

/**
 * Load programs, their meta and their featured images in three queries, so rendering cards
 * from cached IDs does not query once per card.
 *
 * @param int[] $ids Program IDs.
 */
function university_prime_program_cards( $ids ) {
	if ( ! $ids ) {
		return;
	}

	_prime_post_caches( $ids, false, true );

	$thumbnails = array();
	foreach ( $ids as $id ) {
		$thumbnail = (int) get_post_meta( $id, '_thumbnail_id', true );
		if ( $thumbnail ) {
			$thumbnails[] = $thumbnail;
		}
	}

	if ( $thumbnails ) {
		_prime_post_caches( $thumbnails, false, true );
	}
}

/**
 * Flush when a program is saved or deleted.
 *
 * @param int $post_id Post ID.
 */
function university_flush_programme_cache_for_post( $post_id ) {
	$type = get_post_type( $post_id );

	if ( 'program' === $type || 'attachment' === $type ) {
		university_flush_programme_cache();
	}
}
add_action( 'save_post_program', 'university_flush_programme_cache' );
add_action( 'deleted_post', 'university_flush_programme_cache_for_post' );
add_action( 'edit_attachment', 'university_flush_programme_cache' );

/**
 * Flush when a program's meta changes (fields, featured image), also through the REST API.
 *
 * @param int|int[] $meta_ids  Meta ID(s).
 * @param int       $object_id Post ID.
 */
function university_flush_programme_cache_for_meta( $meta_ids, $object_id ) {
	if ( 'program' === get_post_type( $object_id ) ) {
		university_flush_programme_cache();
	}
}
add_action( 'added_post_meta', 'university_flush_programme_cache_for_meta', 10, 2 );
add_action( 'updated_post_meta', 'university_flush_programme_cache_for_meta', 10, 2 );
add_action( 'deleted_post_meta', 'university_flush_programme_cache_for_meta', 10, 2 );

/**
 * Flush when program types are assigned to a program.
 *
 * @param int    $object_id Object ID.
 * @param array  $terms     Terms.
 * @param array  $tt_ids    Term taxonomy IDs.
 * @param string $taxonomy  Taxonomy.
 */
function university_flush_programme_cache_for_terms( $object_id, $terms, $tt_ids, $taxonomy ) {
	if ( 'program-type' === $taxonomy ) {
		university_flush_programme_cache();
	}
}
add_action( 'set_object_terms', 'university_flush_programme_cache_for_terms', 10, 4 );
add_action( 'created_program-type', 'university_flush_programme_cache' );
add_action( 'edited_program-type', 'university_flush_programme_cache' );
add_action( 'delete_program-type', 'university_flush_programme_cache' );
add_action( 'after_switch_theme', 'university_flush_programme_cache' );

// Card links change with the permalink structure and with the theme's own rewrite rules.
add_action( 'update_option_permalink_structure', 'university_flush_programme_cache' );
add_action( 'update_option_university_rewrite_version', 'university_flush_programme_cache' );
