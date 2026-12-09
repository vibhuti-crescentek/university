<?php
/**
 * Lead-form popup ("Register your interest") with its thank-you screen.
 *
 * Any element with [data-open-lead-form], or a link ending in #register-interest, opens it (see assets/js/main.js).
 * The brief asks for the popup and the thank-you screen only, so the form is not stored or emailed.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filters the "Programme of interest" options as value => label.
 *
 * @param array $programmes Options.
 */
$university_programmes = apply_filters(
	'university_lead_form_programmes',
	array(
		'cs-ai'      => __( 'Computer Science & Artificial Intelligence', 'university' ),
		'business'   => __( 'Global Business Management', 'university' ),
		'biomedical' => __( 'Biomedical & Life Sciences', 'university' ),
		'finance'    => __( 'International Banking & Finance', 'university' ),
	)
);

$university_fields = array(
	array(
		array(
			'id'      => 'enquiring-as',
			'name'    => 'enquiring_as',
			'label'   => __( 'I am enquiring as', 'university' ),
			'type'    => 'select',
			'options' => array(
				'student'   => __( 'Prospective Student', 'university' ),
				'parent'    => __( 'Parent / Guardian', 'university' ),
				'counselor' => __( 'Education Counselor', 'university' ),
				'other'     => __( 'Other', 'university' ),
			),
		),
	),
	array(
		array(
			'id'      => 'level-interest',
			'name'    => 'level_interest',
			'label'   => __( 'Level of interest', 'university' ),
			'type'    => 'select',
			'options' => array(
				'undergraduate' => __( 'Undergraduate', 'university' ),
				'postgraduate'  => __( 'Postgraduate', 'university' ),
				'doctorate'     => __( 'Doctoral / Ph.D.', 'university' ),
			),
		),
		array(
			'id'      => 'prog-interest',
			'name'    => 'programme_interest',
			'label'   => __( 'Programme of interest', 'university' ),
			'type'    => 'select',
			'options' => $university_programmes,
		),
	),
	array(
		array(
			'id'           => 'first-name',
			'name'         => 'first_name',
			'label'        => __( 'First name', 'university' ),
			'type'         => 'text',
			'autocomplete' => 'given-name',
		),
		array(
			'id'           => 'last-name',
			'name'         => 'last_name',
			'label'        => __( 'Last name', 'university' ),
			'type'         => 'text',
			'autocomplete' => 'family-name',
		),
	),
	array(
		array(
			'id'      => 'country',
			'name'    => 'country',
			'label'   => __( 'Country', 'university' ),
			'type'    => 'select',
			'options' => array(
				'india'  => __( 'India', 'university' ),
				'uk'     => __( 'United Kingdom', 'university' ),
				'uae'    => __( 'United Arab Emirates', 'university' ),
				'usa'    => __( 'United States', 'university' ),
				'canada' => __( 'Canada', 'university' ),
				'other'  => __( 'Other', 'university' ),
			),
		),
		array(
			'id'      => 'city',
			'name'    => 'city',
			'label'   => __( 'City', 'university' ),
			'type'    => 'select',
			'options' => array(
				'mumbai'    => __( 'Mumbai', 'university' ),
				'delhi'     => __( 'Delhi NCR', 'university' ),
				'bengaluru' => __( 'Bengaluru', 'university' ),
				'pune'      => __( 'Pune', 'university' ),
				'hyderabad' => __( 'Hyderabad', 'university' ),
				'other'     => __( 'Other', 'university' ),
			),
		),
	),
	array(
		array(
			'id'           => 'phone-number',
			'name'         => 'phone',
			'label'        => __( 'Phone number', 'university' ),
			'type'         => 'tel',
			'value'        => '+91',
			'autocomplete' => 'tel',
		),
		array(
			'id'           => 'email-address',
			'name'         => 'email',
			'label'        => __( 'Email', 'university' ),
			'type'         => 'email',
			'autocomplete' => 'email',
		),
	),
);

$university_privacy = get_privacy_policy_url();
?>
<div class="modal-overlay" id="register-interest-modal" hidden>
	<div class="modal-dialog modal-dialog--register" role="dialog" aria-modal="true" aria-labelledby="modal-title" tabindex="-1">
		<div class="modal-dialog__top">
			<h2 class="modal-dialog__title" id="modal-title"><?php esc_html_e( 'Register your interest', 'university' ); ?></h2>
			<button class="modal-close" type="button" data-close-lead-form data-track="<?php echo program_track_attr( 'button', 'close-lead-form', 'lead-form', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>" aria-label="<?php esc_attr_e( 'Close dialog', 'university' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>

		<div class="modal-content" id="modal-form-view">
			<form class="modal-form" id="register-form" method="post" action="" novalidate>
				<?php foreach ( $university_fields as $university_row ) : ?>
					<div class="<?php echo count( $university_row ) > 1 ? 'form-row' : 'form-single'; ?>">
						<?php foreach ( $university_row as $university_field ) : ?>
							<?php $university_error_id = $university_field['id'] . '-error'; ?>
							<div class="form-group">
								<label for="<?php echo esc_attr( $university_field['id'] ); ?>">
									<?php echo esc_html( $university_field['label'] ); ?>
									<span class="required" aria-hidden="true">*</span>
								</label>

								<?php if ( 'select' === $university_field['type'] ) : ?>
									<div class="select-wrapper">
										<select id="<?php echo esc_attr( $university_field['id'] ); ?>" name="<?php echo esc_attr( $university_field['name'] ); ?>" class="form-control" required aria-describedby="<?php echo esc_attr( $university_error_id ); ?>">
											<option value="" disabled selected><?php esc_html_e( 'Select an option', 'university' ); ?></option>
											<?php foreach ( $university_field['options'] as $university_value => $university_label ) : ?>
												<option value="<?php echo esc_attr( $university_value ); ?>"><?php echo esc_html( $university_label ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								<?php else : ?>
									<input
										type="<?php echo esc_attr( $university_field['type'] ); ?>"
										id="<?php echo esc_attr( $university_field['id'] ); ?>"
										name="<?php echo esc_attr( $university_field['name'] ); ?>"
										class="form-control"
										value="<?php echo esc_attr( isset( $university_field['value'] ) ? $university_field['value'] : '' ); ?>"
										autocomplete="<?php echo esc_attr( $university_field['autocomplete'] ); ?>"
										required
										aria-describedby="<?php echo esc_attr( $university_error_id ); ?>"
									>
								<?php endif; ?>

								<p class="form-error" id="<?php echo esc_attr( $university_error_id ); ?>" hidden></p>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<p class="form-disclaimer">
					<?php esc_html_e( 'By clicking the button below, you agree to receive communications via Email/Call/WhatsApp/SMS about this academic program and other academic programs from University of Aberdeen or its trusted third-party partners and service providers.', 'university' ); ?>
					<?php if ( $university_privacy ) : ?>
						<a href="<?php echo esc_url( $university_privacy ); ?>" data-track="<?php echo program_track_attr( 'link', 'privacy-policy', 'lead-form', 'componentLink' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php esc_html_e( 'Privacy Policy', 'university' ); ?></a>
					<?php endif; ?>
				</p>

				<div class="form-actions">
					<button type="submit" class="btn btn--gold btn--submit" data-track="<?php echo program_track_attr( 'button', 'submit-lead-form', 'lead-form', 'componentButton' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper. ?>"><?php esc_html_e( 'Submit', 'university' ); ?></button>
				</div>
			</form>
		</div>

		<div class="modal-success" id="modal-success-view" role="status" hidden>
			<div class="success-banner">
				<div class="success-banner__icon" aria-hidden="true">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" focusable="false">
						<circle cx="12" cy="12" r="10" />
						<path d="M8 12l2.5 2.5L16 9" />
					</svg>
				</div>
				<div class="success-banner__content">
					<h3 class="success-banner__title" tabindex="-1"><?php esc_html_e( 'Thank you for registering your interest', 'university' ); ?></h3>
					<p class="success-banner__desc"><?php esc_html_e( 'We\'ll send you helpful information and updates about this programme, the application process, and more.', 'university' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
