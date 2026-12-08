/**
 * One row of the content-sections repeater: a collapsible card with move and remove controls.
 */
import { __, sprintf } from '@wordpress/i18n';

import TextField from './TextField';
import ImagePicker from './ImagePicker';

const Icon = ( { path } ) => (
	<svg
		width="18"
		height="18"
		viewBox="0 0 24 24"
		aria-hidden="true"
		focusable="false"
	>
		<path
			d={ path }
			fill="none"
			stroke="currentColor"
			strokeWidth="2"
			strokeLinecap="round"
			strokeLinejoin="round"
		/>
	</svg>
);

const ICONS = {
	up: 'M6 15l6-6 6 6',
	down: 'M6 9l6 6 6-6',
	remove: 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
	chevron: 'M9 6l6 6-6 6',
};

export default function SectionCard( {
	section,
	index,
	total,
	titleError,
	onChange,
	onTitleBlur,
	onToggle,
	onMoveUp,
	onMoveDown,
	onRemove,
} ) {
	const id = `section-${ section.key }`;
	const number = index + 1;
	const heading =
		section.title.trim() || __( 'Untitled section', 'university' );
	const label = sprintf(
		/* translators: 1: section number, 2: section title. */
		__( 'Section %1$d: %2$s', 'university' ),
		number,
		heading
	);

	const classes = [
		'upm-section',
		section.open ? 'is-open' : '',
		titleError ? 'has-error' : '',
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<li className={ classes }>
			<div className="upm-section__bar">
				<button
					type="button"
					className="upm-section__toggle"
					aria-expanded={ section.open }
					aria-controls={ `${ id }-body` }
					onClick={ onToggle }
				>
					<span className="upm-section__chevron">
						<Icon path={ ICONS.chevron } />
					</span>
					<span className="upm-section__number" aria-hidden="true">
						{ number }
					</span>
					<span className="upm-section__heading">
						<span className="screen-reader-text">{ label }</span>
						<span aria-hidden="true">{ heading }</span>
					</span>
					{ section.image > 0 &&
						! section.open &&
						section.imageUrl && (
							<img
								className="upm-section__thumb"
								src={ section.imageUrl }
								alt=""
							/>
						) }
				</button>

				<div className="upm-section__actions">
					<button
						type="button"
						className="upm-icon-button"
						onClick={ onMoveUp }
						disabled={ index === 0 }
						aria-label={ sprintf(
							/* translators: %s: section label. */ __(
								'Move up: %s',
								'university'
							),
							label
						) }
						title={ __( 'Move up', 'university' ) }
					>
						<Icon path={ ICONS.up } />
					</button>
					<button
						type="button"
						className="upm-icon-button"
						onClick={ onMoveDown }
						disabled={ index === total - 1 }
						aria-label={ sprintf(
							/* translators: %s: section label. */ __(
								'Move down: %s',
								'university'
							),
							label
						) }
						title={ __( 'Move down', 'university' ) }
					>
						<Icon path={ ICONS.down } />
					</button>
					<button
						type="button"
						className="upm-icon-button upm-icon-button--danger"
						onClick={ onRemove }
						aria-label={ sprintf(
							/* translators: %s: section label. */ __(
								'Remove: %s',
								'university'
							),
							label
						) }
						title={ __( 'Remove', 'university' ) }
					>
						<Icon path={ ICONS.remove } />
					</button>
				</div>
			</div>

			<div
				id={ `${ id }-body` }
				className="upm-section__body"
				hidden={ ! section.open }
			>
				<div className="upm-section__fields">
					<TextField
						id={ `${ id }-title` }
						label={ __( 'Title', 'university' ) }
						value={ section.title }
						onChange={ ( title ) => onChange( { title } ) }
						onBlur={ onTitleBlur }
						error={ titleError }
						maxLength={ 200 }
					/>
					<TextField
						id={ `${ id }-description` }
						label={ __( 'Description', 'university' ) }
						help={ __(
							'Basic HTML such as links and lists is allowed.',
							'university'
						) }
						value={ section.description }
						onChange={ ( description ) =>
							onChange( { description } )
						}
						multiline
					/>
				</div>
				<ImagePicker
					id={ `${ id }-image` }
					imageId={ section.image }
					imageUrl={ section.imageUrl }
					imageAlt={ section.imageAlt }
					onChange={ ( image ) => onChange( image ) }
				/>
			</div>
		</li>
	);
}
