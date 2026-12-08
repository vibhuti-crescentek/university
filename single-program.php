<?php
/**
 * Single program: /programmes/{program-slug}/.
 *
 * Featured image, title, type link, academic year, duration, content, content sections,
 * "Back to programmes", "Apply now" (link) and "Enquire now" (opens the lead form with this
 * program preselected).
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$university_id       = get_the_ID();
	$university_meta     = university_get_program_meta( $university_id );
	$university_type     = university_get_program_primary_type( $university_id );
	$university_listing  = get_post_type_archive_link( 'program' );

	$university_crumbs = array(
		array(
			'label' => __( 'Home', 'university' ),
			'url'   => home_url( '/' ),
		),
		array(
			'label' => __( 'Programmes', 'university' ),
			'url'   => $university_listing,
		),
	);
	if ( $university_type ) {
		$university_crumbs[] = array(
			'label' => $university_type->name,
			'url'   => get_term_link( $university_type ),
		);
	}
	$university_crumbs[] = array(
		'label' => get_the_title(),
		'url'   => '',
	);
	?>
	<article <?php post_class( 'program-single' ); ?>>
		<header class="page-hero page-hero--program">
			<div class="container">
				<?php get_template_part( 'template-parts/breadcrumbs', null, array( 'items' => $university_crumbs ) ); ?>

				<div class="program-hero">
					<div class="program-hero__media">
						<?php
						if ( has_post_thumbnail() ) {
							the_post_thumbnail(
								'large',
								array(
									'class'         => 'program-hero__img',
									'alt'           => wp_strip_all_tags( get_the_title() ),
									'loading'       => 'eager',
									'fetchpriority' => 'high',
									'sizes'         => '(max-width: 768px) 100vw, 560px',
								)
							);
						} else {
							echo '<div class="program-card__placeholder" aria-hidden="true"></div>';
						}
						?>
					</div>

					<div class="program-hero__body">
						<?php if ( $university_type ) : ?>
							<a
								class="program-type-badge"
								href="<?php echo esc_url( get_term_link( $university_type ) ); ?>"
								data-track="<?php echo program_track_attr( 'link', 'program-type-' . $university_type->slug, 'programme-overview', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
							>
								<?php echo esc_html( $university_type->name ); ?>
							</a>
						<?php endif; ?>

						<h1 class="page-hero__title"><?php the_title(); ?></h1>
						<span class="heading-gold-line heading-gold-line--left"></span>

						<?php if ( $university_meta['academic_year'] || $university_meta['duration'] ) : ?>
							<dl class="program-facts">
								<?php if ( $university_meta['academic_year'] ) : ?>
									<div class="program-facts__item">
										<dt><?php esc_html_e( 'Academic year', 'university' ); ?></dt>
										<dd><?php echo esc_html( $university_meta['academic_year'] ); ?></dd>
									</div>
								<?php endif; ?>
								<?php if ( $university_meta['duration'] ) : ?>
									<div class="program-facts__item">
										<dt><?php esc_html_e( 'Duration', 'university' ); ?></dt>
										<dd><?php echo esc_html( $university_meta['duration'] ); ?></dd>
									</div>
								<?php endif; ?>
							</dl>
						<?php endif; ?>

						<div class="program-actions">
							<a
								class="btn btn--gold btn--pill"
								href="<?php echo esc_url( university_program_apply_url( $university_id ) ); ?>"
								data-track="<?php echo program_track_attr( 'link', 'apply-now', 'programme-overview', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
							>
								<?php esc_html_e( 'Apply now', 'university' ); ?>
							</a>
							<button
								type="button"
								class="btn btn--outline btn--pill"
								data-open-lead-form
								data-track="<?php echo program_track_attr( 'button', 'open-enquiry-form', 'programme-overview', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
								data-programme="<?php echo esc_attr( get_post_field( 'post_name', $university_id ) ); ?>"
								<?php if ( $university_type ) : ?>
									data-level="<?php echo esc_attr( $university_type->slug ); ?>"
								<?php endif; ?>
							>
								<?php esc_html_e( 'Enquire now', 'university' ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>
		</header>

		<div class="section section--white program-content">
			<div class="container program-content__inner">
				<?php if ( '' !== trim( get_the_content() ) ) : ?>
					<div class="entry__content">
						<?php the_content(); ?>
					</div>
				<?php endif; ?>

				<?php if ( $university_meta['content_sections'] ) : ?>
					<div class="program-sections">
						<?php foreach ( $university_meta['content_sections'] as $university_section ) : ?>
							<section class="program-section<?php echo $university_section['image'] ? ' program-section--has-image' : ''; ?>">
								<?php if ( $university_section['image'] ) : ?>
									<div class="program-section__media">
										<?php
										echo wp_get_attachment_image(
											$university_section['image'],
											'medium_large',
											false,
											array(
												'class'   => 'program-section__img',
												'loading' => 'lazy',
												'sizes'   => '(max-width: 768px) 100vw, 420px',
											)
										);
										?>
									</div>
								<?php endif; ?>
								<div class="program-section__body">
									<?php if ( $university_section['title'] ) : ?>
										<h2 class="program-section__title"><?php echo esc_html( $university_section['title'] ); ?></h2>
										<span class="gold-underline"></span>
									<?php endif; ?>
									<?php if ( $university_section['description'] ) : ?>
										<div class="program-section__text entry__content">
											<?php echo wp_kses_post( wpautop( $university_section['description'] ) ); ?>
										</div>
									<?php endif; ?>
								</div>
							</section>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<p class="program-back">
					<a
						class="program-back__link"
						href="<?php echo esc_url( $university_listing ); ?>"
						data-track="<?php echo program_track_attr( 'link', 'back-to-programmes', 'programme-overview', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
					>
						<span aria-hidden="true">&larr;</span>
						<?php esc_html_e( 'Back to programmes', 'university' ); ?>
					</a>
				</p>
			</div>
		</div>
	</article>
	<?php
endwhile;

get_footer();
