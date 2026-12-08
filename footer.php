<?php
/**
 * Site footer: closes <main>, prints the footer, the lead-form popup and wp_footer().
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_phone   = university_option( 'university_phone' );
$university_address = university_option( 'university_address' );
$university_socials = array(
	array(
		'url'   => university_option( 'university_social_x' ),
		'label' => __( 'X (Twitter)', 'university' ),
		'path'  => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
	),
	array(
		'url'   => university_option( 'university_social_ig' ),
		'label' => __( 'Instagram', 'university' ),
		'path'  => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z',
	),
	array(
		'url'   => university_option( 'university_social_li' ),
		'label' => __( 'LinkedIn', 'university' ),
		'path'  => 'M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.46 8.76a1.64 1.64 0 1 0 0-3.28 1.64 1.64 0 0 0 0 3.28m1.4 9.74v-8.37H5.06v8.37h2.8z',
	),
);
$university_privacy = get_privacy_policy_url();
?>
</main>

<footer class="site-footer" id="contact">
	<div class="container footer__inner">
		<div class="footer-grid">
			<div class="footer-info">
				<div class="brand brand--footer">
					<?php university_logo( 'brand__logo-img--footer', 'lazy' ); ?>
				</div>

				<address class="footer-address">
					<?php if ( $university_address ) : ?>
						<p><?php echo nl2br( esc_html( $university_address ) ); ?></p>
					<?php endif; ?>
					<?php if ( $university_phone ) : ?>
						<p class="footer-tel">
							<?php esc_html_e( 'Tel:', 'university' ); ?>
							<a href="<?php echo esc_url( university_tel_href( $university_phone ) ); ?>" class="text-gold" data-track="<?php echo program_track_attr( 'link', 'phone', 'footer', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php echo esc_html( $university_phone ); ?></a>
						</p>
					<?php endif; ?>
				</address>

				<?php
				university_footer_links(
					'footer-quick',
					'footer-quick-links',
					__( 'Quick links', 'university' ),
					array(
						array( __( 'Contact Us', 'university' ), home_url( '/#contact' ) ),
						array( __( 'Student Policies', 'university' ), home_url( '/#contact' ) ),
					)
				);
				?>
			</div>

			<div class="footer-connect">
				<h2 class="footer-connect__title"><?php esc_html_e( 'Connect With Us', 'university' ); ?></h2>
				<div class="footer-social-icons">
					<?php foreach ( $university_socials as $university_social ) : ?>
						<?php if ( $university_social['url'] ) : ?>
							<a href="<?php echo esc_url( $university_social['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="social-icon" data-track="<?php echo program_track_attr( 'link', 'social-' . $university_social['label'], 'footer', 'componentSocialLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
								<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
									<path d="<?php echo esc_attr( $university_social['path'] ); ?>" />
								</svg>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: social network name. */
									echo esc_html( sprintf( __( '%s (opens in a new tab)', 'university' ), $university_social['label'] ) );
									?>
								</span>
							</a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="footer__bottom">
			<?php
			university_footer_links(
				'footer-legal',
				'footer-legal-links',
				__( 'Legal', 'university' ),
				array(
					array( __( 'Privacy', 'university' ), $university_privacy ? $university_privacy : home_url( '/#contact' ) ),
					array( __( 'Accessibility', 'university' ), home_url( '/#contact' ) ),
					array( __( 'Cookies', 'university' ), home_url( '/#contact' ) ),
				)
			);
			?>
			<p class="footer-copyright">&copy; <?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		</div>
	</div>
</footer>

<?php get_template_part( 'template-parts/lead-popup' ); ?>

<?php wp_footer(); ?>
</body>
</html>
