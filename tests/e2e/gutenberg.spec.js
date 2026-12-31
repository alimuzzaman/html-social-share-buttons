const { test, expect } = require( '@playwright/test' );
const {
	assertVisibleCanonicalShareButtons,
	builderStorage,
	createPublishedPage,
	login,
} = require( './helpers/wordpress' );

test.describe( 'Gutenberg integration', () => {
	test( 'inserts, edits, persists, and renders both API v3 blocks in the iframe editor', async ( {
		page,
	} ) => {
		test.setTimeout( 60_000 );
		const consoleErrors = [];
		const pageErrors = [];
		const pendingRequests = new Set();
		let lastRequestActivity = Date.now();
		const isEditorRequest = ( request ) => {
			const url = new URL( request.url() );
			return url.origin === new URL( page.url() ).origin &&
				[ 'fetch', 'xhr' ].includes( request.resourceType() );
		};
		page.on( 'request', ( request ) => {
			if ( isEditorRequest( request ) ) {
				pendingRequests.add( request );
				lastRequestActivity = Date.now();
			}
		} );
		for ( const event of [ 'requestfinished', 'requestfailed' ] ) {
			page.on( event, ( request ) => {
				if ( pendingRequests.delete( request ) ) {
					lastRequestActivity = Date.now();
				}
			} );
		}
		// Core's comment-count blocks read only the response headers, so their
		// requests never reach `requestfinished`. A response settles them too.
		page.on( 'response', ( response ) => {
			if ( pendingRequests.delete( response.request() ) ) {
				lastRequestActivity = Date.now();
			}
		} );
		// WebKit reports cancelled core requests as page errors on navigation: REST
		// calls, and the editor stylesheets that the WordPress 7.2 dashboard preloads.
		// Let editor requests finish; retain the zero-error assertions below.
		const settleEditorRequests = () => expect.poll(
			() => pendingRequests.size === 0 && Date.now() - lastRequestActivity >= 500,
			{ timeout: 10_000 }
		).toBe( true );
		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' ) {
				consoleErrors.push( message.text() );
			}
		} );
		page.on( 'pageerror', ( error ) => {
			// Core's heartbeat may be in flight when the test leaves the editor.
			if (
				error.message.includes( '/wp-admin/admin-ajax.php due to access control checks.' ) &&
				/\/wp-includes\/js\/heartbeat(\.min)?\.js/.test( error.stack || '' )
			) {
				return;
			}
			// When navigation cancels a core request, WebKit reports the cancelled
			// request and then the bare object that core's apiFetch rejects with.
			// Any other rejection is kept, with its stack so the log names the source.
			const isRejectedObject = error.message === '[object Object]';
			if (
				isRejectedObject &&
				isExpectedWordPressBrowserNoise( pageErrors[ pageErrors.length - 1 ] || '' ) &&
				( error.stack || '' ).includes( '/wp-includes/js/dist/api-fetch.min.js' )
			) {
				return;
			}
			pageErrors.push( isRejectedObject ? error.stack : error.message );
		} );

		await login( page );
		await page.waitForLoadState( 'load' );
		await settleEditorRequests();
		// WordPress covers the editor of an empty page with a choice of patterns.
		const fixture = await createPublishedPage( page, {
			content: '<!-- wp:paragraph --><p>Fixture</p><!-- /wp:paragraph -->',
			title: 'HSSB iframe editor fixture',
		} );
		await settleEditorRequests();
		await page.goto(
			`/wp-admin/post.php?post=${ fixture.id }&action=edit`
		);

		const canvasFrame = page.locator( 'iframe[name="editor-canvas"]' );
		await expect( canvasFrame ).toBeVisible();
		await page.waitForFunction( () => {
			return (
				window.wp?.blocks?.getBlockType(
					'html-social-share/social-share'
				)?.apiVersion === 3 &&
				window.wp?.blocks?.getBlockType(
					'html-social-share/social-links'
				)?.apiVersion === 3
			);
		} );

		const inserterNames = await page.evaluate( () =>
			window.wp.data
				.select( 'core/block-editor' )
				.getInserterItems()
				.map( ( item ) => item.name )
		);
		expect( inserterNames ).toContain(
			'html-social-share/social-share'
		);
		expect( inserterNames ).toContain(
			'html-social-share/social-links'
		);

		const clientIds = await page.evaluate( () => {
			const { createBlock } = window.wp.blocks;
			const share = createBlock( 'html-social-share/social-share', {
				title: 'Initial share title',
				iconset: 'default',
				iconset_type: 'square',
				icons: [ 'facebook', 'x' ],
				profile_links_mode: 'none',
			} );
			const links = createBlock( 'html-social-share/social-links', {
				title: 'Initial links title',
				iconset: 'default',
				iconset_type: 'square',
				profile_links_mode: 'custom',
				profile_links: {
					facebook: 'https://example.com/hssb-profile',
				},
			} );
			window.wp.data
				.dispatch( 'core/block-editor' )
				.resetBlocks( [ share, links ] );

			return { share: share.clientId, links: links.clientId };
		} );

		const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
		const sharePreview = canvas.locator(
			'[data-type="html-social-share/social-share"].hssb-block-preview'
		);
		const linksPreview = canvas.locator(
			'[data-type="html-social-share/social-links"].hssb-social-links-block-preview'
		);
		await expect( sharePreview ).toBeVisible();
		await expect( linksPreview ).toBeVisible();
		await expect( sharePreview ).toHaveClass(
			/\bwp-block-html-social-share-social-share\b/
		);
		await expect( linksPreview ).toHaveClass(
			/\bwp-block-html-social-share-social-links\b/
		);

		await selectBlockAndOpenInspector( page, clientIds.share );
		const sidebar = page.locator(
			'.interface-interface-skeleton__sidebar'
		);
		await sidebar
			.getByLabel( 'Title', { exact: true } )
			.fill( 'Persisted share title' );
		await sidebar
			.getByLabel( 'Icon set', { exact: true } )
			.selectOption( 'flat' );
		await sidebar
			.getByLabel( 'Button shape', { exact: true } )
			.selectOption( 'circle' );
		await sidebar.getByRole( 'button', { name: 'Appearance', exact: true } ).click();
		for ( const [ label, word ] of [ [ 'Button size', 'large' ], [ 'Network names', 'show' ], [ 'Button alignment', 'right' ] ] ) {
			await sidebar.getByLabel( label, { exact: true } ).selectOption( word );
		}
		await expectLargeNamedRowOnTheRight( sharePreview.locator( '.zmshbt' ), [ 'Facebook', 'X' ] );
		await sidebar.getByRole( 'button', { name: 'Button order', exact: true } ).click();
		await sidebar.getByRole( 'button', { name: 'Move Facebook later', exact: true } ).click();
		await expect( sidebar.getByRole( 'status' ) ).toHaveText( 'Facebook is now button 2 of 2.' );
		await expect( sharePreview.locator( '.zmshbt a' ).first() ).toHaveAttribute( 'aria-label', 'X' );

		await selectBlockAndOpenInspector( page, clientIds.links );
		await sidebar
			.getByLabel( 'Title', { exact: true } )
			.fill( 'Persisted links title' );
		await sidebar
			.getByLabel( 'Icon set', { exact: true } )
			.selectOption( 'flat' );
		await sidebar
			.getByLabel( 'Button shape', { exact: true } )
			.selectOption( 'circle' );

		await page.evaluate( async () => {
			await window.wp.data.dispatch( 'core/editor' ).savePost();
		} );
		await page.waitForFunction( () =>
			! window.wp.data.select( 'core/editor' ).isSavingPost()
		);
		await settleEditorRequests();
		await page.reload();
		await expect( page.locator( 'iframe[name="editor-canvas"]' ) ).toBeVisible();
		await page.waitForFunction( () =>
			window.wp.data.select( 'core/block-editor' ).getBlocks().length === 2
		);

		const storedBlocks = await page.evaluate( () =>
			window.wp.data
				.select( 'core/block-editor' )
				.getBlocks()
				.map( ( block ) => ( {
					name: block.name,
					attributes: block.attributes,
				} ) )
		);
		expect( storedBlocks ).toEqual( [
			expect.objectContaining( {
				name: 'html-social-share/social-share',
				attributes: expect.objectContaining( {
					title: 'Persisted share title',
					iconset: 'flat',
					iconset_type: 'circle',
					icons: [ 'x', 'facebook' ],
					size: 'large',
					color: 'inherit',
					labels: 'show',
					alignment: 'right',
				} ),
			} ),
			expect.objectContaining( {
				name: 'html-social-share/social-links',
				attributes: expect.objectContaining( {
					title: 'Persisted links title',
					iconset: 'flat',
					iconset_type: 'circle',
					profile_links: {
						facebook: 'https://example.com/hssb-profile',
					},
				} ),
			} ),
		] );
		await expect(
			page.getByRole( 'button', { name: /Attempt Block Recovery/i } )
		).toHaveCount( 0 );

		await settleEditorRequests();
		await page.goto( fixture.link );
		await expect(
			page.locator(
				'meta[name="generator"][content^="WordPress "]'
			)
		).toHaveAttribute( 'content', /^WordPress \d+\.\d+(?:\.\d+)?$/ );
		const shareWrapper = page.locator( '.zmshbt.in_block' ).first();
		await expect( shareWrapper ).toBeVisible();
		await expect( shareWrapper ).toHaveClass( /\bflat\b/ );
		await expect( shareWrapper ).toHaveClass( /\bcircle\b/ );
		await expectLargeNamedRowOnTheRight( shareWrapper, [ 'X', 'Facebook' ] );
		const facebookShare = shareWrapper.locator(
			'a.facebook:not(.zmshbt-profile-link)'
		);
		await expect( facebookShare ).toBeVisible();
		await expect( shareWrapper.locator( 'a.twitter' ) ).toBeVisible();
		const shareHref = await facebookShare.getAttribute( 'href' );
		expect( shareHref ).toContain( encodeURIComponent( fixture.link ) );
		expect( shareHref ).not.toContain( '%%permalink%%' );
		expect( shareHref ).not.toContain( '%25%25permalink%25%25' );
		await expect(
			page.locator(
				'.zmshbt.in_block a.zmshbt-profile-link[href="https://example.com/hssb-profile"]'
			)
		).toBeVisible();
		await expect(
			page.locator( 'link[href*="/iconset/flat/style.css"]' )
		).toHaveCount( 1 );
		const iconBackground = await facebookShare.evaluate( ( element ) =>
				window.getComputedStyle( element ).backgroundImage
			);
		expect( iconBackground ).not.toBe( 'none' );

		// WordPress 6.8+ can emit browser errors for its bundled theme images,
		// and WebKit can report denied core REST requests while the editor is
		// settling. Neither is produced by the candidate plugin, so keep the
		// assertion focused on errors that could regress this integration.
		expect(
			consoleErrors.filter( ( message ) =>
				! isExpectedWordPressBrowserNoise( message )
			)
		).toEqual( [] );
		expect(
			pageErrors.filter( ( message ) =>
				! isExpectedWordPressBrowserNoise( message )
			)
		).toEqual( [] );
	} );

	test( 'renders the real stored block fixture with a canonical share URL', async ( {
		page,
	} ) => {
		await login( page );
		const fixture = await createPublishedPage( page, {
			content: builderStorage.block.serialized,
			title: 'HSSB stored Gutenberg fixture',
		} );

		await page.goto( fixture.link );
		await assertVisibleCanonicalShareButtons( page, {
			placement: 'in_block',
		} );
		await expect(
			page.locator( '.zmshbt.in_block a.twitter' )
		).toBeVisible();
		await expect( page.locator( '.zmshbt.in_block' ) ).not.toContainText(
			'Stored title'
		);
	} );
} );

// The preview in the editor and the public page both have to look like this.
async function expectLargeNamedRowOnTheRight( row, names ) {
	await expect( row.locator( 'a' ) ).toHaveText( names );
	await expect.poll( () => row.evaluate( ( element ) => {
		const last = element.querySelector( 'a:last-of-type' ).getBoundingClientRect();
		const space = element.getBoundingClientRect().right - last.right;
		return { height: Math.round( last.height ), isAtTheRight: space >= 0 && space < 12 };
	} ) ).toEqual( { height: 48, isAtTheRight: true } );
}

async function selectBlockAndOpenInspector( page, clientId ) {
	await page.evaluate( ( id ) => {
		window.wp.data.dispatch( 'core/block-editor' ).selectBlock( id );
		const editor = window.wp.data.dispatch( 'core/edit-post' );
		if ( editor && typeof editor.openGeneralSidebar === 'function' ) {
			editor.openGeneralSidebar( 'edit-post/block' );
		}
	}, clientId );
}

function isExpectedWordPressBrowserNoise( message ) {
	return (
		message.includes( 'Image corrupt or truncated.' ) &&
		message.includes( '/wp-content/themes/twentytwentyfive/' )
	) || (
		message.includes( '/wp-json/wp/v2/' ) &&
		message.includes( 'due to access control checks.' )
	) || (
		message.includes( 'NS_BINDING_ABORTED' ) &&
		message.includes( 'chrome://juggler/content/' )
	);
}
