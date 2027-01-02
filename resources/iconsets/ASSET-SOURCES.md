# Icon asset provenance

The historical `iconset/` tree retains the released 2.2.6 asset paths and
public URLs, including their casing, `long_shadow` directory name, and
`twitter` filenames. The X artwork in those historical files was regenerated
from the pinned Bootstrap Icons X glyph so the frontend no longer shows the
retired Twitter bird; the compatibility filenames and URLs remain unchanged.
`assets/iconsets/` contains the reproducibly generated SVG sets and their
license notices. Canonical manifests record each pack's actual asset path; no
duplicate historical tree or legacy asset map is shipped.

## Recorded sources

| Assets | Source | License and attribution | Status |
|---|---|---|---|
| All `bluesky.svg` glyphs | [Simple Icons](https://github.com/simple-icons/simple-icons) Bluesky path, adapted into the four bundled backgrounds | Repository is CC0-1.0, subject to the project’s [brand-icon disclaimer](https://github.com/simple-icons/simple-icons/blob/develop/DISCLAIMER.md). Each file retains an embedded source comment. | Recorded; recheck the individual brand license before release |
| All `telegram.svg` glyphs | Font Awesome Free 6 `paper-plane`, adapted into the four bundled backgrounds | [Font Awesome Free icons are CC BY 4.0](https://fontawesome.com/license/free). Each file retains an embedded attribution comment. | Recorded |
| `bootstrap-solid` SVG set | [Bootstrap Icons v1.13.1](https://github.com/twbs/icons/tree/v1.13.1/icons), using the Facebook, Twitter X, LinkedIn, Pinterest, Telegram, Bluesky, WhatsApp, Reddit, Link 45deg (Copy link), and Envelope glyphs | MIT. Pinned upstream sources and SHA-256 checksums are retained under `scripts/iconsets/upstream`; the distributed license is `assets/iconsets/licenses/bootstrap-icons-MIT.txt`. | **Cleared and reproducibly generated** |
| `tabler-outline` SVG set | [Tabler Icons v3.46.0](https://github.com/tabler/tabler-icons/tree/v3.46.0/icons/outline), using the matching eight brand glyphs, Link (Copy link), and Mail | MIT. Pinned upstream sources and SHA-256 checksums are retained under `scripts/iconsets/upstream`; the distributed license is `assets/iconsets/licenses/tabler-icons-MIT.txt`. | **Cleared and reproducibly generated** |
| All `whatsapp.svg`, `reddit.svg`, and `copy.svg` tiles in the Default, Flat, Long Shadows, and Prajin packs | Pinned [Bootstrap Icons v1.13.1](https://github.com/twbs/icons/tree/v1.13.1/icons) `whatsapp.svg`, `reddit.svg`, and `link-45deg.svg` glyphs, placed on each pack's existing Telegram/Bluesky tile wrapper by `scripts/generate-legacy-network-assets.js` | MIT. Pinned sources and SHA-256 checksums are retained under `scripts/iconsets/upstream`; each file carries an embedded attribution comment. | **Reproducibly generated; trademark review still required** |
| Historical X artwork in Default, Flat, Long Shadows, and Prajin PNG packs | Pinned [Bootstrap Icons v1.13.1 `twitter-x.svg`](https://github.com/twbs/icons/tree/v1.13.1/icons) glyph, adapted to each pack's existing background/shape and rendered by `scripts/generate-legacy-x-assets.js` | MIT. The source file and both accepted SHA-256 forms are already retained under `scripts/iconsets/upstream`; generated files keep the historical `twitter`/`Twitter` filenames and URLs. | **Reproducibly generated; trademark review still required** |
| Flat brand PNGs | Historical credit: Hakan Ertan / Tonicons; visual comparison identifies a probable relationship to [Flat Social Media Icons](https://www.softicons.com/social-media-icons/flat-social-media-icons-by-hakan-ertan) | **Maintainer attestation, 2026-08-12:** the pack is used with authorization from its rights holder. Downloaded public candidates are visually related but not byte-identical; no written authorization or license instrument is archived in this repository. | **Authorization attested; archival evidence incomplete** |
| Long Shadows brand PNGs | Historical credit: Hakan Ertan / Tonicons; visual comparison identifies a probable relationship to [Round Shadow](https://www.softicons.com/social-media-icons/round-shadow-social-icons-by-hakan-ertan) and [Square Shadow](https://www.softicons.com/social-media-icons/square-shadow-social-icons-by-hakan-ertan) | **Maintainer attestation, 2026-08-12:** the pack is used with authorization from its rights holder. Downloaded public candidates are visually related but not byte-identical; no written authorization or license instrument is archived in this repository. | **Authorization attested; archival evidence incomplete** |
| Prajin brand PNGs | Historical credit: Prajin; visual comparison identifies a probable relationship to Prajin’s ShareIcon [Social Media pack](https://www.shareicon.net/author/prajin) | **Maintainer attestation, 2026-08-12:** the pack is used with authorization from its rights holder. Downloaded public candidates are visually related but not byte-identical; no written authorization or license instrument is archived in this repository. | **Authorization attested; archival evidence incomplete** |
| Default pack PNGs, utility icons, previews, and style sheets | Inherited from release 2.2.6 | No verifiable upstream files, version identifiers, or license grant are recorded. The release owner explicitly accepted retaining this compatibility pack without further provenance work on 2026-08-12. | **Accepted compatibility exception; no independent clearance claim** |

The compatibility test suite validates every manifest asset, checks that PNG
metadata is valid and bounded, and checks that SVG files are well-formed,
locally referenced, and free of active-content constructs. Historical X PNGs
and their preview patches can be regenerated and checked with
`pnpm run icons:legacy-x:build` and `pnpm run icons:legacy-x:check`.
The historical-pack WhatsApp, Reddit, and Copy link SVG tiles can be
regenerated and checked with `pnpm run icons:legacy-networks:build` and
`pnpm run icons:legacy-networks:check`.
The added Prajin square mail tile is a local geometric adaptation of the
existing Prajin circle mail artwork; it does not fetch or embed a third-party
asset and remains covered by the historical pack's authorization attestation.
`pnpm run icons:check` separately verifies that every generated SVG and
stylesheet matches its pinned source input.

The maintainer attestation above records the maintainer's representation of
authorization; it is not a copy of written permission and does not independently
verify its scope, including modification, redistribution, sublicensing, or GPL
compatibility. Preserve or obtain that evidence before treating these packs as
independently cleared. The Default pack is retained under the release owner's
explicit compatibility exception; that decision removes provenance as a
project release gate but does not create source, licence, or redistribution
evidence. Probable historical attribution is not release clearance and is
therefore not listed as a cleared asset in `THIRD-PARTY-NOTICES.txt`.
Copyright clearance for the generated sets does not grant trademark rights in
the represented platform names or logos; downstream use must still follow the
relevant platform brand guidelines.

Native share icons use pinned Bootstrap Icons v1.13.1 `share-fill.svg` and Tabler Icons v3.46.0 `share.svg` (MIT), retained under `scripts/iconsets/upstream/` with checksums verified by the generators. Historical-pack native tiles use the existing wrappers and the pinned Bootstrap glyph.

Threads and Mastodon icons (added in 3.6.0) use pinned Bootstrap Icons v1.13.1 (`threads.svg`, `mastodon.svg`) and Tabler Icons v3.46.0 (`brand-threads.svg`, `brand-mastodon.svg`), MIT licensed, retained under `scripts/iconsets/upstream/` with SHA-256 checksums verified by `scripts/generate-iconsets.js` and `scripts/generate-legacy-network-assets.js`.

LINE and Microsoft Teams icons (added in 3.7.0) use pinned Bootstrap Icons v1.13.1 (`line.svg`, `microsoft-teams.svg`) and Tabler Icons v3.46.0 (`brand-line.svg`, `brand-teams.svg`), MIT licensed, retained under `scripts/iconsets/upstream/` with SHA-256 checksums verified by the same two generators.

Instagram, YouTube, TikTok, GitHub and RSS icons (added in 4.0.0) use pinned Bootstrap Icons v1.13.1 (`instagram.svg`, `youtube.svg`, `tiktok.svg`, `github.svg`, `rss.svg`) and Tabler Icons v3.46.0 (`brand-instagram.svg`, `brand-youtube.svg`, `brand-tiktok.svg`, `brand-github.svg`, `rss.svg`), MIT licensed, retained under `scripts/iconsets/upstream/` with SHA-256 checksums verified by the same two generators. The Bootstrap RSS glyph has a square frame of its own. `scripts/iconsets/rss-waves.js` leaves the frame out and scales the waves to the tile.

Tumblr, Flipboard, Hacker News and XING icons (added in 4.1.0) use pinned Simple Icons 16.42.0 (`tumblr.svg`, `flipboard.svg`, `ycombinator.svg`, `xing.svg`), released under CC0 1.0, because Bootstrap Icons v1.13.1 has none of these four. The Tabler Outline set uses Tabler Icons v3.46.0 (`brand-tumblr.svg`, `brand-flipboard.svg`, `brand-ycombinator.svg`, `brand-xing.svg`), MIT licensed. All are retained under `scripts/iconsets/upstream/` with SHA-256 checksums verified by the same two generators. `scripts/iconsets/simple-glyphs.js` scales the Simple Icons glyphs from their 24x24 grid to the tile. The files of Flipboard and Y Combinator are a full square with the letter cut out. The tiles are squares or circles already, so they use only the letter.

Print and Text message icons (added in 4.1.0) use pinned Bootstrap Icons v1.13.1 (`printer-fill.svg`, `chat-left-dots-fill.svg`) and Tabler Icons v3.46.0 (`printer.svg`, `message-dots.svg`), MIT licensed, retained under `scripts/iconsets/upstream/` with SHA-256 checksums verified by the same two generators.

Facebook, X, LinkedIn, Pinterest and email SVG icons in the Default, Flat, Long Shadows and Prajin sets (added in 4.1.1) use pinned Bootstrap Icons v1.13.1 (`facebook.svg`, `twitter-x.svg`, `linkedin.svg`, `pinterest.svg`, `envelope.svg`), MIT licensed, retained under `scripts/iconsets/upstream/` with SHA-256 checksums verified by `scripts/generate-legacy-network-assets.js`. They stand beside the historical PNG files. Only buttons in the site's own color or in white use them. The same script now also writes the Telegram and Bluesky tiles, with the glyphs they had before.
