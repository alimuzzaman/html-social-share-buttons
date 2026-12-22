# WordPress.org share-plugin research

Snapshot date: 2026-09-20 (Asia/Dhaka)

This directory records a review of ten plugins downloaded from the WordPress.org plugin API
and the corresponding `downloads.wordpress.org` ZIP endpoint. Each archive was
unpacked under `plugins/<slug>/<slug>/`; the API response used to select the
version is under `metadata/<slug>.json`. `manifest.tsv` records the selected
versions, source URLs, install counts, and the corresponding archive hash.

The unpacked plugins and ZIP files were removed from the tree in December 2026
to keep checkouts small. To read the exact sources the findings cite, use
`git show c7d0e0b:research/wporg-share-plugins-2026-09-20/plugins/<slug>/...`.

## Selection

The set is a source-level comparison of widely installed or strategically
relevant share-button implementations, including server-rendered, block,
scriptless, native Web Share, and hosted-service approaches:

`add-to-any`, `sassy-social-share`, `simple-share-buttons-adder`, `social-pug`,
`kiwi-social-share`, `social-sharing-block`, `scriptless-social-sharing`,
`super-web-share`, `sharethis-share-buttons`, and `simple-social-buttons`.

The list is not a claim that these are the only or objectively best plugins.
It is a reproducible comparison sample. Source findings are static observations
of these downloaded versions; endpoint behavior, remote service policy, and
WordPress.org metadata can change after this snapshot.

## Review outputs

- `reviews/set-a.md`: AddToAny, Sassy Social Share, Simple Share Buttons Adder,
  Hubbub Lite/Social Pug, and Kiwi Social Share.
- `reviews/set-b.md`: Social Sharing Block, Scriptless Social Sharing, Super Web
  Share, ShareThis Share Buttons, and Simple Social Media Share Buttons.
- `findings.md`: consolidated competitor findings and review of the proposed
  next-release plan against the current html-social-share-buttons source.
