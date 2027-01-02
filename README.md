# HTML Social Share Buttons

HTML Social Share Buttons is a privacy-friendly WordPress plugin for share
actions and optional social profile/contact links. Its frontend is
server-rendered HTML and CSS, icon assets are served locally, and the plugin
adds no frontend tracking scripts.

Version 4.1.2 adds tools for site owners: a reset of the settings, WP-CLI commands, a section
in Site Health and a suggested text for the privacy policy. It also keeps the automatic buttons
off the "Coming soon" page of WooCommerce. An update alone changes no setting.

## Features

- Facebook, X, LinkedIn, Pinterest, Telegram, Bluesky, WhatsApp, Reddit, Threads,
  Mastodon, LINE, Microsoft Teams, Tumblr, Flipboard, Hacker News, XING, email, and text
  message share actions, plus optional Copy link, Print, and Native share buttons.
- Optional social preview tags from the share title, text and image of a post, from the
  name and description of a category, tag or post type, and from the name of an author.
  They stay off while an SEO plugin or Jetpack prints its own.
- A share image for each post: its own share image field, its featured image, the first
  image in its content, or the default share image of the site.
- Links in the editor to the Facebook Sharing Debugger and the LinkedIn Post Inspector,
  which show the preview of a published post.
- Optional small share window for desktop visitors, with a normal new tab on touch
  devices and without JavaScript.
- Optional campaign name. Share links then add `utm_source`, `utm_medium` and
  `utm_campaign` to the address they share. The plugin itself counts nothing.
- Admin-only sample URL previews and template diagnostics, without saving or
  contacting sharing services.
- Separate profile and contact links with placement-level inherit or suppress
  controls. They cover the share networks, Instagram, YouTube, TikTok, GitHub, an RSS
  feed and email. The link to a Mastodon profile has `rel="me"`.
- Audience controls independently show or hide every share-button surface for
  the content author, other logged-in users, and logged-out visitors. Existing
  installations default all three audiences to visible.
- Automatic placement, dynamic Social Share, Social Links and Share Quote blocks,
  classic widget, Elementor, WPBakery, shortcodes, and a direct PHP facade.
- Share quotes. The buttons share the text of the quote and the link to the page. A share
  quote and a row of profile links are a block, an Elementor and a WPBakery element, and a
  shortcode.
- A global Button appearance selector with Legacy (current), Minimal, Framed,
  and Soft shadow modes. Modern modes use one shared CSS layer across every
  rendering integration; Legacy keeps the established pack-specific output.
- Button size, color, network names, and alignment. They are set for the whole site, and one
  block, shortcode, widget or builder element can differ. The color is that of the brands,
  gray, one color of the site, or white. The server puts the colored icons into the styles
  of the page, so a strict Content Security Policy must allow `data:` in `img-src` for the
  last two.
- A list for the order of the buttons, in the settings and in the sidebar of the blocks.
- Own share buttons for each automatic placement and for the row under the WooCommerce
  product summary, in an order of their own. A placement can also show only profile links.
- A title above the buttons, as a heading of level 2 to 6 or as plain text. It has the class
  `hssb-heading`.
- Names for screen readers on every link, with an optional hint that it opens in a new tab.
  Keyboard focus rings, and no motion for visitors who ask for less.
- Printed pages leave out the buttons and their title. The text of a share quote stays.
- Styles in the head of the page. On a block theme that covers every button, also in a
  header or a synced pattern. On a classic theme it covers the automatic buttons, and the
  blocks, synced patterns and shortcodes in the content of a post.
- Six local icon sets. Bootstrap Solid is the new-install default. The
  historical Default pack remains available only to existing selections;
  Flat, Long Shadow, Prajin, Bootstrap Solid, and Tabler Outline support
  square and circle buttons.
- Responsive floating rails that enter document flow as centered, wrapping
  rows at viewport widths of 600px and below. They can also become a bar at the
  bottom of the screen, with room for it at the end of the page, or disappear.
- Four heights for the floating rails on wider screens, and an option to show them
  only on single posts and pages.
- An optional row under the product summary of WooCommerce, and an option to keep
  automatic buttons off its cart, checkout and account pages.
- Export, import and reset of the settings, on the settings page and in WP-CLI.
- The settings in **Tools > Site Health > Info**, without addresses or other typed text, and a
  suggested text for the privacy policy.
- Existing `zm_shbt_fld` settings, `_zm_sh_disable_share` metadata, legacy
  symbols/hooks, builder identifiers, wrapper/CSS contracts, and link behavior
  preserved through a thin compatibility boundary. Share anchors add translated
  `aria-label` values without changing their visual classes or destinations.

## Requirements

- WordPress 5.3 or newer.
- PHP 7.0 or newer.
- A packaged release for normal installation. A source checkout requires the
  Composer production autoloader and compiled JavaScript assets.

## Installation and use

Install a release ZIP through **Plugins > Add New > Upload Plugin**, activate
it, and open **Settings > HTML Social Share**.

Historical and descriptive shortcode tags are both supported:

```text
[zm_sh_btn iconset="long-shadows" iconset_type="square" icons="facebook,x,linkedin,pinterest,mail"]
[html-social-share-buttons iconset="tabler-outline" iconset_type="circle" profile_links_mode="inherit"]
[html-social-share-buttons iconset="bootstrap-solid" size="large" labels="show" alignment="center"]
```

One shortcode, block or `zm_sh_btn()` call can differ from the settings of the site:

| Name | Values |
| --- | --- |
| `size` | `default` (the size of the icon set), `small`, `large` |
| `color` | `brand`, `mono`, `own` (the color from the settings), `white` |
| `labels` | `show`, `hide` |
| `alignment` | `left`, `center`, `right` |

A missing or unknown value follows the settings. So does `inherit`.

A share quote and a row of profile links have shortcodes of their own:

```text
[hssb_share_quote citation="Ada" icons="x,bluesky,whatsapp"]A sentence that readers like to share.[/hssb_share_quote]
[hssb_profile_links title="Follow us" links="instagram,youtube" youtube="https://www.youtube.com/@example"]
```

- `icons` has the networks of the quote. Without it they are X, Bluesky, Threads and WhatsApp. An
  empty `icons=""` leaves the buttons out.
- `links` names the profile links and gives their order. An attribute with the name of a network
  has an address for this row only. Other addresses come from the settings. With addresses and
  without `links`, only those links show. Without both, all links from the settings show.
- Both accept `iconset`, `iconset_type`, `size`, `color` and `alignment`, and the quote also
  `labels`. Without `iconset` they follow the settings.

Share actions use the current page by default. Profile links are separate
destinations. Public output is server-rendered HTML and CSS, and by default it
loads no script of the plugin. The buttons Copy link, Print and Native share, the
small share window and the option to share the browser URL each load a small local
script, only on pages that need it. Legacy Google Social Analytics is retired.
Sharing uses WordPress canonical URLs, including any configured port.

Fresh installations do not offer the historical Default pack in normal icon
style selectors. Existing settings, blocks, widgets, shortcodes, and builder
content that explicitly use `default` continue to render the retained assets.

The maintained block metadata uses Block API v3 on WordPress 6.3 and newer.
The server and editor select the historical API v1 registration path on older
supported WordPress versions, preserving the declared WordPress 5.3 floor.

WP-CLI has the three actions of the settings page:

```text
wp hssb export > settings.json
wp hssb import settings.json
wp hssb reset --yes
```

A file from either place works in the other. `wp hssb import -` reads standard input. A reset
without `--yes` asks first.

## Architecture

`src/Bootstrap/PluginFactory.php` composes the canonical services, registries,
renderer, settings repository, presentation controllers, and integrations.
`src/Compatibility/Legacy/Api/` is the only legacy boundary; it exposes the
retained public API as delegates to canonical services and does not own a
parallel runtime.

Frontend rendering is owned by `Presentation/Rendering/RenderFacade` and the
canonical renderer. Settings remain in the historical `zm_shbt_fld` option and
are normalized in memory without a replacement schema or data migration. This
is what makes downgrade to published 2.2.6 possible without reverse migration.

See [rewrite compatibility decisions](docs/REWRITE-COMPATIBILITY-DECISIONS.md),
the [legacy compatibility inventory](docs/LEGACY-COMPATIBILITY-INVENTORY.md),
and the [release-candidate evidence ledger](docs/RELEASE-CANDIDATE-VALIDATION.md).

## Development

Install dependencies with Composer and pnpm, then use the focused checks:

```sh
composer validate --strict
composer test
composer quality
pnpm run lint:js
pnpm run icons:check
pnpm run i18n:build
pnpm run settings:check
pnpm run integration:check
pnpm run test:unit
pnpm run test:ajax
pnpm run test:multisite
pnpm run test:e2e
pnpm run plugin:check
```

Build the deterministic distribution archive only with a production Composer
autoloader:

```sh
composer install --no-dev --prefer-dist --no-interaction --classmap-authoritative
pnpm run zip
```

The archive builder refuses to overwrite an existing ZIP. Set
`HSSB_ARCHIVE_PATH` to a new path for reproducibility comparisons or another
candidate build.

The test commands use the project's Sandbox WordPress runtime. See
[tests/README.md](tests/README.md) for the contract and fixture inventory.

## Release process

Release tags must point to a reviewed commit on `master`; do not release from a
feature branch. Follow [the release process](docs/RELEASE-PROCESS.md) to build
and review the exact archive, push the tag, wait for tag validation, and
dispatch publication with the reviewed archive SHA-256 and exact confirmation.

## Evidence boundaries

- The current isolated browser matrix covers Chrome, Firefox, Edge, and
  Playwright WebKit at desktop and 390px mobile viewports. Separate Safari 26.6
  desktop and Responsive Design Mode captures exist. They are not
  physical-iPhone or universal-theme certification.
- Elementor editor/public fixtures pass. When the paid WPBakery editor is not
  available, evidence is limited to official `vc_map()`/shortcode documentation
  plus mapping, persistence, compiled-bundle, and public-render contracts; no
  live paid-editor run is claimed.
- Both dynamic blocks use Block API v3 in modern WordPress and were exercised
  in WordPress 7.1 final's iframe editor. WordPress 5.3-6.2 use the tested API v1
  compatibility registration instead of loading unsupported v3 semantics.
- The Default PNG pack is retained under an accepted compatibility exception.
  That is not an independent provenance or clearance claim.
- The 3.0.0 release's exact-archive rollback rehearsal and WordPress 7.1 final
  manual review remain historical evidence. Each new release requires fresh
  immutable archive review before publication.

## Security and licensing

Report security issues privately to the maintainer rather than opening a public
proof-of-concept issue. The plugin is GPL-2.0-or-later. Generated icon sources
and third-party notices are recorded in
[resources/iconsets/ASSET-SOURCES.md](resources/iconsets/ASSET-SOURCES.md) and
`THIRD-PARTY-NOTICES.txt`.

The repository does not publish automatically from tag pushes. A tag push runs
validation only; publication requires the manual workflow dispatch described in
the release process.
