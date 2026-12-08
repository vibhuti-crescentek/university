<?php
/**
 * Reusable program card: image, title, academic year and duration only.
 *
 * Print it with university_program_card( $post_id, $args ) rather than calling this part directly.
 *
 * Args:
 * - post_id       (int) Program ID.
 * - heading_level (int) 2–6, default 3.
 * - section       (string) Section name used for click tracking.
 *
 * The whole card is clickable through the title link (stretched with CSS), so there is
 * a single link per card for keyboard and screen-reader users.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_id    = (int) $args['post_id'];
$university_level = min( 6, max( 2, (int) $args['heading_level'] ) );
$university_meta  = university_get_program_meta( $university_id );
$university_title = get_the_title( $university_id );
$university_thumb = get_post_thumbnail_id( $university_id );
?>
<article class="program-card">
	<div class="program-card__media">
		<?php
		if ( $university_thumb ) {
			// Featured images are shared stock photos, so the program name is the most useful alt text.
			echo wp_get_attachment_image(
				$university_thumb,
				'medium_large',
				false,
				array(
					'class'   => 'program-card__img',
					'alt'     => wp_strip_all_tags( $university_title ),
					'loading' => 'lazy',
					'sizes'   => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 380px',
				)
			);
		} else {
			echo '<div class="program-card__placeholder" aria-hidden="true"></div>';
		}
		?>
	</div>

	<div class="program-card__body">
		<?php
		printf(
			'<h%1$d class="program-card__title"><a class="program-card__link" href="%2$s" data-track="%4$s">%3$s</a></h%1$d>',
			(int) $university_level,
			esc_url( get_permalink( $university_id ) ),
			esc_html( $university_title ),
			program_track_attr( 'link', get_post_field( 'post_name', $university_id ), $args['section'], 'componentCard' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
		);
		?>
		<span class="gold-underline"></span>

		<?php if ( $university_meta['academic_year'] || $university_meta['duration'] ) : ?>
			<dl class="program-card__meta">
				<?php if ( $university_meta['academic_year'] ) : ?>
					<div class="program-card__meta-item">
						<dt><?php esc_html_e( 'Academic year', 'university' ); ?></dt>
						<dd><?php echo esc_html( $university_meta['academic_year'] ); ?></dd>
					</div>
				<?php endif; ?>
				<?php if ( $university_meta['duration'] ) : ?>
					<div class="program-card__meta-item">
						<dt><?php esc_html_e( 'Duration', 'university' ); ?></dt>
						<dd><?php echo esc_html( $university_meta['duration'] ); ?></dd>
					</div>
				<?php endif; ?>
			</dl>
		<?php endif; ?>
	</div>
</article>
