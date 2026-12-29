const { defineConfig } = require( '@playwright/test' );

// WebKit's network process can stop on the CI runner. Every open request then fails
// with "WebKit encountered an internal error" and the login is lost. One retry in a
// new browser covers that, and the log still lists the test as flaky.
const retriesFor = ( browserName ) => ( 'webkit' === browserName ? 1 : 0 );

module.exports = defineConfig( {
	testDir: './e2e',
	testMatch: [ 'settings.spec.js', 'share-options.spec.js', 'native-share.spec.js', '*preview*.spec.js', 'browser-matrix/iconsets.spec.js', 'gutenberg.spec.js' ],
	timeout: 120_000,
	workers: 1,
	fullyParallel: false,
	use: {
		baseURL: process.env.WP_BASE_URL,
		headless: true,
		trace: 'retain-on-failure',
	},
	projects: [ 'chromium', 'firefox', 'webkit' ].flatMap( ( browserName ) => [
		{
			name: `${ browserName }-desktop`,
			retries: retriesFor( browserName ),
			use: { browserName, viewport: { width: 1440, height: 1024 } },
		},
		{
			name: `${ browserName }-mobile-viewport`,
			retries: retriesFor( browserName ),
			use: { browserName, viewport: { width: 390, height: 844 } },
		},
	] ),
} );
