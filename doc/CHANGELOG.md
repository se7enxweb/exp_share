# Changelog

All notable changes to exp_share. The format follows the commit prefixes `Added:`, `Updated:`, `Removed:`,
`Renamed:`. Versions follow [Semantic Versioning](https://semver.org/) ([LIFECYCLE](LIFECYCLE.md)).

## 1.0.0 (2026-12-14)

- Added: the Share button (`design:exp_share/button.tpl`) and its sidebar box (`design:menubox/exp_share.tpl`),
  32 px high, icon and word or icon only, themed through `--exp-share-btn-*`.
- Added: the loader `exp_share_loader.js` (about 1.4 KB gzip), the only script on a page: preloads the pop-up on the
  first hover, focus or touch of the button and opens it on the click; `window.expShare.open()` and
  `window.expShare.copyLink()` for keyboard shortcuts.
- Added: the pop-up, loaded on demand: a modal dialog (a bottom sheet on phones) with 21 actions, recently used
  first, a search field, arrow-key navigation, a focus trap, check-mark and toast feedback, light and dark
  defaults through `light-dark()`, right-to-left, reduced motion and forced colours.
- Added: actions copy link, copy title and link, copy as Markdown, copy citation, copy for Slack, native share,
  email, X, Mastodon (server asked once, remembered), Bluesky, LinkedIn, Facebook, Reddit, Hacker News, Telegram,
  WhatsApp, QR code (own encoder, loaded only when opened), print or PDF, book, GitHub Gist (copy and open, no
  token), pastebin.
- Added: the pastebin endpoint `exp_share/paste` with `exp_share/token`: POST only, same-origin only, form token,
  budgets per visitor and per site, size cap, anonymous fetch of the page's public text; services bpa.st (pinnwand)
  and dpaste.com, each checked on 2026-12-14.
- Added: `rules/exp-share.rules` for request-shield (allow POST, JSON views, no browser check, five pastes an hour
  per visitor).
- Added: `exp_share.ini` with every setting documented; translations for 44 languages (machine translated, to be
  reviewed).
- Added: documentation (README and doc/), tests without kernel (`tests/run.php`), a QR round trip test, CI on PHP
  7.4 to 8.5 with the next PHP ahead.
