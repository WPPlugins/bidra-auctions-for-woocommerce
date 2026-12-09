const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const RemoveEmptyScriptsPlugin = require('webpack-remove-empty-scripts');

module.exports = [
	{
		...defaultConfig,
		entry: {
			'css/admin': './src/css/admin.scss',
			'css/frontend': './src/css/frontend.scss',
			'js/admin': './src/js/admin.js',
			'js/blocks': './src/js/blocks.js',
			'js/frontend': './src/js/frontend.js',
			'js/notices': './src/js/notices.js',
		},
		output: {
			...defaultConfig.output,
			filename: '[name].js',
			path: __dirname + '/assets/',
		},
		plugins: [
			...defaultConfig.plugins,
			new RemoveEmptyScriptsPlugin({
				stage: RemoveEmptyScriptsPlugin.STAGE_AFTER_PROCESS_PLUGINS,
				remove: /\.(js)$/,
			}),
		],
	},
];
