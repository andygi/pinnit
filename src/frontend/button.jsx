/**
 * Pinnit pin/unpin button.
 *
 * @package
 */

import apiFetch from '@wordpress/api-fetch';
import { useCallback, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

/**
 * Heart icon (inline, local — no icon library).
 *
 * @param {Object}  props        Props.
 * @param {boolean} props.filled Whether the heart is filled.
 * @return {import('react').ReactElement} SVG icon.
 */
function HeartIcon( { filled } ) {
	return (
		<svg
			className="pinnit-button__icon"
			viewBox="0 0 24 24"
			width="18"
			height="18"
			aria-hidden="true"
			focusable="false"
			fill={ filled ? 'currentColor' : 'none' }
			stroke="currentColor"
			strokeWidth="2"
		>
			<path d="M12 21s-7.5-4.6-10-9.3C.4 8.6 2 4.5 5.8 4.1c2.2-.2 4 .9 5.2 2.6A5.7 5.7 0 0 1 16.2 4c3.8.4 5.4 4.5 3.8 7.7C17.5 16.4 12 21 12 21z" />
		</svg>
	);
}

/**
 * Pin/unpin toggle for a single item.
 *
 * @param {Object}                                props               Component props.
 * @param {number}                                props.itemId        Post ID.
 * @param {string}                                props.initialState  `pinned` or `none`.
 * @param {boolean}                               props.loginRequired Guest lists are disabled and the viewer is logged out.
 * @param {string}                                props.buttonClasses Extra space-separated CSS classes from the button class setting.
 * @param {string}                                props.restNamespace REST namespace.
 * @param {( config: Object ) => Promise<Object>} props.api           Fetch function (overridable for tests).
 * @return {import('react').ReactElement} The button.
 */
export function PinnitButton( {
	itemId,
	initialState = 'none',
	loginRequired = false,
	buttonClasses = '',
	restNamespace = 'pinnit/v1',
	api = apiFetch,
} ) {
	const [ pinned, setPinned ] = useState( 'pinned' === initialState );
	const [ busy, setBusy ] = useState( false );
	const [ message, setMessage ] = useState( '' );

	const toggle = useCallback( async () => {
		if ( busy ) {
			return;
		}
		setBusy( true );
		setMessage( '' );

		const nextPinned = ! pinned;
		try {
			if ( nextPinned ) {
				await api( {
					path: `/${ restNamespace }/items`,
					method: 'POST',
					data: { item_id: itemId },
				} );
			} else {
				await api( {
					path: `/${ restNamespace }/items/${ itemId }`,
					method: 'DELETE',
				} );
			}
			setPinned( nextPinned );
			setMessage(
				nextPinned
					? __( 'Added to your wishlist.', 'pinnit' )
					: __( 'Removed from your wishlist.', 'pinnit' )
			);
		} catch ( error ) {
			setMessage(
				error && error.message
					? error.message
					: __( 'Something went wrong. Please try again.', 'pinnit' )
			);
		} finally {
			setBusy( false );
		}
	}, [ busy, itemId, pinned, restNamespace, api ] );

	const extraClasses =
		typeof buttonClasses === 'string' ? buttonClasses.trim() : '';

	if ( loginRequired ) {
		return (
			<span className="pinnit-button-wrap">
				<button
					type="button"
					className={ `pinnit-button is-login-required wp-element-button ${ extraClasses }`.trim() }
					disabled
				>
					{ __( 'Log in to use wishlists.', 'pinnit' ) }
				</button>
			</span>
		);
	}

	return (
		<span className="pinnit-button-wrap">
			<button
				type="button"
				className={ `pinnit-button ${ pinned ? 'is-pinned' : '' } wp-element-button ${ extraClasses }`
					.replace( /\s+/g, ' ' )
					.trim() }
				aria-pressed={ pinned }
				aria-busy={ busy }
				disabled={ busy }
				onClick={ toggle }
			>
				<HeartIcon filled={ pinned } />
				<span className="pinnit-button__label">
					{ pinned
						? __( 'Remove from wishlist', 'pinnit' )
						: __( 'Add to wishlist', 'pinnit' ) }
				</span>
			</button>
			<span
				className="pinnit-button__status screen-reader-text"
				aria-live="polite"
			>
				{ message }
			</span>
		</span>
	);
}
