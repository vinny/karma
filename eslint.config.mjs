import js from '@eslint/js';
import globals from 'globals';

export default [
	js.configs.recommended,
	{
		languageOptions: {
			ecmaVersion: 2018,
			sourceType: 'script',
			globals: {
				...globals.browser,
				...globals.jquery,
				phpbb: 'readonly',
			},
		},
		rules: {
			'no-unused-vars': ['error', { args: 'none', caughtErrors: 'none' }],
			'quotes': ['error', 'single', { avoidEscape: true }],
		},
	},
];
