<?php
/**
 * Theme supports, menus and <head> output.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register theme supports and menu locations.
 */
function university_setup() {
	load_theme_textdomain( 'university', get_theme_file_path( 'languages' ) );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'html5',
		array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' )
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 42,
			'width'       => 180,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	register_nav_menus(
		array(
			'primary'      => __( 'Primary navigation', 'university' ),
			'footer-quick' => __( 'Footer quick links', 'university' ),
			'footer-legal' => __( 'Footer legal links', 'university' ),
		)
	);
}
add_action( 'after_setup_theme', 'university_setup' );

/**
 * Preconnect to the Google Fonts hosts used by the design.
 *
 * @param array  $urls          URLs to print for resource hints.
 * @param string $relation_type The relation type the URLs are printed for.
 * @return array
 */
function university_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && wp_style_is( 'university-fonts', 'queue' ) ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);
	}

	return $urls;
}
add_filter( 'wp_resource_hints', 'university_resource_hints', 10, 2 );

/**
 * Print the meta description and browser theme colour.
 */
function university_head_meta() {
	$description = get_bloginfo( 'description', 'display' );

	if ( is_singular() && has_excerpt() ) {
		$description = get_the_excerpt();
	}

	if ( $description ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_strip_all_tags( $description ) ) );
	}

	echo '<meta name="theme-color" content="#0B1E2D">' . "\n";
}
add_action( 'wp_head', 'university_head_meta', 1 );

/**
 * Never offer a WordPress.org update for this theme.
 *
 * An unrelated theme called "University" exists on WordPress.org. Because the folder names
 * match, WordPress would offer its update, and installing it would replace this theme. The
 * "Update URI: false" header in style.css asks WordPress.org not to match it; this filter
 * also drops any update that is still offered.
 *
 * @param mixed $transient Value of the update_themes site transient.
 * @return mixed
 */
function university_skip_wporg_update( $transient ) {
	$folder = get_template(); // This theme's folder, also when a child theme is active.

	if ( is_object( $transient ) && isset( $transient->response[ $folder ] ) ) {
		unset( $transient->response[ $folder ] );
	}

	return $transient;
}
add_filter( 'site_transient_update_themes', 'university_skip_wporg_update' );

/**
 * Use the theme logo as the site icon when none is set in the Customizer.
 */
function university_fallback_site_icon() {
	if ( has_site_icon() ) {
		return;
	}

	printf(
		'<link rel="icon" type="image/png" href="%s">' . "\n",
		esc_url( university_asset_uri( 'images/logo.png' ) )
	);
}
add_action( 'wp_head', 'university_fallback_site_icon', 99 );
