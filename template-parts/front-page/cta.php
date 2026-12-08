<?php
/**
 * Call-to-action band with a portrait image; the button opens the lead-form popup.
 *
 * Args:
 * - title  (string) Heading.
 * - text   (string) Optional body text.
 * - button (string) Button label.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_args = wp_parse_args(
	$args,
	array(
		'title'  => '',
		'text'   => __( 'Connect with Aberdeen\'s global network. From Mumbai to Madrid, our alumni are leaders in their fields, ready to support your journey.', 'university' ),
		'button' => __( 'Apply Now', 'university' ),
	)
);
?>
<section class="cta-section" aria-label="<?php echo esc_attr( $university_args['title'] ); ?>">
	<div class="container">
		<div class="cta-card">
			<div class="cta-card__media-wrap">
				<?php university_image( 'student-portrait.png', __( 'Aberdeen student smiling in a historic campus hall', 'university' ), 331, 232, array( 'class' => 'cta-card__img' ) ); ?>
			</div>
			<div class="cta-card__content">
				<h2 class="cta-card__title"><?php echo esc_html( $university_args['title'] ); ?></h2>
				<span class="cta-card__teal-line"></span>
				<p class="cta-card__text"><?php echo esc_html( $university_args['text'] ); ?></p>
				<div class="cta-card__action">
					<button type="button" class="btn btn--gold btn--pill" data-open-lead-form data-track="<?php echo program_track_attr( 'button', 'open-apply-form', 'cta-' . sanitize_title( $university_args['title'] ), 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
						<?php echo esc_html( $university_args['button'] ); ?>
					</button>
				</div>
			</div>
		</div>
	</div>
</section>
