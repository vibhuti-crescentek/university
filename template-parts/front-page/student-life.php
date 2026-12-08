<?php
/**
 * Home: "Students Life at Aberdeen" cards.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_cards = array(
	array( 'stat-tower.png', __( 'Historic campus tower framed by greenery', 'university' ) ),
	array( 'why-choose.png', __( 'Students collaborating in a modern computer lab', 'university' ) ),
	array( 'student-portrait.png', __( 'Student smiling in the university chapel', 'university' ) ),
	array( 'programme-pg.png', __( 'Faculty and students discussing academic research', 'university' ) ),
);
?>
<section class="section section--white" id="student-life" aria-labelledby="life-heading">
	<div class="container">
		<header class="section-heading text-center">
			<h2 class="section-title" id="life-heading"><?php esc_html_e( 'Students Life at Aberdeen', 'university' ); ?></h2>
			<span class="heading-gold-line"></span>
			<p class="section-subtitle"><?php esc_html_e( 'Discover a campus that blends Scottish heritage with Indian innovation. A global education awaits!', 'university' ); ?></p>
		</header>

		<div class="cards-grid cards-grid--2col">
			<?php foreach ( $university_cards as $university_card ) : ?>
				<article class="navy-card">
					<div class="navy-card__media">
						<?php university_image( $university_card[0], $university_card[1], 584, 311, array( 'class' => 'navy-card__img' ) ); ?>
					</div>
					<div class="navy-card__body">
						<h3 class="navy-card__title"><?php esc_html_e( 'Global Scholars Program', 'university' ); ?></h3>
						<span class="gold-underline underline-block"></span>
						<p class="navy-card__text"><?php esc_html_e( 'The Global Scholars Program supports students through financial aid, mentorship, and a global alumni network.', 'university' ); ?></p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="student-life-cta text-center">
			<a href="<?php echo esc_url( home_url( '/#student-life' ) ); ?>" class="btn btn--gold btn--pill" data-track="<?php echo program_track_attr( 'link', 'see-more', 'student-life', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php esc_html_e( 'See More', 'university' ); ?></a>
		</div>
	</div>
</section>
