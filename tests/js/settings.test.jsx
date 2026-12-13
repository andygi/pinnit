/**
 * Tests for the Pinnit admin settings application.
 *
 * @package
 */

import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { PinnitSettings } from '../../src/admin/settings.jsx';

const initialSettings = {
	guest_lists_enabled: true,
	sharing_enabled: true,
	allowed_post_types: [ 'post', 'page' ],
	auto_insert_button: false,
	button_css_classes: '',
	delete_on_uninstall: false,
};

const postTypes = [
	{ name: 'post', label: 'Post' },
	{ name: 'page', label: 'Page' },
	{ name: 'product', label: 'Product' },
];

function renderApp( props = {} ) {
	const api = vi.fn();
	return {
		api,
		...render(
			<PinnitSettings
				initialSettings={ initialSettings }
				postTypes={ postTypes }
				restNamespace="pinnit/v1"
				nonce="test-nonce"
				api={ api }
				{ ...props }
			/>
		),
	};
}

describe( 'PinnitSettings', () => {
	it( 'renders the current settings', () => {
		renderApp();
		expect( screen.getByLabelText( 'Allow guest wishlists' ).checked ).toBe(
			true
		);
		expect(
			screen.getByLabelText( 'Enable wishlist sharing' ).checked
		).toBe( true );
		expect( screen.getByLabelText( 'Post' ).checked ).toBe( true );
		expect( screen.getByLabelText( 'Product' ).checked ).toBe( false );
	} );

	it( 'disables saving until a change is made', () => {
		renderApp();
		expect(
			screen.getByRole( 'button', { name: 'Save changes' } ).disabled
		).toBe( true );
		fireEvent.click( screen.getByLabelText( 'Enable wishlist sharing' ) );
		expect(
			screen.getByRole( 'button', { name: 'Save changes' } ).disabled
		).toBe( false );
	} );

	it( 'saves the full settings object over REST', async () => {
		const { api } = renderApp();
		api.mockResolvedValue( { ...initialSettings, sharing_enabled: false } );

		fireEvent.click( screen.getByLabelText( 'Enable wishlist sharing' ) );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Save changes' } )
		);

		await waitFor( () =>
			expect( api ).toHaveBeenCalledWith( {
				path: '/pinnit/v1/settings',
				method: 'POST',
				data: { ...initialSettings, sharing_enabled: false },
			} )
		);
		expect( await screen.findByText( 'Settings saved.' ) ).toBeTruthy();
	} );

	it( 'saves the button CSS class setting', async () => {
		const { api } = renderApp();
		api.mockResolvedValue( {
			...initialSettings,
			button_css_classes: 'theme-cta',
		} );

		fireEvent.change(
			screen.getByLabelText( 'Button CSS classes (optional)' ),
			{ target: { value: 'theme-cta' } }
		);
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Save changes' } )
		);

		await waitFor( () =>
			expect( api ).toHaveBeenCalledWith( {
				path: '/pinnit/v1/settings',
				method: 'POST',
				data: { ...initialSettings, button_css_classes: 'theme-cta' },
			} )
		);
		// The notice and its a11y-speak mirror both carry the text.
		await waitFor( () =>
			expect(
				screen.getAllByText( 'Settings saved.' ).length
			).toBeGreaterThan( 0 )
		);
	} );

	it( 'groups settings into plain-language sections with a setup panel', () => {
		renderApp();
		expect(
			screen.getByText( 'Set up wishlists in three steps' )
		).toBeTruthy();
		expect( screen.getByText( 'How visitors use wishlists' ) ).toBeTruthy();
		expect(
			screen.getByText( 'Where the wishlist button appears' )
		).toBeTruthy();
		expect( screen.getByText( 'Button appearance' ) ).toBeTruthy();
		expect( screen.getByText( 'Data and privacy' ) ).toBeTruthy();
	} );

	it( 'shows an error when the server rejects the save', async () => {
		const { api } = renderApp();
		api.mockRejectedValue( {
			code: 'pinnit_rest_forbidden',
			message: 'You are not allowed to manage Pinnit settings.',
		} );

		fireEvent.click( screen.getByLabelText( 'Allow guest wishlists' ) );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Save changes' } )
		);

		await waitFor( () =>
			expect(
				screen.getByText(
					'You are not allowed to manage Pinnit settings.'
				)
			).toBeTruthy()
		);
	} );

	it( 'adds and removes pinnable content types', async () => {
		const { api } = renderApp();
		api.mockResolvedValue( initialSettings );

		fireEvent.click( screen.getByLabelText( 'Product' ) );
		fireEvent.click( screen.getByLabelText( 'Page' ) );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Save changes' } )
		);

		await waitFor( () => expect( api ).toHaveBeenCalled() );
		expect( api.mock.calls[ 0 ][ 0 ].data.allowed_post_types ).toEqual( [
			'post',
			'product',
		] );
	} );

	it( 'toggles automatic button insertion and saves it', async () => {
		const { api } = renderApp();
		api.mockResolvedValue( {
			...initialSettings,
			auto_insert_button: true,
		} );

		fireEvent.click(
			screen.getByLabelText(
				'Add the wishlist button to posts automatically'
			)
		);
		expect(
			screen.getByLabelText(
				'Add the wishlist button to posts automatically'
			).checked
		).toBe( true );

		fireEvent.click(
			screen.getByRole( 'button', { name: 'Save changes' } )
		);

		await waitFor( () =>
			expect( api ).toHaveBeenCalledWith( {
				path: '/pinnit/v1/settings',
				method: 'POST',
				data: { ...initialSettings, auto_insert_button: true },
			} )
		);
		// The notice and its a11y-speak mirror both carry the text.
		await waitFor( () =>
			expect(
				screen.getAllByText( 'Settings saved.' ).length
			).toBeGreaterThan( 0 )
		);
	} );
} );

describe( 'PinnitSettings button appearance', () => {
	it( 'saves the icon choice and custom labels over REST', async () => {
		const { api } = renderApp();
		api.mockResolvedValue( initialSettings );

		// The label fields live in a collapsed accordion.
		fireEvent.click(
			screen.getByRole( 'button', {
				name: 'Custom button labels (optional)',
			} )
		);
		fireEvent.change( screen.getByLabelText( 'Button icon' ), {
			target: { value: 'pin' },
		} );
		fireEvent.change( screen.getByLabelText( '“Add to wishlist” label' ), {
			target: { value: 'Save it' },
		} );
		fireEvent.change( screen.getByLabelText( '“Clear list” label' ), {
			target: { value: 'Empty my list' },
		} );
		fireEvent.click(
			screen.getByRole( 'button', { name: 'Save changes' } )
		);

		await waitFor( () => expect( api ).toHaveBeenCalled() );
		const data = api.mock.calls[ 0 ][ 0 ].data;
		expect( data.button_icon ).toBe( 'pin' );
		expect( data.button_labels.add ).toBe( 'Save it' );
		expect( data.button_labels.clear_list ).toBe( 'Empty my list' );
		expect( data.button_labels.remove ).toBeUndefined();
	} );

	it( 'shows translated defaults as label placeholders', () => {
		renderApp();
		// The label fields live in a collapsed accordion.
		fireEvent.click(
			screen.getByRole( 'button', {
				name: 'Custom button labels (optional)',
			} )
		);
		expect(
			screen
				.getByLabelText( '“Add to wishlist” label' )
				.getAttribute( 'placeholder' )
		).toBe( 'Add to wishlist' );
		expect(
			screen
				.getByLabelText( '“Create share link” label' )
				.getAttribute( 'placeholder' )
		).toBe( 'Create share link' );
	} );

	it( 'preselects the saved icon', () => {
		renderApp( {
			initialSettings: { ...initialSettings, button_icon: 'pin' },
		} );
		expect( screen.getByLabelText( 'Button icon' ).value ).toBe( 'pin' );
	} );

	it( 'offers the no-icon choice', () => {
		renderApp();
		const select = screen.getByLabelText( 'Button icon' );
		const options = Array.from( select.options ).map(
			( option ) => option.value
		);
		expect( options ).toContain( 'none' );
	} );
} );
