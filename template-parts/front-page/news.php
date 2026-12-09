<?php
/**
 * Home: "Latest News" featured story and list.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_news     = array(
	array( 'news-1.png', __( 'DNA strand and bio-molecular research', 'university' ), __( 'University of Toronto launches new research initiative focused on sustainable energy solutions', 'university' ) ),
	array( 'news-2.png', __( 'Engineers on a building site with laptops', 'university' ), __( 'Harvard University celebrates the completion of a state-of-the-art science building', 'university' ) ),
	array( 'news-3.png', __( 'Bird soaring in a cloud-filled blue sky', 'university' ), __( 'Stanford researchers publish groundbreaking study on artificial intelligence ethics', 'university' ) ),
	array( 'news-4.png', __( 'Polar bear on a melting iceberg in the Arctic', 'university' ), __( 'Aberdeen international researchers develop next-generation environmental monitoring system', 'university' ) ),
);
$university_news_url = home_url( '/#news' );
?>
<section class="section section--white" id="news" aria-labelledby="news-heading">
	<div class="container">
		<header class="section-heading text-center">
			<h2 class="section-title" id="news-heading"><?php esc_html_e( 'Latest News', 'university' ); ?></h2>
			<span class="heading-gold-line"></span>
		</header>

		<div class="news-layout">
			<article class="featured-news-card">
				<div class="featured-news-card__media">
					<?php university_image( 'news-featured.png', __( 'Researcher in a laboratory examining medical equipment', 'university' ), 584, 311, array( 'class' => 'featured-news-card__img' ) ); ?>
				</div>
				<div class="featured-news-card__body">
					<h3 class="featured-news-card__title"><?php esc_html_e( 'New Global Scholars Program', 'university' ); ?></h3>
					<span class="gold-underline"></span>
					<p class="featured-news-card__desc"><?php esc_html_e( 'Announcing the New Global Scholars Program designed to empower exceptional minds on their academic journey. Dedicated to nurture next generation leaders and scholars, this initiative offers generous financial aid packages, personalized mentorship, and a vibrant community of accomplished alumni.', 'university' ); ?></p>
					<div class="featured-news-card__footer">
						<a href="<?php echo esc_url( $university_news_url ); ?>" class="featured-news-link" data-track="<?php echo program_track_attr( 'link', 'global-scholars-program', 'news', 'componentCard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
							<?php esc_html_e( 'Read more about the Global Scholars Program', 'university' ); ?> <span aria-hidden="true">&rarr;</span>
						</a>
					</div>
				</div>
			</article>

			<div class="news-stack">
				<?php foreach ( $university_news as $university_item ) : ?>
					<article class="news-card-row">
						<div class="news-card-row__media">
							<?php university_image( $university_item[0], $university_item[1], 177, 115, array( 'class' => 'news-card-row__thumb' ) ); ?>
						</div>
						<div class="news-card-row__content">
							<h3 class="news-card-row__title">
								<a href="<?php echo esc_url( $university_news_url ); ?>" data-track="<?php echo program_track_attr( 'link', $university_item[2], 'news', 'componentCard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php echo esc_html( $university_item[2] ); ?></a>
							</h3>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>
