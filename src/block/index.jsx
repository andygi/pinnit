/**
 * Block editor registration for the Pinnit Wishlist block.
 *
 * The block is fully dynamic: the editor preview is a ServerSideRender of
 * the same mount-point renderer used on the frontend, with a small set of
 * inspector controls for its two attributes.
 *
 * @package
 */

import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, RangeControl, ToggleControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

/**
 * Block editor preview with attribute controls.
 *
 * @param {Object}                         props               Block props.
 * @param {Object}                         props.attributes    Current block attributes.
 * @param {( attributes: Object ) => void} props.setAttributes Attribute updater.
 * @return {import('react').ReactElement} The editor preview.
 */
function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();

	return (
		<div { ...blockProps }>
			<InspectorControls>
				<PanelBody title={ __( 'Wishlist settings', 'pinnit' ) }>
					<RangeControl
						label={ __( 'Items per page', 'pinnit' ) }
						min={ 1 }
						max={ 100 }
						value={ attributes.perPage }
						onChange={ ( value ) =>
							setAttributes( { perPage: value } )
						}
					/>
					<ToggleControl
						label={ __( 'Show share link box', 'pinnit' ) }
						checked={ attributes.shareBox }
						onChange={ ( value ) =>
							setAttributes( { shareBox: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<ServerSideRender block="pinnit/list" attributes={ attributes } />
		</div>
	);
}

registerBlockType( 'pinnit/list', {
	edit: Edit,
} );
