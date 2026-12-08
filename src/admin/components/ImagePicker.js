/**
 * Optional section image, picked from the Media Library through wp.media.
 */
import { useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

const EMPTY = { image: 0, imageUrl: '', imageAlt: '' };

export default function ImagePicker( {
	id,
	imageId,
	imageUrl,
	imageAlt,
	onChange,
} ) {
	const frameRef = useRef( null );
	const currentIdRef = useRef( imageId );
	currentIdRef.current = imageId;
	const mediaAvailable = !! ( window.wp && window.wp.media );

	const openLibrary = () => {
		if ( ! mediaAvailable ) {
			return;
		}

		if ( ! frameRef.current ) {
			frameRef.current = window.wp.media( {
				title: __( 'Choose a section image', 'university' ),
				button: { text: __( 'Use this image', 'university' ) },
				library: { type: 'image' },
				multiple: false,
			} );

			frameRef.current.on( 'select', () => {
				const attachment = frameRef.current
					.state()
					.get( 'selection' )
					.first()
					.toJSON();
				const sizes = attachment.sizes || {};
				const preview =
					( sizes.medium || sizes.large || sizes.full || {} ).url ||
					attachment.url;

				onChange( {
					image: attachment.id,
					imageUrl: preview,
					imageAlt: attachment.alt || '',
				} );
			} );

			// Preselect the current image when replacing it.
			frameRef.current.on( 'open', () => {
				const selection = frameRef.current.state().get( 'selection' );
				const current = currentIdRef.current;
				selection.reset(
					current ? [ window.wp.media.attachment( current ) ] : []
				);
			} );
		}

		frameRef.current.open();
	};

	return (
		<div className="upm-image">
			<span className="upm-field__label" id={ `${ id }-label` }>
				{ __( 'Image (optional)', 'university' ) }
			</span>

			{ imageId > 0 ? (
				<div className="upm-image__preview">
					{ imageUrl ? (
						<img src={ imageUrl } alt={ imageAlt } />
					) : (
						<p className="upm-image__missing">
							{ __(
								'This image is no longer in the Media Library.',
								'university'
							) }
						</p>
					) }
					<div className="upm-image__actions">
						<button
							type="button"
							className="upm-button upm-button--secondary"
							onClick={ openLibrary }
							disabled={ ! mediaAvailable }
						>
							{ __( 'Replace', 'university' ) }
						</button>
						<button
							type="button"
							className="upm-link upm-link--danger"
							onClick={ () => onChange( EMPTY ) }
						>
							{ __( 'Remove image', 'university' ) }
						</button>
					</div>
				</div>
			) : (
				<button
					type="button"
					className="upm-image__drop"
					onClick={ openLibrary }
					disabled={ ! mediaAvailable }
					aria-describedby={ `${ id }-label` }
				>
					<svg
						width="28"
						height="28"
						viewBox="0 0 24 24"
						aria-hidden="true"
						focusable="false"
					>
						<path
							d="M4 16l4.5-4.5a2 2 0 012.8 0L16 16m-2-2l1.5-1.5a2 2 0 012.8 0L20 14M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2zm8-12h.01"
							fill="none"
							stroke="currentColor"
							strokeWidth="1.6"
							strokeLinecap="round"
							strokeLinejoin="round"
						/>
					</svg>
					<span>{ __( 'Choose image', 'university' ) }</span>
				</button>
			) }
		</div>
	);
}
