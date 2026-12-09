<?php
/**
 * Front-end styles and scripts.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Enqueue the theme fonts, stylesheet and main script.
 */
function university_enqueue_assets() {
	wp_enqueue_style(
		'university-fonts',
		'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
		array(),
		null // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Google Fonts ignores the version, so leave it off the URL.
	);

	wp_enqueue_style(
		'university-main',
		university_asset_uri( 'css/main.css' ),
		array( 'university-fonts' ),
		university_asset_version( 'css/main.css' )
	);

	wp_enqueue_script(
		'university-main',
		university_asset_uri( 'js/main.js' ),
		array(),
		university_asset_version( 'js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script(
		'university-main',
		'universityTheme',
		array(
			'i18n' => array(
				/* translators: %s: form field label. */
				'required' => __( '%s is required.', 'university' ),
				'email'    => __( 'Enter a valid email address.', 'university' ),
				'phone'    => __( 'Enter a valid phone number.', 'university' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'university_enqueue_assets' );
