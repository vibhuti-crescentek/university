<?php
/**
 * WP-CLI command that creates the 10 sample programs (5 undergraduate, 5 postgraduate).
 *
 * Usage:
 *   wp university seed-programs                           Create missing sample programs.
 *   wp university seed-programs --force                   Also overwrite existing sample programs.
 *   wp university seed-programs --reset                   Delete the sample programs, then exit.
 *   wp university seed-programs --reset --delete-images   Also delete the sample images.
 *
 * The work is done by University_Demo_Importer, which the Appearance → Import Demo Data
 * screen uses too.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Seeds sample programs for the Programs module.
 */
class University_Seed_Programs_Command {

	/**
	 * Create the sample programs.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Overwrite sample programs that already exist.
	 *
	 * [--reset]
	 * : Delete the sample programs created by the importer and exit.
	 *
	 * [--delete-images]
	 * : With --reset, also delete the sample images from the Media Library.
	 *
	 * ## EXAMPLES
	 *
	 *     wp university seed-programs
	 *     wp university seed-programs --force
	 *     wp university seed-programs --reset --delete-images
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function __invoke( $args, $assoc_args ) {
		$importer = new University_Demo_Importer();

		if ( WP_CLI\Utils\get_flag_value( $assoc_args, 'reset', false ) ) {
			$removed = $importer->remove( (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'delete-images', false ) );
			WP_CLI::success( sprintf( 'Deleted %d sample programs and %d sample images.', $removed['programs'], $removed['images'] ) );
			return;
		}

		$result = $importer->import( (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false ) );

		foreach ( $importer->messages() as $message ) {
			WP_CLI::log( $message );
		}

		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		WP_CLI::success( sprintf( '%d created, %d updated, %d skipped, %d images added.', $result['created'], $result['updated'], $result['skipped'], $result['images'] ) );
	}
}

WP_CLI::add_command( 'university seed-programs', 'University_Seed_Programs_Command' );
