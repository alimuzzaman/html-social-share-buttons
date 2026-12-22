=== HTML Social Share Buttons ===
Contributors: alimuzzamanalim
Author: Md. Alimuzzaman Alim
Tags: social share, share buttons, social sharing, lightweight, bluesky
Requires at least: 5.3
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 3.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight HTML & CSS social share & follow buttons for Blocks, Elementor & WPBakery. Local icons, Copy link, Native share — zero JS by default.

== Description ==

HTML Social Share Buttons adds lightweight, server-rendered HTML and CSS share buttons and social profile links to WordPress posts, pages, custom post types, sidebars, and page builders. Because the default setup ships zero frontend JavaScript, zero third-party SDKs, and zero external requests, your site keeps strong Core Web Vitals (0 ms JS impact and head-enqueued CSS for automatic and detected post placements to reduce layout shift) and privacy-friendly output with no tracking cookies or external beacons.

Use the **HTML Social Share** or **HTML Social Links** Gutenberg block, automatic placement with post-type filtering, the classic widget, Elementor, WPBakery, shortcodes, or PHP. Choose from six bundled local icon sets and square or circle buttons.

<strong>Why this plugin:</strong>

* <strong>HTML + CSS performance:</strong> Server-rendered share and follow links with zero frontend JavaScript by default and styles enqueued on pages that render buttons.
* <strong>Private by design:</strong> Bundled local SVG and PNG icons load from your own site with no tracking scripts, external CDNs, or third-party cookies.
* <strong>Place anywhere:</strong> Automatic before/after and floating placement with post-type controls, two Block API v3 Gutenberg blocks, classic widget, Elementor, WPBakery, shortcodes, and PHP.
* <strong>Modern destinations:</strong> Facebook, X, LinkedIn, Pinterest, Telegram, Bluesky, WhatsApp, Reddit, Threads, Mastodon, email, plus optional Copy link and Native share actions.
* <strong>Responsive & accessible:</strong> Legacy, Minimal, Framed, and Soft shadow CSS-only appearances, optional CSS-only mobile sticky bottom bar, keyboard focus rings, and `prefers-reduced-motion` support.
* <strong>Share and follow separately:</strong> Share actions open a composer for the current page; profile links open your configured profile or `mailto:` destination.

<strong>Other features:</strong>

* Post-type targeting for automatic placements plus per-item disable metabox and exclusion search across all public post types.
* Global social profile links with per-placement inherit or suppress controls, plus FSE Site Editor exclusion support.
* Independent audience controls for the post author, other logged-in users, and logged-out visitors.
* Bootstrap Solid default for new sites alongside Tabler Outline, Flat, Long Shadow, Prajin, and retained Legacy Default.
* Optional BetterLinks support (Free and Pro): share the short link of a post, including Pro custom domains.
* Per-network URL templates with advisory preview diagnostics, global `nofollow`, and opt-in clean uninstall.

<strong>Shortcode examples:</strong>

`[html-social-share-buttons iconset="bootstrap-solid" iconset_type="circle" icons="facebook,x,linkedin,bluesky,threads,mastodon,whatsapp,mail"]`

`[zm_sh_btn iconset="long-shadows" iconset_type="square" icons="facebook,x,linkedin,pinterest,mail"]`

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

Yes. It includes Block API v3 **HTML Social Share** and **HTML Social Links** blocks (with FSE exclusion support and Block API v1 fallback on WP 5.3–6.2), Elementor, WPBakery, classic widget, shortcodes, PHP API, and public custom post type support (including WooCommerce products).

= What does Native share do? =

Native share is off by default. When enabled, a tiny local script opens the device share sheet in supported secure contexts, falls back to Copy link in unsupported browsers, and degrades to a plain link without JavaScript.

= How does Mastodon sharing work without tracking? =

Mastodon uses Mastodon's official zero-tracking browser router (`share.joinmastodon.org`) by default so visitors can pick their own instance, and site owners can override the URL template in Settings if targeting a specific instance.

= Can I restrict automatic buttons to specific post types or exclude individual pages? =

Yes. Choose public post types under **Display placement**, search and exclude any public post/page/CPT in Settings, or toggle **Disable Social share for this page** in the post editor metabox.

= Need help or want to report a bug? =

Visit the [WordPress.org support forum](https://wordpress.org/support/plugin/html-social-share-buttons/) with your WordPress version, PHP version, and active icon set or placement details.

== Credits ==

Original historical-design credit: Hakan Ertan, tonicons.com. Prajin remains credited for the historical Prajin pack. Maintainer attestation (2026-08-12): the Flat, Long Shadow, and Prajin PNG packs are used with authorization from their respective rights holders. The Default PNG pack is retained under the release owner's accepted compatibility exception. Generated Bootstrap Icons v1.13.1 and Tabler Icons v3.46.0 sources and their MIT license notices are included with the plugin. Full uncompressed source code, asset provenance (`resources/iconsets/ASSET-SOURCES.md`), and build instructions (`pnpm install && pnpm run build`) are maintained at [GitHub](https://github.com/alimuzzaman/html-social-share-buttons).

== Changelog ==

= 3.6.0 - 2026-12-07 =
* **FEATURE**: Added Threads and Mastodon share buttons (off by default) with MIT-licensed icons across all six icon sets.
* **FEATURE**: Added automatic placement post-type controls, full public CPT metabox/exclusion support, and fixed slug exclusion lookups.
* **FEATURE**: Added CSS-only Mobile floating rail layout (`Inline row at bottom` or `Fixed sticky bottom bar` with safe-area padding), FSE block `keywords`/`example`/`supports` (`align`, `spacing` rendered via `get_block_wrapper_attributes()`)/`respect_exclusions`, renamed `Social Links` to `HTML Social Links`, and added opt-in clean uninstall (`uninstall.php`).
* **FIX**: Boot plugin on `widgets_init:1` (with `init:1` fallback) and load bundled translations before widget construction so the classic widget registers before core `wp_widgets_init` finishes while preserving `init:0` add-on hooks.
* **FIX**: Pre-enqueue detected active CSS in `<head>` to minimize layout shift, skip fallback CSS/inline `<style>` on non-sharing pages, add `data-cfasync="false" data-noptimize="1"` on opt-in micro-scripts, and validate share URL protocols before emitting or applying browser-URL descriptors.
* **FIX**: Preserve `%XX` encodings in `ShareTemplateSanitizer` and `CurrentPostPermalink` (fixing UTF-8 archive/search URLs and subdirectory installs), decode HTML entities in shared post titles, stop double-decoding custom URLs, inherit global `nofollow` & templates across all integrations, and hide empty Audience-hidden widgets.
* **IMPROVEMENT**: Fix React Settings double-escaping, modal `Close` width, Copy code button, WPBakery iconset state preservation, floating rail copy tooltip clipping, Native share visual error feedback, theme hover overrides, RTL borders, and legacy `:focus-visible` / `prefers-reduced-motion` accessibility.

See `changelog.txt` for 3.5.1 and earlier release history.

== Upgrade Notice ==

= 3.6.0 =
Fixes classic widget registration, head CSS pre-enqueuing, non-ASCII URL & template percent-encoding, HTML entities in shared titles, and global nofollow/template inheritance. Adds Threads, Mastodon, post-type controls, CPT support, mobile sticky bar, and opt-in uninstall.
