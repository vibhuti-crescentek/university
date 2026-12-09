<?php
/**
 * Unit tests for the tracking helper, payload validation, the log writer, log cleanup and the
 * duration helper used by the JSON-LD.
 *
 * Run with WP-CLI from the theme folder (no PHPUnit needed):
 *
 *     npm run test:php
 *     # same as: wp eval-file tests/php/tracking-test.php --path=../../..
 *
 * Log tests write to a temporary folder (through the university_track_log_path filter), never
 * to the real log. Exits with status 1 when a test fails.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_test_failures = 0;
$university_test_count    = 0;

/**
 * Record one assertion.
 *
 * @param string $name      Test name.
 * @param bool   $condition Whether it passed.
 * @param mixed  $actual    Value shown on failure.
 */
$university_assert = static function ( $name, $condition, $actual = null ) use ( &$university_test_failures, &$university_test_count ) {
	++$university_test_count;

	if ( $condition ) {
		WP_CLI::log( "  ok   {$name}" );
		return;
	}

	++$university_test_failures;
	WP_CLI::log( "  FAIL {$name}: " . wp_json_encode( $actual ) );
};

$university_valid = array(
	'type'         => 'click',
	'event'        => 'link',
	'link'         => array( 'label' => 'apply-now' ),
	'content_data' => array(
		'sectionName' => 'programme-overview',
		'uiComponent' => 'componentLink',
	),
);

WP_CLI::log( 'program_track_attr()' );

$university_attr = program_track_attr( 'link', 'apply-now', 'programme-overview', 'componentLink' );
$university_assert( 'returns the brief\'s payload', json_decode( html_entity_decode( $university_attr, ENT_QUOTES ), true ) === $university_valid, $university_attr );
$university_assert( 'is escaped for an attribute (no raw quotes)', false === strpos( $university_attr, '"' ), $university_attr );

$university_button = json_decode( html_entity_decode( program_track_attr( 'button', 'open-enquiry-form', 'programme-overview', 'componentButton' ), ENT_QUOTES ), true );
$university_assert( 'button event keys the label under "button"', 'button' === $university_button['event'] && 'open-enquiry-form' === $university_button['button']['label'] && ! isset( $university_button['link'] ), $university_button );

$university_messy = json_decode( html_entity_decode( program_track_attr( 'link', 'Apply Now!', 'programme overview', 'component<Link>"' ), ENT_QUOTES ), true );
$university_assert( 'normalises the label to a slug', 'apply-now' === $university_messy['link']['label'], $university_messy );
$university_assert( 'strips unsafe characters from names', 'programmeoverview' === $university_messy['content_data']['sectionName'] && 'componentLink' === $university_messy['content_data']['uiComponent'], $university_messy );

$university_unknown = json_decode( html_entity_decode( program_track_attr( 'hover', 'x', 's', 'c' ), ENT_QUOTES ), true );
$university_assert( 'falls back to "link" for an unknown event', 'link' === $university_unknown['event'], $university_unknown );

WP_CLI::log( 'university_validate_track_payload()' );

$university_assert( 'accepts a valid payload', university_validate_track_payload( $university_valid ) === $university_valid );

$university_extra                       = $university_valid;
$university_extra['email']              = 'someone@example.com';
$university_extra['link']['x']          = 1;
$university_extra['content_data']['ip'] = '1.2.3.4';
$university_extra['button']             = array( 'label' => 'other' );
$university_assert( 'drops unknown keys', university_validate_track_payload( $university_extra ) === $university_valid, university_validate_track_payload( $university_extra ) );

$university_invalid = array(
	'not an object'            => 'click',
	'type is not click'        => array_merge( $university_valid, array( 'type' => 'view' ) ),
	'event not allowed'        => array_merge( $university_valid, array( 'event' => 'submit' ) ),
	'label under wrong key'    => array_merge( $university_valid, array( 'event' => 'button' ) ),
	'label not a slug'         => array_merge( $university_valid, array( 'link' => array( 'label' => 'Apply Now' ) ) ),
	'label with markup'        => array_merge( $university_valid, array( 'link' => array( 'label' => '<script>' ) ) ),
	'label too long'           => array_merge( $university_valid, array( 'link' => array( 'label' => str_repeat( 'a', 65 ) ) ) ),
	'label not a string'       => array_merge( $university_valid, array( 'link' => array( 'label' => array( 'a' ) ) ) ),
	'content_data missing'     => array_diff_key( $university_valid, array( 'content_data' => true ) ),
	'sectionName not a string' => array_merge(
		$university_valid,
		array(
			'content_data' => array(
				'sectionName' => 5,
				'uiComponent' => 'c',
			),
		)
	),
	'uiComponent empty'        => array_merge(
		$university_valid,
		array(
			'content_data' => array(
				'sectionName' => 's',
				'uiComponent' => '<>',
			),
		)
	),
);

foreach ( $university_invalid as $university_name => $university_payload ) {
	$university_result = university_validate_track_payload( $university_payload );
	$university_assert( "rejects: {$university_name} (400)", is_wp_error( $university_result ) && 400 === $university_result->get_error_data()['status'], $university_result );
}

WP_CLI::log( 'Log writer and cleanup' );

$university_dir = trailingslashit( get_temp_dir() ) . 'university-track-test-' . wp_generate_password( 8, false );
$university_now = strtotime( '2026-10-01 10:15:30 UTC' );

$university_path_filter = static function ( $path, $time ) use ( $university_dir ) {
	return $university_dir . '/data-track-' . gmdate( 'Y-m-d', $time ) . '.log';
};
add_filter( 'university_track_log_path', $university_path_filter, 10, 2 );

$university_assert( 'path is filterable and daily', university_track_log_path( $university_now ) === $university_dir . '/data-track-2026-10-01.log', university_track_log_path( $university_now ) );

$university_written = university_track_log( $university_valid, '/programmes/undergraduate' );
$university_file    = university_track_log_path();
$university_lines   = file_exists( $university_file ) ? file( $university_file, FILE_IGNORE_NEW_LINES ) : array();
$university_line    = $university_lines ? json_decode( $university_lines[0], true ) : null;

$university_assert( 'writes one JSON line', true === $university_written && 1 === count( $university_lines ), $university_lines );
$university_assert( 'line has timestamp, page_url and payload only', is_array( $university_line ) && array( 'timestamp', 'page_url', 'payload' ) === array_keys( $university_line ) && $university_valid === $university_line['payload'], $university_line );
$university_assert( 'timestamp is ISO 8601 UTC', is_array( $university_line ) && (bool) preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', $university_line['timestamp'] ), $university_line );
$university_assert( 'creates index.php and a deny rule', file_exists( $university_dir . '/index.php' ) && file_exists( $university_dir . '/.htaccess' ) );

university_track_log( $university_valid, '/' );
$university_assert( 'appends instead of overwriting', 2 === count( file( $university_file ) ) );

$university_cap = static function () {
	return 1; // Smaller than the file written above, so the file counts as full.
};
add_filter( 'university_track_log_max_bytes', $university_cap );
$university_full = university_track_log( $university_valid, '/' );
remove_filter( 'university_track_log_max_bytes', $university_cap );
$university_assert( 'full daily file refuses events with a 507 WP_Error', is_wp_error( $university_full ) && 507 === $university_full->get_error_data()['status'], $university_full );
$university_assert( 'full daily file is left unchanged', 2 === count( file( $university_file ) ) );

foreach ( array( '2026-08-01', '2026-08-31', '2026-09-01', '2026-09-30' ) as $university_day ) {
	file_put_contents( "{$university_dir}/data-track-{$university_day}.log", "{}\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
}
file_put_contents( "{$university_dir}/notes.txt", 'keep' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

$university_deleted = university_cleanup_track_logs( $university_now );
sort( $university_deleted );
$university_assert( 'cleanup deletes files older than 30 days only', array( 'data-track-2026-08-01.log', 'data-track-2026-08-31.log' ) === $university_deleted, $university_deleted );
$university_assert( 'cleanup keeps other files', file_exists( "{$university_dir}/notes.txt" ) && file_exists( "{$university_dir}/data-track-2026-09-01.log" ) );

remove_filter( 'university_track_log_path', $university_path_filter, 10 );

// A folder cannot be created inside a regular file, on any OS.
$university_blocker = wp_tempnam( 'university-track-test' );
$university_blocked = static function () use ( $university_blocker ) {
	return $university_blocker . '/logs/x.log';
};
add_filter( 'university_track_log_path', $university_blocked );
$university_failed = @university_track_log( $university_valid, '/' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- mkdir warning expected.
remove_filter( 'university_track_log_path', $university_blocked );
wp_delete_file( $university_blocker );
$university_assert( 'unwritable path returns a 500 WP_Error', is_wp_error( $university_failed ) && 500 === $university_failed->get_error_data()['status'], $university_failed );

foreach ( array_diff( (array) scandir( $university_dir ), array( '.', '..' ) ) as $university_leftover ) {
	wp_delete_file( $university_dir . '/' . $university_leftover );
}
@rmdir( $university_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir

WP_CLI::log( 'university_iso8601_duration()' );

$university_durations = array(
	'3 Years'   => 'P3Y',
	'1 Year'    => 'P1Y',
	'18 months' => 'P18M',
	'1.5 years' => 'P18M',
	'12 weeks'  => 'P12W',
	'TBC'       => '',
);
foreach ( $university_durations as $university_in => $university_out ) {
	$university_assert( "{$university_in} => " . ( $university_out ? $university_out : '(empty)' ), university_iso8601_duration( $university_in ) === $university_out, university_iso8601_duration( $university_in ) );
}

if ( $university_test_failures ) {
	WP_CLI::error( "{$university_test_failures} of {$university_test_count} assertions failed." );
}

WP_CLI::success( "{$university_test_count} assertions passed." );
