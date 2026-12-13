/**
 * Tests for the Pinnit frontend pin button.
 *
 * @package
 */

import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { PinnitButton } from '../../src/frontend/button.jsx';

describe( 'PinnitButton', () => {
	it( 'renders the unpinned state for a fresh item', () => {
		render(
			<PinnitButton itemId={ 12 } initialState="none" api={ vi.fn() } />
		);

		expect(
			screen.getByRole( 'button' ).getAttribute( 'aria-pressed' )
		).toBe( 'false' );
		expect( screen.getByText( 'Add to wishlist' ) ).toBeTruthy();
	} );

	it( 'renders the pinned initial state from the server', () => {
		render(
			<PinnitButton itemId={ 12 } initialState="pinned" api={ vi.fn() } />
		);

		expect(
			screen.getByRole( 'button' ).getAttribute( 'aria-pressed' )
		).toBe( 'true' );
		expect( screen.getByText( 'Remove from wishlist' ) ).toBeTruthy();
	} );

	it( 'pins via POST /items and announces the change', async () => {
		const api = vi.fn().mockResolvedValue( { status: 'added' } );
		render(
			<PinnitButton itemId={ 12 } initialState="none" api={ api } />
		);

		fireEvent.click( screen.getByRole( 'button' ) );

		await waitFor( () =>
			expect(
				screen.getByRole( 'button' ).getAttribute( 'aria-pressed' )
			).toBe( 'true' )
		);
		expect( api ).toHaveBeenCalledWith(
			expect.objectContaining( {
				path: '/pinnit/v1/items',
				method: 'POST',
				data: { item_id: 12 },
			} )
		);
		await waitFor( () =>
			expect( screen.getByText( 'Added to your wishlist.' ) ).toBeTruthy()
		);
	} );

	it( 'unpins via DELETE /items/:id', async () => {
		const api = vi.fn().mockResolvedValue( { status: 'removed' } );
		render(
			<PinnitButton itemId={ 12 } initialState="pinned" api={ api } />
		);

		fireEvent.click( screen.getByRole( 'button' ) );

		await waitFor( () =>
			expect(
				screen.getByRole( 'button' ).getAttribute( 'aria-pressed' )
			).toBe( 'false' )
		);
		expect( api ).toHaveBeenCalledWith(
			expect.objectContaining( {
				path: '/pinnit/v1/items/12',
				method: 'DELETE',
			} )
		);
	} );

	it( 'surfaces the server error and keeps the previous state', async () => {
		const api = vi
			.fn()
			.mockRejectedValue( { message: 'Wishlist sharing is disabled.' } );
		render(
			<PinnitButton itemId={ 12 } initialState="none" api={ api } />
		);

		fireEvent.click( screen.getByRole( 'button' ) );

		await waitFor( () =>
			expect(
				screen.getByText( 'Wishlist sharing is disabled.' )
			).toBeTruthy()
		);
		expect(
			screen.getByRole( 'button' ).getAttribute( 'aria-pressed' )
		).toBe( 'false' );
	} );

	it( 'ignores clicks while a request is in flight', async () => {
		let resolveRequest;
		const api = vi
			.fn()
			.mockImplementation(
				() => new Promise( ( resolve ) => ( resolveRequest = resolve ) )
			);
		render(
			<PinnitButton itemId={ 12 } initialState="none" api={ api } />
		);

		const button = screen.getByRole( 'button' );
		fireEvent.click( button );
		fireEvent.click( button );

		expect( api ).toHaveBeenCalledTimes( 1 );

		resolveRequest( { status: 'added' } );
		await waitFor( () =>
			expect(
				screen.getByRole( 'button' ).getAttribute( 'aria-pressed' )
			).toBe( 'true' )
		);
	} );
} );

describe( 'PinnitButton login-required state', () => {
	it( 'renders a disabled login-required button without an api call', () => {
		const api = vi.fn();
		render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				loginRequired={ true }
				api={ api }
			/>
		);

		const button = screen.getByRole( 'button' );
		expect( button.disabled ).toBe( true );
		expect( screen.getByText( 'Log in to use wishlists.' ) ).toBeTruthy();
		expect( api ).not.toHaveBeenCalled();
	} );

	it( 'applies configured CSS classes to the login-required button', () => {
		render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				loginRequired={ true }
				buttonClasses="theme-quiet"
				api={ vi.fn() }
			/>
		);

		expect( screen.getByRole( 'button' ).className ).toBe(
			'pinnit-button is-login-required wp-element-button theme-quiet'
		);
	} );
} );

describe( 'PinnitButton theme classes', () => {
	it( 'appends configured classes to the unpinned state and keeps its own', () => {
		render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				buttonClasses="theme-cta theme-plain"
				api={ vi.fn() }
			/>
		);
		expect( screen.getByRole( 'button' ).className ).toBe(
			'pinnit-button wp-element-button theme-cta theme-plain'
		);
	} );

	it( 'appends configured classes to the pinned state and keeps its own', () => {
		render(
			<PinnitButton
				itemId={ 12 }
				initialState="pinned"
				buttonClasses="theme-cta theme-plain"
				api={ vi.fn() }
			/>
		);
		expect( screen.getByRole( 'button' ).className ).toBe(
			'pinnit-button is-pinned wp-element-button theme-cta theme-plain'
		);
	} );

	it( 'tolerates missing or whitespace-only class props', () => {
		const { rerender } = render(
			<PinnitButton itemId={ 12 } api={ vi.fn() } />
		);
		expect( screen.getByRole( 'button' ).className ).toBe(
			'pinnit-button wp-element-button'
		);

		rerender(
			<PinnitButton itemId={ 12 } buttonClasses="   " api={ vi.fn() } />
		);
		expect( screen.getByRole( 'button' ).className ).toBe(
			'pinnit-button wp-element-button'
		);
	} );
} );

describe( 'PinnitButton icon and labels', () => {
	it( 'renders the heart icon by default', () => {
		const { container } = render(
			<PinnitButton itemId={ 12 } initialState="none" api={ vi.fn() } />
		);

		expect(
			container.querySelector( 'svg' ).getAttribute( 'viewBox' )
		).toBe( '0 0 24 24' );
	} );

	it( 'renders the pin icon when configured', () => {
		const { container } = render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				icon="pin"
				api={ vi.fn() }
			/>
		);

		expect(
			container.querySelector( 'svg' ).getAttribute( 'viewBox' )
		).toBe( '0 0 640 640' );
	} );

	it( 'renders no icon when icon is none', () => {
		const { container } = render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				icon="none"
				api={ vi.fn() }
			/>
		);

		expect( container.querySelector( 'svg' ) ).toBe( null );
		expect(
			screen.getByRole( 'button', { name: 'Add to wishlist' } )
		).toBeTruthy();
	} );

	it( 'uses custom labels and falls back to translations when empty', () => {
		const { unmount } = render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				labels={ { add: 'Save it', remove: 'Drop it' } }
				api={ vi.fn() }
			/>
		);
		expect( screen.getByText( 'Save it' ) ).toBeTruthy();
		unmount();

		render(
			<PinnitButton
				itemId={ 12 }
				initialState="pinned"
				labels={ { add: 'Save it', remove: 'Drop it' } }
				api={ vi.fn() }
			/>
		);
		expect( screen.getByText( 'Drop it' ) ).toBeTruthy();
		unmount();

		render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				labels={ { add: '' } }
				api={ vi.fn() }
			/>
		);
		expect( screen.getByText( 'Add to wishlist' ) ).toBeTruthy();
	} );

	it( 'uses the custom login label in the login-required state', () => {
		render(
			<PinnitButton
				itemId={ 12 }
				initialState="none"
				loginRequired={ true }
				labels={ { login: 'Sign in first' } }
				api={ vi.fn() }
			/>
		);

		expect( screen.getByText( 'Sign in first' ) ).toBeTruthy();
	} );
} );
