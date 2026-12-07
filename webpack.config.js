/**
 * WordPress-scripts build configuration.
 *
 * Entry bundles land in build/<name>.js with a generated
 * build/<name>.asset.php (dependencies + version) that the PHP
 * enqueuers consume. `@wordpress/*` imports are externalized to the
 * corresponding window.wp.* scripts provided by WordPress core.
 */

const config = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...config,
	entry: {
		admin: './src/admin/settings.jsx',
		frontend: './src/frontend/index.jsx',
		block: './src/block/index.jsx',
	},
};
