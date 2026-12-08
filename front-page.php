<?php
/**
 * Home page, built from the sections of the Figma design.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/front-page/hero' );
get_template_part( 'template-parts/front-page/why-choose' );
get_template_part( 'template-parts/front-page/discover' );
get_template_part( 'template-parts/front-page/programmes' );

get_template_part(
	'template-parts/front-page/split',
	null,
	array(
		'id'      => 'careers',
		'title'   => __( 'Careers and Employability', 'university' ),
		'image'   => 'careers-students.png',
		'alt'     => __( 'Students with coffee cups smiling outside a historic campus building', 'university' ),
		'variant' => 'careers',
	)
);

get_template_part(
	'template-parts/front-page/cta',
	null,
	array(
		'title'  => __( 'Ready to Move Forward?', 'university' ),
		'button' => __( 'Enquire Now', 'university' ),
	)
);

get_template_part( 'template-parts/front-page/student-life' );

get_template_part(
	'template-parts/front-page/split',
	null,
	array(
		'id'      => 'alumni',
		'title'   => __( 'Discover Our Alumni', 'university' ),
		'image'   => 'alumni-graduates.png',
		'alt'     => __( 'Graduating students in black caps and gowns celebrating with faculty', 'university' ),
		'variant' => 'alumni',
	)
);

get_template_part( 'template-parts/front-page/news' );

get_template_part(
	'template-parts/front-page/cta',
	null,
	array(
		'title'  => __( 'Feeling Inspired?', 'university' ),
		'button' => __( 'Apply Now', 'university' ),
	)
);

get_footer();
