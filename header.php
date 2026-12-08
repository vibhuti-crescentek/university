<?php
/**
 * Site header: <head>, skip link, logo, primary navigation and Apply Now button.
 *
 * Opens <main>, which footer.php closes.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_external_url = university_option( 'university_external_url' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link" href="#main-content" data-track="<?php echo program_track_attr( 'link', 'skip-to-content', 'header', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php esc_html_e( 'Skip to content', 'university' ); ?></a>

<header class="site-header" id="header">
	<div class="container header__inner">
		<div class="header__top-row">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="brand" rel="home" data-track="<?php echo program_track_attr( 'link', 'logo', 'header', 'componentLogo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
				<?php university_logo(); ?>
			</a>

			<nav class="nav" id="main-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'university' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'nav__list',
						'depth'          => 1,
						'fallback_cb'    => 'university_primary_menu_fallback',
						'items_wrap'     => '<ul id="%1$s" class="%2$s">%3$s' . university_mobile_nav_cta() . '</ul>',
					)
				);
				?>
			</nav>

			<div class="header__action-area">
				<button class="btn btn--gold btn--pill header__cta" type="button" data-open-lead-form data-track="<?php echo program_track_attr( 'button', 'open-apply-form', 'header', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
					<?php esc_html_e( 'Apply Now', 'university' ); ?>
				</button>

				<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav" data-track="<?php echo program_track_attr( 'button', 'toggle-navigation', 'header', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
					<span class="screen-reader-text"><?php esc_html_e( 'Toggle navigation', 'university' ); ?></span>
					<span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
				</button>
			</div>
		</div>

		<?php if ( $university_external_url ) : ?>
			<div class="header__sub-bar">
				<div class="header__sub-line"></div>
				<a href="<?php echo esc_url( $university_external_url ); ?>" target="_blank" rel="noopener noreferrer" class="header__sublink" data-track="<?php echo program_track_attr( 'link', 'external-university-site', 'header', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>">
					<?php echo esc_html( university_option( 'university_external_label' ) ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'university' ); ?></span>
				</a>
			</div>
		<?php endif; ?>
	</div>
</header>

<main id="main-content" tabindex="-1">
