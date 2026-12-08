<?php
/**
 * Programme listing for /programmes/ and /programmes/{type}/: page header with breadcrumbs,
 * the filter bar and the program cards.
 *
 * Interactivity API (store "university/programmes", src/interactivity/programmes-filter.js):
 * clicking a filter loads its cards from GET /wp-json/programs/v1/listing without a page reload,
 * updates the URL with history.pushState and shows loading and empty states. Every filter is a
 * real link, and the markup is rendered on the server with the directives already applied
 * (wp_interactivity_process_directives), so the page is complete without JavaScript.
 *
 * Args:
 * - filter (string) "all" or a program-type slug.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

$university_filters = university_programme_filters();
$university_filter  = isset( $args['filter'], $university_filters[ $args['filter'] ] ) ? $args['filter'] : 'all';
$university_results = university_render_programme_results( $university_filter );
$university_ns      = 'university/programmes';

wp_interactivity_state(
	$university_ns,
	array(
		'filter'          => $university_filter,
		'filters'         => $university_filters,
		'count'           => $university_results['count'],
		'restUrl'         => rest_url( 'programs/v1/listing' ),
		'isLoading'       => false,
		'html'            => null,
		'statusText'      => '',
		'i18n'            => array(
			'loading' => __( 'Loading programmes…', 'university' ),
			/* translators: %d: number of programmes. */
			'one'     => __( '%d programme found.', 'university' ),
			/* translators: %d: number of programmes. */
			'many'    => __( '%d programmes found.', 'university' ),
			'none'    => __( 'No programmes found.', 'university' ),
		),
		// Derived state for the server render; src/interactivity/programmes-filter.js has the same getters.
		'heading'         => static function () use ( $university_ns ) {
			$state = wp_interactivity_state( $university_ns );
			return $state['filters'][ $state['filter'] ]['heading'];
		},
		'isAll'           => static function () use ( $university_ns ) {
			$state = wp_interactivity_state( $university_ns );
			return 'all' === $state['filter'];
		},
		'typeLabel'       => static function () use ( $university_ns ) {
			$state = wp_interactivity_state( $university_ns );
			return 'all' === $state['filter'] ? '' : $state['filters'][ $state['filter'] ]['label'];
		},
		'allCrumbCurrent' => static function () use ( $university_ns ) {
			$state = wp_interactivity_state( $university_ns );
			return 'all' === $state['filter'] ? 'page' : null;
		},
		'isItemActive'    => static function () use ( $university_ns ) {
			$state   = wp_interactivity_state( $university_ns );
			$context = wp_interactivity_get_context( $university_ns );
			return isset( $context['filter'] ) && $context['filter'] === $state['filter'];
		},
		'itemCurrent'     => static function () use ( $university_ns ) {
			$state   = wp_interactivity_state( $university_ns );
			$context = wp_interactivity_get_context( $university_ns );
			return isset( $context['filter'] ) && $context['filter'] === $state['filter'] ? 'page' : null;
		},
		'isEmpty'         => static function () use ( $university_ns ) {
			$state = wp_interactivity_state( $university_ns );
			return ! $state['isLoading'] && 0 === (int) $state['count'];
		},
	)
);

ob_start();
?>
<div class="programmes">
	<header
		class="page-hero"
		data-wp-interactive="<?php echo esc_attr( $university_ns ); ?>"
		data-wp-init="callbacks.init"
		data-wp-watch="callbacks.renderResults"
		data-wp-on-window--popstate="callbacks.onPopState"
	>
		<div class="container">
			<nav class="breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'university' ); ?>">
				<ol class="breadcrumbs__list">
					<li class="breadcrumbs__item">
						<a
							class="breadcrumbs__link"
							href="<?php echo esc_url( home_url( '/' ) ); ?>"
							data-track="<?php echo program_track_attr( 'link', 'breadcrumb-home', 'breadcrumbs', 'componentBreadcrumb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
						><?php esc_html_e( 'Home', 'university' ); ?></a>
					</li>
					<li class="breadcrumbs__item">
						<a
							class="breadcrumbs__link"
							href="<?php echo esc_url( $university_filters['all']['url'] ); ?>"
							<?php echo wp_interactivity_data_wp_context( array( 'filter' => 'all' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>
							data-wp-on--click="actions.select"
							data-wp-bind--aria-current="state.allCrumbCurrent"
							data-track="<?php echo program_track_attr( 'link', 'breadcrumb-programmes', 'breadcrumbs', 'componentBreadcrumb' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
						><?php esc_html_e( 'Programmes', 'university' ); ?></a>
					</li>
					<li class="breadcrumbs__item" data-wp-bind--hidden="state.isAll">
						<span class="breadcrumbs__current" aria-current="page" data-wp-text="state.typeLabel"></span>
					</li>
				</ol>
			</nav>

			<h1 class="page-hero__title" data-wp-text="state.heading"></h1>
			<span class="heading-gold-line heading-gold-line--left"></span>
			<p class="page-hero__lead"><?php esc_html_e( 'Explore UK degrees taught at our Mumbai campus. Filter by level of study to find the right programme for you.', 'university' ); ?></p>
		</div>
	</header>

	<section class="section section--light programmes__body" aria-label="<?php esc_attr_e( 'Programme list', 'university' ); ?>">
		<div class="container">
			<div class="programme-controls" data-wp-interactive="<?php echo esc_attr( $university_ns ); ?>">
				<nav class="programme-filter" aria-label="<?php esc_attr_e( 'Filter programmes by type', 'university' ); ?>">
					<ul class="programme-filter__list">
						<?php foreach ( $university_filters as $university_key => $university_item ) : ?>
							<li>
								<a
									class="programme-filter__item"
									href="<?php echo esc_url( $university_item['url'] ); ?>"
									<?php echo wp_interactivity_data_wp_context( array( 'filter' => $university_key ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>
									data-wp-on--click="actions.select"
									data-wp-bind--aria-current="state.itemCurrent"
									data-wp-class--is-active="state.isItemActive"
									data-track="<?php echo program_track_attr( 'link', 'filter-' . $university_key, 'programme-filter', 'componentFilter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
								><?php echo esc_html( $university_item['label'] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>

				<p class="screen-reader-text" role="status" data-wp-text="state.statusText"></p>

				<div class="programme-results__loading" data-wp-bind--hidden="!state.isLoading">
					<span class="programme-spinner" aria-hidden="true"></span>
					<?php esc_html_e( 'Loading programmes…', 'university' ); ?>
				</div>
			</div>

			<?php // Deliberately outside every interactive region: callbacks.renderResults swaps its HTML, so Preact must not own it. ?>
			<div class="programme-results" id="programme-results">
				<?php echo $university_results['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered from escaped template parts. ?>
			</div>

			<div class="programme-empty" data-wp-interactive="<?php echo esc_attr( $university_ns ); ?>" data-wp-bind--hidden="!state.isEmpty">
				<p class="programme-empty__title"><?php esc_html_e( 'No programmes found', 'university' ); ?></p>
				<p class="programme-empty__text"><?php esc_html_e( 'There are no programmes in this category yet.', 'university' ); ?></p>
				<a
					class="btn btn--gold btn--pill"
					href="<?php echo esc_url( $university_filters['all']['url'] ); ?>"
					<?php echo wp_interactivity_data_wp_context( array( 'filter' => 'all' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>
					data-wp-on--click="actions.select"
					data-track="<?php echo program_track_attr( 'link', 'view-all-programmes', 'programme-empty-state', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"
				><?php esc_html_e( 'View all programmes', 'university' ); ?></a>
			</div>
		</div>
	</section>
</div>
<?php
echo wp_interactivity_process_directives( ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup above is escaped.
