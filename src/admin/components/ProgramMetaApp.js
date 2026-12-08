/**
 * The "Program details" meta box: academic year, duration and the content-sections repeater.
 */
import { useMemo, useState, useRef, useEffect } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { speak } from '@wordpress/a11y';

import TextField from './TextField';
import SectionCard from './SectionCard';
import { makeSection, toSaved, validate } from '../state';
import useSaveGuard from '../use-save-guard';

export default function ProgramMetaApp( {
	initial,
	inputName,
	maxSections,
	serverErrors,
} ) {
	const [ state, setState ] = useState( initial );
	const [ touched, setTouched ] = useState( {} );
	const [ showAll, setShowAll ] = useState( false );
	const [ notices, setNotices ] = useState( serverErrors );
	const [ focusKey, setFocusKey ] = useState( null );
	const summaryRef = useRef( null );

	const errors = useMemo( () => validate( state ), [ state ] );
	const errorIds = Object.keys( errors );
	const visibleError = ( id ) =>
		showAll || touched[ id ] ? errors[ id ] : '';
	const touch = ( id ) =>
		setTouched( ( prev ) =>
			prev[ id ] ? prev : { ...prev, [ id ]: true }
		);

	useSaveGuard( errorIds.length > 0, () => {
		setShowAll( true );
		if ( summaryRef.current ) {
			summaryRef.current.focus();
		}
	} );

	// Move focus to the title of a section that was just added.
	useEffect( () => {
		if ( focusKey === null ) {
			return;
		}
		const input = document.getElementById( `section-${ focusKey }-title` );
		if ( input ) {
			input.focus();
		}
		setFocusKey( null );
	}, [ focusKey ] );

	const setField = ( field ) => ( value ) =>
		setState( ( prev ) => ( { ...prev, [ field ]: value } ) );

	const updateSection = ( key, changes ) =>
		setState( ( prev ) => ( {
			...prev,
			sections: prev.sections.map( ( section ) =>
				section.key === key ? { ...section, ...changes } : section
			),
		} ) );

	const addSection = () => {
		if ( state.sections.length >= maxSections ) {
			return;
		}
		const section = makeSection();
		setState( ( prev ) => ( {
			...prev,
			sections: [ ...prev.sections, section ],
		} ) );
		setFocusKey( section.key );
		speak( __( 'Section added.', 'university' ) );
	};

	const removeSection = ( key, index ) => {
		const section = state.sections[ index ];
		const hasContent =
			section.title.trim() || section.description.trim() || section.image;

		if (
			hasContent &&
			// A native confirm is enough here: it is keyboard and screen-reader accessible.
			// eslint-disable-next-line no-alert
			! window.confirm(
				__(
					'Remove this section? Its content will be lost when you save.',
					'university'
				)
			)
		) {
			return;
		}
		setState( ( prev ) => ( {
			...prev,
			sections: prev.sections.filter( ( item ) => item.key !== key ),
		} ) );
		speak( __( 'Section removed.', 'university' ) );
	};

	const moveSection = ( index, delta ) => {
		const target = index + delta;
		if ( target < 0 || target >= state.sections.length ) {
			return;
		}
		setState( ( prev ) => {
			const sections = [ ...prev.sections ];
			[ sections[ index ], sections[ target ] ] = [
				sections[ target ],
				sections[ index ],
			];
			return { ...prev, sections };
		} );
		speak(
			sprintf(
				/* translators: %d: new position of the section. */
				__( 'Section moved to position %d.', 'university' ),
				target + 1
			)
		);
	};

	const setAllOpen = ( open ) =>
		setState( ( prev ) => ( {
			...prev,
			sections: prev.sections.map( ( section ) => ( {
				...section,
				open,
			} ) ),
		} ) );

	const count = state.sections.length;
	const atMax = count >= maxSections;
	const showSummary =
		errorIds.length > 0 &&
		( showAll || errorIds.some( ( id ) => touched[ id ] ) );

	return (
		<div className="upm">
			<input
				type="hidden"
				name={ inputName }
				value={ toSaved( state ) }
			/>

			{ notices.length > 0 && (
				<div className="upm-notice upm-notice--error" role="alert">
					<ul>
						{ notices.map( ( message ) => (
							<li key={ message }>{ message }</li>
						) ) }
					</ul>
					<button
						type="button"
						className="upm-link"
						onClick={ () => setNotices( [] ) }
					>
						{ __( 'Dismiss', 'university' ) }
					</button>
				</div>
			) }

			{ showSummary && (
				<div
					className="upm-notice upm-notice--warning"
					ref={ summaryRef }
					tabIndex={ -1 }
					role="status"
				>
					<strong>
						{ sprintf(
							/* translators: %d: number of problems. */
							_n(
								'Fix %d problem before saving:',
								'Fix %d problems before saving:',
								errorIds.length,
								'university'
							),
							errorIds.length
						) }
					</strong>
					<ul>
						{ errorIds.map( ( id ) => (
							<li key={ id }>{ errors[ id ] }</li>
						) ) }
					</ul>
				</div>
			) }

			<section
				className="upm-card"
				aria-labelledby="upm-overview-heading"
			>
				<header className="upm-card__header">
					<h3 id="upm-overview-heading" className="upm-card__title">
						{ __( 'Overview', 'university' ) }
					</h3>
					<p className="upm-card__hint">
						{ __(
							'Shown on the program card and the detail page.',
							'university'
						) }
					</p>
				</header>
				<div className="upm-grid">
					<TextField
						id="academicYear"
						label={ __( 'Academic year', 'university' ) }
						help={ sprintf(
							/* translators: %s: example academic year, typed with a plain hyphen. */
							__( 'For example %s.', 'university' ),
							'2025-26'
						) }
						placeholder="2025-26"
						value={ state.academicYear }
						onChange={ setField( 'academicYear' ) }
						onBlur={ () => touch( 'academicYear' ) }
						error={ visibleError( 'academicYear' ) }
						maxLength={ 7 }
					/>
					<TextField
						id="duration"
						label={ __( 'Duration', 'university' ) }
						help={ __( 'For example 3 Years.', 'university' ) }
						placeholder={ __( '3 Years', 'university' ) }
						value={ state.duration }
						onChange={ setField( 'duration' ) }
						onBlur={ () => touch( 'duration' ) }
						error={ visibleError( 'duration' ) }
						maxLength={ 50 }
					/>
				</div>
			</section>

			<section
				className="upm-card"
				aria-labelledby="upm-sections-heading"
			>
				<header className="upm-card__header upm-card__header--split">
					<div>
						<h3
							id="upm-sections-heading"
							className="upm-card__title"
						>
							{ __( 'Content sections', 'university' ) }
							<span className="upm-badge">
								{ count } / { maxSections }
							</span>
						</h3>
						<p className="upm-card__hint">
							{ __(
								'Shown in this order on the program page.',
								'university'
							) }
						</p>
					</div>
					{ count > 1 && (
						<div className="upm-toolbar">
							<button
								type="button"
								className="upm-link"
								onClick={ () => setAllOpen( true ) }
							>
								{ __( 'Expand all', 'university' ) }
							</button>
							<button
								type="button"
								className="upm-link"
								onClick={ () => setAllOpen( false ) }
							>
								{ __( 'Collapse all', 'university' ) }
							</button>
						</div>
					) }
				</header>

				{ count === 0 ? (
					<div className="upm-empty">
						<p className="upm-empty__title">
							{ __( 'No content sections yet', 'university' ) }
						</p>
						<p className="upm-empty__text">
							{ __(
								'Add sections such as an overview, modules or careers. Each has a title, a description and an optional image.',
								'university'
							) }
						</p>
					</div>
				) : (
					<ol className="upm-sections">
						{ state.sections.map( ( section, index ) => (
							<SectionCard
								key={ section.key }
								section={ section }
								index={ index }
								total={ count }
								titleError={ visibleError(
									`section-${ section.key }-title`
								) }
								onChange={ ( changes ) =>
									updateSection( section.key, changes )
								}
								onTitleBlur={ () =>
									touch( `section-${ section.key }-title` )
								}
								onToggle={ () =>
									updateSection( section.key, {
										open: ! section.open,
									} )
								}
								onMoveUp={ () => moveSection( index, -1 ) }
								onMoveDown={ () => moveSection( index, 1 ) }
								onRemove={ () =>
									removeSection( section.key, index )
								}
							/>
						) ) }
					</ol>
				) }

				<button
					type="button"
					className="upm-button upm-button--add"
					onClick={ addSection }
					disabled={ atMax }
				>
					<span aria-hidden="true">+</span>{ ' ' }
					{ __( 'Add section', 'university' ) }
				</button>
				{ atMax && (
					<p className="upm-card__hint">
						{ sprintf(
							/* translators: %d: maximum number of sections. */
							__(
								'A program can have up to %d sections.',
								'university'
							),
							maxSections
						) }
					</p>
				) }
			</section>
		</div>
	);
}
