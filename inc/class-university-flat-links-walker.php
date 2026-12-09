<?php
/**
 * Footer menu walker.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Walker that prints menu items as plain <a> tags (no <ul>/<li>), as the footer design uses.
 */
class University_Flat_Links_Walker extends Walker_Nav_Menu {

	/**
	 * Start the element output.
	 *
	 * @param string   $output            Used to append additional content (passed by reference).
	 * @param WP_Post  $data_object       Menu item data object.
	 * @param int      $depth             Depth of menu item.
	 * @param stdClass $args              An object of wp_nav_menu() arguments.
	 * @param int      $current_object_id Optional. ID of the current menu item.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$target = $data_object->target ? ' target="' . esc_attr( $data_object->target ) . '" rel="noopener noreferrer"' : '';

		$output .= sprintf(
			'<a href="%1$s"%2$s%3$s data-track="%5$s">%4$s</a>',
			esc_url( $data_object->url ),
			$target,
			in_array( 'current-menu-item', (array) $data_object->classes, true ) ? ' aria-current="page"' : '',
			esc_html( $data_object->title ),
			program_track_attr( 'link', $data_object->title, isset( $args->track_section ) ? $args->track_section : 'footer', 'componentFooterLink' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
		);
	}

	/**
	 * Ends the element output (nothing to close for a flat link).
	 *
	 * @param string   $output      Used to append additional content (passed by reference).
	 * @param WP_Post  $data_object Menu item data object.
	 * @param int      $depth       Depth of menu item.
	 * @param stdClass $args        An object of wp_nav_menu() arguments.
	 */
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {}
}
