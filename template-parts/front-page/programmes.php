<?php
/**
 * Home: "Our Programmes" cards (Undergraduate / Postgraduate).
 *
 * The links point at the programme-type archives (/programmes/undergraduate/ etc.).
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_programmes = array(
	array(
		'title' => __( 'Undergraduate Programmes', 'university' ),
		'image' => 'programme-ug.png',
		'alt'   => __( 'Hands typing on a laptop with AI graphics', 'university' ),
		'url'   => university_program_type_url( 'undergraduate' ),
	),
	array(
		'title' => __( 'Postgraduate Programmes', 'university' ),
		'image' => 'programme-pg.png',
		'alt'   => __( 'Businesswoman and professor presenting in a seminar', 'university' ),
		'url'   => university_program_type_url( 'postgraduate' ),
	),
);
?>
<section class="section section--navy" id="programmes" aria-labelledby="programmes-heading">
	<div class="container">
		<header class="section-heading text-center">
			<h2 class="section-title text-gold" id="programmes-heading"><?php esc_html_e( 'Our Programmes', 'university' ); ?></h2>
			<span class="heading-gold-line underline-block"></span>
		</header>

		<div class="cards-grid cards-grid--2col">
			<?php foreach ( $university_programmes as $university_programme ) : ?>
				<article class="programme-card">
					<div class="programme-card__media">
						<?php university_image( $university_programme['image'], $university_programme['alt'], 616, 343, array( 'class' => 'programme-card__img' ) ); ?>
					</div>
					<div class="programme-card__body">
						<h3 class="programme-card__title"><?php echo esc_html( $university_programme['title'] ); ?></h3>
						<span class="gold-underline underline-block"></span>
						<p class="programme-card__desc"><?php esc_html_e( 'Lorem Ipsum dolor sit amet, consectetur adipiscing elit. Vestibulum ante tortor.', 'university' ); ?></p>
						<div class="programme-card__footer">
							<a href="<?php echo esc_url( $university_programme['url'] ); ?>" class="programme-card__link" data-track="<?php echo program_track_attr( 'link', $university_programme['title'], 'home-programmes', 'componentCard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
								<?php esc_html_e( 'See More', 'university' ); ?>
								<span class="screen-reader-text"><?php echo esc_html( $university_programme['title'] ); ?></span>
								<span aria-hidden="true">&rarr;</span>
							</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
