/**
 * Tests for the Pinnit wishlist list component.
 *
 * @package
 */

import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import { PinnitList } from '../../src/frontend/list.jsx';

const items = [
	{ id: 1, title: 'First', url: 'https://example.test/first' },
	{ id: 2, title: 'Second', url: 'https://example.test/second' },
];

describe( 'PinnitList', () => {
	it( 'renders server-hydrated items with links', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				api={ vi.fn() }
			/>
		);

		expect( screen.getByText( 'First' ).getAttribute( 'href' ) ).toBe(
			'https://example.test/first'
		);
		expect( screen.getByText( 'Second' ) ).toBeTruthy();
	} );

	it( 'shows the empty state', () => {
		render(
			<PinnitList
				initialItems={ [] }
				total={ 0 }
				perPage={ 20 }
				api={ vi.fn() }
			/>
		);

		expect( screen.getByText( 'Your wishlist is empty.' ) ).toBeTruthy();
	} );

	it( 'shows the login-required state without rendering a list', () => {
		render( <PinnitList loginRequired={ true } api={ vi.fn() } /> );

		expect( screen.getByText( 'Log in to use wishlists.' ) ).toBeTruthy();
		expect( screen.queryByText( 'First' ) ).toBeNull();
	} );

	it( 'removes an item and updates the list without a page reload', async () => {
		const api = vi.fn().mockResolvedValue( { status: 'removed' } );
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				api={ api }
			/>
		);

		fireEvent.click(
			screen.getByLabelText( 'Remove First from your wishlist' )
		);

		await waitFor( () =>
			expect( screen.queryByText( 'First' ) ).toBeNull()
		);
		expect( screen.getByText( 'Second' ) ).toBeTruthy();
		expect( api ).toHaveBeenCalledWith(
			expect.objectContaining( {
				path: '/pinnit/v1/items/1',
				method: 'DELETE',
			} )
		);
	} );

	it( 'paginates through the next/prev controls', async () => {
		const pageTwo = {
			items: [
				{ id: 3, title: 'Third', url: 'https://example.test/third' },
			],
			total: 25,
		};
		const api = vi.fn().mockResolvedValue( pageTwo );
		render(
			<PinnitList
				initialItems={ items }
				total={ 25 }
				perPage={ 20 }
				restNamespace="pinnit/v1"
				api={ api }
			/>
		);

		expect( screen.getByText( 'Page 1 of 2' ) ).toBeTruthy();

		fireEvent.click( screen.getByText( 'Next' ) );

		await waitFor( () =>
			expect( screen.getByText( 'Third' ) ).toBeTruthy()
		);
		expect( api ).toHaveBeenCalledWith(
			expect.objectContaining( {
				path: '/pinnit/v1/items?page=2&per_page=20',
			} )
		);
		expect( screen.getByText( 'Page 2 of 2' ) ).toBeTruthy();
		expect( screen.getByText( 'Next' ).disabled ).toBe( true );
	} );

	it( 'shows error and retry when a page fails to load', async () => {
		const api = vi
			.fn()
			.mockRejectedValueOnce( {
				message: 'The wishlist could not be loaded.',
			} )
			.mockResolvedValueOnce( { items, total: 2 } );

		render(
			<PinnitList
				initialItems={ items }
				total={ 30 }
				perPage={ 20 }
				api={ api }
			/>
		);

		fireEvent.click( screen.getByText( 'Next' ) );

		const retry = await screen.findByText( 'Retry' );
		fireEvent.click( retry );

		await waitFor( () =>
			expect( screen.queryByText( 'Retry' ) ).toBeNull()
		);
	} );

	it( 'creates a share link and shows the read-only URL', async () => {
		const api = vi.fn().mockResolvedValue( {
			share_id: 'a'.repeat( 32 ),
			share_url: 'https://example.test/?pinnit_share=' + 'a'.repeat( 32 ),
			read_only: true,
		} );
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				shareBox={ true }
				api={ api }
			/>
		);

		fireEvent.click( screen.getByText( 'Create share link' ) );

		await waitFor( () =>
			expect( screen.getByLabelText( 'Share link' ).value ).toBe(
				'http://localhost:3000/?pinnit_share=' + 'a'.repeat( 32 )
			)
		);
		expect( screen.getByText( 'Disable sharing' ) ).toBeTruthy();
	} );

	it( 'revokes the share link back to the create state', async () => {
		const api = vi.fn().mockResolvedValue( { status: 'revoked' } );
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				shareBox={ true }
				initialShareId={ 'b'.repeat( 32 ) }
				api={ api }
			/>
		);

		fireEvent.click( screen.getByText( 'Disable sharing' ) );

		await waitFor( () =>
			expect( screen.getByText( 'Create share link' ) ).toBeTruthy()
		);
		expect( api ).toHaveBeenCalledWith(
			expect.objectContaining( {
				path: '/pinnit/v1/share',
				method: 'DELETE',
			} )
		);
	} );

	it( 'hides remove buttons and the share box in the shared read-only view', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				shared={ true }
				shareId={ 'c'.repeat( 32 ) }
				api={ vi.fn() }
			/>
		);

		expect(
			screen.getByText(
				'You are viewing a shared wishlist. It is read-only.'
			)
		).toBeTruthy();
		expect( screen.queryByText( 'Remove' ) ).toBeNull();
		expect( screen.queryByText( 'Create share link' ) ).toBeNull();
	} );

	it( 'shows the invalid-share state', () => {
		render( <PinnitList invalidShare={ true } api={ vi.fn() } /> );

		expect(
			screen.getByText( 'This wishlist link is not valid.' )
		).toBeTruthy();
	} );
} );

describe( 'PinnitList count and clearing', () => {
	it( 'shows the total count when showCount is enabled', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				showCount={ true }
				api={ vi.fn() }
			/>
		);

		expect( screen.getByText( 'Total items: 2' ) ).toBeTruthy();
	} );

	it( 'hides the count line when showCount is disabled', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				showCount={ false }
				api={ vi.fn() }
			/>
		);

		expect( screen.queryByText( 'Total items: 2' ) ).toBeNull();
	} );

	it( 'clears the whole list via DELETE /items', async () => {
		const api = vi
			.fn()
			.mockResolvedValue( { status: 'cleared', removed: 2 } );
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				api={ api }
			/>
		);

		fireEvent.click( screen.getByRole( 'button', { name: 'Clear list' } ) );

		await waitFor( () =>
			expect( screen.getByText( 'Your wishlist is empty.' ) ).toBeTruthy()
		);
		expect( api ).toHaveBeenCalledWith(
			expect.objectContaining( {
				path: '/pinnit/v1/items',
				method: 'DELETE',
			} )
		);
	} );
} );

describe( 'PinnitList shared button classes and labels', () => {
	it( 'applies the shared classes to every list button and keeps its own', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				buttonClasses="theme-cta"
				api={ vi.fn() }
			/>
		);

		const remove = screen.getByLabelText(
			'Remove First from your wishlist'
		);
		expect( remove.className ).toContain( 'pinnit-list__remove' );
		expect( remove.className ).toContain( 'theme-cta' );

		const clear = screen.getByRole( 'button', { name: 'Clear list' } );
		expect( clear.className ).toContain( 'pinnit-list__clear' );
		expect( clear.className ).toContain( 'theme-cta' );
	} );

	it( 'uses custom labels on list buttons and keeps defaults when empty', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				labels={ {
					clear_list: 'Empty my list',
					remove_item: 'Take off',
				} }
				api={ vi.fn() }
			/>
		);

		expect(
			screen.getByRole( 'button', { name: 'Empty my list' } )
		).toBeTruthy();
		expect(
			screen.getByLabelText( 'Remove First from your wishlist' )
		).toBeTruthy();

		const { unmount } = render(
			<PinnitList
				initialItems={ items }
				total={ 2 }
				perPage={ 20 }
				labels={ { clear_list: '' } }
				api={ vi.fn() }
			/>
		);
		expect(
			screen.getAllByRole( 'button', { name: 'Clear list' } ).length
		).toBeGreaterThan( 0 );
		unmount();
	} );

	it( 'uses custom pagination labels', () => {
		render(
			<PinnitList
				initialItems={ items }
				total={ 25 }
				perPage={ 20 }
				labels={ { previous: 'Back', next: 'Forward' } }
				api={ vi.fn() }
			/>
		);

		expect( screen.getByText( 'Back' ) ).toBeTruthy();
		expect( screen.getByText( 'Forward' ) ).toBeTruthy();
	} );
} );
