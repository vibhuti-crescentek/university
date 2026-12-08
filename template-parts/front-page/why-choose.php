<?php
/**
 * Home: "Why Choose Aberdeen" card grid.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_alts = array(
	__( 'Students collaborating at a computer terminal', 'university' ),
	__( 'Students in a finance and trading laboratory', 'university' ),
	__( 'Collaborative learning environment', 'university' ),
	__( 'Academic laboratory and teamwork', 'university' ),
	__( 'Finance and data analytics workspace', 'university' ),
	__( 'Global university seminar and study session', 'university' ),
);
?>
<section class="section section--light" id="why-aberdeen" aria-labelledby="why-heading">
	<div class="container">
		<header class="section-heading text-center">
			<h2 class="section-title" id="why-heading"><?php esc_html_e( 'Why Choose Aberdeen', 'university' ); ?></h2>
			<span class="heading-gold-line underline-block"></span>
			<p class="section-subtitle"><?php esc_html_e( 'Discover a campus that blends Scottish heritage with Indian innovation. A global education awaits!', 'university' ); ?></p>
		</header>

		<div class="cards-grid cards-grid--3col">
			<?php foreach ( $university_alts as $university_alt ) : ?>
				<article class="cream-card">
					<div class="cream-card__media">
						<?php university_image( 'why-choose.png', $university_alt, 584, 311, array( 'class' => 'cream-card__img' ) ); ?>
					</div>
					<div class="cream-card__body">
						<h3 class="cream-card__title"><?php esc_html_e( 'UK Degree in India', 'university' ); ?></h3>
						<span class="gold-underline"></span>
						<p class="cream-card__text"><?php esc_html_e( 'Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry\'s standard.', 'university' ); ?></p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
