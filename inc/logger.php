<?php
/**
 * JSON Lines log writer for click events.
 *
 * Default location: wp-content/uploads/logs/data-track-YYYY-MM-DD.log (one file per UTC day).
 * The folder is created on first write with an index.php and a deny rule (.htaccess for
 * Apache; see the README for nginx). Change the location with the university_track_log_path
 * filter, for example to a folder outside the web root.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Full path of the log file for a day.
 *
 * @param int|null $timestamp Unix time; default now.
 * @return string
 */
function university_track_log_path( $timestamp = null ) {
	$timestamp = null === $timestamp ? time() : (int) $timestamp;
	$uploads   = wp_upload_dir( null, false );
	$path      = trailingslashit( $uploads['basedir'] ) . 'logs/data-track-' . gmdate( 'Y-m-d', $timestamp ) . '.log';

	/**
	 * Filters the tracking log file path.
	 *
	 * @param string $path      Absolute file path.
	 * @param int    $timestamp Time of the event.
	 */
	return (string) apply_filters( 'university_track_log_path', $path, $timestamp );
}

/**
 * Create the log folder with an index.php and a deny rule, if missing.
 *
 * @param string $dir Folder.
 * @return bool Whether the folder exists and is writable.
 */
function university_track_prepare_dir( $dir ) {
	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	$guards = array(
		'index.php' => "<?php\n// Silence is golden.\n",
		'.htaccess' => "# Tracking logs are not public.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n",
	);

	foreach ( $guards as $file => $contents ) {
		$path = trailingslashit( $dir ) . $file;
		if ( ! file_exists( $path ) ) {
			file_put_contents( $path, $contents ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Small guard file; WP_Filesystem may need credentials in a REST request.
		}
	}

	return wp_is_writable( $dir );
}

/**
 * Append one event to the daily log as a JSON line.
 *
 * Only the timestamp, the page path and the validated payload are written: no IP address,
 * user agent, email or cookie.
 *
 * @param array  $payload  Validated payload (university_validate_track_payload()).
 * @param string $page_url Page path, e.g. /programmes/undergraduate.
 * @return true|WP_Error
 */
function university_track_log( array $payload, $page_url ) {
	$now  = time();
	$path = university_track_log_path( $now );

	if ( ! university_track_prepare_dir( dirname( $path ) ) ) {
		return new WP_Error( 'university_track_log_unwritable', __( 'The tracking log folder is not writable.', 'university' ), array( 'status' => 500 ) );
	}

	$line = wp_json_encode(
		array(
			'timestamp' => gmdate( 'c', $now ),
			'page_url'  => (string) $page_url,
			'payload'   => $payload,
		),
		JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
	);

	// FILE_APPEND with LOCK_EX: concurrent requests never interleave lines.
	$written = $line ? @file_put_contents( $path, $line . "\n", FILE_APPEND | LOCK_EX ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Failure is reported below; WP_Filesystem has no locked append.

	if ( false === $written ) {
		return new WP_Error( 'university_track_log_failed', __( 'The event could not be written to the log.', 'university' ), array( 'status' => 500 ) );
	}

	return true;
}
