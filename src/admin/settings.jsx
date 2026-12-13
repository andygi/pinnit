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
	PanelBody,
	SelectControl,
	Spinner,
	TextControl,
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

	const updateLabel = useCallback( ( key, value ) => {
		setSettings( ( current ) => ( {
			...current,
			button_labels: {
				...( current.button_labels || {} ),
				[ key ]: value,
			},
		} ) );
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

			<PanelBody
				title={ __( 'Set up wishlists in three steps', 'pinnit' ) }
				initialOpen
				className="pinnit-settings__setup"
			>
				<ol>
					<li>
						{ __(
							'Add a wishlist button and a wishlist list to a page with the `pinnit/list` block or the `[pinnit_button]` / `[pinnit_list]` shortcodes.',
							'pinnit'
						) }
					</li>
					<li>
						{ __(
							'Under “Where the wishlist button appears”, choose which content types visitors can pin.',
							'pinnit'
						) }
					</li>
					<li>
						{ __(
							'Under “How visitors use wishlists”, decide whether guests (logged-out visitors) can keep a list and whether owners can share it.',
							'pinnit'
						) }
					</li>
				</ol>
				<p>
					{ __(
						'Full instructions live in the Pinnit user guide (docs/user-guide.md).',
						'pinnit'
					) }
				</p>
			</PanelBody>

			<PanelBody
				title={ __( 'How visitors use wishlists', 'pinnit' ) }
				initialOpen
			>
				<ToggleControl
					label={ __( 'Allow guest wishlists', 'pinnit' ) }
					help={ __(
						'Let visitors keep a wishlist in this browser without an account. Each visitor gets a private, anonymous list tied to a browser cookie that expires after 30 days. Logged-out visitors see a log-in prompt instead when this is off.',
						'pinnit'
					) }
					checked={ !! settings.guest_lists_enabled }
					onChange={ ( value ) =>
						update( 'guest_lists_enabled', value )
					}
				/>

				<ToggleControl
					label={ __( 'Enable wishlist sharing', 'pinnit' ) }
					help={ __(
						'Owners get a “Share list” box that creates a read-only link to their wishlist. Anyone with the link can view the list; nobody can change it. Sharing can be turned off per link at any time.',
						'pinnit'
					) }
					checked={ !! settings.sharing_enabled }
					onChange={ ( value ) => update( 'sharing_enabled', value ) }
				/>
			</PanelBody>

			<PanelBody
				title={ __( 'Where the wishlist button appears', 'pinnit' ) }
				initialOpen
			>
				<fieldset className="pinnit-settings__post-types">
					<legend>
						{ __( 'Pinnable content types', 'pinnit' ) }
					</legend>
					<p className="description">
						{ __(
							'Visitors can pin items of these types. Existing pins of a type you remove stay stored but disappear from public lists.',
							'pinnit'
						) }
					</p>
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
					onChange={ ( value ) =>
						update( 'auto_insert_button', value )
					}
				/>
			</PanelBody>

			<PanelBody
				title={ __( 'Button appearance', 'pinnit' ) }
				initialOpen
			>
				<SelectControl
					label={ __( 'Button icon', 'pinnit' ) }
					help={ __(
						'Icon shown on the pin/unpin button. The heart is filled when an item is pinned; the pin works the same way. Choose “No icon” for a text-only button.',
						'pinnit'
					) }
					value={ settings.button_icon || 'heart' }
					options={ [
						{
							value: 'heart',
							label: __( 'Heart', 'pinnit' ),
						},
						{
							value: 'pin',
							label: __( 'Pin (thumbtack)', 'pinnit' ),
						},
						{
							value: 'none',
							label: __( 'No icon', 'pinnit' ),
						},
					] }
					onChange={ ( value ) => update( 'button_icon', value ) }
				/>

				<PanelBody
					title={ __( 'Custom button labels (optional)', 'pinnit' ) }
					initialOpen={ false }
				>
					<p className="description">
						{ __(
							'Custom button labels. Leave a field empty to use Pinnit’s standard wording in the site’s current language — translations and string-translation plugins keep working.',
							'pinnit'
						) }
					</p>
					<TextControl
						label={ __( '“Add to wishlist” label', 'pinnit' ) }
						placeholder={ __( 'Add to wishlist', 'pinnit' ) }
						value={ settings.button_labels?.add || '' }
						onChange={ ( value ) => updateLabel( 'add', value ) }
					/>
					<TextControl
						label={ __( '“Remove from wishlist” label', 'pinnit' ) }
						placeholder={ __( 'Remove from wishlist', 'pinnit' ) }
						value={ settings.button_labels?.remove || '' }
						onChange={ ( value ) => updateLabel( 'remove', value ) }
					/>
					<TextControl
						label={ __(
							'“Log in to use wishlists” label',
							'pinnit'
						) }
						placeholder={ __(
							'Log in to use wishlists.',
							'pinnit'
						) }
						value={ settings.button_labels?.login || '' }
						onChange={ ( value ) => updateLabel( 'login', value ) }
					/>
					<h4>{ __( 'List buttons', 'pinnit' ) }</h4>
					<TextControl
						label={ __( '“Retry” label', 'pinnit' ) }
						placeholder={ __( 'Retry', 'pinnit' ) }
						value={ settings.button_labels?.retry || '' }
						onChange={ ( value ) => updateLabel( 'retry', value ) }
					/>
					<TextControl
						label={ __( '“Remove” (list item) label', 'pinnit' ) }
						placeholder={ __( 'Remove', 'pinnit' ) }
						value={ settings.button_labels?.remove_item || '' }
						onChange={ ( value ) =>
							updateLabel( 'remove_item', value )
						}
					/>
					<TextControl
						label={ __( '“Clear list” label', 'pinnit' ) }
						placeholder={ __( 'Clear list', 'pinnit' ) }
						value={ settings.button_labels?.clear_list || '' }
						onChange={ ( value ) =>
							updateLabel( 'clear_list', value )
						}
					/>
					<TextControl
						label={ __( '“Previous” label', 'pinnit' ) }
						placeholder={ __( 'Previous', 'pinnit' ) }
						value={ settings.button_labels?.previous || '' }
						onChange={ ( value ) =>
							updateLabel( 'previous', value )
						}
					/>
					<TextControl
						label={ __( '“Next” label', 'pinnit' ) }
						placeholder={ __( 'Next', 'pinnit' ) }
						value={ settings.button_labels?.next || '' }
						onChange={ ( value ) => updateLabel( 'next', value ) }
					/>
					<TextControl
						label={ __( '“Copy link” label', 'pinnit' ) }
						placeholder={ __( 'Copy link', 'pinnit' ) }
						value={ settings.button_labels?.copy_link || '' }
						onChange={ ( value ) =>
							updateLabel( 'copy_link', value )
						}
					/>
					<TextControl
						label={ __( '“Disable sharing” label', 'pinnit' ) }
						placeholder={ __( 'Disable sharing', 'pinnit' ) }
						value={ settings.button_labels?.disable_sharing || '' }
						onChange={ ( value ) =>
							updateLabel( 'disable_sharing', value )
						}
					/>
					<TextControl
						label={ __( '“Create share link” label', 'pinnit' ) }
						placeholder={ __( 'Create share link', 'pinnit' ) }
						value={ settings.button_labels?.create_share || '' }
						onChange={ ( value ) =>
							updateLabel( 'create_share', value )
						}
					/>
				</PanelBody>

				<TextControl
					label={ __( 'Button CSS classes (optional)', 'pinnit' ) }
					help={ __(
						'Extra CSS class names (space-separated) applied to every button Pinnit renders — the pin/unpin button and all wishlist list buttons — so they can match your theme’s button styles. Pinnit’s own classes and the shared WordPress `wp-element-button` class on the pin button are always kept. Anything that is not a valid class name is removed on save.',
						'pinnit'
					) }
					value={ settings.button_css_classes || '' }
					onChange={ ( value ) =>
						update( 'button_css_classes', value )
					}
				/>
			</PanelBody>

			<PanelBody title={ __( 'Data and privacy', 'pinnit' ) } initialOpen>
				<ToggleControl
					label={ __( 'Delete all data on uninstall', 'pinnit' ) }
					help={ __(
						'When enabled, uninstalling Pinnit permanently removes every wishlist and all settings. Deactivation never deletes data.',
						'pinnit'
					) }
					checked={ !! settings.delete_on_uninstall }
					onChange={ ( value ) =>
						update( 'delete_on_uninstall', value )
					}
				/>
			</PanelBody>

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
