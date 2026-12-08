/**
 * Pinnit wishlist list, share box, and shared read-only view.
 *
 * @package
 */

import apiFetch from '@wordpress/api-fetch';
import { useCallback, useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * Read a user-facing message from a REST error.
 *
 * @param {Object} error    REST error.
 * @param {string} fallback Fallback message.
 * @return {string} Message.
 */
function errorMessage( error, fallback ) {
	return error && error.message ? error.message : fallback;
}

/**
 * Wishlist list component (own list, shared view, or login-required state).
 *
 * @param {Object}                                props                Component props.
 * @param {Array}                                 props.initialItems   Server-rendered first page items.
 * @param {number}                                props.total          Total pinned items.
 * @param {number}                                props.perPage        Page size.
 * @param {boolean}                               props.shared         Read-only shared view.
 * @param {boolean}                               props.shareBox       Show share-link management (own list).
 * @param {boolean}                               props.showCount      Show the visible item count.
 * @param {string}                                props.initialShareId Existing share handle, if any.
 * @param {string}                                props.shareId        Share ID (shared view).
 * @param {boolean}                               props.invalidShare   The share link is not valid.
 * @param {boolean}                               props.loginRequired  Viewer has no wishlist identity.
 * @param {string}                                props.buttonClasses  Extra CSS classes for every button Pinnit renders.
 * @param {Object}                                props.labels         Custom button labels; empty values fall back to translations.
 * @param {string}                                props.restNamespace  REST namespace.
 * @param {( config: Object ) => Promise<Object>} props.api            Fetch function (overridable for tests).
 * @return {import('react').ReactElement} The list.
 */
export function PinnitList( {
	initialItems = [],
	total: initialTotal = 0,
	perPage = 20,
	shared = false,
	shareBox = false,
	showCount = false,
	initialShareId = null,
	shareId = null,
	invalidShare = false,
	loginRequired = false,
	buttonClasses = '',
	labels = {},
	restNamespace = 'pinnit/v1',
	api = apiFetch,
} ) {
	const extraClasses =
		typeof buttonClasses === 'string' ? buttonClasses.trim() : '';

	/**
	 * Custom button label, or the given translated default when empty.
	 *
	 * @param {string} key      Label key.
	 * @param {string} _default Translated default.
	 * @return {string} Label text.
	 */
	function label( key, _default ) {
		const custom =
			labels && typeof labels[ key ] === 'string'
				? labels[ key ].trim()
				: '';
		return custom || _default;
	}

	const buttonClass = ( structural ) =>
		`${ structural } ${ extraClasses }`.trim();

	const [ items, setItems ] = useState( initialItems );
	const [ total, setTotal ] = useState( initialTotal );
	const [ page, setPage ] = useState( 1 );
	const [ loading, setLoading ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ shareIdState, setShareIdState ] = useState(
		shared ? shareId : initialShareId
	);
	const [ shareBusy, setShareBusy ] = useState( false );

	const basePath = shared
		? `/${ restNamespace }/share/${ shareId }`
		: `/${ restNamespace }/items`;

	// The share link points at the page the viewer is on (the page that
	// renders this wishlist), with the share ID as the query argument.
	const shareUrl = useMemo( () => {
		if ( ! shareIdState ) {
			return null;
		}

		try {
			const url = new URL( window.location.href );
			url.searchParams.set( 'pinnit_share', shareIdState );
			return url.toString();
		} catch {
			return `${ window.location.origin }/?pinnit_share=${ shareIdState }`;
		}
	}, [ shareIdState ] );

	const loadPage = useCallback(
		async ( nextPage ) => {
			setLoading( true );
			setError( '' );
			try {
				const result = await api( {
					path: `${ basePath }?page=${ nextPage }&per_page=${ perPage }`,
					method: 'GET',
				} );
				setItems( result.items || [] );
				setTotal( result.total || 0 );
				setPage( nextPage );
			} catch ( fetchError ) {
				setError(
					errorMessage(
						fetchError,
						__( 'The wishlist could not be loaded.', 'pinnit' )
					)
				);
			} finally {
				setLoading( false );
			}
		},
		[ api, basePath, perPage ]
	);

	const removeItem = useCallback(
		async ( itemId ) => {
			setError( '' );
			try {
				await api( {
					path: `/${ restNamespace }/items/${ itemId }`,
					method: 'DELETE',
				} );
				const remaining = items.filter(
					( item ) => item.id !== itemId
				);
				setItems( remaining );
				setTotal( ( current ) => Math.max( 0, current - 1 ) );
			} catch ( removeError ) {
				setError(
					errorMessage(
						removeError,
						__( 'The item could not be removed.', 'pinnit' )
					)
				);
			}
		},
		[ api, items, restNamespace ]
	);

	const createShare = useCallback( async () => {
		setShareBusy( true );
		setError( '' );
		try {
			const result = await api( {
				path: `/${ restNamespace }/share`,
				method: 'POST',
			} );
			setShareIdState( result.share_id );
		} catch ( shareError ) {
			setError(
				errorMessage(
					shareError,
					__( 'The share link could not be created.', 'pinnit' )
				)
			);
		} finally {
			setShareBusy( false );
		}
	}, [ api, restNamespace ] );

	const revokeShare = useCallback( async () => {
		setShareBusy( true );
		setError( '' );
		try {
			await api( {
				path: `/${ restNamespace }/share`,
				method: 'DELETE',
			} );
			setShareIdState( null );
		} catch ( revokeError ) {
			setError(
				errorMessage(
					revokeError,
					__( 'The share link could not be removed.', 'pinnit' )
				)
			);
		} finally {
			setShareBusy( false );
		}
	}, [ api, restNamespace ] );

	const clearList = useCallback( async () => {
		setError( '' );
		try {
			await api( {
				path: `/${ restNamespace }/items`,
				method: 'DELETE',
			} );
			setItems( [] );
			setTotal( 0 );
		} catch ( clearError ) {
			setError(
				errorMessage(
					clearError,
					__( 'The wishlist could not be cleared.', 'pinnit' )
				)
			);
		}
	}, [ api, restNamespace ] );

	if ( invalidShare ) {
		return (
			<p className="pinnit-list__empty" role="status">
				{ __( 'This wishlist link is not valid.', 'pinnit' ) }
			</p>
		);
	}

	if ( loginRequired ) {
		return (
			<p className="pinnit-list__empty" role="status">
				{ __( 'Log in to use wishlists.', 'pinnit' ) }
			</p>
		);
	}

	const pages = Math.max( 1, Math.ceil( total / perPage ) );

	return (
		<div className={ shared ? 'pinnit-list is-shared' : 'pinnit-list' }>
			{ shared && (
				<p className="pinnit-list__notice" role="status">
					{ __(
						'You are viewing a shared wishlist. It is read-only.',
						'pinnit'
					) }
				</p>
			) }

			{ error && (
				<p className="pinnit-list__error" role="alert">
					{ error }{ ' ' }
					<button
						type="button"
						className={ buttonClass( 'pinnit-list__retry' ) }
						onClick={ () => loadPage( page ) }
					>
						{ label( 'retry', __( 'Retry', 'pinnit' ) ) }
					</button>
				</p>
			) }

			{ showCount && total > 0 && (
				<p className="pinnit-list__count">
					{ sprintf(
						/* translators: %d: number of items. */
						__( 'Total items: %d', 'pinnit' ),
						total
					) }
				</p>
			) }

			{ 0 === total && ! loading && (
				<p className="pinnit-list__empty" role="status">
					{ shared
						? __( 'This wishlist is empty.', 'pinnit' )
						: __( 'Your wishlist is empty.', 'pinnit' ) }
				</p>
			) }

			{ items.length > 0 && (
				<ul className="pinnit-list__items">
					{ ' ' }
					{ items.map( ( item ) => (
						<li key={ item.id } className="pinnit-list__item">
							<a href={ item.url }>{ item.title }</a>
							{ ! shared && (
								<button
									type="button"
									className={ buttonClass(
										'pinnit-list__remove'
									) }
									aria-label={ sprintf(
										/* translators: %s: item title. */
										__(
											'Remove %s from your wishlist',
											'pinnit'
										),
										item.title
									) }
									onClick={ () => removeItem( item.id ) }
								>
									{ label(
										'remove_item',
										__( 'Remove', 'pinnit' )
									) }
								</button>
							) }
						</li>
					) ) }
				</ul>
			) }

			{ ! shared && total > 0 && (
				<button
					type="button"
					className={ buttonClass( 'pinnit-list__clear' ) }
					onClick={ clearList }
				>
					{ label( 'clear_list', __( 'Clear list', 'pinnit' ) ) }
				</button>
			) }

			{ loading && (
				<p className="pinnit-list__loading">
					{ __( 'Loading…', 'pinnit' ) }
				</p>
			) }

			{ pages > 1 && (
				<nav
					className="pinnit-list__pagination"
					aria-label={ __( 'Wishlist pages', 'pinnit' ) }
				>
					<button
						type="button"
						className={ buttonClass( 'pinnit-list__page-prev' ) }
						disabled={ 1 === page || loading }
						onClick={ () => loadPage( page - 1 ) }
					>
						{ label( 'previous', __( 'Previous', 'pinnit' ) ) }
					</button>
					<span
						className="pinnit-list__page-status"
						aria-live="polite"
					>
						{ sprintf(
							/* translators: 1: current page, 2: total pages. */
							__( 'Page %1$d of %2$d', 'pinnit' ),
							page,
							pages
						) }
					</span>
					<button
						type="button"
						className={ buttonClass( 'pinnit-list__page-next' ) }
						disabled={ pages === page || loading }
						onClick={ () => loadPage( page + 1 ) }
					>
						{ label( 'next', __( 'Next', 'pinnit' ) ) }
					</button>
				</nav>
			) }

			{ shareBox && ! shared && (
				<div className="pinnit-share">
					{ shareUrl ? (
						<>
							<label
								className="screen-reader-text"
								htmlFor="pinnit-share-url"
							>
								{ __( 'Share link', 'pinnit' ) }
							</label>
							<input
								id="pinnit-share-url"
								type="url"
								readOnly
								value={ shareUrl }
								onFocus={ ( event ) => event.target.select() }
							/>
							<button
								type="button"
								className={ buttonClass(
									'pinnit-share__copy'
								) }
								onClick={ () => {
									const input =
										document.getElementById(
											'pinnit-share-url'
										);
									if ( input ) {
										input.select();
										document.execCommand( 'copy' );
									}
								} }
							>
								{ label(
									'copy_link',
									__( 'Copy link', 'pinnit' )
								) }
							</button>
							<button
								type="button"
								className={ buttonClass(
									'pinnit-share__revoke'
								) }
								disabled={ shareBusy }
								onClick={ revokeShare }
							>
								{ label(
									'disable_sharing',
									__( 'Disable sharing', 'pinnit' )
								) }
							</button>
						</>
					) : (
						<button
							type="button"
							className={ buttonClass( 'pinnit-share__create' ) }
							disabled={ shareBusy }
							onClick={ createShare }
						>
							{ label(
								'create_share',
								__( 'Create share link', 'pinnit' )
							) }
						</button>
					) }
				</div>
			) }
		</div>
	);
}
