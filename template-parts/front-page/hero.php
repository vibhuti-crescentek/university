<?php
/**
 * Home: hero slider and the three stat cards.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_slides = array(
	array(
		'title' => __( 'Join the University of Aberdeen in India', 'university' ),
		'text'  => __( 'Global challenges are waiting for new ways of thinking. Discover your true north and start creating a more inclusive and sustainable world', 'university' ),
		'alt'   => __( 'Panoramic view of the Mumbai city skyline and waterfront', 'university' ),
	),
	array(
		'title' => __( '500+ Years of Scottish Academic Distinction', 'university' ),
		'text'  => __( 'Experience internationally accredited British degrees in Mumbai taught by globally renowned researchers and industry practitioners', 'university' ),
		'alt'   => __( 'University of Aberdeen Mumbai campus view', 'university' ),
	),
	array(
		'title' => __( 'Empowering Future Innovators & Leaders', 'university' ),
		'text'  => __( 'Access worldwide research partnerships, leadership incubators, and high-impact career pathways across 140 countries', 'university' ),
		'alt'   => __( 'Mumbai skyline at dusk', 'university' ),
	),
);

$university_stats = array(
	array(
		'title' => __( 'Top 20', 'university' ),
		'text'  => __( 'Ranked among the best global universities.', 'university' ),
		'alt'   => __( 'University of Aberdeen historic stone tower framed by greenery', 'university' ),
	),
	array(
		'title' => __( 'Top 10', 'university' ),
		'text'  => __( 'Globally for graduate employability.', 'university' ),
		'alt'   => __( 'University of Aberdeen collegiate architecture and campus grounds', 'university' ),
	),
	array(
		'title' => __( '95%', 'university' ),
		'text'  => __( 'Of graduates are employed or in further study 15 months after graduation.', 'university' ),
		'alt'   => __( 'University of Aberdeen campus greenery and historic halls', 'university' ),
	),
);
?>
<section class="hero" id="home" aria-roledescription="<?php esc_attr_e( 'carousel', 'university' ); ?>" aria-label="<?php esc_attr_e( 'Featured highlights', 'university' ); ?>">
	<div class="hero-slider" id="hero-slider">
		<?php foreach ( $university_slides as $university_index => $university_slide ) : ?>
			<?php $university_first = 0 === $university_index; ?>
			<div
				class="hero-slide<?php echo $university_first ? ' hero-slide--active' : ''; ?>"
				data-slide="<?php echo esc_attr( $university_index ); ?>"
				role="group"
				aria-roledescription="<?php esc_attr_e( 'slide', 'university' ); ?>"
				aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides. */ __( '%1$d of %2$d', 'university' ), $university_index + 1, count( $university_slides ) ) ); ?>"
				<?php echo $university_first ? '' : 'aria-hidden="true"'; ?>
			>
				<div class="hero-slide__skyline">
					<?php
					university_image(
						'hero-mumbai.png',
						$university_slide['alt'],
						1440,
						380,
						array(
							'class'         => 'hero-slide__skyline-img',
							'loading'       => $university_first ? 'eager' : 'lazy',
							'fetchpriority' => $university_first ? 'high' : '',
						)
					);
					?>
					<div class="hero-slide__gradient"></div>
				</div>
				<div class="container hero-slide__content">
					<?php if ( $university_first ) : ?>
						<h1 class="hero__headline"><?php echo esc_html( $university_slide['title'] ); ?></h1>
					<?php else : ?>
						<h2 class="hero__headline"><?php echo esc_html( $university_slide['title'] ); ?></h2>
					<?php endif; ?>
					<p class="hero__subhead"><?php echo esc_html( $university_slide['text'] ); ?> <span aria-hidden="true">&rarr;</span></p>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<button class="hero-arrow hero-arrow--prev" id="hero-prev" type="button" data-track="<?php echo program_track_attr( 'button', 'hero-previous-slide', 'hero', 'componentSliderArrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>" aria-controls="hero-slider" aria-label="<?php esc_attr_e( 'Previous slide', 'university' ); ?>">
		<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6" /></svg>
	</button>
	<button class="hero-arrow hero-arrow--next" id="hero-next" type="button" data-track="<?php echo program_track_attr( 'button', 'hero-next-slide', 'hero', 'componentSliderArrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>" aria-controls="hero-slider" aria-label="<?php esc_attr_e( 'Next slide', 'university' ); ?>">
		<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9 18l6-6-6-6" /></svg>
	</button>

	<div class="hero-dots" id="hero-dots">
		<?php foreach ( $university_slides as $university_index => $university_slide ) : ?>
			<button
				class="hero-dot<?php echo 0 === $university_index ? ' hero-dot--active' : ''; ?>"
				type="button"
				aria-controls="hero-slider"
				aria-current="<?php echo 0 === $university_index ? 'true' : 'false'; ?>"
				aria-label="<?php echo esc_attr( sprintf( /* translators: %d: slide number. */ __( 'Go to slide %d', 'university' ), $university_index + 1 ) ); ?>"
				data-index="<?php echo esc_attr( $university_index ); ?>"
				data-track="<?php echo program_track_attr( 'button', 'hero-slide-' . ( $university_index + 1 ), 'hero', 'componentSliderDot' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
			></button>
		<?php endforeach; ?>
	</div>

	<div class="hero-stats-wrapper">
		<div class="container">
			<div class="hero-stats-grid">
				<?php foreach ( $university_stats as $university_stat ) : ?>
					<article class="stat-card">
						<div class="stat-card__media">
							<?php university_image( 'stat-tower.png', $university_stat['alt'], 380, 200, array( 'class' => 'stat-card__img' ) ); ?>
						</div>
						<div class="stat-card__body">
							<h2 class="stat-card__title"><?php echo esc_html( $university_stat['title'] ); ?></h2>
							<span class="gold-underline"></span>
							<p class="stat-card__text"><?php echo esc_html( $university_stat['text'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
