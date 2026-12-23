const fs = require( 'fs' );
const { test, expect } = require( '@playwright/test' );
const { createPublishedPage, login } = require( './helpers/wordpress' );

const SETTINGS_URL = '/wp-admin/options-general.php?page=zm_shbt_opt';

test.describe( 'Share options', () => {
	test( 'applies the button style and restores it from an exported file', async ( {
		page,
	}, testInfo ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		const styled = testInfo.outputPath( 'styled.json' );
		await exportSettings( page, original );

		try {
			await page.locator( '#button_size' ).selectOption( 'large' );
			await page.locator( '#button_color' ).selectOption( 'mono' );
			await page.getByLabel( 'Show network names', { exact: true } ).check();
			await saveSettings( page );
			await exportSettings( page, styled );
			expect( JSON.parse( fs.readFileSync( styled, 'utf8' ) ).settings ).toMatchObject( {
				button_size: 'large',
				button_color: 'mono',
				show_labels: true,
			} );

			const fixture = await createPublishedPage( page, {
				title: 'HSSB button style fixture',
				content: '[zm_sh_btn icons="facebook,line"][zm_sh_btn iconset="prajin" iconset_type="square" icons="facebook"]',
			} );
			await page.goto( `/?p=${ fixture.id }` );
			const wrapper = page.locator( '.zmshbt.hssb-labels.hssb-size--large.hssb-color--mono' ).first();
			const button = wrapper.locator( 'a.facebook' );
			await expect( button ).toHaveText( 'Facebook' );
			const box = await button.boundingBox();
			expect( Math.round( box.height ) ).toBe( 48 );
			expect( box.width ).toBeGreaterThan( 90 );
			// Prajin squares are 1.28 times as wide as they are tall, in both directions.
			const wide = page.locator( '.zmshbt.prajin.square.hssb-labels a.facebook' ).first();
			await expect( wide ).toHaveCSS( 'padding-left', /^69\.44\d*px$/ );
			await page.evaluate( () => document.documentElement.setAttribute( 'dir', 'rtl' ) );
			await expect( wide ).toHaveCSS( 'padding-right', /^69\.44\d*px$/ );
			await expect( wide ).toHaveCSS( 'padding-left', '10px' );

			await page.goto( SETTINGS_URL );
			await page.locator( '#button_size' ).selectOption( 'default' );
			await page.getByLabel( 'Show network names', { exact: true } ).uncheck();
			await saveSettings( page );
			await importSettings( page, styled );
			await expect( page.locator( '#button_size' ) ).toHaveValue( 'large' );
			await expect( page.locator( '#button_color' ) ).toHaveValue( 'mono' );
			await expect( page.getByLabel( 'Show network names', { exact: true } ) ).toBeChecked();
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
		await expect( page.getByLabel( 'Show network names', { exact: true } ) ).not.toBeChecked();
	} );

	test( 'keeps the Minimal target size when names are shown', async ( { page } ) => {
		await login( page );
		await page.goto( SETTINGS_URL );
		const appearance = page.locator( '#button_appearance' );
		const before = await appearance.inputValue();
		await appearance.selectOption( 'minimal' );
		await page.getByLabel( 'Show network names', { exact: true } ).check();
		await saveSettings( page );
		try {
			const fixture = await createPublishedPage( page, {
				title: 'HSSB minimal names fixture',
				content: '[zm_sh_btn icons="facebook"]',
			} );
			await page.goto( `/?p=${ fixture.id }` );
			const button = page.locator( '.zmshbt.hssb-labels a.facebook' ).first();
			await expect( button ).toHaveCSS( 'height', '44px' );
		} finally {
			await page.goto( SETTINGS_URL );
			await appearance.selectOption( before );
			await page.getByLabel( 'Show network names', { exact: true } ).uncheck();
			await saveSettings( page );
		}
	} );

	test( 'reports a file that is not a settings export', async ( { page } ) => {
		await login( page );
		await page.goto( SETTINGS_URL );
		page.once( 'dialog', ( dialog ) => dialog.accept() );
		await page.locator( '#hssb-import-file' ).setInputFiles( {
			name: 'other.json',
			mimeType: 'application/json',
			buffer: Buffer.from( '{"title":"Other"}' ),
		} );
		await expect(
			page.locator( '.components-snackbar__content' ).getByText(
				'This is not an HTML Social Share Buttons settings file.'
			)
		).toBeVisible();
	} );

	test( 'shares the title and image saved in the post editor', async ( { page } ) => {
		test.setTimeout( 60_000 );
		await login( page );
		const fixture = await createPublishedPage( page, {
			title: 'HSSB share details fixture',
			content: '[zm_sh_btn icons="x,pinterest"]',
		} );
		await page.goto( `/wp-admin/post.php?post=${ fixture.id }&action=edit` );
		const title = page.locator( '#_hssb_share_title' );
		await title.waitFor( { state: 'attached' } );
		// The meta box panel may be collapsed, so set the fields directly.
		await page.evaluate( () => {
			document.getElementById( '_hssb_share_title' ).value = 'A better share title';
			document.getElementById( '_hssb_share_image' ).value = 'https://example.com/share.jpg';
		} );
		const saved = page.waitForResponse( ( response ) =>
			response.request().method() === 'POST' &&
			response.url().includes( 'meta-box-loader=1' )
		);
		await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
		await saved;

		await page.goto( `/?p=${ fixture.id }` );
		await expect( page.locator( '.zmshbt a.twitter' ).first() ).toHaveAttribute(
			'href',
			/A%20better%20share%20title/
		);
		await expect( page.locator( '.zmshbt a.pinterest' ).first() ).toHaveAttribute(
			'href',
			/example\.com%2Fshare\.jpg/
		);
	} );

	test( 'inserts a Share Quote block and shares its text', async ( { page } ) => {
		test.setTimeout( 60_000 );
		await login( page );
		const fixture = await createPublishedPage( page, {
			title: 'HSSB quote fixture',
			content: '',
		} );
		await page.goto( `/wp-admin/post.php?post=${ fixture.id }&action=edit` );
		await page.waitForFunction( () =>
			window.wp?.blocks?.getBlockType( 'html-social-share/share-quote' ) &&
			window.wp.data.select( 'core/editor' ).getCurrentPostId()
		);
		await page.evaluate( () => {
			window.wp.data.dispatch( 'core/block-editor' ).insertBlocks(
				window.wp.blocks.createBlock( 'html-social-share/share-quote', {
					icons: [ 'x', 'whatsapp' ],
				} )
			);
		} );
		const canvas = page.frameLocator( 'iframe[name="editor-canvas"]' );
		// The field shows before the canvas has finished loading, and text entered
		// that early never reaches the editor. Wait until the block has it.
		const fields = { quote: 'Ship small & often', citation: 'A colleague' };
		for ( const [ attribute, label ] of [ [ 'quote', 'Quote' ], [ 'citation', 'Quote source' ] ] ) {
			await expect( async () => {
				await canvas.getByLabel( label, { exact: true } ).fill( fields[ attribute ] );
				expect( await page.evaluate( ( name ) => window.wp.data.select( 'core/block-editor' )
					.getBlocks()
					.find( ( block ) => block.name === 'html-social-share/share-quote' )
					.attributes[ name ], attribute ) ).toBe( fields[ attribute ] );
			} ).toPass( { timeout: 15_000 } );
		}
		await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );

		await page.goto( `/?p=${ fixture.id }` );
		const quote = page.locator( '.hssb-quote' );
		await expect( quote.locator( 'blockquote' ) ).toContainText( 'Ship small & often' );
		await expect( quote.locator( 'cite' ) ).toHaveText( 'A colleague' );
		await expect( quote.locator( 'a.twitter' ) ).toHaveAttribute(
			'href',
			/Ship%20small%20%26%20often/
		);
	} );
} );

async function exportSettings( page, path ) {
	const download = page.waitForEvent( 'download' );
	await page.getByRole( 'button', { name: 'Export settings' } ).click();
	await ( await download ).saveAs( path );
}

async function importSettings( page, path ) {
	page.once( 'dialog', ( dialog ) => dialog.accept() );
	const reloaded = page.waitForEvent( 'load' );
	await page.locator( '#hssb-import-file' ).setInputFiles( path );
	await reloaded;
	await expect( page.locator( '#button_size' ) ).toBeVisible();
}

async function saveSettings( page ) {
	const response = page.waitForResponse( ( candidate ) =>
		candidate.url().includes( '/wp-admin/admin-ajax.php' ) &&
		candidate.request().postData()?.includes( 'zm_sh_save_settings' )
	);
	await page.locator( '#submit' ).click();
	expect( ( await response ).ok() ).toBeTruthy();
}
