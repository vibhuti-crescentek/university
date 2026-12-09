<?php
/**
 * Theme bootstrap: loads every feature file from inc/.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_includes = array(
	'inc/template-functions.php',
	'inc/class-university-flat-links-walker.php',
	'inc/setup.php',
	'inc/customizer.php',
	'inc/enqueue.php',
	'inc/cpt-program.php',
	'inc/rewrites.php',
	'inc/meta-program.php',
	'inc/admin-program-meta.php',
	'inc/cache.php',
	'inc/programmes.php',
	'inc/rest-listing.php',
	'inc/schema.php',
	'inc/tracking.php',
	'inc/logger.php',
	'inc/rest-tracking.php',
	'inc/class-university-demo-importer.php',
	'inc/class-university-seed-programs-command.php',
	'inc/admin-demo-import.php',
);

foreach ( $university_includes as $university_file ) {
	require_once get_theme_file_path( $university_file );
}

unset( $university_includes, $university_file );
