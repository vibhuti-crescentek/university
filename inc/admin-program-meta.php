<?php
/**
 * "Program details" meta box: a React app (src/admin/) that edits the program meta,
 * and the nonce- and capability-checked save handler.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

const UNIVERSITY_META_NONCE_ACTION = 'university_save_program_meta';
const UNIVERSITY_META_NONCE_FIELD  = 'university_program_meta_nonce';
const UNIVERSITY_META_INPUT        = 'university_program_meta';

/**
 * Largest JSON payload the save handler accepts, in bytes.
 */
const UNIVERSITY_META_MAX_BYTES = 200000;

/**
 * Register the meta box, and remove the core Custom Fields box so the meta is edited in one place only.
 */
function university_add_program_meta_box() {
	add_meta_box(
		'university-program-details',
		__( 'Program details', 'university' ),
		'university_render_program_meta_box',
		'program',
		'normal',
		'high'
	);

	remove_meta_box( 'postcustom', 'program', 'normal' );
}
add_action( 'add_meta_boxes_program', 'university_add_program_meta_box' );

/**
 * Print the mount point for the React app, with the current values as JSON.
 *
 * @param WP_Post $post Program being edited.
 */
function university_render_program_meta_box( $post ) {
	$meta     = university_get_program_meta( $post->ID );
	$sections = array();

	foreach ( $meta['content_sections'] as $section ) {
		$image_id   = (int) $section['image'];
		$sections[] = array(
			'title'       => $section['title'],
			'description' => $section['description'],
			'image'       => $image_id,
			'imageUrl'    => $image_id ? (string) wp_get_attachment_image_url( $image_id, 'medium' ) : '',
			'imageAlt'    => $image_id ? (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '',
		);
	}

	$initial = array(
		'academicYear' => $meta['academic_year'],
		'duration'     => $meta['duration'],
		'sections'     => $sections,
		'maxSections'  => UNIVERSITY_MAX_SECTIONS,
		'inputName'    => UNIVERSITY_META_INPUT,
		'errors'       => university_take_meta_errors( $post->ID ),
	);

	wp_nonce_field( UNIVERSITY_META_NONCE_ACTION, UNIVERSITY_META_NONCE_FIELD );
	?>
	<div id="university-program-meta-root" data-initial="<?php echo esc_attr( wp_json_encode( $initial ) ); ?>">
		<p class="upm-loading"><?php esc_html_e( 'Loading program details…', 'university' ); ?></p>
	</div>
	<noscript>
		<p><?php esc_html_e( 'JavaScript is required to edit the program details.', 'university' ); ?></p>
	</noscript>
	<?php
}

/**
 * Load the compiled meta box app on the program edit screens only.
 *
 * @param string $hook_suffix Current admin page.
 */
function university_enqueue_program_meta_box( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || 'program' !== $screen->post_type ) {
		return;
	}

	$asset_file = get_theme_file_path( 'build/admin.asset.php' );
	if ( ! file_exists( $asset_file ) ) {
		return; // Not built yet: run `npm run build`.
	}

	$asset = require $asset_file;

	wp_enqueue_media();

	wp_enqueue_script(
		'university-program-meta',
		get_theme_file_uri( 'build/admin.js' ),
		$asset['dependencies'],
		$asset['version'],
		true
	);
	wp_set_script_translations( 'university-program-meta', 'university', get_theme_file_path( 'languages' ) );

	wp_enqueue_style(
		'university-program-meta',
		get_theme_file_uri( 'build/admin.css' ),
		array(),
		$asset['version']
	);
}
add_action( 'admin_enqueue_scripts', 'university_enqueue_program_meta_box' );

/**
 * Save the meta box values.
 *
 * Checks, in order: not an autosave or revision, a valid nonce, the edit_post capability,
 * and a well-formed JSON payload. Invalid values are not saved and are reported on the next load.
 *
 * @param int $post_id Program ID.
 */
function university_save_program_meta_box( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST[ UNIVERSITY_META_NONCE_FIELD ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ UNIVERSITY_META_NONCE_FIELD ] ) ), UNIVERSITY_META_NONCE_ACTION ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// The app writes its state to this field; without it (e.g. JS failed to load) nothing is changed.
	if ( ! isset( $_POST[ UNIVERSITY_META_INPUT ] ) || ! is_string( $_POST[ UNIVERSITY_META_INPUT ] ) ) {
		return;
	}

	$raw = wp_unslash( $_POST[ UNIVERSITY_META_INPUT ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, decoded and sanitized field by field below.

	if ( strlen( $raw ) > UNIVERSITY_META_MAX_BYTES ) {
		university_store_meta_errors( $post_id, array( __( 'The program details were too large to save.', 'university' ) ) );
		return;
	}

	$data = json_decode( $raw, true );

	if ( ! is_array( $data ) ) {
		university_store_meta_errors( $post_id, array( __( 'The program details could not be read and were not saved.', 'university' ) ) );
		return;
	}

	$errors = array();

	$academic_year = university_sanitize_short_text( isset( $data['academicYear'] ) ? $data['academicYear'] : '' );
	if ( '' === $academic_year || university_is_valid_academic_year( $academic_year ) ) {
		update_post_meta( $post_id, 'academic_year', $academic_year );
	} else {
		$errors[] = __( 'Academic year must look like 2025-26. The previous value was kept.', 'university' );
	}

	update_post_meta( $post_id, 'duration', university_sanitize_short_text( isset( $data['duration'] ) ? $data['duration'] : '' ) );

	$sections = isset( $data['sections'] ) && is_array( $data['sections'] ) ? $data['sections'] : array();
	if ( count( $sections ) > UNIVERSITY_MAX_SECTIONS ) {
		/* translators: %d: maximum number of sections. */
		$errors[] = sprintf( __( 'Only the first %d content sections were saved.', 'university' ), UNIVERSITY_MAX_SECTIONS );
	}
	// university_sanitize_content_sections() keeps only title, description and image, and drops empty rows.
	update_post_meta( $post_id, 'content_sections', university_sanitize_content_sections( $sections ) );

	if ( $errors ) {
		university_store_meta_errors( $post_id, $errors );
	}
}
add_action( 'save_post_program', 'university_save_program_meta_box' );

/**
 * Keep save errors for the current user until the meta box is next shown.
 *
 * @param int      $post_id Program ID.
 * @param string[] $errors  Messages.
 */
function university_store_meta_errors( $post_id, $errors ) {
	set_transient( 'university_meta_errors_' . get_current_user_id() . '_' . $post_id, $errors, 5 * MINUTE_IN_SECONDS );
}

/**
 * Read and clear stored save errors.
 *
 * @param int $post_id Program ID.
 * @return string[]
 */
function university_take_meta_errors( $post_id ) {
	$key    = 'university_meta_errors_' . get_current_user_id() . '_' . $post_id;
	$errors = get_transient( $key );

	if ( false === $errors ) {
		return array();
	}

	delete_transient( $key );
	return array_values( array_map( 'strval', (array) $errors ) );
}
