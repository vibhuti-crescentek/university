<?php
/**
 * Small template helpers shared by every template.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of a file in the theme's assets/ folder.
 *
 * @param string $path Path relative to assets/, e.g. "images/logo.png".
 * @return string
 */
function university_asset_uri( $path ) {
	return get_theme_file_uri( 'assets/' . ltrim( $path, '/' ) );
}

/**
 * Cache-busting version for a theme asset: the file's modified time, or the theme version.
 *
 * @param string $path Path relative to assets/.
 * @return string
 */
function university_asset_version( $path ) {
	$file = get_theme_file_path( 'assets/' . ltrim( $path, '/' ) );

	if ( file_exists( $file ) ) {
		return (string) filemtime( $file );
	}

	return (string) wp_get_theme()->get( 'Version' );
}

/**
 * Print an <img> for an image shipped in assets/images/.
 *
 * @param string $file   File name inside assets/images/.
 * @param string $alt    Alternative text (pass '' for decorative images).
 * @param int    $width  Intrinsic width.
 * @param int    $height Intrinsic height.
 * @param array  $attrs  Extra attributes, e.g. class, loading, fetchpriority.
 */
function university_image( $file, $alt, $width, $height, $attrs = array() ) {
	$attrs = wp_parse_args(
		$attrs,
		array(
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);

	$html = sprintf(
		'<img src="%1$s" alt="%2$s" width="%3$d" height="%4$d"',
		esc_url( university_asset_uri( 'images/' . $file ) ),
		esc_attr( $alt ),
		absint( $width ),
		absint( $height )
	);

	foreach ( $attrs as $name => $value ) {
		if ( '' === $value || null === $value || false === $value ) {
			continue;
		}
		$html .= sprintf( ' %s="%s"', esc_attr( $name ), esc_attr( $value ) );
	}

	echo $html . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped above.
}

/**
 * Print the site logo: the Customizer logo when set, otherwise the logo from the design.
 *
 * @param string $extra_class Extra class for the <img>.
 * @param string $loading     Loading attribute value.
 */
function university_logo( $extra_class = '', $loading = 'eager' ) {
	$class   = trim( 'brand__logo-img ' . $extra_class );
	/* translators: %s: site name. */
	$alt     = sprintf( __( '%s logo', 'university' ), get_bloginfo( 'name', 'display' ) );
	$logo_id = (int) get_theme_mod( 'custom_logo' );

	if ( $logo_id ) {
		echo wp_get_attachment_image(
			$logo_id,
			'full',
			false,
			array(
				'class'   => $class,
				'alt'     => $alt,
				'loading' => $loading,
			)
		);
		return;
	}

	university_image(
		'logo.png',
		$alt,
		180,
		42,
		array(
			'class'         => $class,
			'loading'       => $loading,
			'fetchpriority' => 'eager' === $loading ? 'high' : '',
		)
	);
}

/**
 * Add the design's BEM classes to items of the primary menu.
 *
 * @param string[] $classes Menu item classes.
 * @param WP_Post  $item    Menu item.
 * @param stdClass $args    wp_nav_menu() arguments.
 * @return string[]
 */
function university_nav_item_class( $classes, $item, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
		$classes[] = 'nav__item';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'university_nav_item_class', 10, 3 );

/**
 * Add the design's BEM class to links of the primary menu.
 *
 * @param array    $atts Link attributes.
 * @param WP_Post  $item Menu item.
 * @param stdClass $args wp_nav_menu() arguments.
 * @return array
 */
function university_nav_link_atts( $atts, $item, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
		$atts['class'] = trim( ( isset( $atts['class'] ) ? $atts['class'] : '' ) . ' nav__link' );
	}

	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'university_nav_link_atts', 10, 3 );

/**
 * Apply-now button shown inside the mobile navigation drawer.
 *
 * @return string
 */
function university_mobile_nav_cta() {
	return sprintf(
		'<li class="nav__item nav__item--mobile"><button class="btn btn--gold btn--pill nav__mobile-cta" type="button" data-open-lead-form data-track="%2$s">%1$s</button></li>',
		esc_html__( 'Apply Now', 'university' ),
		program_track_attr( 'button', 'open-apply-form', 'header-navigation', 'componentButton' )
	);
}

/**
 * Links shown in the primary navigation when no menu is assigned yet.
 *
 * @return array[] List of [ label, url ].
 */
function university_default_primary_links() {
	return array(
		array( __( 'Study', 'university' ), get_post_type_archive_link( 'program' ) ? get_post_type_archive_link( 'program' ) : home_url( '/#programmes' ) ),
		array( __( 'Admission', 'university' ), home_url( '/#register-interest' ) ),
		array( __( 'About Us', 'university' ), home_url( '/#why-aberdeen' ) ),
		array( __( 'Alumni', 'university' ), home_url( '/#alumni' ) ),
		array( __( 'Contact Us', 'university' ), home_url( '/#contact' ) ),
	);
}

/**
 * Fallback for the primary menu: prints the links from the design.
 */
function university_primary_menu_fallback() {
	$programmes = get_post_type_archive_link( 'program' );
	$in_section = is_post_type_archive( 'program' ) || is_tax( 'program-type' ) || is_singular( 'program' );

	echo '<ul class="nav__list">';
	foreach ( university_default_primary_links() as $link ) {
		printf(
			'<li class="nav__item"><a href="%1$s" class="nav__link"%3$s data-track="%4$s">%2$s</a></li>',
			esc_url( $link[1] ),
			esc_html( $link[0] ),
			$in_section && $link[1] === $programmes ? ' aria-current="page"' : '',
			program_track_attr( 'link', $link[0], 'header-navigation', 'componentNavLink' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
		);
	}
	echo university_mobile_nav_cta(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside the helper.
	echo '</ul>';
}

/**
 * Print a footer menu, or the given fallback links when no menu is assigned.
 *
 * @param string  $location  Menu location.
 * @param string  $class     Class of the wrapper <nav>.
 * @param string  $label     Accessible name of the <nav>.
 * @param array[] $fallbacks List of [ label, url ] used when the location is empty.
 */
function university_footer_links( $location, $class, $label, $fallbacks ) {
	printf( '<nav class="%1$s" aria-label="%2$s">', esc_attr( $class ), esc_attr( $label ) );

	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'items_wrap'     => '%3$s',
				'depth'          => 1,
				'walker'         => new University_Flat_Links_Walker(),
				'track_section'  => $class,
			)
		);
	} else {
		foreach ( $fallbacks as $link ) {
			printf(
				'<a href="%1$s" data-track="%3$s">%2$s</a>',
				esc_url( $link[1] ),
				esc_html( $link[0] ),
				program_track_attr( 'link', $link[0], $class, 'componentFooterLink' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
			);
		}
	}

	echo '</nav>';
}

/**
 * Walker that prints menu items as plain <a> tags (no <ul>/<li>), as the footer design uses.
 */
class University_Flat_Links_Walker extends Walker_Nav_Menu {

	/**
	 * Start the element output.
	 *
	 * @param string   $output            Used to append additional content (passed by reference).
	 * @param WP_Post  $data_object       Menu item data object.
	 * @param int      $depth             Depth of menu item.
	 * @param stdClass $args              An object of wp_nav_menu() arguments.
	 * @param int      $current_object_id Optional. ID of the current menu item.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$target = $data_object->target ? ' target="' . esc_attr( $data_object->target ) . '" rel="noopener noreferrer"' : '';

		$output .= sprintf(
			'<a href="%1$s"%2$s%3$s data-track="%5$s">%4$s</a>',
			esc_url( $data_object->url ),
			$target,
			in_array( 'current-menu-item', (array) $data_object->classes, true ) ? ' aria-current="page"' : '',
			esc_html( $data_object->title ),
			program_track_attr( 'link', $data_object->title, isset( $args->track_section ) ? $args->track_section : 'footer', 'componentFooterLink' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
		);
	}

	/**
	 * Ends the element output (nothing to close for a flat link).
	 *
	 * @param string   $output      Used to append additional content (passed by reference).
	 * @param WP_Post  $data_object Menu item data object.
	 * @param int      $depth       Depth of menu item.
	 * @param stdClass $args        An object of wp_nav_menu() arguments.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {}
}

/**
 * Phone number reduced to the characters a tel: link accepts.
 *
 * @param string $phone Phone number as displayed.
 * @return string
 */
function university_tel_href( $phone ) {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
}
