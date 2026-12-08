<?php
/**
 * /programmes/{type}/: the programs of one program type, e.g. /programmes/undergraduate/.
 *
 * Uses the same listing as /programmes/ with that type's filter selected.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part( 'template-parts/programmes-listing', null, array( 'filter' => university_current_programme_filter() ) );

get_footer();
