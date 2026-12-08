<?php
/**
 * Customizer options for contact details and external links, so templates hold no hardcoded URLs.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Option definitions: key => [ label, default, control type, sanitize callback ].
 *
 * @return array[]
 */
function university_option_definitions() {
	return array(
		'university_external_label' => array( __( 'Header link label', 'university' ), 'University of Aberdeen UK', 'text', 'sanitize_text_field' ),
		'university_external_url'   => array( __( 'Header link URL', 'university' ), 'https://www.abdn.ac.uk', 'url', 'esc_url_raw' ),
		'university_apply_url'      => array( __( 'Apply now URL (programme pages; empty uses the header link URL)', 'university' ), '', 'url', 'esc_url_raw' ),
		'university_address'        => array( __( 'Address', 'university' ), "The University of Aberdeen\nIndia Location,\nMumbai", 'textarea', 'sanitize_textarea_field' ),
		'university_phone'          => array( __( 'Phone number', 'university' ), '+91-1212121212', 'text', 'sanitize_text_field' ),
		'university_social_x'       => array( __( 'X (Twitter) URL', 'university' ), 'https://twitter.com', 'url', 'esc_url_raw' ),
		'university_social_ig'      => array( __( 'Instagram URL', 'university' ), 'https://instagram.com', 'url', 'esc_url_raw' ),
		'university_social_li'      => array( __( 'LinkedIn URL', 'university' ), 'https://linkedin.com', 'url', 'esc_url_raw' ),
	);
}

/**
 * Read a theme option, falling back to its default.
 *
 * @param string $key Option key from university_option_definitions().
 * @return string
 */
function university_option( $key ) {
	$definitions = university_option_definitions();
	$default     = isset( $definitions[ $key ] ) ? $definitions[ $key ][1] : '';

	return (string) get_theme_mod( $key, $default );
}

/**
 * Register the "Site details" Customizer section.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function university_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'university_site_details',
		array(
			'title'    => __( 'Site details', 'university' ),
			'priority' => 30,
		)
	);

	foreach ( university_option_definitions() as $key => $definition ) {
		list( $label, $default, $type, $sanitize ) = $definition;

		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $default,
				'sanitize_callback' => $sanitize,
			)
		);

		$wp_customize->add_control(
			$key,
			array(
				'label'   => $label,
				'section' => 'university_site_details',
				'type'    => $type,
			)
		);
	}
}
add_action( 'customize_register', 'university_customize_register' );
