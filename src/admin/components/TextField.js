/**
 * Labelled text input or textarea with help text and an error message.
 *
 * Any other props (placeholder, maxLength…) are passed to the control.
 *
 * @param {Object}                  props             Component props.
 * @param {string}                  props.id          Control id.
 * @param {string}                  props.label       Visible label.
 * @param {string}                  [props.help]      Help text below the control.
 * @param {string}                  [props.error]     Error message; marks the control invalid.
 * @param {string}                  props.value       Current value.
 * @param {(value: string) => void} props.onChange    Called with the new value.
 * @param {() => void}              [props.onBlur]    Called when the control loses focus.
 * @param {boolean}                 [props.multiline] Render a textarea.
 */
export default function TextField( {
	id,
	label,
	help,
	error,
	value,
	onChange,
	onBlur,
	multiline = false,
	...rest
} ) {
	const helpId = help ? `${ id }-help` : undefined;
	const errorId = error ? `${ id }-error` : undefined;
	const describedBy =
		[ helpId, errorId ].filter( Boolean ).join( ' ' ) || undefined;
	const Tag = multiline ? 'textarea' : 'input';

	return (
		<div className={ `upm-field${ error ? ' upm-field--error' : '' }` }>
			<label className="upm-field__label" htmlFor={ id }>
				{ label }
			</label>
			<Tag
				id={ id }
				className="upm-field__control"
				type={ multiline ? undefined : 'text' }
				rows={ multiline ? 4 : undefined }
				value={ value }
				onChange={ ( event ) => onChange( event.target.value ) }
				onBlur={ onBlur }
				aria-invalid={ error ? 'true' : undefined }
				aria-describedby={ describedBy }
				{ ...rest }
			/>
			{ help && (
				<p id={ helpId } className="upm-field__help">
					{ help }
				</p>
			) }
			{ error && (
				<p id={ errorId } className="upm-field__error">
					{ error }
				</p>
			) }
		</div>
	);
}
