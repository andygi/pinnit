/**
 * Pinnit admin settings application.
 *
 * Renders on the Settings > Pinnit screen and talks only to the
 * `pinnit/v1` REST routes; the server enforces `manage_options`.
 *
 * @package
 */

import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	CheckboxControl,
	Notice,
	Spinner,
	ToggleControl,
} from '@wordpress/components';
import {
	createRoot,
	useCallback,
	useEffect,
	useState,
} from '@wordpress/element';
import { __ } from '@wordpress/i18n';

const config =
	typeof window !== 'undefined' && window.pinnitSettings
		? window.pinnitSettings
		: {};

/**
 * Settings form.
 *
 * @param {Object}                                  props                 Component props.
 * @param {Object}                                  props.initialSettings Current settings from the server.
 * @param {Array}                                   props.postTypes       Selectable post types, from the server.
 * @param {string}                                  props.restNamespace   REST namespace, e.g. `pinnit/v1`.
 * @param {string}                                  props.nonce           REST nonce for cookie authentication.
 * @param {( options: object ) => Promise<unknown>} props.api             Fetch function (overridable for tests).
 * @return {import('react').ReactElement} The settings form.
 */
export function PinnitSettings( {
	initialSettings = {},
	postTypes = [],
	restNamespace = 'pinnit/v1',
	nonce = '',
	api = apiFetch,
} ) {
	const [ settings, setSettings ] = useState( initialSettings );
	const [ saved, setSaved ] = useState( initialSettings );
	const [ status, setStatus ] = useState( 'idle' );
	const [ errorMessage, setErrorMessage ] = useState( '' );

	const isDirty = JSON.stringify( settings ) !== JSON.stringify( saved );

	useEffect( () => {
		if ( nonce && api === apiFetch ) {
			api.use( api.createNonceMiddleware( nonce ) );
		}
	}, [ nonce, api ] );

	const update = useCallback( ( key, value ) => {
		setSettings( ( current ) => ( { ...current, [ key ]: value } ) );
		setStatus( 'idle' );
	}, [] );

	const togglePostType = useCallback( ( name, checked ) => {
		setSettings( ( current ) => {
			const existing = Array.isArray( current.allowed_post_types )
				? current.allowed_post_types
				: [];
			const next = checked
				? [ ...existing, name ].filter(
						( value, index, all ) => all.indexOf( value ) === index
					)
				: existing.filter( ( value ) => value !== name );
			return { ...current, allowed_post_types: next };
		} );
		setStatus( 'idle' );
	}, [] );

	const save = useCallback( async () => {
		setStatus( 'saving' );
		setErrorMessage( '' );
		try {
			const result = await api( {
				path: `/${ restNamespace }/settings`,
				method: 'POST',
				data: settings,
			} );
			setSettings( result );
			setSaved( result );
			setStatus( 'saved' );
		} catch ( saveError ) {
			setStatus( 'error' );
			setErrorMessage( describeError( saveError ) );
		}
	}, [ restNamespace, settings, api ] );

	return (
		<form
			className="pinnit-settings"
			onSubmit={ ( event ) => {
				event.preventDefault();
				save();
			} }
		>
			{ 'saving' === status && <Spinner /> }
			{ 'saved' === status && (
				<Notice status="success" isDismissible={ false }>
					{ __( 'Settings saved.', 'pinnit' ) }
				</Notice>
			) }
			{ 'error' === status && (
				<Notice status="error" isDismissible={ false }>
					{ errorMessage }
				</Notice>
			) }

			<ToggleControl
				label={ __( 'Allow guest wishlists', 'pinnit' ) }
				help={ __(
					'Let visitors keep a wishlist in this browser without an account.',
					'pinnit'
				) }
				checked={ !! settings.guest_lists_enabled }
				onChange={ ( value ) => update( 'guest_lists_enabled', value ) }
			/>

			<ToggleControl
				label={ __( 'Enable wishlist sharing', 'pinnit' ) }
				help={ __(
					'Owners can create read-only share links for their wishlist.',
					'pinnit'
				) }
				checked={ !! settings.sharing_enabled }
				onChange={ ( value ) => update( 'sharing_enabled', value ) }
			/>

			<fieldset className="pinnit-settings__post-types">
				<legend>{ __( 'Pinnable content types', 'pinnit' ) }</legend>
				{ postTypes.map( ( postType ) => (
					<CheckboxControl
						key={ postType.name }
						label={ postType.label }
						checked={ (
							settings.allowed_post_types || []
						).includes( postType.name ) }
						onChange={ ( checked ) =>
							togglePostType( postType.name, checked )
						}
					/>
				) ) }
			</fieldset>

			<ToggleControl
				label={ __(
					'Add the wishlist button to posts automatically',
					'pinnit'
				) }
				help={ __(
					'Append the pin/unpin button to the content of single posts. Posts only — pages are never changed. Skipped when the button is already placed with a shortcode or block.',
					'pinnit'
				) }
				checked={ !! settings.auto_insert_button }
				onChange={ ( value ) => update( 'auto_insert_button', value ) }
			/>

			<ToggleControl
				label={ __( 'Delete all data on uninstall', 'pinnit' ) }
				help={ __(
					'When enabled, uninstalling Pinnit permanently removes every wishlist and all settings. Deactivation never deletes data.',
					'pinnit'
				) }
				checked={ !! settings.delete_on_uninstall }
				onChange={ ( value ) => update( 'delete_on_uninstall', value ) }
			/>

			<Button
				variant="primary"
				onClick={ save }
				disabled={ ! isDirty || 'saving' === status }
			>
				{ __( 'Save changes', 'pinnit' ) }
			</Button>
		</form>
	);
}

/**
 * Turn a REST error into a displayable message.
 *
 * @param {Object} error Caught error.
 * @return {string} Message.
 */
function describeError( error ) {
	if ( error && 'rest_forbidden' === error.code ) {
		return __( 'You are not allowed to manage Pinnit settings.', 'pinnit' );
	}
	if ( error && error.message ) {
		return error.message;
	}
	return __( 'The settings could not be saved.', 'pinnit' );
}

/**
 * Mount the app when the settings screen is present.
 *
 * @param {HTMLElement|null} element Mount target.
 * @return {Object|null} React root, or null when no mount point exists.
 */
export function mount(
	element = document.getElementById( 'pinnit-settings-root' )
) {
	if ( ! element ) {
		return null;
	}
	const root = createRoot( element );
	root.render(
		<PinnitSettings
			initialSettings={ config.settings || {} }
			postTypes={ config.postTypes || [] }
			restNamespace={ config.restNamespace || 'pinnit/v1' }
			nonce={ config.nonce || '' }
		/>
	);
	return root;
}

if (
	typeof window !== 'undefined' &&
	document.getElementById( 'pinnit-settings-root' )
) {
	mount();
}
