const fs = require( 'fs' );
const { test, expect } = require( '@playwright/test' );
const { SETTINGS_URL, createPublishedPage, exportSettings, importSettings, login, saveSettings } = require( './helpers/wordpress' );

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
			await page.locator( '#button_alignment' ).selectOption( 'center' );
			await page.getByLabel( 'Show network names', { exact: true } ).check();
			await saveSettings( page );
			await exportSettings( page, styled );
			expect( JSON.parse( fs.readFileSync( styled, 'utf8' ) ).settings ).toMatchObject( {
				button_size: 'large',
				button_color: 'mono',
				button_alignment: 'center',
				show_labels: true,
			} );

			const fixture = await createPublishedPage( page, {
				title: 'HSSB button style fixture',
				content: '[zm_sh_btn icons="facebook,line"][zm_sh_btn iconset="prajin" iconset_type="square" icons="facebook"][zm_sh_btn icons="facebook" class="own" size="small" color="brand" labels="hide" alignment="left"]',
			} );
			await page.goto( `/?p=${ fixture.id }` );
			const wrapper = page.locator( '.zmshbt.hssb-labels.hssb-size--large.hssb-color--mono' ).first();
			const button = wrapper.locator( 'a.facebook' );
			await expect( button ).toHaveText( 'Facebook' );
			const box = await button.boundingBox();
			expect( Math.round( box.height ) ).toBe( 48 );
			expect( box.width ).toBeGreaterThan( 90 );
			// Centered: as much free space before the first button as after the last one, whatever the font.
			const row = await wrapper.boundingBox();
			const last = await wrapper.locator( 'a.line' ).boundingBox();
			expect( box.x - row.x ).toBeGreaterThan( 12 );
			expect( Math.abs( ( box.x - row.x ) - ( row.x + row.width - last.x - last.width ) ) ).toBeLessThan( 12 );
			// One shortcode can differ from every setting.
			const own = page.locator( '.zmshbt.own' );
			await expect( own ).toHaveClass( 'zmshbt own default square hssb-size--small hssb-align--left' );
			await expect( own.locator( 'a.facebook' ) ).toHaveText( '' );
			expect( Math.round( ( await own.locator( 'a.facebook' ).boundingBox() ).height ) ).toBe( 28 );
			// Prajin squares are 1.28 times as wide as they are tall, in both directions.
			const wide = page.locator( '.zmshbt.prajin.square.hssb-labels a.facebook' ).first();
			await expect( wide ).toHaveCSS( 'padding-left', /^69\.44\d*px$/ );
			await page.evaluate( () => document.documentElement.setAttribute( 'dir', 'rtl' ) );
			await expect( wide ).toHaveCSS( 'padding-right', /^69\.44\d*px$/ );
			await expect( wide ).toHaveCSS( 'padding-left', '10px' );

			await page.goto( SETTINGS_URL );
			await page.locator( '#button_size' ).selectOption( 'default' );
			await page.locator( '#button_alignment' ).selectOption( 'default' );
			await page.getByLabel( 'Show network names', { exact: true } ).uncheck();
			await saveSettings( page );
			await importSettings( page, styled );
			await expect( page.locator( '#button_size' ) ).toHaveValue( 'large' );
			await expect( page.locator( '#button_color' ) ).toHaveValue( 'mono' );
			await expect( page.locator( '#button_alignment' ) ).toHaveValue( 'center' );
			await expect( page.getByLabel( 'Show network names', { exact: true } ) ).toBeChecked();

			// Without WooCommerce its two choices show only while one of them is on, as after a file from a shop.
			const productRow = page.getByLabel( 'Show the buttons under the product summary', { exact: true } );
			const customerPages = page.getByLabel( 'Hide automatic buttons on the cart, checkout and account pages', { exact: true } );
			await expect( productRow ).toHaveCount( 0 );
			const shop = testInfo.outputPath( 'shop.json' );
			fs.writeFileSync( shop, JSON.stringify( { plugin: 'html-social-share-buttons', settings: { product_summary: true } } ) );
			await importSettings( page, shop );
			await expect( productRow ).toBeChecked();
			await expect( page.getByText( 'WooCommerce is not active' ) ).toBeVisible();
			await customerPages.check();
			await saveSettings( page );
			await exportSettings( page, shop );
			expect( JSON.parse( fs.readFileSync( shop, 'utf8' ) ).settings ).toMatchObject( {
				product_summary: true,
				hide_on_customer_pages: true,
			} );
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
		await expect( page.getByLabel( 'Show network names', { exact: true } ) ).not.toBeChecked();
	} );

	test( 'keeps the buttons in the chosen order', async ( { page }, testInfo ) => {
		test.setTimeout( 60_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		const three = testInfo.outputPath( 'three.json' );
		await exportSettings( page, original );
		fs.writeFileSync( three, JSON.stringify( {
			plugin: 'html-social-share-buttons',
			settings: { icons: { facebook: '1', x: '1', linkedin: '1' }, show_in: { show_after_post: '1' } },
		} ) );

		try {
			await importSettings( page, three );
			const list = page.getByRole( 'list', { name: 'Button order', exact: true } );
			const chosen = [ 'LinkedIn', 'X (formerly Twitter)', 'Facebook' ];
			// X is off while the other two change places. It comes back between them.
			const middle = page.locator( 'input[name="zm_shbt_fld[icons][x]"]' );
			await middle.uncheck();
			const later = list.getByRole( 'button', { name: 'Move Facebook later', exact: true } );
			await later.focus();
			await page.keyboard.press( 'Enter' );
			await expect( list.getByRole( 'listitem' ) ).toHaveText( [ 'LinkedIn', 'Facebook' ] );
			// The button is at the end now, and the keyboard stays where it was.
			await expect( later ).toBeFocused();
			await expect( later ).toHaveAttribute( 'aria-disabled', 'true' );
			await middle.check();
			await expect( list.getByRole( 'listitem' ) ).toHaveText( chosen );
			// The arrow is in the middle of its button, although WordPress has a taller line for icons there.
			await expect( later.locator( '.dashicons' ) ).toHaveCSS( 'line-height', '20px' );
			await saveSettings( page );

			// The next save, of something else, keeps the order.
			await page.reload();
			await expect( list.getByRole( 'listitem' ) ).toHaveText( chosen );
			await page.getByLabel( 'Show network names', { exact: true } ).check();
			await saveSettings( page );
			await page.reload();
			await expect( list.getByRole( 'listitem' ) ).toHaveText( chosen );

			const fixture = await createPublishedPage( page, { title: 'HSSB button order fixture', content: 'Text.' } );
			await page.goto( `/?p=${ fixture.id }` );
			await expect( page.locator( '.zmshbt a' ) ).toHaveText( [ 'LinkedIn', 'X', 'Facebook' ] );
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
	} );

	test( 'gives one placement buttons of its own', async ( { page, browser, baseURL }, testInfo ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		const start = testInfo.outputPath( 'start.json' );
		await exportSettings( page, original );
		fs.writeFileSync( start, JSON.stringify( {
			plugin: 'html-social-share-buttons',
			settings: {
				icons: { facebook: '1', x: '1', linkedin: '1' },
				show_in: { show_left: '1', show_after_post: '1' },
			},
		} ) );
		const context = await browser.newContext( { baseURL } );

		try {
			await importSettings( page, start );
			const source = page.locator( '#placement_icons_show_left' );
			const buttons = page.getByRole( 'group', { name: 'Left side: Share buttons', exact: true } );
			const order = page.getByRole( 'list', { name: 'Left side: Button order', exact: true } );
			await expect( source ).toHaveValue( 'followed' );
			await expect( buttons ).toHaveCount( 0 );

			// The list starts with the buttons of the site.
			await source.selectOption( { label: 'Choose for this placement' } );
			await expect( order.getByRole( 'listitem' ) ).toHaveText( [ 'Facebook', 'X (formerly Twitter)', 'LinkedIn' ] );
			await buttons.getByLabel( 'LinkedIn', { exact: true } ).uncheck();
			await buttons.getByLabel( 'WhatsApp', { exact: true } ).check();
			await order.getByRole( 'button', { name: 'Move WhatsApp earlier', exact: true } ).click();
			const chosen = [ 'Facebook', 'WhatsApp', 'X (formerly Twitter)' ];
			await expect( order.getByRole( 'listitem' ) ).toHaveText( chosen );
			await saveSettings( page );

			// The next save, of something else, keeps the list. The list of the site has no WhatsApp.
			await page.reload();
			await expect( source ).toHaveValue( 'own' );
			await page.locator( '#button_size' ).selectOption( 'large' );
			await saveSettings( page );
			await page.reload();
			await expect( order.getByRole( 'listitem' ) ).toHaveText( chosen );
			await expect( page.locator( 'input[name="zm_shbt_fld[icons][whatsapp]"]' ) ).not.toBeChecked();

			const fixture = await createPublishedPage( page, { title: 'HSSB placement buttons fixture', content: 'Text.' } );
			const visitor = await context.newPage();
			const names = ( place ) => visitor.locator( `.zmshbt.${ place } a` )
				.evaluateAll( ( links ) => links.map( ( link ) => link.getAttribute( 'aria-label' ) ) );
			const site = [ 'Share on Facebook', 'Share on X', 'Share on LinkedIn' ];
			await visitor.goto( `/?p=${ fixture.id }` );
			expect( await names( 'left' ) ).toEqual( [ 'Share on Facebook', 'Share on WhatsApp', 'Share on X' ] );
			expect( await names( 'in_widget' ) ).toEqual( site );
			await expect( visitor.locator( '.zmshbt.left' ).getByRole( 'link', { name: 'Share on WhatsApp', exact: true } ) )
				.toHaveCSS( 'background-image', /whatsapp/i );

			// Without the choice the bar follows the site again.
			await page.goto( SETTINGS_URL );
			await source.selectOption( { label: 'Same as under Social Networks' } );
			await saveSettings( page );
			await page.reload();
			await expect( source ).toHaveValue( 'followed' );
			await visitor.reload();
			expect( await names( 'left' ) ).toEqual( site );
		} finally {
			await context.close();
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
	} );

	test( 'links to a profile on a network without a share button', async ( { page, browser, baseURL }, testInfo ) => {
		test.setTimeout( 60_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		await exportSettings( page, original );
		const channel = 'https://www.youtube.com/@example';

		try {
			const field = page.getByLabel( 'YouTube profile URL', { exact: true } );
			const icon = page.locator( '.hssb-profile-link-item', { has: field } ).locator( 'img' );
			expect( await icon.evaluate( ( image ) => image.decode().then( () => image.naturalWidth ) ) ).toBeGreaterThan( 0 );
			await field.fill( channel );
			await page.getByLabel( 'RSS feed URL', { exact: true } ).fill( 'https://example.com/feed/' );
			await saveSettings( page );

			const fixture = await createPublishedPage( page, {
				title: 'HSSB profile link fixture',
				content: '<!-- wp:html-social-share/social-links /-->',
			} );
			await page.goto( `/?p=${ fixture.id }` );
			const link = page.getByRole( 'link', { name: 'Visit our YouTube profile', exact: true } ).first();
			await expect( link ).toBeVisible();
			await expect( link ).toHaveAttribute( 'href', channel );
			await expect( link ).toHaveCSS( 'background-image', /\/youtube\.svg"\)$/ );
			await expect( page.getByRole( 'link', { name: 'Subscribe to our RSS feed', exact: true } ).first() ).toBeVisible();

			await page.goto( `/wp-admin/post.php?post=${ fixture.id }&action=edit` );
			const icons = page.frameLocator( 'iframe[name="editor-canvas"]' ).locator( '.zmshbt a' );
			await expect( icons ).toHaveCount( 2 );
			await expect( icons.nth( 0 ) ).toHaveAttribute( 'aria-label', 'YouTube profile' );
			await expect( icons.nth( 0 ) ).toHaveCSS( 'background-image', /\/youtube\.svg"\)$/ );
			await expect( icons.nth( 1 ) ).toHaveAttribute( 'aria-label', 'RSS feed' );
			// One block can have addresses of its own.
			await page.evaluate( () => {
				const { dispatch, select } = window.wp.data;
				dispatch( 'core/block-editor' ).selectBlock( select( 'core/block-editor' ).getBlocks()[ 0 ].clientId );
				dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/block' );
			} );
			const sidebar = page.locator( '.interface-interface-skeleton__sidebar' );
			await sidebar.getByLabel( 'Profile links', { exact: true } ).selectOption( 'custom' );
			await expect( icons ).toHaveCount( 0 );
			await sidebar.getByLabel( 'TikTok profile URL', { exact: true } ).fill( 'https://www.tiktok.com/@example' );
			await expect( icons ).toHaveCount( 1 );
			await expect( icons ).toHaveAttribute( 'aria-label', 'TikTok profile' );
			await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );

			// A visitor needs no script for these links and asks no other server before a click.
			const visitor = await browser.newContext( { baseURL } );
			try {
				const visitorPage = await visitor.newPage();
				const requests = [];
				visitorPage.on( 'request', ( request ) => requests.push( request.url() ) );
				await visitorPage.goto( `/?p=${ fixture.id }` );
				const own = visitorPage.locator( '.zmshbt.in_block a' );
				await expect( own ).toHaveCount( 1 );
				await expect( own ).toHaveAttribute( 'href', 'https://www.tiktok.com/@example' );
				await expect( own ).toHaveAttribute( 'aria-label', 'Visit our TikTok profile' );
				await expect( own ).toHaveCSS( 'background-image', /\/tiktok\.svg"\)$/ );
				const { origin } = new URL( visitorPage.url() );
				expect( requests.filter( ( url ) => new URL( url ).origin !== origin || /html-social-share-buttons\/.*\.js/.test( url ) ) ).toEqual( [] );
			} finally {
				await visitor.close();
			}
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
	} );

	test( 'prints the page and starts a text message', async ( { page, browser, baseURL }, testInfo ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		const start = testInfo.outputPath( 'start.json' );
		await exportSettings( page, original );
		fs.writeFileSync( start, JSON.stringify( {
			plugin: 'html-social-share-buttons',
			settings: { icons: { x: '1' }, show_in: { show_after_post: '1' } },
		} ) );
		const context = await browser.newContext( { baseURL } );
		await context.addInitScript( () => {
			window.hssbPrinted = 0;
			window.print = () => {
				window.hssbPrinted++;
			};
		} );

		try {
			await importSettings( page, start );
			const fixture = await createPublishedPage( page, { title: 'HSSB print fixture', content: 'Text.' } );
			const visitor = await context.newPage();
			const row = visitor.locator( '.zmshbt.in_widget' );
			const script = visitor.locator( 'script[src*="print-page"]' );
			await visitor.goto( `/?p=${ fixture.id }` );
			await expect( row.getByRole( 'link' ) ).toHaveCount( 1 );
			await expect( script ).toHaveCount( 0 );

			await page.goto( SETTINGS_URL );
			const card = ( id ) => page.locator( '.zm_network_item' ).filter( { has: page.locator( `input[name="zm_shbt_fld[icons][${ id }]"]` ) } );
			for ( const id of [ 'print', 'sms' ] ) {
				await card( id ).locator( 'input[type="checkbox"]' ).check();
			}
			// The Print button has no address that someone could change.
			await expect( card( 'print' ).getByRole( 'button', { name: 'Preview sample', exact: true } ) ).toHaveCount( 0 );
			await card( 'sms' ).getByRole( 'button', { name: 'Preview sample', exact: true } ).click();
			await expect( card( 'sms' ).getByRole( 'status' ).locator( 'code' ) ).toContainText( 'sms:?&body=Example%20title' );
			await saveSettings( page );

			await visitor.reload();
			const address = visitor.url();
			const print = row.getByRole( 'link', { name: 'Print this page', exact: true } );
			await expect( script ).toHaveCount( 1 );
			await expect( print ).toHaveCSS( 'background-image', /print\.(?:svg|png)"\)$/ );
			await print.click();
			await print.press( 'Enter' );
			expect( await visitor.evaluate( () => window.hssbPrinted ) ).toBe( 2 );
			expect( visitor.url() ).toBe( address );
			// Without the script it is a link to the page.
			await expect( print ).toHaveAttribute( 'href', fixture.link );
			const message = row.getByRole( 'link', { name: 'Share by text message', exact: true } );
			await expect( message ).toHaveAttribute( 'href', `sms:?&body=HSSB%20print%20fixture%20${ encodeURIComponent( fixture.link ) }` );
			expect( await message.getAttribute( 'target' ) ).toBeNull();
		} finally {
			await context.close();
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
	} );

	test( 'paints the buttons in one color or in white, in the editor too', async ( { page, browser, baseURL }, testInfo ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		const start = testInfo.outputPath( 'start.json' );
		await exportSettings( page, original );
		fs.writeFileSync( start, JSON.stringify( {
			plugin: 'html-social-share-buttons',
			settings: { iconset: 'flat', mobile_floating_style: 'fixed_bottom', icons: { facebook: '1' }, show_in: { show_left: '1' } },
		} ) );
		const painted = /^url\("data:image\/svg\+xml,/;
		// The two colors that cover most of a button when the browser draws its icon.
		const drawn = ( button ) => button.evaluate( async ( link ) => {
			const image = new Image( 48, 48 );
			image.src = window.getComputedStyle( link ).backgroundImage.slice( 5, -2 );
			await image.decode();
			const context = Object.assign( document.createElement( 'canvas' ), { width: 48, height: 48 } ).getContext( '2d' );
			context.drawImage( image, 0, 0, 48, 48 );
			const { data } = context.getImageData( 0, 0, 48, 48 );
			const pixels = {};
			for ( let start = 0; start < data.length; start += 4 ) {
				const color = '#' + Array.from( data.slice( start, start + 3 ), ( part ) => part.toString( 16 ).padStart( 2, '0' ) ).join( '' );
				pixels[ color ] = ( pixels[ color ] || 0 ) + 1;
			}
			return Object.keys( pixels ).sort( ( a, b ) => pixels[ b ] - pixels[ a ] ).slice( 0, 2 );
		} );
		const visitor = await browser.newPage( { baseURL } );
		const files = [];
		visitor.on( 'request', ( request ) => /facebook\.(?:svg|png)$/i.test( request.url() ) && files.push( request.url() ) );

		try {
			await importSettings( page, start );
			const button = '{"iconset":"flat","iconset_type":"square","icons":["facebook"]}';
			const fixture = await createPublishedPage( page, {
				title: 'HSSB color fixture',
				content: `<!-- wp:html-social-share/social-share ${ button } /-->[zm_sh_btn iconset="default" icons="facebook" class="light" color="white"][zm_sh_btn iconset="flat" icons="facebook" class="brand" color="brand"]`,
			} );

			await page.goto( SETTINGS_URL );
			const color = page.getByLabel( 'Your own color', { exact: true } );
			const picker = page.getByLabel( 'Pick your own color', { exact: true } );
			const sample = page.locator( '.button-style-img .zmshbt a' ).first();
			await expect( color ).toHaveValue( '#1d2327' );
			await page.locator( '#button_color' ).selectOption( 'own' );
			await color.fill( '0a7d5a' );
			await expect( picker ).toHaveValue( '#0a7d5a' );
			await expect( sample ).toHaveCSS( 'background-image', painted );
			// The icon set fades to a new picture, so the color before can still be there.
			await expect.poll( () => drawn( sample ) ).toEqual( [ '#0a7d5a', '#ffffff' ] );
			// The Enter key saves the form, with the color that the text has at this moment.
			await color.fill( '#FC0' );
			const saved = page.waitForResponse( ( response ) => !! response.request().postData()?.includes( 'zm_sh_save_settings' ) );
			await color.press( 'Enter' );
			await saved;
			await page.reload();
			await expect( color ).toHaveValue( '#ffcc00' );

			// Nobody can see a white mark on yellow, so it is dark.
			await visitor.goto( `/?p=${ fixture.id }` );
			expect( await drawn( visitor.locator( '.zmshbt.in_block a' ) ) ).toEqual( [ '#ffcc00', '#1d2327' ] );
			expect( await drawn( visitor.locator( '.zmshbt.left a' ) ) ).toEqual( [ '#ffcc00', '#1d2327' ] );
			expect( await drawn( visitor.locator( '.zmshbt.light a' ) ) ).toEqual( [ '#ffffff', '#1d2327' ] );
			// The page holds these icons. Only the one in the color of its brand is a file.
			await expect( visitor.locator( '.zmshbt.brand a' ) ).toHaveCSS( 'background-image', /\/flat\/square\/Facebook\.png"\)$/ );
			expect( files.map( ( file ) => file.split( '/iconset/' )[ 1 ] ) ).toEqual( [ 'flat/square/Facebook.png' ] );

			await page.goto( `/wp-admin/post.php?post=${ fixture.id }&action=edit` );
			const preview = page.frameLocator( 'iframe[name="editor-canvas"]' ).locator( '.zmshbt.hssb-color--own a' );
			await expect( preview ).toHaveCSS( 'background-image', painted );
			await expect.poll( () => drawn( preview ) ).toEqual( [ '#ffcc00', '#1d2327' ] );

			await page.goto( SETTINGS_URL );
			await page.locator( '#button_color' ).selectOption( 'white' );
			await expect( page.locator( '.button-style-img' ) ).toHaveCSS( 'background-color', 'rgb(29, 35, 39)' );
			await saveSettings( page );
			await visitor.setViewportSize( { width: 390, height: 700 } );
			await visitor.reload();
			// The bar at the bottom of a phone gets a ground that shows white buttons.
			const bar = visitor.locator( '.zmshbt.left' );
			expect( await drawn( bar.locator( 'a' ) ) ).toEqual( [ '#ffffff', '#1d2327' ] );
			await expect( bar ).toHaveCSS( 'background-color', 'rgb(29, 35, 39)' );
			await bar.locator( 'a' ).focus();
			await expect( bar.locator( 'a' ) ).toHaveCSS( 'outline-color', 'rgb(249, 249, 249)' );
			await expect( bar.locator( 'a' ) ).toHaveCSS( 'box-shadow', /^rgb\(25, 49, 70\)/ );
		} finally {
			await visitor.close();
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
	} );

	test( 'keeps the page still when the preview picture arrives', async ( { page } ) => {
		await login( page );
		let arrive;
		const held = new Promise( ( resolve ) => {
			arrive = resolve;
		} );
		await page.route( /\/preview\.(svg|png)/, async ( route ) => {
			await held;
			await route.continue();
		} );
		await page.goto( SETTINGS_URL, { waitUntil: 'domcontentloaded' } );
		const picture = page.locator( '.button-style-img img' );
		await expect( picture ).toHaveAttribute( 'src', /preview/ );
		// Everything else in the form has to be there before the first look.
		await page.waitForFunction( () => document.fonts.status === 'loaded' && [
			...document.querySelectorAll( '#wpbody-content img' ),
		].every( ( image ) => image.complete || image.closest( '.button-style-img' ) ) );
		const width = () => picture.evaluate( ( image ) => image.naturalWidth );
		expect( await width() ).toBe( 0 );
		const before = await page.locator( '#submit' ).boundingBox();
		arrive();
		await expect.poll( width ).toBeGreaterThan( 0 );
		expect( await page.locator( '#submit' ).boundingBox() ).toEqual( before );
	} );

	test( 'keeps the Minimal target size when names are shown, in the editor too', async ( { page } ) => {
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
				content: '<!-- wp:html-social-share/social-share {"icons":["facebook"]} /-->',
			} );
			await page.goto( `/?p=${ fixture.id }` );
			await expect( page.locator( '.zmshbt.hssb-labels a.facebook' ).first() ).toHaveCSS( 'height', '44px' );
			// The stylesheet has to reach the frame of the editor.
			await page.goto( `/wp-admin/post.php?post=${ fixture.id }&action=edit` );
			const preview = page.frameLocator( 'iframe[name="editor-canvas"]' ).locator( '.zmshbt.hssb-labels a' );
			await expect( preview ).toHaveCSS( 'height', '44px' );
			await expect( preview ).toHaveText( 'Facebook' );
		} finally {
			await page.goto( SETTINGS_URL );
			await appearance.selectOption( before );
			await page.getByLabel( 'Show network names', { exact: true } ).uncheck();
			await saveSettings( page );
		}
	} );

	test( 'places the floating bars, hides them on phones, keeps them off lists and names a campaign', async ( {
		page,
	}, testInfo ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		await exportSettings( page, original );
		const position = page.locator( '#floating_position' );
		const phones = page.locator( '#mobile_floating_style' );
		const singleOnly = page.getByLabel( 'Show floating rails only on single posts and pages', { exact: true } );
		const campaign = page.getByLabel( 'Campaign name for shared links', { exact: true } );
		await expect( position ).toHaveValue( 'upper' );
		await expect( singleOnly ).not.toBeChecked();

		try {
			for ( const placement of [ 'show_left', 'show_before_post', 'show_after_post' ] ) {
				await page.locator( `input[name="zm_shbt_fld[show_in][${ placement }]"]` ).check();
			}
			await page.locator( 'input[name="zm_shbt_fld[auto_hide_btn]"]' ).uncheck();
			await position.selectOption( 'bottom' );
			await phones.selectOption( 'hidden' );
			await singleOnly.check();
			await page.locator( 'input[name="zm_shbt_fld[use_browser_url]"]' ).check();
			await page.locator( 'input[name="zm_shbt_fld[icons][copy]"]' ).check();
			await campaign.fill( 'Share buttons' );
			await saveSettings( page );
			await page.reload();
			await expect( campaign ).toHaveValue( 'Share buttons' );
			await expect( position ).toHaveValue( 'bottom' );
			await expect( phones ).toHaveValue( 'hidden' );
			await expect( singleOnly ).toBeChecked();

			const fixture = await createPublishedPage( page, {
				title: 'HSSB floating bars fixture',
				content: '[zm_sh_btn icons="facebook,copy"]',
			} );
			const rail = page.locator( '.zmshbt.left' );
			// The two automatic places, before and after the shortcode.
			const inContent = page.locator( '.zmshbt.in_widget, .zmshbt.in_shortcode' );
			await page.setViewportSize( { width: 1200, height: 800 } );
			await page.goto( `/?p=${ fixture.id }` );
			await expect( rail ).toBeVisible();
			const box = await rail.boundingBox();
			expect( Math.round( box.y + box.height ) ).toBe( 704 );

			await page.setViewportSize( { width: 600, height: 800 } );
			await expect( rail ).toBeHidden();
			await expect( inContent.locator( 'visible=true' ) ).toHaveCount( 3 );

			// A visitor whom a newsletter brought passes on the tags of the button, not those of the newsletter.
			// Its address may have an encoded name.
			const { pathname } = new URL( fixture.link );
			await page.goto( `${ pathname }?utm%5Fsource=newsletter&fbclid=1&view=full#part` );
			const shared = new URL( `${ pathname }?view=full&utm_source=facebook&utm_medium=social&utm_campaign=Share%20buttons#part`, page.url() ).href;
			await expect( rail.locator( 'a.facebook' ) ).toHaveAttribute( 'href', new RegExp( `=${ encodeURIComponent( shared ) }(?:&|$)` ) );
			// The copy link has no tags at all.
			await expect( rail.locator( 'a.copy' ) ).toHaveAttribute( 'href', new URL( `${ pathname }?view=full#part`, page.url() ).href );
			// A shortcode shares the permalink.
			const own = page.locator( '.zmshbt.in_shortcode' );
			await expect( own.locator( 'a.facebook' ) ).toHaveAttribute( 'href', new RegExp( `=${ encodeURIComponent( `${ fixture.link }?utm_source=facebook&` ) }` ) );
			await expect( own.locator( 'a.copy' ) ).toHaveAttribute( 'href', fixture.link );

			await page.goto( '/?s=HSSB' );
			await expect( rail ).toHaveCount( 0 );
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
		await expect( position ).toHaveValue( 'upper' );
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

	test( 'resets the settings after a question', async ( { page }, testInfo ) => {
		test.setTimeout( 60_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'settings.json' );
		await exportSettings( page, original );
		const campaign = page.locator( 'input[name="zm_shbt_fld[campaign_name]"]' );
		const size = page.locator( '#button_size' );
		const reset = page.getByRole( 'button', { name: 'Reset settings' } );
		try {
			await campaign.fill( 'Before the reset' );
			await size.selectOption( 'large' );
			await saveSettings( page );

			page.once( 'dialog', ( dialog ) => dialog.dismiss() );
			await reset.click();
			await page.reload();
			await expect( campaign ).toHaveValue( 'Before the reset' );

			page.once( 'dialog', ( dialog ) => dialog.accept() );
			const reloaded = page.waitForEvent( 'load' );
			await reset.click();
			await reloaded;
			await expect( campaign ).toHaveValue( '' );
			await expect( size ).toHaveValue( 'default' );
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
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

	test( 'opens share links in a small window and prints preview tags', async ( { page, browser, browserName, baseURL } ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const popup = page.getByLabel( /^Open share links in a small window/ );
		const tags = page.getByLabel( 'Add social preview tags', { exact: true } );
		await expect( popup ).not.toBeChecked();
		await expect( tags ).not.toBeChecked();
		const fixture = await createPublishedPage( page, {
			title: 'HSSB share window fixture',
			content: '<!-- wp:paragraph --><p>Preview description.</p><!-- /wp:paragraph -->[zm_sh_btn icons="x,copy"]',
		} );
		await page.goto( `/?p=${ fixture.id }` );
		await expect( page.locator( '[data-hssb-popup], script[src*="share-popup"], meta[property^="og:"]' ) ).toHaveCount( 0 );

		await page.goto( SETTINGS_URL );
		await popup.check();
		await tags.check();
		await saveSettings( page );
		try {
			await page.context().route( 'https://x.com/**', ( route ) => route.fulfill( { contentType: 'text/html', body: 'Share' } ) );
			await page.goto( `/?p=${ fixture.id }` );
			const pageUrl = page.url();
			await expect( page.locator( 'meta[property="og:title"]' ) ).toHaveAttribute( 'content', 'HSSB share window fixture' );
			await expect( page.locator( 'meta[property="og:description"]' ) ).toHaveAttribute( 'content', 'Preview description.' );

			const link = page.locator( '[data-hssb-popup="1"] a.twitter' ).first();
			await page.evaluate( () => {
				const open = window.open;
				window.hssbOpened = [];
				window.open = ( ...args ) => {
					window.hssbOpened.push( args );
					return open.apply( window, args );
				};
			} );
			const opened = page.context().waitForEvent( 'page' );
			await link.click();
			const shareWindow = await opened;
			await shareWindow.waitForLoadState();
			expect( shareWindow.url() ).toBe( await link.evaluate( ( element ) => element.href ) );
			expect( await shareWindow.evaluate( () => window.opener ) ).toBeNull();
			await shareWindow.close();
			const calls = await page.evaluate( () => window.hssbOpened );
			expect( calls ).toHaveLength( 1 );
			expect( calls[ 0 ][ 2 ] ).toContain( 'width=640,height=640' );
			expect( page.url() ).toBe( pageUrl );

			// Only Chromium reports a coarse pointer for an emulated touch screen.
			if ( 'chromium' === browserName ) {
				const phone = await browser.newContext( { baseURL, hasTouch: true, isMobile: true, viewport: { width: 390, height: 844 } } );
				await phone.route( 'https://x.com/**', ( route ) => route.fulfill( { contentType: 'text/html', body: 'Share' } ) );
				const phonePage = await phone.newPage();
				await phonePage.goto( pageUrl );
				expect( await phonePage.evaluate( () => window.matchMedia( '(pointer: coarse)' ).matches ) ).toBe( true );
				await phonePage.evaluate( () => {
					window.hssbOpened = 0;
					window.open = () => { window.hssbOpened++; };
				} );
				const tab = phone.waitForEvent( 'page' );
				await phonePage.locator( '[data-hssb-popup="1"] a.twitter' ).first().tap();
				await ( await tab ).waitForLoadState();
				expect( await phonePage.evaluate( () => window.hssbOpened ) ).toBe( 0 );
				await phone.close();
			}
		} finally {
			await page.goto( SETTINGS_URL );
			await popup.uncheck();
			await tags.uncheck();
			await saveSettings( page );
		}
	} );

	test( 'takes share images from the media library and describes a category', async ( { page, browser, baseURL } ) => {
		test.setTimeout( 90_000 );
		await login( page );
		const fixture = await createPublishedPage( page, {
			title: 'HSSB share image fixture',
			content: '<!-- wp:paragraph --><p>Fixture</p><!-- /wp:paragraph -->[zm_sh_btn icons="pinterest"]',
		} );
		const sitePicture = await uploadPicture( page, 'hssb-site.png' );
		const ownPicture = await uploadPicture( page, 'hssb-own.png' );
		const context = await browser.newContext( { baseURL } );
		const visitor = await context.newPage();
		const pinterest = visitor.locator( '.zmshbt a.pinterest' ).first();

		await page.goto( SETTINGS_URL );
		const field = page.getByLabel( 'Default share image URL', { exact: true } );
		const tags = page.getByLabel( 'Add social preview tags', { exact: true } );
		await expect( field ).toHaveValue( '' );
		await page.getByRole( 'button', { name: 'Choose image', exact: true } ).click();
		await selectPicture( page, sitePicture.id );
		await expect( field ).toHaveValue( sitePicture.url );
		// The picture follows a finished address, and an address without a picture shows none.
		const picture = page.locator( '.zm_image_input img' );
		await expect( picture ).toHaveAttribute( 'src', sitePicture.url );
		await expect( picture ).toBeVisible();
		const missing = page.waitForResponse( ( response ) => response.url().endsWith( '/hssb-missing.png' ) );
		await field.fill( new URL( '/hssb-missing.png', sitePicture.url ).href );
		await expect( picture ).toHaveCount( 0 );
		await field.blur();
		await missing;
		await expect( picture ).toHaveCount( 0 );
		await field.fill( sitePicture.url );
		await field.blur();
		await expect( picture ).toBeVisible();
		await tags.check();
		await saveSettings( page );
		try {
			await visitor.goto( '/?cat=1' );
			await expect( visitor.locator( 'meta[property="og:title"]' ) ).toHaveAttribute( 'content', 'Uncategorized' );
			await expect( visitor.locator( 'meta[property="og:image"]' ) ).toHaveAttribute( 'content', sitePicture.url );
			await visitor.goto( `/?p=${ fixture.id }` );
			await expect( pinterest ).toHaveAttribute( 'href', new RegExp( `media=${ encodeURIComponent( sitePicture.url ) }` ) );

			await page.goto( `/wp-admin/post.php?post=${ fixture.id }&action=edit` );
			const own = page.locator( '#_hssb_share_image' );
			await own.waitFor( { state: 'attached' } );
			// The box can be outside the window, so its button is not clicked with the mouse.
			await page.locator( '#_hssb_share_image + button' ).dispatchEvent( 'click' );
			await selectPicture( page, ownPicture.id );
			await expect( own ).toHaveValue( ownPicture.url );
			const saved = page.waitForResponse( ( response ) =>
				response.request().method() === 'POST' &&
				response.url().includes( 'meta-box-loader=1' )
			);
			await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
			await saved;
			await visitor.goto( `/?p=${ fixture.id }` );
			await expect( pinterest ).toHaveAttribute( 'href', new RegExp( `media=${ encodeURIComponent( ownPicture.url ) }` ) );
			await expect( visitor.locator( 'meta[property="og:image"]' ) ).toHaveAttribute( 'content', ownPicture.url );
		} finally {
			await context.close();
			await page.goto( SETTINGS_URL );
			await field.fill( '' );
			await tags.uncheck();
			await saveSettings( page );
		}
	} );

	// The default theme renders the page before its head, so the styles for a pattern are known in time.
	test( 'has the styles of a synced pattern in the head', async ( { page, browser, baseURL } ) => {
		await login( page );
		await page.goto( '/wp-admin/post-new.php?post_type=page', { waitUntil: 'domcontentloaded' } );
		await page.waitForFunction( () => window.wp?.apiFetch );
		const pattern = await page.evaluate( () => window.wp.apiFetch( {
			path: '/wp/v2/blocks',
			method: 'POST',
			data: {
				title: 'HSSB pattern fixture',
				status: 'publish',
				content: '<!-- wp:html-social-share/social-share {"iconset":"prajin","size":"large","icons":["x","copy","native"]} /-->',
			},
		} ) );
		const fixture = await createPublishedPage( page, {
			title: 'HSSB pattern page fixture',
			content: `<!-- wp:block {"ref":${ pattern.id }} /-->`,
		} );
		const context = await browser.newContext( { baseURL } );
		try {
			const visitor = await context.newPage();
			await visitor.goto( `/?p=${ fixture.id }` );
			const buttons = visitor.locator( '.zmshbt.in_block.prajin a' );
			await expect( buttons.first() ).toBeVisible();
			for ( const icon of [ /\/twitter\.png"\)$/i, /\/copy\.\w+"\)$/ ] ) {
				expect( await buttons.evaluateAll( ( links ) => links.map( ( link ) => window.getComputedStyle( link ).backgroundImage ) ) ).toContainEqual( expect.stringMatching( icon ) );
			}
			for ( const id of [ 'social-share-prajin-css', 'hssb-button-appearance-css', 'social-share-hssb-native-share-css', 'hssb-icons-inline-css' ] ) {
				await expect( visitor.locator( `head #${ id }` ) ).toHaveCount( 1 );
				await expect( visitor.locator( `body #${ id }` ) ).toHaveCount( 0 );
			}
		} finally {
			await context.close();
		}
	} );

	test( 'chooses the title, names a new tab and leaves the buttons out on paper', async ( { page, browser, baseURL }, testInfo ) => {
		test.setTimeout( 90_000 );
		await login( page );
		await page.goto( SETTINGS_URL );
		const original = testInfo.outputPath( 'original.json' );
		await exportSettings( page, original );
		const title = page.getByLabel( 'Type of the title', { exact: true } );
		const newTab = page.getByLabel( 'Tell screen readers that a link opens in a new tab', { exact: true } );
		await expect( title ).toHaveValue( 'h3' );
		await expect( newTab ).not.toBeChecked();

		const context = await browser.newContext( { baseURL } );
		try {
			await title.selectOption( { label: 'Heading 2' } );
			await newTab.check();
			for ( const field of [ 'show_in][show_left', 'show_in][show_after_post', 'icons][copy' ] ) {
				await page.locator( `input[name="zm_shbt_fld[${ field }]"]` ).check();
			}
			await saveSettings( page );
			await page.reload();
			await expect( title ).toHaveValue( 'h2' );
			await expect( newTab ).toBeChecked();

			const fixture = await createPublishedPage( page, {
				title: 'HSSB paper fixture',
				content: `<!-- wp:paragraph --><p>Printed words</p><!-- /wp:paragraph -->
<!-- wp:html-social-share/social-share {"title":"Share this recipe","show_title":true,"icons":["facebook","mail"]} /-->
<!-- wp:html-social-share/share-quote {"quote":"Printed quote","icons":["x"]} /-->`,
			} );
			const visitor = await context.newPage();
			await visitor.goto( `/?p=${ fixture.id }` );
			const heading = visitor.getByRole( 'heading', { name: 'Share this recipe', level: 2, exact: true } );
			const block = visitor.locator( '.zmshbt.in_block' ).first();
			const buttons = visitor.locator( '.zmshbt, .hssb-heading' );
			await expect( heading ).toBeVisible();
			await expect( block.getByRole( 'link', { name: 'Share on Facebook (opens in a new tab)', exact: true } ) ).toBeVisible();
			await expect( block.getByRole( 'link', { name: 'Share by email', exact: true } ) ).toBeVisible();
			// The block, the quote, the row below the page and the bar on the left.
			await expect( visitor.locator( '.zmshbt' ) ).toHaveCount( 4 );

			await visitor.emulateMedia( { media: 'print' } );
			await expect( visitor.getByText( 'Printed words', { exact: true } ) ).toBeVisible();
			await expect( visitor.locator( '.hssb-quote blockquote' ) ).toContainText( 'Printed quote' );
			await expect( visitor.locator( '.hssb-quote blockquote' ) ).toBeVisible();
			expect( await buttons.count() ).toBeGreaterThan( 4 );
			await expect( buttons.locator( 'visible=true' ) ).toHaveCount( 0 );
		} finally {
			await context.close();
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
		await expect( title ).toHaveValue( 'h3' );
		await expect( newTab ).not.toBeChecked();
	} );

	test( 'inserts a Share Quote block and shares its text', async ( { page } ) => {
		test.setTimeout( 60_000 );
		await login( page );
		// WordPress covers the editor of an empty page with a choice of patterns.
		const fixture = await createPublishedPage( page, {
			title: 'HSSB quote fixture',
			content: '<!-- wp:paragraph --><p>Fixture</p><!-- /wp:paragraph -->',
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
		await page.evaluate( () => window.wp.data.dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/block' ) );
		const sidebar = page.locator( '.interface-interface-skeleton__sidebar' );
		await sidebar.getByRole( 'button', { name: 'Button order', exact: true } ).click();
		await sidebar.getByRole( 'button', { name: 'Move WhatsApp earlier', exact: true } ).click();
		await expect( sidebar.getByRole( 'status' ) ).toHaveText( 'WhatsApp is now button 1 of 2.' );
		await expect( canvas.locator( '.zmshbt a' ).first() ).toHaveAttribute( 'aria-label', 'WhatsApp' );
		await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );

		await page.goto( `/?p=${ fixture.id }` );
		const quote = page.locator( '.hssb-quote' );
		await expect( quote.locator( 'blockquote' ) ).toContainText( 'Ship small & often' );
		await expect( quote.locator( 'cite' ) ).toHaveText( 'A colleague' );
		await expect( quote.locator( 'a' ).first() ).toHaveClass( /\bwhatsapp\b/ );
		await expect( quote.locator( 'a.twitter' ) ).toHaveAttribute(
			'href',
			/Ship%20small%20%26%20often/
		);
	} );

	test( 'prints a quote and profile links from shortcodes', async ( { page, browser, baseURL } ) => {
		await login( page );
		const fixture = await createPublishedPage( page, {
			title: 'HSSB shortcodes fixture',
			content: `<!-- wp:shortcode -->
[hssb_share_quote citation="Ada" icons="whatsapp,x" size="large"]Tea &amp; cake
help.[/hssb_share_quote]
[hssb_profile_links title="Find me" github="https://github.com/me" mail="me@example.org"]
<!-- /wp:shortcode -->`,
		} );
		const model = await createPublishedPage( page, {
			title: 'HSSB quote of WordPress',
			content: '<!-- wp:quote --><blockquote class="wp-block-quote"><p>Tea &amp; cake<br>help.</p><cite>Ada</cite></blockquote><!-- /wp:quote -->',
		} );
		const context = await browser.newContext( { baseURL } );
		try {
			const visitor = await context.newPage();
			const look = () => visitor.locator( 'blockquote.wp-block-quote' ).evaluate( ( quote ) => [ quote, quote.querySelector( 'p' ), quote.querySelector( 'cite' ) ].map( ( part ) => {
				const style = window.getComputedStyle( part );
				const { left, right } = part.getBoundingClientRect();
				return [ left, right ].map( Math.round ).concat( [ 'borderInlineStartWidth', 'paddingInlineStart', 'paddingBlockStart', 'fontFamily', 'fontSize', 'fontStyle', 'fontWeight', 'letterSpacing', 'lineHeight', 'color', 'textAlign' ].map( ( name ) => `${ name }: ${ style[ name ] }` ) );
			} ) );
			await visitor.goto( `/?p=${ model.id }` );
			const expected = await look();
			await visitor.goto( `/?p=${ fixture.id }` );
			// The theme gives both quotes the same look and the same width.
			expect( await look() ).toEqual( expected );

			const quote = visitor.locator( '.hssb-quote' );
			await expect( quote.locator( 'blockquote p' ) ).toHaveText( 'Tea & cake help.' );
			await expect( quote.locator( 'cite' ) ).toHaveText( 'Ada' );
			expect( await quote.locator( 'a' ).evaluateAll( ( links ) => links.map( ( link ) => new URL( link.href ).searchParams.get( 'text' ).split( ' http' )[ 0 ] ) ) ).toEqual( Array( 2 ).fill( '“Tea & cake help.” — Ada' ) );
			await expect( quote.locator( 'a' ).first() ).toHaveClass( /\bwhatsapp\b/ );
			expect( Math.round( ( await quote.locator( 'a' ).first().boundingBox() ).height ) ).toBe( 48 );

			await expect( visitor.getByRole( 'heading', { name: 'Find me', exact: true } ) ).toBeVisible();
			const links = visitor.locator( '.zmshbt', { has: visitor.locator( 'a.github' ) } ).getByRole( 'link' );
			await expect( links ).toHaveCount( 2 );
			await expect( links.first() ).toHaveAttribute( 'href', 'https://github.com/me' );
			await expect( links.last() ).toHaveAttribute( 'href', 'mailto:me@example.org' );
			await expect( links.first() ).toBeVisible();
		} finally {
			await context.close();
		}
	} );
} );

/**
 * Store a small picture. The page must be one of the block editor, which knows the REST nonce.
 *
 * @param {import('@playwright/test').Page} page Browser page.
 * @param {string}                          name File name.
 * @return {Promise<{id: number, url: string}>} The attachment and the address of its file.
 */
async function uploadPicture( page, name ) {
	return page.evaluate( async ( filename ) => {
		const canvas = document.createElement( 'canvas' );
		canvas.width = 60;
		canvas.height = 40;
		canvas.getContext( '2d' ).fillRect( 0, 0, 60, 20 );
		const file = await new Promise( ( resolve ) => canvas.toBlob( resolve, 'image/png' ) );
		const response = await fetch( `${ window.location.origin }/wp-json/wp/v2/media`, {
			method: 'POST',
			headers: {
				'Content-Disposition': `attachment; filename="${ filename }"`,
				'Content-Type': 'image/png',
				'X-WP-Nonce': window.wpApiSettings.nonce,
			},
			body: file,
		} );
		const body = await response.json();

		return { id: body.id, url: body.source_url };
	}, name );
}

async function selectPicture( page, id ) {
	// WordPress opens the tab that the user saw last.
	const media = page.locator( '.media-modal:visible' );
	await media.getByRole( 'tab', { name: 'Media Library' } ).click();
	await media.locator( `li.attachment[data-id="${ id }"]` ).click();
	await media.locator( '.media-button-select' ).click();
	await expect( media ).toHaveCount( 0 );
}
