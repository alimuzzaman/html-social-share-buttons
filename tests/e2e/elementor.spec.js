const { test, expect } = require( '@playwright/test' );
const {
	SETTINGS_URL,
	assertVisibleCanonicalShareButtons,
	builderStorage,
	createStoredElementorFixture,
	createPublishedPage,
	exportSettings,
	importSettings,
	login,
	saveElementorFixture,
	saveSettings,
} = require( './helpers/wordpress' );

test.describe( 'Elementor integration', () => {
	test.setTimeout( 60_000 );
	test( 'lists Html Social Share in the Elementor widget panel', async ( {
		page,
	} ) => {
		const diagnostics = [];
		page.on( 'pageerror', ( error ) => diagnostics.push( error.message ) );
		page.on( 'response', ( response ) => {
			if ( response.status() >= 400 ) {
				diagnostics.push( `${ response.status() } ${ response.url() }` );
			}
		} );
		await login( page );
		const fixture = await createStoredElementorFixture( page );
		await page.goto(
			`/wp-admin/post.php?post=${ fixture.id }&action=elementor`
		);

		const panel = page
			.locator( '#elementor-panel, .elementor-panel' )
			.first();
		const search = page
			.locator(
				'.elementor-panel-search-input, input[placeholder*="Search" i]'
			)
			.first();
		await page.locator( '#elementor-loading' ).waitFor( {
			state: 'hidden',
			timeout: 15_000,
		} ).catch( () => {} );
		const fatalDialog = page.locator( '#elementor-fatal-error-dialog' );
		if ( await fatalDialog.isVisible() ) {
			const frameUrls = page.frames().map( ( frame ) => frame.url() );
			throw new Error(
				`Elementor preview failed: ${ await fatalDialog.innerText() } frames=${ frameUrls.join( ', ' ) } ${ diagnostics.join( ' | ' ) }`
			);
		}
		if ( ! ( await search.isVisible() ) ) {
			await page.getByRole( 'button', { name: 'Add Element' } ).click();
		}
		await expect( search ).toBeVisible();
		await search.fill( 'Html Social Share' );
		await expect( panel ).toContainText( 'Html Social Share' );

		const preview = page.frameLocator( '#elementor-preview-iframe' );
		await expect(
			preview.locator(
				`[data-widget_type^="${ builderStorage.elementor.document_element.widgetType }"]`
			)
		).toBeVisible();
		const previewButtons = preview.locator( '.zmshbt.in_elementor' );
		await expect( previewButtons ).toBeVisible();
		const previewFacebook = previewButtons.locator(
			'a.facebook:not(.zmshbt-profile-link)'
		);
		await expect( previewFacebook ).toBeVisible();
		await expect( previewFacebook ).toHaveCSS(
			'background-image',
			/url\(.+Facebook\.png.+\)/
		);
		await preview
			.locator(
				`[data-widget_type^="${ builderStorage.elementor.document_element.widgetType }"]`
			)
			.click();
		const iconsetControl = page.locator(
			'.elementor-control-iconset select'
		);
		await expect( iconsetControl ).toHaveValue( 'flat' );
		const legacyDefault = iconsetControl.locator(
			'option[value="default"]'
		);
		await expect( legacyDefault ).toHaveAttribute( 'hidden', '' );
		await expect( legacyDefault ).toBeDisabled();

		// A choice shows in the preview before the page is saved.
		await page.locator( '.elementor-tab-control-style' ).first().click();
		await page.locator( '.elementor-control-size select' ).selectOption( 'large' );
		await expect( previewFacebook ).toHaveCSS( 'height', '48px' );
	} );

	test( 'preserves an existing legacy Default selection in the Elementor editor', async ( {
		page,
	} ) => {
		await login( page );
		const fixture = await createPublishedPage( page, {
			content: '',
			title: 'HSSB legacy Elementor icon fixture',
		} );
		const element = JSON.parse(
			JSON.stringify( builderStorage.elementor.document_element )
		);
		element.id = 'd3f4a5b';
		element.settings.iconset = 'default';
		await saveElementorFixture( page, fixture, element );
		await page.goto(
			`/wp-admin/post.php?post=${ fixture.id }&action=elementor`
		);
		const search = page
			.locator(
				'.elementor-panel-search-input, input[placeholder*="Search" i]'
			)
			.first();
		await page.locator( '#elementor-loading' ).waitFor( {
			state: 'hidden',
			timeout: 15_000,
		} ).catch( () => {} );
		if ( ! ( await search.isVisible() ) ) {
			await page.getByRole( 'button', { name: 'Add Element' } ).click();
		}
		await expect( search ).toBeVisible();
		await search.fill( 'Html Social Share' );

		const preview = page.frameLocator( '#elementor-preview-iframe' );
		const widget = preview.locator(
			`[data-widget_type^="${ builderStorage.elementor.document_element.widgetType }"]`
		);
		await expect( widget ).toBeVisible();
		await widget.click();
		const iconsetControl = page.locator(
			'.elementor-control-iconset select'
		);
		await expect( iconsetControl ).toHaveValue( 'default' );
		const legacyDefault = iconsetControl.locator(
			'option[value="default"]'
		);
		await expect( legacyDefault ).not.toHaveAttribute( 'hidden', '' );
		await expect( legacyDefault ).toBeEnabled();
	} );

	test( 'renders the real stored Elementor widget fixture with a canonical share URL', async ( {
		page,
	} ) => {
		await login( page );
		const fixture = await createStoredElementorFixture( page );
		await page.goto( fixture.link );
		const widget = page.locator(
			`[data-widget_type^="${ builderStorage.elementor.document_element.widgetType }"]`
		);
		await expect( widget ).toBeVisible();
		await expect( widget.locator( '.zmshbt.in_elementor' ) ).toBeVisible();
		await assertVisibleCanonicalShareButtons( page, {
			placement: 'in_elementor',
			iconset: builderStorage.elementor.settings.iconset,
			shape: builderStorage.elementor.settings.iconset_type,
		} );
		await expect(
			page.locator( '.zmshbt.in_elementor a.twitter' )
		).toBeVisible();
		await expect(
			page.locator( '.zmshbt.in_elementor' )
		).not.toContainText( builderStorage.elementor.settings.title );
		// Elementor stores which styles the page needs. The widget names its own icon set, not all of them.
		await expect( page.locator( `#social-share-${ builderStorage.elementor.settings.iconset }-css` ) ).toHaveCount( 1 );
		for ( const iconSet of [ 'long-shadows', 'prajin', 'tabler-outline' ] ) {
			await expect( page.locator( `#social-share-${ iconSet }-css` ) ).toHaveCount( 0 );
		}
	} );

	test( 'loads the styles of the settings for an element that follows them, also after a change', async ( {
		page,
	}, testInfo ) => {
		const original = testInfo.outputPath( 'original.json' );
		await login( page );
		const fixture = await createPublishedPage( page, {
			content: '',
			title: 'HSSB Elementor element that follows the settings',
		} );
		const element = JSON.parse(
			JSON.stringify( builderStorage.elementor.document_element )
		);
		element.id = 'e5a6b7c';
		element.settings.iconset = 'inherit';
		await saveElementorFixture( page, fixture, element );
		await page.goto( SETTINGS_URL );
		await exportSettings( page, original );

		try {
			// Elementor stores the list of styles once, when the page is saved or seen for the first time.
			for ( const [ iconSet, size ] of [ [ 'tabler-outline', 'large' ], [ 'prajin', 'default' ] ] ) {
				await page.goto( SETTINGS_URL );
				await page.locator( 'select#iconset' ).selectOption( iconSet );
				await page.locator( '#button_size' ).selectOption( size );
				await saveSettings( page );

				await page.goto( fixture.link );
				const buttons = page.locator( '.zmshbt.in_elementor' );
				await expect( buttons ).toHaveClass( new RegExp( `\\b${ iconSet }\\b` ) );
				const styles = await page
					.locator( 'link[id^="social-share-"], link[id^="hssb-"]' )
					.evaluateAll( ( links ) => links.map( ( link ) => [ link.id, !! link.closest( 'head' ) ] ) );
				expect( styles ).toEqual( [
					[ `social-share-${ iconSet }-css`, true ],
					...( 'large' === size ? [ [ 'hssb-button-appearance-css', true ] ] : [] ),
				] );
			}
		} finally {
			await page.goto( SETTINGS_URL );
			await importSettings( page, original );
		}
	} );
} );
