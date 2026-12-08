<?php
/**
 * Home: image + text split section, used for "Careers and Employability" and "Discover Our Alumni".
 *
 * Args:
 * - id      (string) Section id, also used for the heading id.
 * - title   (string) Section heading.
 * - image   (string) File in assets/images/.
 * - alt     (string) Image alt text.
 * - variant (string) Modifier for .split-layout--{variant}.
 * - link    (string) Optional "See More" URL. Defaults to the section anchor.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_args = wp_parse_args(
	$args,
	array(
		'id'      => 'split',
		'title'   => '',
		'image'   => '',
		'alt'     => '',
		'variant' => '',
		'link'    => '',
	)
);

$university_heading_id = $university_args['id'] . '-heading';
$university_link       = $university_args['link'] ? $university_args['link'] : home_url( '/#' . $university_args['id'] );
?>
<section class="section section--light" id="<?php echo esc_attr( $university_args['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $university_heading_id ); ?>">
	<div class="container">
		<div class="split-layout__desktop-header">
			<h2 class="split-title" id="<?php echo esc_attr( $university_heading_id ); ?>"><?php echo esc_html( $university_args['title'] ); ?></h2>
			<span class="heading-gold-line heading-gold-line--left"></span>
		</div>

		<div class="split-layout split-layout--<?php echo esc_attr( $university_args['variant'] ); ?>">
			<div class="split-layout__mobile-header" aria-hidden="true">
				<p class="split-title"><?php echo esc_html( $university_args['title'] ); ?></p>
				<span class="heading-gold-line heading-gold-line--left"></span>
			</div>

			<div class="split-layout__media">
				<?php university_image( $university_args['image'], $university_args['alt'], 687, 385, array( 'class' => 'split-img' ) ); ?>
			</div>

			<div class="split-layout__content">
				<div class="split-text">
					<p><?php esc_html_e( 'Lorem Ipsum is simply dummy text of the printing and typesetting industry. Lorem Ipsum has been the industry\'s standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make a type specimen book.', 'university' ); ?></p>
					<p><?php esc_html_e( 'Lorem Ipsum has been the industry\'s standard dummy text ever since the 1500s, when an unknown printer took a galley of type and scrambled it to make a type specimen book.', 'university' ); ?></p>
				</div>
				<div class="split-action">
					<a href="<?php echo esc_url( $university_link ); ?>" class="btn btn--gold btn--pill" data-track="<?php echo program_track_attr( 'link', 'see-more', $university_args['id'], 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
						<?php esc_html_e( 'See More', 'university' ); ?>
						<span class="screen-reader-text"><?php echo esc_html( $university_args['title'] ); ?></span>
					</a>
				</div>
			</div>
		</div>
	</div>
</section>
