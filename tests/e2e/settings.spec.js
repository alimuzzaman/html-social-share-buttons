const { test, expect } = require( '@playwright/test' );
const { login } = require( './helpers/wordpress' );

test.describe( 'Settings accessibility', () => {
	test( 'persists the BetterLinks options', async ( { page } ) => {
		await login( page );
		await page.goto( '/wp-admin/options-general.php?page=zm_shbt_opt' );
		const share = page.getByLabel( 'Share BetterLinks short links', { exact: true } );
		const create = page.getByLabel( 'Create missing BetterLinks short links', { exact: true } );
		const shareBefore = await share.isChecked();
		const createBefore = await create.isChecked();
		await share.setChecked( ! shareBefore );
		await create.setChecked( ! createBefore );
		try {
			await saveSettings( page );
			await page.reload();
			await expect( share ).toBeChecked( { checked: ! shareBefore } );
			await expect( create ).toBeChecked( { checked: ! createBefore } );
		} finally {
			await share.setChecked( shareBefore );
			await create.setChecked( createBefore );
			await saveSettings( page );
		}
	} );

	test( 'persists the three viewer audience booleans', async ( { page } ) => {
		test.setTimeout( 60_000 );
		await login( page );
		await page.goto( '/wp-admin/options-general.php?page=zm_shbt_opt' );
		const iconset = page.locator( 'select#iconset' );
		if ( ( await iconset.inputValue() ) === 'default' ) {
			await iconset.selectOption( 'bootstrap-solid' );
			await saveSettings( page );
			await page.reload();
		}
		await expect( iconset ).toHaveValue( 'bootstrap-solid' );
		await expect( iconset.locator( 'option[value="default"]' ) ).toHaveCount( 0 );

		const currentUser = page.getByLabel(
			'Current user (content author)',
			{ exact: true }
		);
		const loggedInUser = page.getByLabel( 'Other logged-in users', {
			exact: true,
		} );
		const loggedOutUser = page.getByLabel( 'Logged-out users', {
			exact: true,
		} );
		await expect( currentUser ).toBeChecked();
		await expect( loggedInUser ).toBeChecked();
		await expect( loggedOutUser ).toBeChecked();

		await currentUser.uncheck();
		await loggedInUser.uncheck();
		await loggedOutUser.uncheck();
		try {
			await saveSettings( page );
			await page.reload();

			await expect(
				page.getByLabel( 'Current user (content author)', {
					exact: true,
				} )
			).not.toBeChecked();
			await expect(
				page.getByLabel( 'Other logged-in users', { exact: true } )
			).not.toBeChecked();
			await expect(
				page.getByLabel( 'Logged-out users', { exact: true } )
			).not.toBeChecked();
		} finally {
			await page.goto( '/wp-admin/options-general.php?page=zm_shbt_opt' );
			await page
				.getByLabel( 'Current user (content author)', { exact: true } )
				.check();
			await page
				.getByLabel( 'Other logged-in users', { exact: true } )
				.check();
			await page
				.getByLabel( 'Logged-out users', { exact: true } )
				.check();
			await saveSettings( page );
		}
	} );

	test( 'saves every switch on WordPress versions before 7.0', async ( { page } ) => {
		const form = page.locator( 'form', { has: page.locator( '.zm_settings_section' ) } );
		const sent = () => form.evaluate( ( node ) => [ ...new FormData( node ) ].map( ( pair ) => pair.join( '=' ) ).filter( ( field ) => field.startsWith( 'zm_shbt_fld' ) ) );
		await login( page );
		await page.goto( '/wp-admin/options-general.php?page=zm_shbt_opt' );
		await expect( form ).toBeVisible();
		const before = await sent();
		expect( before ).toContain( 'zm_shbt_fld[show_for_logged_out_user]=1' );
		expect( before ).toContain( 'zm_shbt_fld[icons][facebook]=1' );

		// Those versions pass only these properties of a switch on to its checkbox.
		await page.addInitScript( () => {
			let library;
			window.wp = window.wp || {};
			Object.defineProperty( window.wp, 'components', {
				configurable: true,
				get: () => library,
				set: ( components ) => {
					library = {
						...components,
						ToggleControl: ( { label, checked, help, className, onChange, disabled } ) =>
							window.wp.element.createElement( components.ToggleControl, { label, checked, help, className, onChange, disabled } ),
					};
				},
			} );
		} );
		await page.reload();
		await expect( form ).toBeVisible();
		expect( await sent() ).toEqual( before );

		// Each click prints the switch again. The first one closes the panel below it, the second one opens it.
		for ( const name of [ 'zm_shbt_fld[icons][facebook]', 'zm_shbt_fld[show_in][show_left]' ] ) {
			const box = form.locator( `input[name="${ name }"]` );
			await box.uncheck();
			expect( await sent() ).toEqual( before.filter( ( field ) => field !== `${ name }=1` ) );
			await box.check();
			expect( await sent() ).toEqual( before );
		}
	} );

	test( 'keeps a share template as it was typed', async ( { page } ) => {
		await login( page );
		await page.goto( '/wp-admin/options-general.php?page=zm_shbt_opt' );
		const field = page.getByRole( 'combobox', { name: 'Facebook u value', exact: true } );
		const placeholders = field.locator( '.zm_template_placeholder' );

		await field.click();
		await page.keyboard.press( 'ControlOrMeta+a' );
		await page.keyboard.press( 'Backspace' );
		await expect( field ).toHaveText( '' );
		await page.keyboard.type( 'See %%permalink%%?ref=share' );
		await expect( field ).toHaveText( 'See %%permalink%%?ref=share' );
		await expect( placeholders ).toHaveText( [ '%%permalink%%' ] );

		// The first entry of the list is the title.
		await page.keyboard.type( ' %%' );
		await expect( page.getByRole( 'listbox', { name: 'Insert share parameter placeholder' } ) ).toBeVisible();
		await page.keyboard.press( 'Enter' );
		await page.keyboard.type( '!' );
		await expect( field ).toHaveText( 'See %%permalink%%?ref=share %%title%%!' );
		await expect( placeholders ).toHaveText( [ '%%permalink%%', '%%title%%' ] );
		await expect( page.locator( 'input[name="zm_shbt_fld[share_templates][facebook]"]' ) ).toHaveValue( /[?]u=See %%permalink%%[?]ref=share %%title%%!$/ );

		// A letter inside a placeholder makes it plain text. Without that letter it is a placeholder again.
		// The cursor goes there directly. With arrow keys, Firefox stops twice where a line breaks.
		await placeholders.nth( 1 ).evaluate( ( placeholder ) => window.getSelection().collapse( placeholder.firstChild, 6 ) );
		await page.keyboard.type( 'x' );
		await expect( field ).toHaveText( 'See %%permalink%%?ref=share %%titlxe%%!' );
		await expect( placeholders ).toHaveText( [ '%%permalink%%' ] );
		await page.keyboard.press( 'Backspace' );
		await expect( field ).toHaveText( 'See %%permalink%%?ref=share %%title%%!' );
		await expect( placeholders ).toHaveText( [ '%%permalink%%', '%%title%%' ] );
	} );

	test( 'opens and closes the generated-code dialog with keyboard focus', async ( { page } ) => {
		await login( page );
		await page.goto( '/wp-admin/options-general.php?page=zm_shbt_opt' );

		const trigger = page.locator( 'button.get_phpcode' );
		await expect( trigger ).toBeVisible();
		await trigger.focus();
		await page.keyboard.press( 'Enter' );

		const dialog = page.locator( '[role="dialog"]' );
		await expect( dialog ).toBeVisible();
		await expect( dialog ).toHaveAttribute( 'aria-modal', 'true' );
		await expect( dialog ).toHaveAttribute( 'aria-labelledby', 'zm-sh-code-modal-title' );
		await expect( page.locator( '#zm-sh-code-modal-title' ) ).toBeVisible();
		await expect.poll( () => page.evaluate( () => document.activeElement && document.activeElement.textContent ) ).toBe( 'Close' );

		await page.locator( 'textarea#copy_shortcode' ).focus();
		await page.keyboard.press( 'Tab' );
		await expect.poll( () => page.evaluate( () => document.activeElement && document.activeElement.textContent ) ).toBe( 'Copy code' );
		await page.keyboard.press( 'Tab' );
		await expect.poll( () => page.evaluate( () => document.activeElement && document.activeElement.textContent ) ).toBe( 'Close' );
		await page.keyboard.press( 'Shift+Tab' );
		await expect.poll( () => page.evaluate( () => document.activeElement && document.activeElement.textContent ) ).toBe( 'Copy code' );
		await page.keyboard.press( 'Shift+Tab' );
		await expect( page.locator( 'textarea#copy_shortcode' ) ).toBeFocused();
		await page.keyboard.press( 'Shift+Tab' );
		await expect( page.locator( '#shortcode-iconset-type' ) ).toBeFocused();
		await page.keyboard.press( 'Escape' );
		await expect( dialog ).toBeHidden();
		await expect.poll( () => page.evaluate( () => document.activeElement && document.activeElement.className ) ).toContain( 'get_phpcode' );

	} );
} );

async function saveSettings( page ) {
	const response = page.waitForResponse( ( candidate ) =>
		candidate.url().includes( '/wp-admin/admin-ajax.php' ) &&
		candidate.request().postData()?.includes( 'zm_sh_save_settings' )
	);
	await page.locator( '#submit' ).click();
	expect( ( await response ).ok() ).toBeTruthy();
	await expect(
		page.locator( '.components-snackbar__content' ).getByText(
			'Settings saved.',
			{ exact: true }
		)
	).toBeVisible();
}
