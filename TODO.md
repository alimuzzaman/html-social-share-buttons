# Deferred features

These items are intentionally outside the next release scope. They need their
own compatibility, privacy, and runtime evidence before implementation.

## Planned 3.5.0 (Shipped; hardened in 3.5.1)

- [x] Complete and validate optional Native share plus PHP runtime coverage; see [the implementation plan](docs/reviews/2026-11-11-release-3.5.0-plan.md).

## URL and sharing behavior

- [ ] Add a broader user-facing URL mode (`permalink`, `current request`, or
      `custom`) after the opt-in browser URL mode is proven across shortcodes,
      blocks, widgets, builders, AJAX, and legacy calls.
- [x] Add an explicit query-parameter policy for functional arguments versus
      tracking arguments. By default a shared address keeps all of them. With a
      campaign name, the `utm_*` tags and the click IDs of ads leave the address, and
      the tags of the button take their place (3.9.3).
- [x] Add Copy Link with a real link fallback, Clipboard API enhancement,
      keyboard support, and screen-reader status feedback (3.4.0).
- [x] Validate native Web Share and its deterministic Copy link/direct-link fallback for 3.5.0.

## Network coverage

- [x] Add modern networks after the URL contract is stable
      (3.4.0 added WhatsApp and Reddit; 3.6.0 added Threads and Mastodon; 3.7.0
      added LINE and Microsoft Teams; 4.1.0 added Tumblr, Flipboard, Hacker News,
      XING, a Text message and a Print button).
- [x] Define Mastodon behavior before implementation: uses Mastodon's official
      zero-tracking client-side router (`share.joinmastodon.org`) by default,
      with full per-network template override support in Settings (3.6.0).
- [x] Complete the full network addition matrix: templates, query encoding,
      icons, legacy identifiers, defaults, labels, translations, builders,
      docs, and archive tests.

## Optional integrations

- [ ] Design an opt-in, cached share-count module with strict timeouts and no
      render-blocking requests.
- [ ] Consider link shortening only with verified TLS, scoped credentials, and
      an explicit privacy contract.
- [ ] Consider provider/hosted SDK adapters only as opt-in integrations with
      consent, domains, loading behavior, and a local fallback documented.
- [ ] Do not add click analytics or telemetry to the default share output.

## Evidence needed before deferred work

- [ ] WordPress runtime matrix for singular, loop, archive, search, front-page,
      AJAX, and custom URL contexts.
- [ ] Browser checks for Unicode, ampersands, fragments, existing query strings,
      already-encoded values, keyboard use, and no-JS behavior.
- [ ] Network-request capture proving default output has no unexpected SDK,
      count, analytics, cookie, or remote-asset request.

Research basis: [`research/wporg-share-plugins-2026-09-20/findings.md`](research/wporg-share-plugins-2026-09-20/findings.md), [`reviews/set-a.md`](research/wporg-share-plugins-2026-09-20/reviews/set-a.md), and [`reviews/set-b.md`](research/wporg-share-plugins-2026-09-20/reviews/set-b.md).
