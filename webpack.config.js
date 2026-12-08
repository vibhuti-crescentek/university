/**
 * Two builds into build/:
 * - admin: classic script for the "Program details" meta box (React).
 * - programmes-filter: script module for the Interactivity API filter on /programmes.
 *
 * Run with --experimental-modules so @wordpress/scripts returns both configs
 * (and does not let them clean each other's output).
 */
const [
	scriptConfig,
	moduleConfig,
] = require( '@wordpress/scripts/config/webpack.config' );

module.exports = [
	{
		...scriptConfig,
		entry: { admin: './src/admin/index.js' },
	},
	{
		...moduleConfig,
		entry: {
			'programmes-filter': './src/interactivity/programmes-filter.js',
		},
	},
];
