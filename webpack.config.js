/**
 * Builds into build/:
 * - admin: classic script for the "Program details" meta box (React).
 * - tracking: classic script with the delegated click listener (every page).
 * - programmes-filter: script module for the Interactivity API filter on /programmes.
 *
 * Run with --experimental-modules so `@wordpress/scripts` returns both configs
 * (and does not let them clean each other's output).
 */
const [
	scriptConfig,
	moduleConfig,
] = require( '@wordpress/scripts/config/webpack.config' );

module.exports = [
	{
		...scriptConfig,
		entry: {
			admin: './src/admin/index.js',
			tracking: './src/tracking/index.js',
		},
	},
	{
		...moduleConfig,
		entry: {
			'programmes-filter': './src/interactivity/programmes-filter.js',
		},
	},
];
