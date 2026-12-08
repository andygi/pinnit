/**
 * Pinnit frontend entry: mounts components on server-rendered mount points.
 *
 * Mount markup comes from PHP: `<div class="pinnit-root" data-pinnit="{...}">`
 * with a server-rendered fallback inside. Assets are enqueued only on pages
 * that contain at least one mount (see includes/class-frontend.php).
 *
 * @package
 */

import apiFetch, { createNonceMiddleware } from '@wordpress/api-fetch';
import domReady from '@wordpress/dom-ready';
import { createElement, createRoot } from '@wordpress/element';
import { PinnitButton } from './button.jsx';
import { PinnitList } from './list.jsx';
import './style.scss';

const components = {
	button: PinnitButton,
	list: PinnitList,
};

let nonceMiddlewareApplied = false;

/**
 * Mount every mount point found under the given root element.
 *
 * @param {Document|HTMLElement} root Element to scan for mounts.
 * @return {Array} Created React roots.
 */
export function mountAll( root = document ) {
	const mounts = root.querySelectorAll( '[data-pinnit]' );
	const created = [];

	mounts.forEach( ( element ) => {
		let props;
		try {
			props = JSON.parse( element.getAttribute( 'data-pinnit' ) || '{}' );
		} catch {
			return;
		}

		const component = components[ props.component ];
		if ( ! component ) {
			return;
		}

		if ( props.restNonce && ! nonceMiddlewareApplied ) {
			apiFetch.use( createNonceMiddleware( props.restNonce ) );
			nonceMiddlewareApplied = true;
		}

		const reactRoot = createRoot( element );
		reactRoot.render( createElement( component, props ) );
		created.push( reactRoot );
	} );

	return created;
}

if ( 'undefined' !== typeof document ) {
	domReady( () => {
		mountAll();
	} );
}
