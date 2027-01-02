=== HTML Social Share Buttons ===
Contributors: alimuzzamanalim
Author: Md. Alimuzzaman Alim
Tags: social share, share buttons, social sharing, lightweight, bluesky
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 4.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight HTML & CSS social share & follow buttons for Blocks, Elementor & WPBakery. Local icons, Copy link, Native share — zero JS by default.

== Description ==

HTML Social Share Buttons adds lightweight, server-rendered HTML and CSS share buttons and social profile links to WordPress posts, pages, custom post types, sidebars, and page builders. Because the default setup ships zero frontend JavaScript, zero third-party SDKs, and zero external requests, your site keeps strong Core Web Vitals (0 ms JS impact and head-enqueued CSS for automatic and detected post placements to reduce layout shift) and privacy-friendly output with no tracking cookies or external beacons.

Use the **HTML Social Share**, **HTML Social Links** or **HTML Share Quote** Gutenberg block, automatic placement with post-type filtering, the classic widget, Elementor, WPBakery, shortcodes, or PHP. Choose from six bundled local icon sets and square or circle buttons.

<strong>Why this plugin:</strong>

* <strong>HTML + CSS performance:</strong> Server-rendered share and follow links with zero frontend JavaScript by default and styles enqueued on pages that render buttons.
* <strong>Private by design:</strong> Bundled local SVG and PNG icons load from your own site with no tracking scripts, external CDNs, or third-party cookies.
* <strong>Place anywhere:</strong> Automatic before/after and floating placement with post-type controls, three Block API v3 Gutenberg blocks, classic widget, Elementor, WPBakery, shortcodes, and PHP.
* <strong>Modern destinations:</strong> Facebook, X, LinkedIn, Pinterest, Telegram, Bluesky, WhatsApp, Reddit, Threads, Mastodon, LINE, Microsoft Teams, Tumblr, Flipboard, Hacker News, XING, email and text message, plus optional Copy link, Print and Native share buttons.
* <strong>Responsive & accessible:</strong> Legacy, Minimal, Framed, and Soft shadow CSS-only appearances, optional CSS-only mobile sticky bottom bar, keyboard focus rings, and `prefers-reduced-motion` support.
* <strong>Share and follow separately:</strong> Share actions open a composer for the current page. Profile links open your own page on these networks, on Instagram, YouTube, TikTok or GitHub, your RSS feed, or your email address.

<strong>Other features:</strong>

* Post-type targeting for automatic placements plus per-item disable metabox and exclusion search across all public post types.
* Global social profile links with per-placement inherit or suppress controls, plus FSE Site Editor exclusion support.
* Independent audience controls for the post author, other logged-in users, and logged-out visitors.
* Bootstrap Solid default for new sites alongside Tabler Outline, Flat, Long Shadow, Prajin, and retained Legacy Default.
* Four heights for the floating rails, and options to hide them on small screens or show them only on single posts and pages.
* On WooCommerce product pages, an optional row under the product summary. Automatic buttons can stay off the cart, checkout and account pages.
* A share title, text and image for each post, set in the editor, and a default share image for pages without one.
* Optional social preview tags (Open Graph and X card), so Facebook and LinkedIn show the right title, text and image. Posts, pages, categories, tags, author pages and the WooCommerce shop have them. They stay off while an SEO plugin prints its own.
* Optional small share window, so visitors stay on your page.
* Optional campaign name for share links, so your statistics show which button brought a visitor.
* Button size, buttons in brand colors, in gray, in your own color or in white, optional network names, and alignment to the left, center or right. Set them once for the whole site, or choose them for one block, shortcode, widget or builder element.
* The buttons in the order you want, for the whole site or for one block.
* Own share buttons for each automatic placement, for example two on the side and six after the post.
* A title above the buttons, as a heading of the level you choose or as plain text.
* Printed pages leave out the buttons and their title.
* Share quotes: readers share a quote together with the link to your post.
* A row of only profile links. It can have addresses and an order of its own.
* Share quotes and rows of profile links are blocks, Elementor and WPBakery elements, and shortcodes.
* Settings export and import for moving between sites, and a reset, on the settings page and in WP-CLI.
* The settings in Site Health, without addresses or other typed text, and a suggested text for your privacy policy.
* Optional BetterLinks support (Free and Pro): share the short link of a post, including Pro custom domains.
* Per-network URL templates with advisory preview diagnostics, global `nofollow`, and opt-in clean uninstall.

<strong>Shortcode examples:</strong>

`[html-social-share-buttons iconset="bootstrap-solid" iconset_type="circle" icons="facebook,x,linkedin,bluesky,threads,mastodon,whatsapp,mail"]`

`[zm_sh_btn iconset="long-shadows" iconset_type="square" icons="facebook,x,linkedin,pinterest,mail"]`

`[html-social-share-buttons iconset="bootstrap-solid" size="large" labels="show" alignment="center" icons="facebook,x,whatsapp"]`

`[hssb_share_quote citation="Ada"]A sentence that readers like to share.[/hssb_share_quote]`

`[hssb_profile_links title="Follow us" links="instagram,youtube,github"]`

== Installation ==

1. Install **HTML Social Share Buttons** from the WordPress plugin directory, or upload the release ZIP.
2. Activate the plugin and open **Settings > HTML Social Share**.
3. Choose networks, icon set, button appearance, placements, post types, and mobile rail layout.
4. Optionally configure profile links, customize share URL templates, or set content exclusions.
5. Insert a block, widget, Elementor/WPBakery element, shortcode, or PHP snippet anywhere needed.

== Screenshots ==

1. Inline share buttons and a responsive floating rail on a post.
2. Appearance, placement, post-type, and audience controls in Settings.
3. HTML Social Share and HTML Social Links blocks in the block editor.
4. Separate profile-link destinations and viewer-audience controls.

== Frequently Asked Questions ==

= Does the plugin track visitors or require cookie consent? =

No. Bundled icons load locally from your WordPress site with no tracking scripts, third-party SDKs, external requests, or cookies in the default output. Legacy Google Social Analytics has been retired.

= How does it affect Core Web Vitals (LCP, INP, CLS)? =

By default, the plugin loads no JavaScript for visitors (zero INP impact), and no styles on a page without buttons. The styles load in the head, so the page does not move when they arrive (CLS). On a block theme this covers every button, also in a header or a synced pattern. On a classic theme it covers the automatic buttons, and the blocks, synced patterns and shortcodes in the content of a post.

= Why does my Elementor page load the stylesheets of all icon sets? =

Up to version 4.0.1, the plugin gave Elementor the names of all six, and Elementor keeps this list with the page. Save the page again, or click **Clear Files & Data** under **Elementor > Tools**. The page then loads only the icon set it uses.

= Does it work with Block Themes (FSE), GeneratePress, Kadence, Elementor, and WooCommerce? =

Yes. It includes Block API v3 **HTML Social Share**, **HTML Social Links** and **HTML Share Quote** blocks (with FSE exclusion support and Block API v1 fallback on WP 5.3–6.2), Elementor, WPBakery, classic widget, shortcodes, PHP API, and public custom post type support (including WooCommerce products).

= What does Native share do? =

Native share is off by default. When enabled, a tiny local script opens the device share sheet in supported secure contexts, falls back to Copy link in unsupported browsers, and degrades to a plain link without JavaScript.

= Which buttons and options load JavaScript for visitors? =

Five, and each is off by default: the buttons **Copy link**, **Print** and **Native share**, and the options **Open share links in a small window** and **Use browser URL for sharing**. Each loads a small script from your own site, only on pages that need it. Without JavaScript the three buttons are links to the page, and share links open in a new tab.

= What does the Print button do? =

It opens the print dialog of the browser. The printed page leaves out the buttons.

= What does the Text message button do? =

It opens the app for text messages with the title and the link of your page. The visitor chooses who gets the message and sends it. Phones have such an app, many computers do not. Apps read such a link in different ways, so try the button on a phone before you rely on it.

= Which network names does a shortcode accept? =

`facebook`, `x`, `linkedin`, `pinterest`, `telegram`, `bluesky`, `whatsapp`, `reddit`, `threads`, `mastodon`, `line`, `teams`, `tumblr`, `flipboard`, `hackernews`, `xing`, `mail`, `sms`, `copy`, `print` and `native`. The code generator under **Settings > HTML Social Share** writes a shortcode with the networks that are on.

= How does Mastodon sharing work without tracking? =

Mastodon uses Mastodon's official zero-tracking browser router (`share.joinmastodon.org`) by default so visitors can pick their own instance, and site owners can override the URL template in Settings if targeting a specific instance.

= Can I change the title or image that is shared for one post? =

Yes. Fill in **Share title**, **Share text** or **Share image URL** in the HTML Social Share box of the post editor. **Choose image** opens your media library. Networks such as Facebook and LinkedIn ignore the text in a share link and read the Open Graph tags of the page. Turn on **Add social preview tags** under **Settings > HTML Social Share** to print those tags from the same fields. If an SEO plugin such as Yoast SEO or Rank Math is active, it already prints them, so set the title and image there.

Without a share text or an excerpt, the description is the start of the content. Blocks that may be hidden from visitors are skipped. Those are blocks of other plugins, and blocks with custom CSS, an extra CSS class or a setting that another plugin added. If a membership plugin hides the whole post, or all of it after a teaser, write a share text or an excerpt for it.

= Which image do Pinterest and link previews use? =

The **Share image URL** of the post. If it is empty, they use the featured image, then the first image in the content, and then the **Default share image URL** from **Settings > HTML Social Share**. Images in the content with a width or height set under 100 pixels are skipped, and so are shortcodes and blocks that may be hidden from visitors. Those are blocks of other plugins, and blocks with custom CSS, an extra CSS class or a setting that another plugin added.

If a membership plugin hides a whole post, or all of it after a teaser, give that post a share image or a featured image. The share buttons cannot see that the content is private and may name an image from it.

= What do Facebook and LinkedIn show for a category, an author page or the shop? =

With **Add social preview tags** on, they get its name, its description and an image. The description is the text that you typed for the category or the tag. An author page gets a name and an image, but not the biography. A product category has the picture that you gave it in WooCommerce. The shop has the share title, text and image of its page. The other lists have the **Default share image URL**.

WooCommerce 11.4 and later print preview tags too. They keep the tags of this plugin and add what is missing, such as the price of a product.

Search results and the lists of one day, month or year get no tags.

= Facebook still shows the old title or image. What can I do? =

Facebook and LinkedIn keep a copy of the page. The HTML Social Share box in the editor of a published post has links to the Facebook Sharing Debugger and the LinkedIn Post Inspector. These tools show the copy and read the page again. A click opens them with the address of your post, and they ask you to log in. For any other page, type its address in the [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/) or the [LinkedIn Post Inspector](https://www.linkedin.com/post-inspector/).

= Can I see in my statistics which button brought a visitor? =

Yes. Type a name in **Campaign name for shared links** under **Settings > HTML Social Share**. Each share link then passes on the address of your page with the tags `utm_source` (the network), `utm_medium` and `utm_campaign` (your name). Google Analytics and most other statistics tools read these tags. WooCommerce shows the network as the origin of an order. The plugin itself counts nothing and stores nothing about visitors.

A visitor can arrive with the tags of a newsletter or an ad in the address. With a campaign name, share links leave out those `utm_` tags and click IDs such as `gclid` and `fbclid`. Copy link, Native share, BetterLinks short links and addresses that you wrote yourself get no tags. A share template of yours can go on with the address, as in `%%permalink%%?ref=share`. That network keeps your address and gets no tags.

LinkedIn and Facebook can share the canonical address of your page, which has no tags. Your statistics can still show the website that such a visitor came from.

= Can I center the buttons, or make one group of buttons larger? =

Yes. **Button alignment** and **Button size** under **Settings > HTML Social Share** apply to the whole site. To change one group only, use the same choices in the settings of its block, widget, Elementor element or WPBakery element.

A shortcode accepts these attributes. Leave one out to follow the plugin settings.

* `size`: `small`, `large`, or `default` for the size of the icon set
* `color`: `brand`, `mono` for gray buttons, `own` for your own color from the settings, or `white` for a dark background
* `labels`: `show` or `hide` the network names
* `alignment`: `left`, `center` or `right`

= Can the buttons have the color of my site? =

Yes. Under **Settings > HTML Social Share**, pick **Your own color** and choose it for **Button color**. All buttons then have that color. The icon on them is white, or dark when white would be hard to see on your color.

For a dark background, choose **White, for dark backgrounds**. To use one of these in one place only, leave the setting on **Brand colors** and choose the color in the settings of that block, widget or builder element, or write `color="own"` or `color="white"` in the shortcode.

The site has one color of its own. An icon set that another plugin adds keeps its colors. If your site sends a strict Content Security Policy, it must allow `data:` for images (`img-src`).

= The title above the buttons stands in my table of contents. Can I change that? =

Yes. Choose **Plain text** for **Type of the title** under **Settings > HTML Social Share**. The same list has the headings from 2 to 6, so the title can fit the other headings of your posts. The title of a classic widget follows your theme.

Each title that the plugin prints has the class `hssb-heading`. Use it in your own CSS.

= Do the buttons work with a keyboard and a screen reader? =

Yes. Each button is a link with a name such as "Share on Facebook", and it shows a ring when it has the keyboard focus. Turn on **Tell screen readers that a link opens in a new tab** to add "(opens in a new tab)" to these names.

= Do the buttons show on a printed page? =

No. Version 4.0.3 and later leave out the buttons and their title. The text of a share quote stays.

= Can I link to my Instagram, YouTube or TikTok profile? =

Yes. Type the address under **Social profile links** in **Settings > HTML Social Share**. The icon then stands beside your share buttons and in the **HTML Social Links** block. GitHub and an RSS feed have a field there too. Addresses start with `https://`.

One row of profile links can have addresses of its own. In the HTML Social Links block, choose **Use custom profile links** in the sidebar. In the Elementor and WPBakery element and in the shortcode `[hssb_profile_links]`, type the address there.

None of these five has a web address that shares a page, so they are not in the list of share buttons.

= Can Mastodon show my site as verified? =

Yes. Type the address of your Mastodon profile under **Social profile links** in **Settings > HTML Social Share**, for example `https://mastodon.social/@you`. Show the profile links on the page that your Mastodon profile links to. Then save your profile on Mastodon again. Mastodon reads the page and looks for a link to your profile with `rel="me"`. Version 4.1.0 and later print it that way. The address of the page in your Mastodon profile must start with `https://`.

= Can I use a share quote or a row of profile links without the block editor? =

Yes. Elementor and WPBakery have the elements **HTML Share Quote** and **HTML Social Links**. In the classic editor and in a **Text** widget, write a shortcode.

`[hssb_share_quote citation="Ada" icons="x,bluesky,whatsapp"]A sentence that readers like to share.[/hssb_share_quote]`

* `citation`: who said it, or where it stands
* `icons`: the networks. `icons=""` shows the quote without buttons. Facebook and LinkedIn take only the link, not the quote.

`[hssb_profile_links title="Follow us" links="instagram,youtube" youtube="https://www.youtube.com/@example"]`

* `title`: a title above the links
* `links`: the links to show, in this order
* `youtube`, `github`, `mail` or the name of another network: an address for this row only. Without it, the row takes the address from **Social profile links** in the settings.

With no `links` and no address, the row shows all links from the settings.

Both accept `iconset`, `iconset_type` (`square` or `circle`), `size`, `color` and `alignment`. The quote also accepts `labels`.

= Can I start again with the settings of a new site? =

Yes. Click **Reset settings** at the end of **Settings > HTML Social Share**. The plugin asks first. **Export settings** gives you a file that brings the old settings back. Posts, widgets, blocks and shortcodes keep their own choices.

= Are there WP-CLI commands? =

Yes, three. They do the same as the buttons on the settings page.

* `wp hssb export > settings.json` writes the settings into a file.
* `wp hssb import settings.json` replaces the settings with those of a file.
* `wp hssb reset` gives every setting the value it has on a new site. Add `--yes` to skip the question.

= What should my privacy policy say about the buttons? =

**Settings > Privacy > Policy Guide** has a suggested text. It says that the buttons are plain links, and what a visitor sends by using one. The plugin itself collects no personal data.

= Can I change the order of the buttons? =

Yes. **Button order** under **Settings > HTML Social Share** lists the buttons that are on. Use the arrows beside each one. The automatic buttons follow this list, except in a placement with its own choice.

The HTML Social Share and HTML Share Quote blocks have the same list in their sidebar. A shortcode prints the networks in the order of its `icons` attribute. A classic widget or Elementor element takes the order of the settings the next time you choose its networks. A WPBakery element takes it the next time you save the element.

Profile links have an order of their own in the Elementor element **HTML Social Links** and in the shortcode `[hssb_profile_links]`.

= Can the floating buttons show other networks than the row after the post? =

Yes. Under **Display placement** in **Settings > HTML Social Share**, open a placement and set **Share buttons** to **Choose for this placement**. Tick the networks, and use the arrows for their order. The row under the WooCommerce product summary has the same choice. Without a choice, a placement shows the buttons under **Social Networks**.

Untick all networks to show only your profile links in a placement.

= Can I move the floating buttons, or hide them on phones? =

Yes. Under **Display placement** in **Settings > HTML Social Share**, set **Floating rail position** and **Mobile floating rail layout**. **Show floating rails only on single posts and pages** takes them off the blog page, archives, the shop page, search results and 404 pages.

= Can I show the buttons below the price and the cart button of WooCommerce products? =

Yes. While WooCommerce is active, **Display placement** in **Settings > HTML Social Share** has the choice **Show the buttons under the product summary**. The row takes the place of the rows in the product description.

Some themes and page builders have a product page of their own without this place. The rows in the description then stay. Add the **HTML Social Share** block, the Elementor element or the `[zm_sh_btn]` shortcode to that product page instead.

**Hide automatic buttons on the cart, checkout and account pages** is a choice in the same place.

= Can I restrict automatic buttons to specific post types or exclude individual pages? =

Yes. Choose public post types under **Display placement**, search and exclude any public post/page/CPT in Settings, or toggle **Disable Social share for this page** in the post editor metabox.

= Need help or want to report a bug? =

Visit the [WordPress.org support forum](https://wordpress.org/support/plugin/html-social-share-buttons/) with your WordPress version, PHP version, and active icon set or placement details.

== Credits ==

Original historical-design credit: Hakan Ertan, tonicons.com. Prajin remains credited for the historical Prajin pack. Maintainer attestation (2026-08-12): the Flat, Long Shadow, and Prajin PNG packs are used with authorization from their respective rights holders. The Default PNG pack is retained under the release owner's accepted compatibility exception. Generated Bootstrap Icons v1.13.1 and Tabler Icons v3.46.0 sources and their MIT license notices are included with the plugin. The Tumblr, Flipboard, Hacker News and XING icons of five icon sets use glyphs of Simple Icons 16.42.0 (CC0 1.0). Full uncompressed source code, asset provenance (`resources/iconsets/ASSET-SOURCES.md`), and build instructions (`pnpm install && pnpm run build`) are maintained at [GitHub](https://github.com/alimuzzaman/html-social-share-buttons).

== Changelog ==

= 4.1.2 - 2027-01-24 =
* **FEATURE**: Added **Reset settings** to the settings page. It asks first, and then gives every setting the value it has on a new site. Posts, widgets, blocks and shortcodes keep their own choices.
* **FEATURE**: Added the WP-CLI commands `wp hssb export`, `wp hssb import` and `wp hssb reset`.
* **FEATURE**: Added the settings of this plugin to **Tools > Site Health > Info**, without addresses or other typed text. You can copy them into a support question.
* **FEATURE**: Added a suggested text for your privacy policy, under **Settings > Privacy > Policy Guide**.
* **FIX**: Left the automatic buttons out of the "Coming soon" page of WooCommerce. They named the page that visitors cannot see yet.
* **FIX**: Loaded the styles for the switches and text fields of the settings page on older WordPress versions, such as 6.8.
* **FIX**: Showed the profile link of an email address that has `#` or `?` in its name.
* **FIX**: Kept two CSS classes apart in the `class` attribute of a shortcode. `class="box wide"` became the one class `boxwide`.
* **IMPROVEMENT**: Accepted a settings file whose fields another program has sorted, or that starts with a byte order mark. A file that needs a newer version of the plugin now gets a message that says so.

= 4.1.1 - 2027-01-22 =
* **FEATURE**: Added **Your own color** to **Button color**. Pick one color in the settings, and the buttons of the whole site or of one block, shortcode, widget or builder element have it. It works with all six icon sets. The icon on the button turns dark where white would be hard to see.
* **FEATURE**: Added **White, for dark backgrounds** to the same list.
* **PERFORMANCE**: Made the SVG files of the older icon sets less than half as large. They look the same.
* **DEVELOPER**: Stored the color in the new key `button_own_color` of the option `zm_shbt_fld`. The key is missing until someone picks a color. Buttons in these colors have the class `hssb-color--own` or `hssb-color--white`.

= 4.1.0 - 2027-01-20 =
* **FEATURE**: Added share buttons for Tumblr, Flipboard, Hacker News and XING, with icons in all six icon sets. They are off by default. Each network can also be a profile link.
* **FEATURE**: Added a **Text message** button, off by default. It opens the app for text messages with the title and the link of the page.
* **FEATURE**: Added a **Print** button, off by default. It opens the print dialog of the browser. Only pages with this button load its small script.
* **FEATURE**: Added `rel="me"` to the link to a Mastodon profile, so Mastodon can show your site as verified. Links that you have already get it with this update.
* **FIX**: Removed a wrong warning from the settings. The preview of a share template found an unknown token in the default addresses of WhatsApp, Bluesky and Mastodon.
* **FIX**: Gave LINE and Microsoft Teams buttons their own address back when an old icon set of another plugin brings one. Since 3.7.0 they used the address of this plugin.
* **DEVELOPER**: A network that an add-on registers as `tumblr`, `flipboard`, `hackernews`, `xing`, `print` or `sms` takes the place of the one in this plugin.

= 4.0.5 - 2027-01-18 =
* **FEATURE**: Added shortcodes for a share quote, `[hssb_share_quote]`, and for a row of profile links, `[hssb_profile_links]`. They work in the classic editor and in a Text widget. Until now both were blocks only.
* **FEATURE**: Added the elements HTML Share Quote and HTML Social Links to Elementor and WPBakery.
* **FEATURE**: A row of profile links in a shortcode or a builder element can link to other profiles than the plugin settings. The shortcode and the Elementor element also give the links an order of their own.
* **FIX**: Gave share quotes the look and the width that a block theme gives to quotes. Only the Quote block of WordPress had them.
* **FIX**: Shared the characters `<`, `&` and quotation marks in a quote as they are. The shared text had codes such as `&lt;` in their place.
* **FIX**: Shared one space for an empty line in a quote. There were two.
* **FIX**: Left out the title of an HTML Social Links block when its icon set has no icon for any of the links.
* **FIX**: Showed quotation marks and square brackets in the title of the WPBakery element Html Social Share. The page had backticks in their place.

= 4.0.4 - 2027-01-16 =
* **FEATURE**: Added **Share buttons** to each automatic placement. The left side, the right side, the rows before and after the post and the row under the WooCommerce product summary can each show networks of their own, in an order of their own. A placement keeps the buttons it has now until you choose.
* **FEATURE**: A placement can also show only your profile links, without a share button.
* **DEVELOPER**: Stored these lists in the new key `placement_icons` of the option `zm_shbt_fld`. The key is missing until someone chooses.

= 4.0.3 - 2027-01-14 =
* **FEATURE**: Added **Type of the title** to the settings. The title above the buttons can be a heading of level 2 to 6 or plain text. It was always a heading 3, and it stays one until you change it. The titles of classic widgets follow your theme.
* **FEATURE**: Added a switch to the HTML Social Share block and to the Elementor element that shows their title above the buttons. The title field did nothing before.
* **FEATURE**: Added a choice to tell screen readers that a link opens in a new tab, off by default.
* **FIX**: Left the buttons and their title out of printed pages. The title stood there above an empty line. The text of a share quote stays.
* **FIX**: Kept the end of the page free on phones with **Fixed sticky bottom bar**. A bar with two or three lines of buttons covered it, and also links that had the keyboard focus.
* **FIX**: Gave the names on buttons with the appearance Soft shadow a text color that fits the button. In a dark section with white text they were white on white.
* **ACCESSIBILITY**: Changed the name of the email button for screen readers to "Share by email". It was "Share on Email".
* **DEVELOPER**: Added the class `hssb-heading` to each title that the plugin prints.

See `changelog.txt` for 4.0.2 and earlier release history.

== Upgrade Notice ==

= 4.1.2 =
Adds a button that resets the settings, WP-CLI commands, a section in Site Health and a suggested text for your privacy policy. It also takes the automatic buttons off the "Coming soon" page of WooCommerce.

= 4.1.1 =
Buttons can now have your own color, or white for a dark background, on the whole site or in one place. An update alone changes nothing: the buttons keep their colors until you choose.

= 4.1.0 =
Adds buttons for Tumblr, Flipboard, Hacker News, XING, text messages and printing, all off until you choose them. With this update a link to your Mastodon profile gets rel="me", so Mastodon can show your site as verified.

= 4.0.5 =
Share quotes and rows of profile links now also work as shortcodes and as Elementor and WPBakery elements. An update alone changes one thing you can see: on a block theme, an HTML Share Quote block gets the look and the width that your theme gives to quotes.

= 4.0.4 =
Each automatic placement can now have its own share buttons in its own order, for example two on the side and six after the post. An update alone changes nothing: every placement keeps the buttons it has until you choose.

= 4.0.3 =
Printed pages leave the buttons out. On phones, the bar at the bottom no longer covers the end of the page. Names on Soft shadow buttons are readable in a dark section. New choices: the type of the title, a title for the block, and a hint for screen readers that a link opens a new tab.
