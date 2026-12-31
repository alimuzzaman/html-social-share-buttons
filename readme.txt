=== HTML Social Share Buttons ===
Contributors: alimuzzamanalim
Author: Md. Alimuzzaman Alim
Tags: social share, share buttons, social sharing, lightweight, bluesky
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 3.9.3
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
* <strong>Modern destinations:</strong> Facebook, X, LinkedIn, Pinterest, Telegram, Bluesky, WhatsApp, Reddit, Threads, Mastodon, LINE, Microsoft Teams, email, plus optional Copy link and Native share actions.
* <strong>Responsive & accessible:</strong> Legacy, Minimal, Framed, and Soft shadow CSS-only appearances, optional CSS-only mobile sticky bottom bar, keyboard focus rings, and `prefers-reduced-motion` support.
* <strong>Share and follow separately:</strong> Share actions open a composer for the current page; profile links open your configured profile or `mailto:` destination.

<strong>Other features:</strong>

* Post-type targeting for automatic placements plus per-item disable metabox and exclusion search across all public post types.
* Global social profile links with per-placement inherit or suppress controls, plus FSE Site Editor exclusion support.
* Independent audience controls for the post author, other logged-in users, and logged-out visitors.
* Bootstrap Solid default for new sites alongside Tabler Outline, Flat, Long Shadow, Prajin, and retained Legacy Default.
* Four heights for the floating rails, and options to hide them on small screens or show them only on single posts and pages.
* On WooCommerce product pages, an optional row under the product summary. Automatic buttons can stay off the cart, checkout and account pages.
* A share title, text and image for each post, set in the editor.
* Optional social preview tags (Open Graph and X card), so Facebook and LinkedIn show the right title, text and image. They stay off while an SEO plugin prints its own.
* Optional small share window, so visitors stay on your page.
* Optional campaign name for share links, so your statistics show which button brought a visitor.
* Button size, gray buttons with brand color on hover, optional network names, and alignment to the left, center or right. Set them once for the whole site, or choose them for one block, shortcode, widget or builder element.
* **HTML Share Quote** block: readers share a quote together with the link to your post.
* Settings export and import for moving between sites.
* Optional BetterLinks support (Free and Pro): share the short link of a post, including Pro custom domains.
* Per-network URL templates with advisory preview diagnostics, global `nofollow`, and opt-in clean uninstall.

<strong>Shortcode examples:</strong>

`[html-social-share-buttons iconset="bootstrap-solid" iconset_type="circle" icons="facebook,x,linkedin,bluesky,threads,mastodon,whatsapp,mail"]`

`[zm_sh_btn iconset="long-shadows" iconset_type="square" icons="facebook,x,linkedin,pinterest,mail"]`

`[html-social-share-buttons iconset="bootstrap-solid" size="large" labels="show" alignment="center" icons="facebook,x,whatsapp"]`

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

By default, the plugin loads 0 KB of frontend JavaScript (zero INP impact), skips fallback CSS on pages without share buttons, and pre-enqueues active stylesheets in the document head for automatic placements and detected post blocks or shortcodes to reduce layout shift (CLS).

= Does it work with Block Themes (FSE), GeneratePress, Kadence, Elementor, and WooCommerce? =

Yes. It includes Block API v3 **HTML Social Share**, **HTML Social Links** and **HTML Share Quote** blocks (with FSE exclusion support and Block API v1 fallback on WP 5.3–6.2), Elementor, WPBakery, classic widget, shortcodes, PHP API, and public custom post type support (including WooCommerce products).

= What does Native share do? =

Native share is off by default. When enabled, a tiny local script opens the device share sheet in supported secure contexts, falls back to Copy link in unsupported browsers, and degrades to a plain link without JavaScript.

= How does Mastodon sharing work without tracking? =

Mastodon uses Mastodon's official zero-tracking browser router (`share.joinmastodon.org`) by default so visitors can pick their own instance, and site owners can override the URL template in Settings if targeting a specific instance.

= Can I change the title or image that is shared for one post? =

Yes. Fill in **Share title**, **Share text** or **Share image URL** in the HTML Social Share box of the post editor. Networks such as Facebook and LinkedIn ignore the text in a share link and read the Open Graph tags of the page. Turn on **Add social preview tags** under **Settings > HTML Social Share** to print those tags from the same fields. If an SEO plugin such as Yoast SEO or Rank Math is active, it already prints them, so set the title and image there.

Without a share text or an excerpt, the description is the start of the content. Blocks that may be hidden from visitors are skipped. Those are blocks of other plugins, and blocks with custom CSS, an extra CSS class or a setting that another plugin added. If a membership plugin hides the whole post, or all of it after a teaser, write a share text or an excerpt for it.

= Which image do Pinterest and link previews use? =

The **Share image URL** of the post. If it is empty, they use the featured image, and then the first image in the content. Images with a width or height set under 100 pixels are skipped, and so are shortcodes and blocks that may be hidden from visitors. Those are blocks of other plugins, and blocks with custom CSS, an extra CSS class or a setting that another plugin added.

If a membership plugin hides a whole post, or all of it after a teaser, give that post a share image or a featured image. The share buttons cannot see that the content is private and may name an image from it.

= Facebook still shows the old title or image. What can I do? =

Facebook and LinkedIn keep a copy of the page. Open the page in the [Facebook Sharing Debugger](https://developers.facebook.com/tools/debug/) or the [LinkedIn Post Inspector](https://www.linkedin.com/post-inspector/) to make them read it again.

= Can I see in my statistics which button brought a visitor? =

Yes. Type a name in **Campaign name for shared links** under **Settings > HTML Social Share**. Each share link then passes on the address of your page with the tags `utm_source` (the network), `utm_medium` and `utm_campaign` (your name). Google Analytics and most other statistics tools read these tags. WooCommerce shows the network as the origin of an order. The plugin itself counts nothing and stores nothing about visitors.

A visitor can arrive with the tags of a newsletter or an ad in the address. With a campaign name, share links leave out those `utm_` tags and click IDs such as `gclid` and `fbclid`. Copy link, Native share, BetterLinks short links and addresses that you wrote yourself get no tags. A share template of yours can go on with the address, as in `%%permalink%%?ref=share`. That network keeps your address and gets no tags.

LinkedIn and Facebook can share the canonical address of your page, which has no tags. Your statistics can still show the website that such a visitor came from.

= Can I center the buttons, or make one group of buttons larger? =

Yes. **Button alignment** and **Button size** under **Settings > HTML Social Share** apply to the whole site. To change one group only, use the same choices in the settings of its block, widget, Elementor element or WPBakery element.

A shortcode accepts these attributes. Leave one out to follow the plugin settings.

* `size`: `small`, `large`, or `default` for the size of the icon set
* `color`: `brand`, or `mono` for gray buttons
* `labels`: `show` or `hide` the network names
* `alignment`: `left`, `center` or `right`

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

Original historical-design credit: Hakan Ertan, tonicons.com. Prajin remains credited for the historical Prajin pack. Maintainer attestation (2026-08-12): the Flat, Long Shadow, and Prajin PNG packs are used with authorization from their respective rights holders. The Default PNG pack is retained under the release owner's accepted compatibility exception. Generated Bootstrap Icons v1.13.1 and Tabler Icons v3.46.0 sources and their MIT license notices are included with the plugin. Full uncompressed source code, asset provenance (`resources/iconsets/ASSET-SOURCES.md`), and build instructions (`pnpm install && pnpm run build`) are maintained at [GitHub](https://github.com/alimuzzaman/html-social-share-buttons).

== Changelog ==

= 3.9.3 - 2027-01-04 =
* **FEATURE**: Added a campaign name for share links. With a name, each link adds the tags `utm_source`, `utm_medium` and `utm_campaign` to the address it shares, so your statistics show which button brought a visitor. Without a name, nothing changes.
* **FEATURE**: While a campaign name is set, the shared address leaves out the `utm_` tags and the ad click IDs that a visitor arrived with.

= 3.9.2 - 2027-01-02 =
* **FEATURE**: Added a row of buttons under the product summary of WooCommerce, below the price and the cart button. It takes the place of the rows in the product description.
* **FEATURE**: Added a choice to hide the automatic buttons on the cart, checkout and account pages of WooCommerce. Blocks, shortcodes and widgets on these pages stay.
* **FIX**: Stopped sharing the browser address of these three pages. With **Use browser URL for sharing** on, a button on the page after an order shared an address with the key of that order. The buttons share the page itself, or the home page where WordPress has no such page.
* **FIX**: Returned no image for a draft, pending, scheduled or private post from the old `zm_sh_filters::image_url()` function. The plugin does not use it, but an old theme may.

= 3.9.1 - 2026-12-31 =
* **FEATURE**: Added size, color, network names and alignment to each block, shortcode, widget, Elementor element and WPBakery element, and to `zm_sh_btn()`. A choice you leave alone follows the plugin settings.
* **FEATURE**: Added a button alignment for the whole site: left, center or right. The heading moves with the buttons. Floating rails and the titles of classic widgets stay where they are.
* **FIX**: Showed the buttons in the block editor again with the appearance Minimal, Framed or Soft shadow. Current WordPress versions showed an empty space there.
* **FIX**: Showed the buttons in the block editor with the size, color and names that visitors see.
* **FIX**: Treated a shortcode or PHP call with a class of its own as a normal row. It counted as a floating rail, so it ignored the network names setting and got the classes for the position and the phone layout of the rails.
* **FIX**: Loaded the styles of the HTML Share Quote block, and of a shortcode without an icon set, in the head of the page. They came at the end, so the buttons could jump while the page loaded.
* **FIX**: Put profile links in line with the share buttons when the network names show. They stood up to 33 pixels higher.
* **FIX**: Stopped a PHP notice on WordPress 5.3 about the network list of the blocks.
* **FIX**: Skipped names that no network can have, such as `my_network` or `123`, in shortcodes, blocks and old settings. One such name stopped the whole page with a fatal error.
* **FIX**: Found the right image of a post for Pinterest links and social preview tags when its description holds a `>` sign, or when two of its attributes have no space between them. They named another image or none.
* **FIX**: Returned no image for a password-protected post from the old `zm_sh_filters::image_url()` function. The plugin does not use it, but an old theme may.

= 3.9.0 - 2026-12-29 =
* **FEATURE**: Added a position for the floating rails: near the top, upper third (as before), middle, or near the bottom.
* **FEATURE**: Added a choice to hide the floating rails on screens 600px and narrower. Buttons above and below the content stay.
* **FEATURE**: Added an option to show the floating rails only on single posts and pages, off by default. It takes them off the blog page, archives, the WooCommerce shop page, search results and 404 pages.
* **FIX**: Pinterest links have an image again when a post has no share image and no featured image. They name the first image in its content, as they did before 3.0.0. Social preview tags use the same image. Small images, shortcodes, blocks of other plugins and blocks that may be hidden from visitors are skipped.

= 3.8.0 - 2026-12-29 =
* **FEATURE**: Added social preview tags (Open Graph and X card), off by default. Posts, pages and the home page can tell Facebook, LinkedIn and other networks which title, text and image to show. The share details of a post come first. The option does nothing while Jetpack or an SEO plugin such as Yoast SEO or Rank Math prints its own tags.
* **FEATURE**: Added an option to open share links in a small window, off by default. Visitors stay on your page while they share. Phones and tablets keep opening a new tab.
* **FIX**: Fixed saving the settings on WordPress 6.9 and older. A save turned off all networks, all placements and the other switches, so the share buttons left the site. If that happened to you, turn them on again after the update.
* **FIX**: Fixed the share template fields in the settings. Text typed next to a placeholder appeared more than once, and deleting all text of a field left the settings screen empty.
* **DEVELOPER**: Added the `hssb/social_preview_tags` filter to change or remove the preview tags.
* **ACCESSIBILITY**: Gave the on/off switches in Settings the name of their network or placement. Screen readers announced most of them only as "Enabled" or "Disabled".

= 3.7.0 - 2026-12-23 =
* **FEATURE**: Added BetterLinks support (Free and Pro), off by default. Share buttons can use the published BetterLinks short link of a post, including Pro custom domains, and missing links can be created when a post is published or updated. Creating links needs BetterLinks 3.1.1 or newer.
* **FEATURE**: Added a share title, share text and share image for each post, set in the HTML Social Share box of the editor.
* **FEATURE**: Added button size (small, large), gray buttons with the brand color on hover, and optional network names beside the icons.
* **FEATURE**: Added the HTML Share Quote block, which shares a quote together with the link to the post.
* **FEATURE**: Added LINE and Microsoft Teams share buttons, off by default, in all six icon sets.
* **FEATURE**: Added settings export and import.
* **COMPATIBILITY**: Tested with WordPress 7.2.
* **FIX**: Let editors and authors change the icon set in WPBakery; the network list no longer breaks for users who cannot manage settings.
* **FIX**: Kept the unused Native share placeholder hidden beside Copy link on WordPress 5.3-6.3.
* **FIX**: Returned an empty result, not a fatal error, when a theme calls `zm_sh_btn()` before the plugin has started.
* **FIX**: Corrected the `%%description%%` label in the template editor. It inserts the new per-post share text, or the site tagline when a post has none.
* **FIX**: Stopped printing an empty heading when the title is empty.
* **FIX**: Showed an error, not "Settings saved", when WordPress could not store the settings.
* **PERFORMANCE**: Built the block editor data only when an editor opens, decoded saved settings once per change, and dropped an unneeded database query and a filter that ran on every translated string.
* **MAINTENANCE**: Removed unused icons, an old widget-screen stylesheet and duplicate label code. This cleanup did not change any button, icon set or setting.

See `changelog.txt` for 3.6.0 and earlier release history.

== Upgrade Notice ==

= 3.9.3 =
Adds an optional campaign name for share links, so your statistics show which button brought a visitor. Nothing changes until you type a name.

= 3.9.2 =
Adds a row of buttons under the product summary of WooCommerce, and a choice to hide automatic buttons on the cart, checkout and account pages. With the browser URL option on, the page after an order no longer shares the key of that order.

= 3.9.1 =
Gives each block, shortcode, widget and builder element its own size, color, network names and alignment, and adds an alignment for the whole site. Shows the buttons in the block editor again with the appearances Minimal, Framed and Soft shadow.

= 3.9.0 =
Lets you move the floating buttons, hide them on phones, or show them only on single posts and pages. Pinterest links use the first image in the content when a post has no share image or featured image.

= 3.8.0 =
Fixes the settings on WordPress 6.9 and older, where a save turned off every network and placement. If that happened to you, turn them on again. Adds optional social preview tags and an optional small share window, both off until you turn them on.

= 3.7.0 =
Adds BetterLinks support, per-post share details, button size, color and names, a share-quote block, LINE, Microsoft Teams, and settings export. Fixes WPBakery access for editors.

= 3.6.0 =
Fixes classic widget registration, head CSS pre-enqueuing, non-ASCII URL & template percent-encoding, HTML entities in shared titles, and global nofollow/template inheritance. Adds Threads, Mastodon, post-type controls, CPT support, mobile sticky bar, and opt-in uninstall.
