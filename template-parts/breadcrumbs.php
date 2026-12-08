<?php
/**
 * Breadcrumb trail.
 *
 * Args:
 * - items (array[]) Each [ 'label' => string, 'url' => string ]. The last item is the current page;
 *   its url is ignored.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_items = isset( $args['items'] ) ? (array) $args['items'] : array();
$university_last  = count( $university_items ) - 1;

if ( $university_last < 1 ) {
	return;
}
?>
<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'university' ); ?>">
	<ol class="breadcrumbs__list">
		<?php foreach ( $university_items as $university_i => $university_item ) : ?>
			<li class="breadcrumbs__item">
				<?php if ( $university_i < $university_last && ! empty( $university_item['url'] ) ) : ?>
					<a
						class="breadcrumbs__link"
						href="<?php echo esc_url( $university_item['url'] ); ?>"
						data-track="<?php echo program_track_attr( 'link', 'breadcrumb-' . $university_item['label'], 'breadcrumbs', 'componentBreadcrumb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
					><?php echo esc_html( $university_item['label'] ); ?></a>
				<?php else : ?>
					<span class="breadcrumbs__current" aria-current="page"><?php echo esc_html( $university_item['label'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
