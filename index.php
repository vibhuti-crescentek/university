<?php
/**
 * Fallback template for posts, pages, archives, search and 404.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<section class="section section--white page-default">
	<div class="container container--narrow">
		<?php if ( have_posts() ) : ?>

			<?php if ( ! is_singular() ) : ?>
				<header class="section-heading">
					<h1 class="section-title">
						<?php
						if ( is_home() ) {
							single_post_title();
						} elseif ( is_search() ) {
							/* translators: %s: search query. */
							printf( esc_html__( 'Search results for "%s"', 'university' ), esc_html( get_search_query() ) );
						} else {
							the_archive_title();
						}
						?>
					</h1>
					<span class="heading-gold-line heading-gold-line--left"></span>
				</header>
			<?php endif; ?>

			<?php while ( have_posts() ) : ?>
				<?php the_post(); ?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( is_singular() ? 'entry' : 'entry entry--summary' ); ?>>
					<header class="entry__header">
						<?php if ( is_singular() ) : ?>
							<h1 class="section-title"><?php the_title(); ?></h1>
						<?php else : ?>
							<h2 class="entry__title"><a href="<?php the_permalink(); ?>" data-track="<?php echo program_track_attr( 'link', get_post_field( 'post_name' ), 'post-list', 'componentCard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php the_title(); ?></a></h2>
						<?php endif; ?>
						<span class="heading-gold-line heading-gold-line--left"></span>
					</header>

					<?php if ( has_post_thumbnail() ) : ?>
						<div class="entry__media">
							<?php the_post_thumbnail( 'large' ); ?>
						</div>
					<?php endif; ?>

					<div class="entry__content">
						<?php
						if ( is_singular() ) {
							the_content();
							wp_link_pages();
						} else {
							the_excerpt();
						}
						?>
					</div>
				</article>
			<?php endwhile; ?>

			<?php the_posts_pagination(); ?>

		<?php else : ?>

			<header class="section-heading">
				<h1 class="section-title">
					<?php is_404() ? esc_html_e( 'Page not found', 'university' ) : esc_html_e( 'Nothing found', 'university' ); ?>
				</h1>
				<span class="heading-gold-line heading-gold-line--left"></span>
			</header>
			<p><?php esc_html_e( 'The page you are looking for does not exist. Try a search, or go back to the home page.', 'university' ); ?></p>
			<?php get_search_form(); ?>
			<p class="page-default__back">
				<a class="btn btn--gold btn--pill" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-track="<?php echo program_track_attr( 'link', 'back-to-home', 'not-found', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php esc_html_e( 'Back to home', 'university' ); ?></a>
			</p>

		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
