<?php
/**
 * /programmes/: every program, grouped by program type.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/programmes-listing', null, array( 'filter' => 'all' ) );

get_footer();
