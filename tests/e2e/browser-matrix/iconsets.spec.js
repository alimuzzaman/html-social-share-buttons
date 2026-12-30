const fs = require( 'fs' );
const path = require( 'path' );
const { test, expect } = require( '@playwright/test' );
const { createPublishedPage, login } = require( '../helpers/wordpress' );

const cells = [
	{ id: 'default-square', iconset: 'default', shape: 'square' },
	{ id: 'flat-square', iconset: 'flat', shape: 'square' },
	{ id: 'flat-circle', iconset: 'flat', shape: 'circle' },
	{ id: 'long-shadows-square', iconset: 'long-shadows', shape: 'square' },
	{ id: 'long-shadows-circle', iconset: 'long-shadows', shape: 'circle' },
	{ id: 'prajin-square', iconset: 'prajin', shape: 'square' },
	{ id: 'prajin-circle', iconset: 'prajin', shape: 'circle' },
	{ id: 'bootstrap-solid-square', iconset: 'bootstrap-solid', shape: 'square' },
	{ id: 'bootstrap-solid-circle', iconset: 'bootstrap-solid', shape: 'circle' },
	{ id: 'tabler-outline-square', iconset: 'tabler-outline', shape: 'square' },
	{ id: 'tabler-outline-circle', iconset: 'tabler-outline', shape: 'circle' },
];

const networks =
	'facebook,x,linkedin,pinterest,telegram,bluesky,whatsapp,reddit,copy,mail,tumblr,flipboard,hackernews,xing,print,sms';

function fixtureContent() {
	return cells
		.map(
			( cell ) =>
				`<section class="hssb-browser-matrix-cell" data-hssb-cell="${ cell.id }"><h2>${ cell.id }</h2>[zm_sh_btn title="${ cell.id }" iconset="${ cell.iconset }" iconset_type="${ cell.shape }" icons="${ networks }"]</section>`
		)
		.join( '\n' );
}

function screenshotPath( testInfo ) {
	const configuredRoot = process.env.HSSB_BROWSER_ARTIFACT_DIR;
	const filename = `${ testInfo.project.name }.png`;

	if ( ! configuredRoot ) {
		return testInfo.outputPath( filename );
	}

	const output = path.resolve( process.cwd(), configuredRoot, filename );
	fs.mkdirSync( path.dirname( output ), { recursive: true } );
	return output;
}

test.describe( 'Icon-set browser matrix', () => {
	test( 'renders every declared icon-set and shape cell', async ( {
		page,
	}, testInfo ) => {
		await login( page );
		const fixture = await createPublishedPage( page, {
			content: fixtureContent(),
			title: `HSSB browser matrix ${ testInfo.project.name }`,
		} );

		await page.goto( fixture.link );

		for ( const cell of cells ) {
			const section = page.locator(
				`[data-hssb-cell="${ cell.id }"]`
			);
			const wrapper = section.locator( '.zmshbt.in_shortcode' );
			await expect( section ).toBeVisible();
			await expect( wrapper ).toBeVisible();
			await expect( wrapper ).toHaveClass(
				new RegExp( `\\b${ cell.iconset }\\b` )
			);
			await expect( wrapper ).toHaveClass(
				new RegExp( `\\b${ cell.shape }\\b` )
			);
			await expect(
				wrapper.locator( 'a:not(.zmshbt-profile-link)' )
			).toHaveCount( networks.split( ',' ).length );
			// Each link has a picture, and the site has the file.
			expect( await wrapper.locator( 'a' ).evaluateAll( ( links ) => Promise.all( links.map( ( link ) => new Promise( ( done ) => {
				const picture = new window.Image();
				picture.onload = () => done( '' );
				picture.onerror = () => done( link.className );
				picture.src = window.getComputedStyle( link ).backgroundImage.replace( /^url\("(.+)"\)$/, '$1' );
			} ) ) ).then( ( missing ) => missing.filter( Boolean ) ) ), cell.id ).toEqual( [] );
		}

		if ( testInfo.project.name.endsWith( 'mobile-viewport' ) ) {
			const pageHeading = page.locator( 'main h1' ).first();
			const rails = page.locator( '.zmshbt.left, .zmshbt.right' );
			await expect( pageHeading ).toBeVisible();
			expect( await rails.count() ).toBeGreaterThan( 0 );

			const headingBox = await pageHeading.boundingBox();
			for ( const rail of await rails.all() ) {
				await expect( rail ).toHaveCSS( 'position', 'static' );
				const railBox = await rail.boundingBox();
				expect( headingBox ).not.toBeNull();
				expect( railBox ).not.toBeNull();
				if ( ! headingBox || ! railBox ) {
					continue;
				}
				expect(
					railBox.x < headingBox.x + headingBox.width &&
						railBox.x + railBox.width > headingBox.x &&
						railBox.y < headingBox.y + headingBox.height &&
						railBox.y + railBox.height > headingBox.y
				).toBeFalsy();
			}
		}

		const output = screenshotPath( testInfo );
		await page.screenshot( { path: output, fullPage: true } );
		await testInfo.attach( 'icon-set-matrix', {
			path: output,
			contentType: 'image/png',
		} );
	} );
} );

const packs = {
	default: 'iconset/default/style.css',
	flat: 'iconset/flat/style.css',
	'long-shadows': 'iconset/long_shadow/style.css',
	prajin: 'iconset/prajin/style.css',
	'bootstrap-solid': 'assets/iconsets/bootstrap-solid/style.css',
	'tabler-outline': 'assets/iconsets/tabler-outline/style.css',
};

function shippedCSS( file ) {
	return fs.readFileSync( path.resolve( __dirname, '../../..', file ), 'utf8' );
}

// Isolated shipped-CSS proof; this does not replace the WordPress matrix above.
test("core auto-hide uses each pack width and reveals keyboard focus", async ({
  page,
  browser,
  browserName,
}) => {
  test.setTimeout(180_000);
  const touchContext = await browser.newContext({
    hasTouch: true,
    viewport: { width: 1200, height: 800 },
  });
  const touchPage = await touchContext.newPage();
  const core = shippedCSS( 'assets/frontend/button-appearance.css' );
  await page.setViewportSize({ width: 1200, height: 800 });
  await page.emulateMedia({ reducedMotion: "no-preference" });
  for (const [pack, file] of Object.entries(packs)) {
    const packCSS = shippedCSS( file );
    for (const appearance of ["legacy", "minimal", "framed", "soft-shadow"]) {
      for (const side of ["left", "right"]) {
        await page.setContent(
          `<style>${packCSS}${core}</style><button id="before">Before</button><div class="zmshbt ${pack} square ${side} ${
            appearance === "legacy" ? "" : `hssb-appearance--${appearance}`
          } hssb-rail--auto-hide"><a href="#one">One</a><a href="#two">Two</a></div><button id="after">After</button>`,
        );
        await touchPage.setContent(await page.content());
        await expect(touchPage.locator(".zmshbt")).toHaveCSS(
          "transform",
          "none",
        );
        await page.mouse.move(600, 700);
        const rail = page.locator(".zmshbt");
        const visibleWidth = () =>
          rail.evaluate((el) => {
            const rect = el.getBoundingClientRect();
            return Math.min(innerWidth, rect.right) - Math.max(0, rect.left);
          });
        await expect.poll(visibleWidth).toBeCloseTo(12, 0);
        const hiddenBox = await rail.boundingBox();
        await page.mouse.move(side === "left" ? 6 : 1194, hiddenBox.y + 10);
        await expect.poll(() => rail.evaluate((el) => {
          const rect = el.getBoundingClientRect();
          const visible = Math.min(innerWidth, rect.right) - Math.max(0, rect.left);
          return rect.width - visible;
        })).toBeCloseTo(0, 0);
        await page.mouse.move(600, 700);
        await page.locator("#before").focus();
        await page.keyboard.press(browserName === "webkit" && process.platform === "darwin" ? "Alt+Tab" : "Tab");
        await expect(rail.locator("a").first()).toBeFocused();
        await expect.poll(() => rail.evaluate((el) => {
          const rect = el.getBoundingClientRect();
          const visible = Math.min(innerWidth, rect.right) - Math.max(0, rect.left);
          return rect.width - visible;
        })).toBeCloseTo(0, 0);
        await page.locator("#after").focus();
        await page.keyboard.press(browserName === "webkit" && process.platform === "darwin" ? "Alt+Shift+Tab" : "Shift+Tab");
        await expect(rail.locator("a").last()).toBeFocused();
        await expect.poll(() => rail.evaluate((el) => {
          const rect = el.getBoundingClientRect();
          const visible = Math.min(innerWidth, rect.right) - Math.max(0, rect.left);
          return rect.width - visible;
        })).toBeCloseTo(0, 0);
        await page.locator("#before").focus();
        await page.emulateMedia({ reducedMotion: "reduce" });
        await expect(rail).toHaveCSS("transform", "none");
        await expect(rail).toHaveCSS("transition-duration", "0s");
        await page.emulateMedia({ reducedMotion: "no-preference" });
        for (const width of [390, 600]) {
          await page.setViewportSize({ width, height: 800 });
          await expect(rail).toHaveCSS("transform", "none");
          expect(
            await page.evaluate(
              () => document.documentElement.scrollWidth <= innerWidth,
            ),
          ).toBeTruthy();
        }
        await page.setViewportSize({ width: 1200, height: 800 });
        await rail.evaluate((el) =>
          el.classList.remove("hssb-rail--auto-hide"),
        );
        await page.addStyleTag({
          content:
            ".zmshbt.left{left:0!important}.zmshbt.right{right:0!important}",
        });
        await expect(rail).toHaveCSS("transform", "none");
        await expect.poll(() => rail.evaluate((el) => {
          const rect = el.getBoundingClientRect();
          const visible = Math.min(innerWidth, rect.right) - Math.max(0, rect.left);
          return rect.width - visible;
        })).toBeCloseTo(0, 0);
      }
    }
  }
  await touchContext.close();
});

// Every pack sets its own rail height, so the shared rules must win over each of them.
test( 'rail position and small-screen choices apply to every pack', async ( { page, browser } ) => {
	const links = '<a href="#one">One</a><a href="#two">Two</a>';
	const rails = Object.keys( packs ).flatMap( ( pack ) =>
		[ 'left', 'right', 'left hssb-rail--auto-hide', 'right hssb-rail--auto-hide' ].map(
			// One section each, because a bar at the bottom hides the rails that follow it.
			( classes ) => `<section><div class="zmshbt ${ pack } square ${ classes }">${ links }</div></section>`
		)
	);
	const css = [ ...Object.values( packs ), 'assets/frontend/button-appearance.css' ].map( shippedCSS ).join( '\n' );
	// A real page has these classes from the start, so a change here must not be animated.
	const markup = `<style>body{margin:0}${ css }.zmshbt,.zmshbt *{transition:none!important}</style>${ rails.join( '' ) }<div class="zmshbt flat square in_shortcode hssb-mobile--hidden">${ links }</div><i id="screen" style="position:fixed;top:0;bottom:0"></i>`;
	// Boxes of all rails while they carry the given classes.
	const boxesIn = ( frame, ...classes ) => frame.evaluate( ( names ) => {
		const elements = [ ...document.querySelectorAll( '.zmshbt.left, .zmshbt.right' ) ];
		elements.forEach( ( element ) => element.classList.add( ...names ) );
		const measured = elements.map( ( element ) => {
			const { top, bottom, height } = element.getBoundingClientRect();
			return { top: Math.round( top ), middle: Math.round( ( top + bottom ) / 2 ), bottom: Math.round( bottom ), height };
		} );
		elements.forEach( ( element ) => element.classList.remove( ...names ) );
		return measured;
	}, classes );
	const boxes = ( ...classes ) => boxesIn( page, ...classes );
	const all = ( expected ) => rails.map( () => expect.objectContaining( expected ) );

	await page.setViewportSize( { width: 601, height: 800 } );
	await page.setContent( markup );
	const wide = await boxes();
	expect( wide ).toEqual( all( { top: 240 } ) );
	expect( await boxes( 'hssb-position--top' ) ).toEqual( all( { top: 96 } ) );
	expect( await boxes( 'hssb-position--middle' ) ).toEqual( all( { middle: 400 } ) );
	expect( await boxes( 'hssb-position--bottom' ) ).toEqual( all( { bottom: 704 } ) );
	expect( await boxes( 'hssb-mobile--hidden' ) ).toEqual( wide );

	await page.setViewportSize( { width: 600, height: 800 } );
	const narrow = await boxes();
	const bar = await boxes( 'hssb-mobile--fixed-bottom' );
	expect( bar ).toEqual( all( { bottom: 800 } ) );
	for ( const position of [ 'top', 'middle', 'bottom' ] ) {
		expect( await boxes( `hssb-position--${ position }` ) ).toEqual( narrow );
		expect( await boxes( `hssb-position--${ position }`, 'hssb-mobile--fixed-bottom' ) ).toEqual( bar );
	}
	expect( await boxes( 'hssb-mobile--hidden' ) ).toEqual( all( { height: 0 } ) );
	await expect( page.locator( '.zmshbt.in_shortcode' ) ).toBeVisible();

	// Page zoom can make a window 600.8 pixels wide, and a zoomed frame does the same in Chromium.
	const zoomed = await browser.newPage( { viewport: { width: 1000, height: 1100 } } );
	await zoomed.setContent( '<iframe style="zoom:1.25;width:600.8px;height:800px;border:0"></iframe>' );
	const frame = zoomed.frames()[ 1 ];
	await frame.setContent( markup );
	// In such a frame WebKit reports an `innerHeight` that differs from the height fixed elements get.
	const [ height, isSmall ] = await frame.evaluate( () => [ document.getElementById( 'screen' ).getBoundingClientRect().height, window.matchMedia( '(max-width: 600px)' ).matches ] );
	const unplaced = await boxesIn( frame );
	for ( const [ position, box ] of Object.entries( {
		top: { top: Math.round( height * 0.12 ) },
		middle: { middle: Math.round( height * 0.5 ) },
		bottom: { bottom: Math.round( height * 0.88 ) },
	} ) ) {
		expect( await boxesIn( frame, `hssb-position--${ position }` ) ).toEqual( isSmall ? unplaced : all( box ) );
	}
	await zoomed.close();
} );

// The bar at the bottom of a phone covers the end of the page unless the page keeps room for it.
test( 'the page ends above the phone bar of every pack, look and size', async ( { browser, page } ) => {
	test.setTimeout( 120_000 );
	const bars = Object.keys( packs ).flatMap( ( pack ) =>
		// The oldest pack has only squares.
		( 'default' === pack ? [ 'square' ] : [ 'square', 'circle' ] ).flatMap( ( shape ) =>
			[ '', ' hssb-appearance--minimal', ' hssb-appearance--framed', ' hssb-appearance--soft-shadow' ].flatMap( ( look ) =>
				[ '', ' hssb-size--small', ' hssb-size--large' ].map( ( size ) => `zmshbt left ${ pack } ${ shape }${ look }${ size } hssb-mobile--fixed-bottom` )
			)
		)
	);
	const css = [ ...Object.values( packs ), 'assets/frontend/button-appearance.css', 'assets/frontend/native-share.css' ].map( shippedCSS ).join( '\n' );
	// The page prints both bars, and CSS hides the right one when there is a left one.
	await page.setContent( `<style>body{margin:0}${ css }.zmshbt,.zmshbt *{transition:none!important}</style><section><main>${ '<p><a href="#there">Link</a></p>'.repeat( 40 ) }</main><div></div><div></div></section>` );
	await page.evaluate( () => {
		// Share buttons with the Share button first, a line, and profile links.
		window.fill = ( bar, classes, shares, profiles = 0 ) => {
			bar.className = classes;
			bar.innerHTML = '<button type="button" class="native hssb-native-button"></button>\n' +
				'<a class="x" href="#one"></a>\n'.repeat( shares - 1 ) +
				( profiles ? '<span class="zmshbt-profile-separator"></span>\n' : '' ) +
				'<a class="x zmshbt-profile-link" href="#one"></a>\n'.repeat( profiles );
		};
	} );
	// Bars that the page has too little room for, or far too much, each with its height and the room.
	const misfits = ( names, spare ) => page.evaluate( ( [ classes, most ] ) => {
		const [ left, right ] = document.querySelectorAll( 'main ~ div' );
		const found = [];
		const room = () => [ getComputedStyle( document.body ).paddingBottom, getComputedStyle( document.documentElement ).scrollPaddingBottom ].map( parseFloat );
		for ( const name of classes ) {
			// The last bar has every network that the plugin knows.
			for ( const buttons of [ [ 1 ], [ 6 ], [ 7 ], [ 8 ], [ 12 ], [ 13 ], [ 18 ], [ 5, 6 ], [ 7, 4 ], [ 15, 5 ], [ 15, 9 ], [ 15, 14 ], [ 15, 18 ], [ 21, 14 ], [ 21, 18 ], [ 21, 22 ] ] ) {
				const number = buttons.length + buttons.reduce( ( sum, part ) => sum + part ) - 1;
				window.fill( left, name, ...buttons );
				const { height } = left.getBoundingClientRect();
				const alone = room();
				// Seven buttons have a line of their own on a wider phone, unless they are wide.
				const isOneLine = number < 8 && window.innerWidth >= 394 && ! /prajin|large/.test( name );
				if ( ! ( Math.min( ...alone ) >= height && Math.max( ...alone ) < height + ( isOneLine ? 20 : most * Math.ceil( number / 18 ) ) ) ) {
					found.push( `${ name }, ${ buttons } buttons: ${ height } and ${ alone }` );
				}
				if ( name.includes( 'hssb-appearance' ) ) {
					continue; // Which bars count has nothing to do with the look.
				}
				const otherShape = name.includes( 'square' ) ? name.replace( 'square', 'circle' ) : name.replace( 'circle', 'square' );
				window.fill( right, otherShape.replace( 'left', 'right' ), ...( number > 7 ? [ 7 ] : [ 21, 22 ] ) );
				if ( `${ room() }` !== `${ alone }` ) {
					found.push( `${ name }, ${ buttons } buttons: ${ alone }, but ${ room() } with a hidden bar` );
				}
				window.fill( right, '', 1 );
				left.className = name.replace( 'left', 'right' );
				if ( `${ room() }` !== `${ alone }` ) {
					found.push( `${ left.className }, ${ buttons } buttons: ${ room() }, but ${ alone } on the left` );
				}
			}
		}
		return found;
	}, [ names, spare ] );

	// The CSS has to know how wide each button is.
	await page.setViewportSize( { width: 412, height: 700 } );
	expect( await page.evaluate( ( names ) => names.filter( ( name ) => {
		const bar = document.querySelector( 'main + div' );
		window.fill( bar, name, 2 );
		const known = parseFloat( getComputedStyle( bar ).getPropertyValue( '--hssb-bar-button' ) );
		return [ ...bar.children ].some( ( button ) => ! ( known >= button.getBoundingClientRect().width && known - button.getBoundingClientRect().width < 0.5 ) );
	} ), bars ) ).toEqual( [] );

	// A scrollbar takes 17 pixels of the width, and a site can make it wider. The section stands for the rest.
	for ( const [ scrollbar, widths ] of [
		[ 33, [ 320 ] ],
		[ 17, [ 320, 337, 349, 360, 377, 393, 394, 410 ] ],
		[ 0, [ 280, 320, 346, 360, 375, 390, 394, 412, 600 ] ],
	] ) {
		await page.locator( 'section' ).evaluate( ( all, lost ) => {
			all.style.cssText = lost ? `width:calc(100vw - ${ lost }px);transform:translate(0)` : '';
		}, scrollbar );
		for ( const width of widths ) {
			await page.setViewportSize( { width, height: 700 } );
			// Five large squares of Prajin have no room in the narrowest bars.
			const names = bars.filter( ( name ) => width - scrollbar >= 309 || ! /prajin square.*large/.test( name ) );
			// A line of the widest screen holds far more buttons than the page counts with.
			expect( await misfits( names, width < 600 ? 100 : 160 ), `${ width } pixels, ${ scrollbar } for the scrollbar` ).toEqual( [] );
		}
	}

	// Where there is room, the buttons stand as far apart as each look has them, and so do the ends of the bar.
	const distances = ( names ) => page.evaluate( ( all ) => all.map( ( name ) => {
		const bar = document.querySelector( 'main + div' );
		window.fill( bar, name, 3 );
		const [ first, second, third ] = [ ...bar.children ].map( ( button ) => button.getBoundingClientRect() );
		const { paddingLeft, paddingRight } = getComputedStyle( bar );
		return [ parseFloat( paddingLeft ), second.left - first.right, third.left - second.right, parseFloat( paddingRight ) ].map( Math.round ).join( ' ' );
	} ), names );
	const [ plain, small, large ] = [ '', ' hssb-size--small', ' hssb-size--large' ].map( ( size ) => bars[ 0 ].replace( ' hssb-mobile', `${ size } hssb-mobile` ) );
	await page.setViewportSize( { width: 412, height: 700 } );
	expect( await distances( [ plain, small, large, `${ plain } hssb-appearance--framed` ] ) ).toEqual( [ '12 18 18 12', '12 18 18 12', '12 18 18 12', '12 8 8 12' ] );
	await page.setViewportSize( { width: 320, height: 700 } );
	expect( await distances( [ plain, small ] ) ).toEqual( [ '12 18 18 12', '12 18 18 12' ] );
	// The room beside a scrollbar is not the width of the window.
	await page.setViewportSize( { width: 394, height: 700 } );
	await page.locator( 'section' ).evaluate( ( all ) => {
		all.style.cssText = 'width:calc(100vw - 17px);transform:translate(0)';
	} );
	expect( await distances( [ bars.find( ( name ) => /bootstrap-solid square hssb-size--small/.test( name ) ) ] ) ).toEqual( [ '12 18 18 12' ] );
	await page.locator( 'section' ).evaluate( ( all ) => {
		all.style.cssText = '';
	} );

	// A link that gets the focus, and the end of the page, stand above the bar.
	for ( const name of [ bars[ 0 ], `${ bars[ 0 ] } hssb-size--large` ] ) {
		expect( await page.evaluate( async ( classes ) => {
			const [ bar, hidden ] = document.querySelectorAll( 'main ~ div' );
			window.fill( bar, classes, 7, 7 );
			window.fill( hidden, classes.replace( 'left', 'right' ), 7 );
			const isCovered = ( link ) => link.getBoundingClientRect().bottom > bar.getBoundingClientRect().top;
			const links = [ ...document.querySelectorAll( 'main a' ) ];
			window.scrollTo( 0, 0 );
			let covered = 0;
			for ( const link of links ) {
				link.focus();
				// WebKit scrolls to the link a moment later.
				await new Promise( ( done ) => requestAnimationFrame( () => requestAnimationFrame( done ) ) );
				covered += isCovered( link );
			}
			window.scrollTo( 0, document.documentElement.scrollHeight );
			return [ covered, isCovered( links.pop() ) ];
		}, name ) ).toEqual( [ 0, false ] );
	}

	await page.setViewportSize( { width: 601, height: 700 } );
	expect( await page.evaluate( () => [ getComputedStyle( document.body ).paddingBottom, getComputedStyle( document.documentElement ).scrollPaddingBottom ] ) ).toEqual( [ '0px', 'auto' ] );
} );

// A look with a ground of its own cannot take the text color of the section around it.
test( 'names can be read on light and on dark ground in every pack and look', async ( { page } ) => {
	const rows = Object.keys( packs ).flatMap( ( pack ) =>
		[ '', ' hssb-appearance--minimal', ' hssb-appearance--framed', ' hssb-appearance--soft-shadow' ].flatMap( ( look ) =>
			[ '', ' hssb-color--mono' ].map( ( color ) => `zmshbt in_widget ${ pack } square${ look }${ color } hssb-labels` )
		)
	);
	const css = [ ...Object.values( packs ), 'assets/frontend/button-appearance.css' ].map( shippedCSS ).join( '\n' );
	const markup = rows.map( ( classes ) => `<div class="${ classes }"><a class="x" href="#one"><span class="hssb-label">X</span></a></div>` ).join( '' );
	for ( const [ colorScheme, colors ] of [
		[ 'light', 'color:#222;background:#fff' ],
		[ 'light', 'color:#fff;background:#111' ],
		[ 'dark', 'color:#222;background:#fff' ],
		[ 'dark', 'color:CanvasText;background:Canvas' ],
	] ) {
		await page.emulateMedia( { colorScheme } );
		await page.setContent( `<style>:root{color-scheme:light dark}${ css }section{${ colors }}</style><section>${ markup }</section>` );
		const unreadable = await page.evaluate( () => {
			const numbers = ( color ) => color.match( /[\d.]+/g ).map( Number );
			const brightness = ( color ) => numbers( color ).slice( 0, 3 )
				.map( ( value ) => value / 255 )
				.map( ( value ) => ( value <= 0.04045 ? value / 12.92 : ( ( value + 0.055 ) / 1.055 ) ** 2.4 ) )
				.reduce( ( sum, value, index ) => sum + value * [ 0.2126, 0.7152, 0.0722 ][ index ], 0.05 );
			const ground = ( element ) => {
				const { backgroundColor } = getComputedStyle( element );
				return numbers( backgroundColor )[ 3 ] === 0 ? ground( element.parentElement ) : backgroundColor;
			};
			return [ ...document.querySelectorAll( '.hssb-label' ) ].map( ( name ) => {
				const both = [ getComputedStyle( name ).color, ground( name ) ].map( brightness );
				return [ Math.max( ...both ) / Math.min( ...both ), name.closest( '.zmshbt' ).className ];
			} ).filter( ( [ contrast ] ) => contrast < 4.5 );
		} );
		expect( unreadable, `${ colorScheme }, ${ colors }` ).toEqual( [] );
	}
} );

// The packs draw a line of links and the other looks a flex row, so measure where the buttons stand.
test( 'alignment moves the buttons of every pack and look', async ( { page } ) => {
	const looks = [ '', 'hssb-size--large hssb-labels', 'hssb-appearance--minimal', 'hssb-appearance--framed', 'hssb-appearance--soft-shadow' ];
	// The packs know `in_block`. A shortcode can also bring a class of its own.
	const rows = Object.keys( packs ).flatMap( ( pack ) =>
		looks.flatMap( ( look ) =>
			[ 'in_block', 'box' ].map( ( place ) => `<div class="zmshbt ${ place } ${ pack } square ${ look }"><a href="#one"></a>\n<a href="#two"></a></div>` )
		)
	);
	const css = [ ...Object.values( packs ), 'assets/frontend/button-appearance.css' ].map( shippedCSS ).join( '\n' );
	await page.setViewportSize( { width: 600, height: 800 } );
	await page.setContent( `<style>body{margin:0}${ css }</style><main><h3>Share</h3><p>Share</p>${ rows.join( '' ) }</main>` );
	const sides = ( alignment, direction, theme ) => page.evaluate( ( [ name, dir, textAlign ] ) => {
		document.documentElement.dir = dir;
		document.querySelector( 'main' ).style.textAlign = textAlign;
		const titles = [ ...document.querySelectorAll( 'h3, p' ) ];
		titles.forEach( ( title ) => title.classList.replace( title.classList[ 0 ], name ) || title.classList.add( name ) );
		return [ ...document.querySelectorAll( '.zmshbt' ) ].map( ( row ) => {
			row.classList.remove( 'hssb-align--left', 'hssb-align--center', 'hssb-align--right' );
			row.classList.add( name );
			const buttons = [ ...row.querySelectorAll( 'a' ) ].map( ( link ) => link.getBoundingClientRect() );
			const before = Math.min( ...buttons.map( ( box ) => box.left ) );
			const after = innerWidth - Math.max( ...buttons.map( ( box ) => box.right ) );
			// Some packs have a margin of a few pixels on one side.
			return Math.abs( before - after ) < 12 ? 'center' : before < 12 ? 'left' : after < 12 ? 'right' : `${ before } and ${ after }`;
		} ).concat( titles.map( ( title ) => getComputedStyle( title ).textAlign ) );
	}, [ `hssb-align--${ alignment }`, direction, theme ] );

	for ( const alignment of [ 'left', 'center', 'right' ] ) {
		for ( const [ direction, theme ] of [ [ 'ltr', 'start' ], [ 'rtl', 'start' ], [ 'ltr', 'center' ], [ 'ltr', 'right' ] ] ) {
			expect( await sides( alignment, direction, theme ) ).toEqual( [ ...rows, 'heading', 'plain text' ].map( () => alignment ) );
		}
	}
} );

test( 'buttons with names and profile links stand on one line in every pack and look', async ( { page } ) => {
	const rows = Object.keys( packs ).flatMap( ( pack ) =>
		[ '', 'hssb-size--small', 'hssb-size--large', 'hssb-appearance--minimal', 'hssb-appearance--framed hssb-size--large' ].map( ( look ) => `zmshbt in_widget ${ pack } square ${ look } hssb-labels` )
	);
	const css = [ ...Object.values( packs ), 'assets/frontend/button-appearance.css' ].map( shippedCSS ).join( '\n' );
	await page.setContent( `<style>${ css }</style>${ rows.map( ( classes ) =>
		`<div class="${ classes }"><a class="x" href="#one"><span class="hssb-label">X</span></a><span class="zmshbt-profile-separator"></span><a class="x zmshbt-profile-link" href="#two"></a></div>`
	).join( '' ) }` );
	const distances = await page.evaluate( () => [ ...document.querySelectorAll( '.zmshbt' ) ].map( ( row ) => {
		const middles = [ ...row.children ].map( ( element ) => element.getBoundingClientRect() ).map( ( box ) => ( box.top + box.bottom ) / 2 );
		return Math.max( ...middles ) - Math.min( ...middles );
	} ) );
	expect( rows.filter( ( row, index ) => distances[ index ] > 1 ).map( ( row ) => `${ row }: ${ distances[ rows.indexOf( row ) ] }` ) ).toEqual( [] );
} );

// The head can load the shared styles before the footer loads the pack of a widget.
test( 'the shared styles win over a pack that loads later', async ( { page } ) => {
	const looks = [ '', 'hssb-appearance--minimal', 'hssb-appearance--framed', 'hssb-appearance--soft-shadow' ];
	const choices = [ '', 'hssb-size--small', 'hssb-size--large hssb-color--mono', 'hssb-labels hssb-align--center' ];
	const rows = Object.keys( packs ).flatMap( ( pack ) =>
		[ 'square', 'circle' ].flatMap( ( shape ) =>
			[ 'in_widget', 'box' ].flatMap( ( place ) =>
				looks.flatMap( ( look ) => choices.map( ( choice ) => `zmshbt ${ place } ${ pack } ${ shape } ${ look } ${ choice }` ) )
			)
		)
	);
	const markup = rows.map( ( classes ) =>
		`<div class="${ classes }"><a class="x" href="#one"></a><span class="zmshbt-profile-separator"></span><a class="x zmshbt-profile-link" href="#two"></a></div>`
	).join( '' );
	const shared = shippedCSS( 'assets/frontend/button-appearance.css' );
	const packCSS = Object.values( packs ).map( shippedCSS ).join( '\n' );
	const styles = async ( css ) => {
		await page.setContent( `<style>${ css }</style>${ markup }` );
		return page.evaluate( () => [ ...document.querySelectorAll( '.zmshbt, .zmshbt > *' ) ].flatMap( ( element ) => {
			const computed = getComputedStyle( element );
			const name = `${ element.closest( '.zmshbt' ).className } > ${ element.className }`;
			return [ 'display', 'margin', 'padding', 'width', 'height', 'border', 'background', 'filter', 'transform' ].map( ( property ) => `${ name }, ${ property }: ${ computed[ property ] }` );
		} ) );
	};

	const early = await styles( `${ packCSS }\n${ shared }` );
	const late = await styles( `${ shared }\n${ packCSS }` );
	expect( late ).toHaveLength( rows.length * 4 * 9 );
	expect( late.filter( ( style, index ) => style !== early[ index ] ) ).toEqual( [] );
} );

// Exercise the installed plugin's settings, renderer and enqueued styles together.
test( 'installed WordPress rails honor saved auto-hide and every appearance', async ( { page } ) => {
	test.setTimeout( 180_000 );
	await login( page );
	const fixture = await createPublishedPage( page, {
		content: '<p>Installed candidate rail fixture.</p>',
		title: 'Installed candidate automatic rails',
	} );
	const settingsUrl = '/wp-admin/options-general.php?page=zm_shbt_opt';
	const appearance = () => page.locator( '#button_appearance' );
	const autoHide = () => page.locator( 'input[name="zm_shbt_fld[auto_hide_btn]"]' );
	const left = () => page.locator( 'input[name="zm_shbt_fld[show_in][show_left]"]' );
	const right = () => page.locator( 'input[name="zm_shbt_fld[show_in][show_right]"]' );
	await page.goto( settingsUrl );
	const original = {
		appearance: await appearance().inputValue(),
		autoHide: await autoHide().isChecked(),
		left: await left().isChecked(),
		right: await right().isChecked(),
	};
	const save = async () => {
		const response = page.waitForResponse( ( candidate ) =>
			candidate.url().includes( '/wp-admin/admin-ajax.php' ) &&
			candidate.request().postData()?.includes( 'zm_sh_save_settings' )
		);
		await page.locator( '#submit' ).click();
		expect( ( await response ).ok() ).toBeTruthy();
		await expect( page.locator( '.components-snackbar__content' ).getByText( 'Settings saved.', { exact: true } ) ).toBeVisible();
	};
	try {
		for ( const value of [ 'legacy', 'minimal', 'framed', 'soft-shadow' ] ) {
			for ( const enabled of [ true, false ] ) {
				await page.goto( settingsUrl );
				await appearance().selectOption( value );
				await autoHide().setChecked( enabled );
				await left().check();
				await right().check();
				await save();
				await page.reload();
				await expect( appearance() ).toHaveValue( value );
				if ( enabled ) {
					await expect( autoHide() ).toBeChecked();
				} else {
					await expect( autoHide() ).not.toBeChecked();
				}
				await page.goto( fixture.link );
				await page.mouse.move( page.viewportSize().width / 2, 1 );
				if ( enabled || value !== 'legacy' ) {
					await expect( page.locator( 'link#hssb-button-appearance-css' ) ).toHaveAttribute( 'href', /\/assets\/frontend\/button-appearance\.css/ );
				}
				for ( const side of [ 'left', 'right' ] ) {
					const rail = page.locator( `.zmshbt.${ side }` );
					await expect( rail ).toHaveCount( 1 );
					if ( enabled ) {
						await expect( rail ).toHaveClass( /\bhssb-rail--auto-hide\b/ );
					} else {
						await expect( rail ).not.toHaveClass( /\bhssb-rail--auto-hide\b/ );
					}
					if ( value === 'legacy' ) {
						await expect( rail ).not.toHaveClass( /hssb-appearance--/ );
					} else {
						await expect( rail ).toHaveClass( new RegExp( `\\bhssb-appearance--${ value }\\b` ) );
					}
					const visibleWidth = () => rail.evaluate( ( element ) => {
						const box = element.getBoundingClientRect();
						return Math.min( innerWidth, box.right ) - Math.max( 0, box.left );
					} );
					if ( enabled && page.viewportSize().width > 600 ) {
						await expect.poll( visibleWidth ).toBeCloseTo( 12, 0 );
					} else {
						await expect( rail ).toHaveCSS( 'transform', 'none' );
					}
					await rail.locator( 'a' ).first().focus();
					await expect.poll( async () => Math.round( await visibleWidth() ) ).toBe( Math.round( ( await rail.boundingBox() ).width ) );
					await rail.locator( 'a' ).first().evaluate( ( element ) => element.blur() );
				}
			}
		}
	} finally {
		await page.goto( settingsUrl );
		await appearance().selectOption( original.appearance );
		await autoHide().setChecked( original.autoHide );
		await left().setChecked( original.left );
		await right().setChecked( original.right );
		await save();
	}
} );
