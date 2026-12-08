<?php
/**
 * Home: "Discover Aberdeen Mumbai" intro and banner.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="section section--white" id="discover-mumbai" aria-labelledby="discover-heading">
	<div class="container text-center">
		<header class="section-heading text-center">
			<h2 class="section-title" id="discover-heading"><?php esc_html_e( 'Discover Aberdeen Mumbai', 'university' ); ?></h2>
			<span class="heading-gold-line"></span>
			<p class="discover-lead">
				<?php esc_html_e( 'At the core of the Aberdeen Mumbai campus is the Graduate Research Hub, dedicated to nurturing the next generation of scholars. We provide a stimulating, interdisciplinary environment where students can hone their research skills and tackle pressing global issues. Our comprehensive support system and cutting-edge resources empower you to excel in your field and make a lasting impact. Discover how our tailored programs can help you achieve your academic and professional aspirations.', 'university' ); ?>
			</p>
		</header>

		<div class="video-banner">
			<?php university_image( 'sea-link-banner.png', __( 'Bandra-Worli Sea Link and the Mumbai skyline over the bay', 'university' ), 980, 326, array( 'class' => 'video-banner__img' ) ); ?>
		</div>
	</div>
</section>
