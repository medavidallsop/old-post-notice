const path = require('path');
const defaultConfig = require('@wordpress/scripts/config/webpack.config');

// Entry points under /client. Add one entry per built asset pair (name.js + name.css).
// Styles are usually imported from JS; a CSS/SCSS path also works as an entry.
const entries = {
	admin: './client/admin.js',
	public: './client/public.scss',
};

module.exports = {
	...defaultConfig,
	entry: entries,
	output: {
		...defaultConfig.output,
		path: path.resolve(__dirname, 'assets'),
	},
};
