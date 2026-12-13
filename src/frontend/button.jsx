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
 * Pin (thumbtack) icon (inline, local — no icon library).
 *
 * Icon path from Font Awesome Free 7.3.1 (thumbtack, solid), © Fonticons,
 * Inc., licensed CC BY 4.0 — https://fontawesome.com/license/free.
 * Attribution is also recorded in readme.txt.
 *
 * @param {Object}  props        Props.
 * @param {boolean} props.filled Whether the pin is filled.
 * @return {import('react').ReactElement} SVG icon.
 */
function PinIcon( { filled } ) {
	return (
		<svg
			className="pinnit-button__icon"
			viewBox="0 0 640 640"
			width="18"
			height="18"
			aria-hidden="true"
			focusable="false"
			fill={ filled ? 'currentColor' : 'none' }
			stroke="currentColor"
			strokeWidth="24"
		>
			<path d="M160 96C160 78.3 174.3 64 192 64L448 64C465.7 64 480 78.3 480 96C480 113.7 465.7 128 448 128L418.5 128L428.8 262.1C465.9 283.3 494.6 318.5 507 361.8L510.8 375.2C513.6 384.9 511.6 395.2 505.6 403.3C499.6 411.4 490 416 480 416L160 416C150 416 140.5 411.3 134.5 403.3C128.5 395.3 126.5 384.9 129.3 375.2L133 361.8C145.4 318.5 174 283.3 211.2 262.1L221.5 128L192 128C174.3 128 160 113.7 160 96zM288 464L352 464L352 576C352 593.7 337.7 608 320 608C302.3 608 288 593.7 288 576L288 464z" />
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
 * @param {string}                                props.icon          `heart` (default), `pin`, or `none` (no icon).
 * @param {Object}                                props.labels        Custom button labels; empty values fall back to translations.
 * @param {string}                                props.restNamespace REST namespace.
 * @param {( config: Object ) => Promise<Object>} props.api           Fetch function (overridable for tests).
 * @return {import('react').ReactElement} The button.
 */
export function PinnitButton( {
	itemId,
	initialState = 'none',
	loginRequired = false,
	buttonClasses = '',
	icon = 'heart',
	labels = {},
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

	const labelAdd =
		labels && typeof labels.add === 'string' && labels.add
			? labels.add
			: __( 'Add to wishlist', 'pinnit' );
	const labelRemove =
		labels && typeof labels.remove === 'string' && labels.remove
			? labels.remove
			: __( 'Remove from wishlist', 'pinnit' );
	const labelLogin =
		labels && typeof labels.login === 'string' && labels.login
			? labels.login
			: __( 'Log in to use wishlists.', 'pinnit' );
	let Icon = HeartIcon;
	if ( 'pin' === icon ) {
		Icon = PinIcon;
	} else if ( 'none' === icon ) {
		Icon = null;
	}

	if ( loginRequired ) {
		return (
			<span className="pinnit-button-wrap">
				<button
					type="button"
					className={ `pinnit-button is-login-required wp-element-button ${ extraClasses }`.trim() }
					disabled
				>
					{ labelLogin }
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
				{ Icon && <Icon filled={ pinned } /> }
				<span className="pinnit-button__label">
					{ pinned ? labelRemove : labelAdd }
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
