<?php
/**
 * Appearance → Import Demo Data: one-click import and removal of the sample programs,
 * plus a notice after the theme is activated.
 *
 * The work is done by University_Demo_Importer. Every action needs the manage_options
 * capability and a valid nonce, and runs through admin-post.php with a redirect back
 * (post/redirect/get), so reloading the page never repeats an import.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

const UNIVERSITY_DEMO_PAGE           = 'university-demo-import';
const UNIVERSITY_DEMO_CAPABILITY     = 'manage_options';
const UNIVERSITY_DEMO_IMPORT_ACTION  = 'university_demo_import';
const UNIVERSITY_DEMO_REMOVE_ACTION  = 'university_demo_remove';
const UNIVERSITY_DEMO_DISMISS_ACTION = 'university_demo_dismiss';
const UNIVERSITY_DEMO_NOTICE_OPTION  = 'university_demo_notice';

/**
 * Add the screen under Appearance.
 */
function university_demo_add_page() {
	add_theme_page(
		__( 'Import Demo Data', 'university' ),
		__( 'Import Demo Data', 'university' ),
		UNIVERSITY_DEMO_CAPABILITY,
		UNIVERSITY_DEMO_PAGE,
		'university_demo_render_page'
	);
}
add_action( 'admin_menu', 'university_demo_add_page' );

/**
 * URL of the importer screen.
 *
 * @param array $args Extra query arguments.
 * @return string
 */
function university_demo_page_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => UNIVERSITY_DEMO_PAGE ), $args ), admin_url( 'themes.php' ) );
}

/**
 * Load the screen's styles and script on that screen only.
 *
 * @param string $hook_suffix Current admin page.
 */
function university_demo_enqueue( $hook_suffix ) {
	if ( 'appearance_page_' . UNIVERSITY_DEMO_PAGE !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'university-demo-import',
		university_asset_uri( 'css/admin-demo-import.css' ),
		array(),
		university_asset_version( 'css/admin-demo-import.css' )
	);

	wp_enqueue_script(
		'university-demo-import',
		university_asset_uri( 'js/admin-demo-import.js' ),
		array(),
		university_asset_version( 'js/admin-demo-import.js' ),
		array( 'in_footer' => true )
	);
}
add_action( 'admin_enqueue_scripts', 'university_demo_enqueue' );

/**
 * Stop the request unless the current user may run the importer and the nonce is valid.
 *
 * @param string $action Nonce action.
 */
function university_demo_verify_request( $action ) {
	if ( ! current_user_can( UNIVERSITY_DEMO_CAPABILITY ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to import demo data.', 'university' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( $action );
}

/**
 * Keep the result of an action for the next page load (post/redirect/get), then redirect.
 *
 * @param array $result Result to show: status (success|error), message, details.
 */
function university_demo_finish( $result ) {
	set_transient( 'university_demo_result_' . get_current_user_id(), $result, 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( university_demo_page_url() );
	exit;
}

/**
 * Handle the Import demo data form.
 */
function university_demo_handle_import() {
	university_demo_verify_request( UNIVERSITY_DEMO_IMPORT_ACTION );

	$overwrite = ! empty( $_POST['university_demo_overwrite'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in university_demo_verify_request().

	// Adding 12 images and their resized copies can take longer than the default limit.
	wp_raise_memory_limit( 'image' );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Runs once, on an admin's request.
	}

	$importer = new University_Demo_Importer();
	$result   = $importer->import( $overwrite );

	if ( is_wp_error( $result ) ) {
		university_demo_finish(
			array(
				'status'  => 'error',
				/* translators: %s: error message. */
				'message' => sprintf( __( 'The import stopped: %s Anything already imported was kept; run the import again to finish.', 'university' ), $result->get_error_message() ),
				'details' => $importer->messages(),
			)
		);
	}

	delete_option( UNIVERSITY_DEMO_NOTICE_OPTION );

	university_demo_finish(
		array(
			'status'  => 'success',
			'message' => sprintf(
				/* translators: 1: programs created, 2: programs updated, 3: programs skipped, 4: images added. */
				__( 'Demo data imported: %1$d programs created, %2$d updated, %3$d skipped, %4$d images added.', 'university' ),
				$result['created'],
				$result['updated'],
				$result['skipped'],
				$result['images']
			),
			'details' => $importer->messages(),
		)
	);
}
add_action( 'admin_post_' . UNIVERSITY_DEMO_IMPORT_ACTION, 'university_demo_handle_import' );

/**
 * Handle the Remove demo data form.
 */
function university_demo_handle_remove() {
	university_demo_verify_request( UNIVERSITY_DEMO_REMOVE_ACTION );

	$delete_images = ! empty( $_POST['university_demo_delete_images'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in university_demo_verify_request().

	$removed = ( new University_Demo_Importer() )->remove( $delete_images );

	university_demo_finish(
		array(
			'status'  => 'success',
			'message' => sprintf(
				/* translators: 1: programs deleted, 2: images deleted. */
				__( 'Demo data removed: %1$d programs and %2$d images deleted.', 'university' ),
				$removed['programs'],
				$removed['images']
			),
			'details' => array(),
		)
	);
}
add_action( 'admin_post_' . UNIVERSITY_DEMO_REMOVE_ACTION, 'university_demo_handle_remove' );

/**
 * Show the "Import demo data" notice once the theme has been activated.
 */
function university_demo_on_theme_switch() {
	update_option( UNIVERSITY_DEMO_NOTICE_OPTION, 1, false );
}
add_action( 'after_switch_theme', 'university_demo_on_theme_switch' );

/**
 * Handle the notice's Dismiss link.
 */
function university_demo_handle_dismiss() {
	university_demo_verify_request( UNIVERSITY_DEMO_DISMISS_ACTION );
	delete_option( UNIVERSITY_DEMO_NOTICE_OPTION );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}
add_action( 'admin_post_' . UNIVERSITY_DEMO_DISMISS_ACTION, 'university_demo_handle_dismiss' );

/**
 * The notice after activation, while the site has no programs yet.
 */
function university_demo_admin_notice() {
	if ( ! get_option( UNIVERSITY_DEMO_NOTICE_OPTION ) || ! current_user_can( UNIVERSITY_DEMO_CAPABILITY ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( $screen && 'appearance_page_' . UNIVERSITY_DEMO_PAGE === $screen->id ) {
		return;
	}

	// A site that already has programs doesn't need the reminder.
	$counts = wp_count_posts( 'program' );
	if ( array_sum( array_map( 'intval', (array) $counts ) ) > 0 ) {
		delete_option( UNIVERSITY_DEMO_NOTICE_OPTION );
		return;
	}

	$dismiss_url = wp_nonce_url( admin_url( 'admin-post.php?action=' . UNIVERSITY_DEMO_DISMISS_ACTION ), UNIVERSITY_DEMO_DISMISS_ACTION );
	?>
	<div class="notice notice-info">
		<p>
			<strong><?php esc_html_e( 'University theme is active.', 'university' ); ?></strong>
			<?php esc_html_e( 'Import the demo content to fill the site with 10 sample programs, their images and program types.', 'university' ); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( university_demo_page_url() ); ?>"><?php esc_html_e( 'Import demo data', 'university' ); ?></a>
			<a class="button-link" href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'university' ); ?></a>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'university_demo_admin_notice' );

/**
 * Render the importer screen.
 */
function university_demo_render_page() {
	if ( ! current_user_can( UNIVERSITY_DEMO_CAPABILITY ) ) {
		return;
	}

	$importer = new University_Demo_Importer();
	$status   = $importer->status();

	$result_key = 'university_demo_result_' . get_current_user_id();
	$result     = get_transient( $result_key );
	delete_transient( $result_key );

	if ( 0 === $status['programs'] ) {
		$state       = 'empty';
		$state_label = __( 'Not imported', 'university' );
	} elseif ( $status['programs'] < $status['total'] || $status['images'] < $status['total_images'] ) {
		$state       = 'partial';
		$state_label = __( 'Partly imported', 'university' );
	} else {
		$state       = 'done';
		$state_label = __( 'Imported', 'university' );
	}

	$type_names = array_values( university_default_program_types() );
	?>
	<div class="wrap udi">
		<h1 class="udi__title"><?php esc_html_e( 'Import Demo Data', 'university' ); ?></h1>
		<p class="udi__intro"><?php esc_html_e( 'Fill the site with the sample programs from the design in one click. Everything comes from the theme itself, so nothing is downloaded and it works on any host.', 'university' ); ?></p>
		<hr class="wp-header-end">

		<?php if ( is_array( $result ) && ! empty( $result['message'] ) ) : ?>
			<div class="udi-alert udi-alert--<?php echo 'error' === $result['status'] ? 'error' : 'success'; ?>" role="<?php echo 'error' === $result['status'] ? 'alert' : 'status'; ?>">
				<p class="udi-alert__message"><?php echo esc_html( $result['message'] ); ?></p>
				<?php if ( 'success' === $result['status'] && $status['programs'] > 0 ) : ?>
					<p class="udi-alert__links">
						<a href="<?php echo esc_url( get_post_type_archive_link( 'program' ) ); ?>"><?php esc_html_e( 'View programmes', 'university' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=program' ) ); ?>"><?php esc_html_e( 'Edit programs', 'university' ); ?></a>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $result['details'] ) ) : ?>
					<details class="udi-alert__details">
						<summary><?php esc_html_e( 'Show details', 'university' ); ?></summary>
						<ul>
							<?php foreach ( $result['details'] as $line ) : ?>
								<li><?php echo esc_html( $line ); ?></li>
							<?php endforeach; ?>
						</ul>
					</details>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="udi__grid">
			<section class="udi-card" aria-labelledby="udi-contents-title">
				<div class="udi-card__header">
					<h2 class="udi-card__title" id="udi-contents-title"><?php esc_html_e( 'What gets imported', 'university' ); ?></h2>
					<span class="udi-badge udi-badge--<?php echo esc_attr( $state ); ?>"><?php echo esc_html( $state_label ); ?></span>
				</div>

				<dl class="udi-stats">
					<div class="udi-stat">
						<dt><?php esc_html_e( 'Programs', 'university' ); ?></dt>
						<dd>
							<?php
							/* translators: 1: demo programs on the site, 2: demo programs in total. */
							echo esc_html( sprintf( __( '%1$d of %2$d', 'university' ), $status['programs'], $status['total'] ) );
							?>
						</dd>
					</div>
					<div class="udi-stat">
						<dt><?php esc_html_e( 'Images', 'university' ); ?></dt>
						<dd>
							<?php
							/* translators: 1: demo images on the site, 2: demo images in total. */
							echo esc_html( sprintf( __( '%1$d of %2$d', 'university' ), $status['images'], $status['total_images'] ) );
							?>
						</dd>
					</div>
					<div class="udi-stat">
						<dt><?php esc_html_e( 'Program types', 'university' ); ?></dt>
						<dd><?php echo esc_html( implode( ', ', $type_names ) ); ?></dd>
					</div>
				</dl>

				<ul class="udi-list">
					<li><?php esc_html_e( '10 programs: 5 Undergraduate and 5 Postgraduate, published.', 'university' ); ?></li>
					<li><?php esc_html_e( 'Each with a featured image, description, academic year, duration and 3 content sections.', 'university' ); ?></li>
					<li><?php esc_html_e( 'The Undergraduate and Postgraduate program types, created if missing.', 'university' ); ?></li>
					<li><?php esc_html_e( 'The images are added to the Media Library from the theme\'s own files.', 'university' ); ?></li>
				</ul>

				<ul class="udi-thumbs" aria-label="<?php esc_attr_e( 'Demo images', 'university' ); ?>">
					<?php foreach ( $importer->image_files() as $file ) : ?>
						<li><img src="<?php echo esc_url( university_asset_uri( 'images/' . $file ) ); ?>" alt="" width="96" height="64" loading="lazy" decoding="async"></li>
					<?php endforeach; ?>
				</ul>
			</section>

			<div class="udi__actions">
				<section class="udi-card" aria-labelledby="udi-import-title">
					<h2 class="udi-card__title" id="udi-import-title"><?php esc_html_e( 'Import', 'university' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="udi-form" data-udi-busy="<?php esc_attr_e( 'Importing… this can take up to a minute.', 'university' ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( UNIVERSITY_DEMO_IMPORT_ACTION ); ?>">
						<?php wp_nonce_field( UNIVERSITY_DEMO_IMPORT_ACTION ); ?>

						<label class="udi-check">
							<input type="checkbox" name="university_demo_overwrite" value="1">
							<span>
								<strong><?php esc_html_e( 'Replace programs that already exist', 'university' ); ?></strong>
								<small><?php esc_html_e( 'Programs with the same address are reset to the demo content. Leave this off to keep your changes and only add what is missing.', 'university' ); ?></small>
							</span>
						</label>

						<button type="submit" class="udi-button udi-button--primary">
							<?php echo 'empty' === $state ? esc_html__( 'Import demo data', 'university' ) : esc_html__( 'Import again', 'university' ); ?>
						</button>
						<p class="udi-form__busy" aria-live="polite"></p>
					</form>
				</section>

				<?php if ( $status['programs'] > 0 || $status['images'] > 0 ) : ?>
					<section class="udi-card udi-card--danger" aria-labelledby="udi-remove-title">
						<h2 class="udi-card__title" id="udi-remove-title"><?php esc_html_e( 'Remove', 'university' ); ?></h2>
						<p class="udi-card__text"><?php esc_html_e( 'Deletes only the programs the importer created. Programs you added yourself are never touched.', 'university' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="udi-form" data-udi-confirm="<?php esc_attr_e( 'Delete the demo programs? This cannot be undone.', 'university' ); ?>" data-udi-busy="<?php esc_attr_e( 'Removing…', 'university' ); ?>">
							<input type="hidden" name="action" value="<?php echo esc_attr( UNIVERSITY_DEMO_REMOVE_ACTION ); ?>">
							<?php wp_nonce_field( UNIVERSITY_DEMO_REMOVE_ACTION ); ?>

							<label class="udi-check">
								<input type="checkbox" name="university_demo_delete_images" value="1">
								<span>
									<strong><?php esc_html_e( 'Also delete the demo images', 'university' ); ?></strong>
									<small><?php esc_html_e( 'Removes them from the Media Library. Pages that use them will lose those images.', 'university' ); ?></small>
								</span>
							</label>

							<button type="submit" class="udi-button udi-button--danger"><?php esc_html_e( 'Remove demo data', 'university' ); ?></button>
							<p class="udi-form__busy" aria-live="polite"></p>
						</form>
					</section>
				<?php endif; ?>

				<p class="udi__cli">
					<?php
					printf(
						/* translators: %s: WP-CLI command. */
						esc_html__( 'Prefer the command line? Run %s.', 'university' ),
						'<code>wp university seed-programs</code>'
					);
					?>
				</p>
			</div>
		</div>
	</div>
	<?php
}
