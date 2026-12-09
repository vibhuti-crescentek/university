<?php
/**
 * Programme listing: queries, the reusable program card, grouped rendering, page titles,
 * the filter's REST endpoint and its script module.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Program types in display order: the default types first (Undergraduate, Postgraduate),
 * then any others by name.
 *
 * @return WP_Term[]
 */
function university_get_program_types() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'program-type',
			'hide_empty' => false,
		)
	);

	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$order = array_flip( array_keys( university_default_program_types() ) );

	usort(
		$terms,
		static function ( $a, $b ) use ( $order ) {
			$pos_a = isset( $order[ $a->slug ] ) ? $order[ $a->slug ] : PHP_INT_MAX;
			$pos_b = isset( $order[ $b->slug ] ) ? $order[ $b->slug ] : PHP_INT_MAX;

			return $pos_a === $pos_b ? strcasecmp( $a->name, $b->name ) : $pos_a - $pos_b;
		}
	);

	return $terms;
}

/**
 * URL of a program-type archive, e.g. /programmes/undergraduate/. Falls back to /programmes/
 * when the term does not exist.
 *
 * @param string $slug Program-type slug.
 * @return string
 */
function university_program_type_url( $slug ) {
	$term = get_term_by( 'slug', $slug, 'program-type' );
	$url  = $term ? get_term_link( $term ) : '';

	return $url && ! is_wp_error( $url ) ? $url : get_post_type_archive_link( 'program' );
}

/**
 * Where "Apply now" on a program page points: the Customizer "Apply now URL", or the header link URL.
 *
 * @param int $post_id Program ID.
 * @return string
 */
function university_program_apply_url( $post_id ) {
	$url = university_option( 'university_apply_url' );
	if ( ! $url ) {
		$url = university_option( 'university_external_url' );
	}

	/**
	 * Filters the "Apply now" URL of a program.
	 *
	 * @param string $url     URL.
	 * @param int    $post_id Program ID.
	 */
	return (string) apply_filters( 'university_program_apply_url', $url, $post_id );
}

/**
 * The program's main type (first term, parents before children).
 *
 * @param int $post_id Program ID.
 * @return WP_Term|null
 */
function university_get_program_primary_type( $post_id ) {
	$terms = get_the_terms( $post_id, 'program-type' );

	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}

	usort(
		$terms,
		static function ( $a, $b ) {
			$by_level = ( $a->parent ? 1 : 0 ) - ( $b->parent ? 1 : 0 );
			return $by_level ? $by_level : strcasecmp( $a->name, $b->name );
		}
	);

	return $terms[0];
}

/**
 * Published program IDs, optionally limited to one program type (including its children).
 *
 * Cached (inc/cache.php). On a cache hit the posts are loaded in one query, without meta;
 * call university_prime_program_cards() before rendering cards from the result.
 *
 * @param string $type_slug Program-type slug, or '' for all programs.
 * @return int[]
 */
function university_get_program_ids( $type_slug = '' ) {
	$cache_name = 'ids_' . ( $type_slug ? $type_slug : 'all' );
	$cached     = university_programme_cache_get( $cache_name );

	if ( is_array( $cached ) ) {
		$ids = array_map( 'intval', $cached );
		if ( $ids ) {
			_prime_post_caches( $ids, false, false );
		}
		return $ids;
	}

	$args = array(
		'post_type'              => 'program',
		'post_status'            => 'publish',
		'posts_per_page'         => 100,
		'orderby'                => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'          => true,
		'update_post_term_cache' => false,
	);

	if ( $type_slug ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Needed to filter by type.
			array(
				'taxonomy' => 'program-type',
				'field'    => 'slug',
				'terms'    => $type_slug,
			),
		);
	}

	$query = new WP_Query( $args );

	// The query already primed post and meta caches; prime thumbnails too, so each card runs no queries.
	update_post_thumbnail_cache( $query );

	$ids = array_map( 'intval', wp_list_pluck( $query->posts, 'ID' ) );
	university_programme_cache_set( $cache_name, $ids );

	return $ids;
}

/**
 * Print the reusable program card.
 *
 * Usable from any template:
 *
 *     university_program_card( $post_id );
 *     university_program_card( $post_id, array( 'heading_level' => 2 ) );
 *
 * @param int   $post_id Program ID.
 * @param array $args    Optional. heading_level (2–6, default 3), section (tracking section name).
 */
function university_program_card( $post_id, $args = array() ) {
	$post = get_post( $post_id );

	if ( ! $post || 'program' !== $post->post_type ) {
		return;
	}

	get_template_part(
		'template-parts/program-card',
		null,
		wp_parse_args(
			$args,
			array(
				'post_id'       => $post->ID,
				'heading_level' => 3,
				'section'       => 'programme-listing',
			)
		)
	);
}

/**
 * Filters shown on the listing: "all" plus one per program type.
 *
 * Each has label (filter text), heading (page h1), title (document title) and url.
 *
 * @return array[]
 */
function university_programme_filters() {
	$filters = array(
		'all' => array(
			'label'   => __( 'All', 'university' ),
			'heading' => __( 'Programmes', 'university' ),
			'url'     => get_post_type_archive_link( 'program' ),
		),
	);

	foreach ( university_get_program_types() as $term ) {
		$filters[ $term->slug ] = array(
			'label'   => $term->name,
			/* translators: %s: program type, e.g. Undergraduate. */
			'heading' => sprintf( __( '%s Programmes', 'university' ), $term->name ),
			'url'     => get_term_link( $term ),
		);
	}

	// Same format as wp_get_document_title(), which the pages print in <title>.
	$separator = apply_filters( 'document_title_separator', '-' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core hook.
	foreach ( $filters as $key => $filter ) {
		$title                    = $filter['heading'] . ' ' . $separator . ' ' . get_bloginfo( 'name', 'display' );
		$filters[ $key ]['title'] = html_entity_decode( convert_chars( wptexturize( $title ) ), ENT_QUOTES, 'UTF-8' );
	}

	return $filters;
}

/**
 * Render the program cards for a filter.
 *
 * "all" renders one section per program type that has programs, each with its own heading.
 * A type renders a single grid (the page heading already names the type).
 *
 * The result is cached per filter (inc/cache.php), for the listing pages and the REST endpoint.
 *
 * @param string $filter "all" or a program-type slug.
 * @return array{html: string, count: int}
 */
function university_render_programme_results( $filter ) {
	$cache_name = 'html_' . $filter;
	$cached     = university_programme_cache_get( $cache_name );

	if ( is_array( $cached ) && isset( $cached['html'], $cached['count'] ) ) {
		return $cached;
	}

	$results = university_build_programme_results( $filter );
	university_programme_cache_set( $cache_name, $results );

	return $results;
}

/**
 * Render the program cards for a filter, without the cache.
 *
 * @param string $filter "all" or a program-type slug.
 * @return array{html: string, count: int}
 */
function university_build_programme_results( $filter ) {
	$count = 0;

	ob_start();

	if ( 'all' === $filter ) {
		foreach ( university_get_program_types() as $term ) {
			$ids = university_get_program_ids( $term->slug );
			if ( ! $ids ) {
				continue;
			}
			university_prime_program_cards( $ids );
			$count     += count( $ids );
			$heading_id = 'programme-group-' . $term->slug;
			?>
			<section class="programme-group" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
				<h2 class="programme-group__title" id="<?php echo esc_attr( $heading_id ); ?>">
					<?php echo esc_html( $term->name ); ?>
					<span class="programme-group__count"><?php echo esc_html( number_format_i18n( count( $ids ) ) ); ?></span>
				</h2>
				<span class="heading-gold-line heading-gold-line--left"></span>
				<div class="program-grid">
					<?php
					foreach ( $ids as $id ) {
						university_program_card( $id );
					}
					?>
				</div>
			</section>
			<?php
		}
	} else {
		$ids   = university_get_program_ids( $filter );
		$count = count( $ids );
		if ( $ids ) {
			university_prime_program_cards( $ids );
			echo '<div class="program-grid">';
			foreach ( $ids as $id ) {
				university_program_card( $id, array( 'heading_level' => 2 ) );
			}
			echo '</div>';
		}
	}

	return array(
		'html'  => trim( ob_get_clean() ),
		'count' => $count,
	);
}

/**
 * The filter for the current request: a program-type slug on a type archive, otherwise "all".
 *
 * @return string
 */
function university_current_programme_filter() {
	if ( is_tax( 'program-type' ) ) {
		$term = get_queried_object();
		return $term instanceof WP_Term ? $term->slug : 'all';
	}

	return 'all';
}

/**
 * Page titles for the listing pages.
 *
 * @param array $parts Document title parts.
 * @return array
 */
function university_programme_document_title( $parts ) {
	if ( is_post_type_archive( 'program' ) || is_tax( 'program-type' ) ) {
		$filters = university_programme_filters();
		$filter  = university_current_programme_filter();

		if ( isset( $filters[ $filter ] ) ) {
			$parts['title'] = $filters[ $filter ]['heading'];
		}
	}

	return $parts;
}
add_filter( 'document_title_parts', 'university_programme_document_title' );

/**
 * Show every program on the listing pages; the listing is rendered by the theme, so the main
 * query only needs to decide 200 vs 404.
 *
 * @param WP_Query $query Query.
 */
function university_programme_main_query( $query ) {
	if ( ! is_admin() && $query->is_main_query() && ( $query->is_post_type_archive( 'program' ) || $query->is_tax( 'program-type' ) ) ) {
		$query->set( 'posts_per_page', 1 );
		$query->set( 'no_found_rows', true );
	}
}
add_action( 'pre_get_posts', 'university_programme_main_query' );

/**
 * The listing is a single page: /programmes/page/2/ and similar are 404s, not duplicates.
 * Old /programme-type/{slug}/ URLs (the taxonomy's default base) redirect to /programmes/{slug}/.
 */
function university_programme_redirects() {
	if ( ( is_post_type_archive( 'program' ) || is_tax( 'program-type' ) ) && get_query_var( 'paged' ) > 1 ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		return;
	}

	if ( ! is_404() ) {
		return;
	}

	$path = trim( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ), '/' );
	$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $home && 0 === strpos( $path, $home . '/' ) ) {
		$path = substr( $path, strlen( $home ) + 1 );
	}

	if ( preg_match( '#^programme-type/([^/]+)$#', $path, $matches ) ) {
		$term = get_term_by( 'slug', sanitize_title( $matches[1] ), 'program-type' );
		if ( $term ) {
			wp_safe_redirect( get_term_link( $term ), 301 );
			exit;
		}
	}
}
add_action( 'template_redirect', 'university_programme_redirects' );

/**
 * REST endpoint for the filter: GET /wp-json/programs/v1/listing?type={all|type-slug}.
 *
 * Public and read-only: it returns only published programs, rendered by the same card template.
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

/**
 * Load the filter's script module on the listing pages.
 */
function university_enqueue_programme_filter() {
	if ( ! is_post_type_archive( 'program' ) && ! is_tax( 'program-type' ) ) {
		return;
	}

	$asset_file = get_theme_file_path( 'build/programmes-filter.asset.php' );
	if ( ! file_exists( $asset_file ) ) {
		return; // Not built: the filter still works as plain links.
	}

	$asset = require $asset_file;

	wp_enqueue_script_module(
		'university-programmes-filter',
		get_theme_file_uri( 'build/programmes-filter.js' ),
		$asset['dependencies'],
		$asset['version']
	);
}
add_action( 'wp_enqueue_scripts', 'university_enqueue_programme_filter' );

/**
 * Programme-of-interest options in the lead form: the published programs, by slug.
 *
 * @param array $options Default options.
 * @return array
 */
function university_lead_form_program_options( $options ) {
	$programs = array();

	foreach ( university_get_program_ids() as $id ) {
		$programs[ get_post_field( 'post_name', $id ) ] = get_the_title( $id );
	}

	return $programs ? $programs : $options;
}
add_filter( 'university_lead_form_programmes', 'university_lead_form_program_options' );
