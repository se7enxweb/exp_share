# Internals

How the parts fit together, for maintainers and for anyone debugging a site.

## Files

```
classes/expshare.php           settings, actions, configuration, token, same-origin check, budgets, JSON answers
classes/expsharepage.php       fetches a page of the site anonymously and turns its main text into Markdown
classes/expsharepastebin.php   posts to a pastebin (types pinnwand, dpaste_com, raw)
modules/exp_share/             module.php and the views config.php, token.php, paste.php
design/standard/templates/exp_share/button.tpl     the button
design/standard/templates/menubox/exp_share.tpl    the sidebar box
design/standard/stylesheets/exp_share_button.css   the button (in the page's bundle)
design/standard/stylesheets/exp_share.css          the pop-up (on demand)
design/standard/javascript/exp_share_loader.js     the loader (in the page's bundle)
design/standard/javascript/exp_share.js            the pop-up, an ES module (on demand)
design/standard/javascript/exp_share_icons.js      icon paths, an ES module (imported by the pop-up)
design/standard/javascript/exp_share_qr.js         the QR encoder, an ES module (imported when QR opens)
settings/                      exp_share.ini, module.ini, design.ini, site.ini (policy omit, translations)
translations/<locale>/         44 catalogues, context extension/exp_share
rules/exp-share.rules          request-shield rules for the endpoint
tests/run.php                  tests without kernel or database
tests/js/qr-roundtrip.mjs      QR encoder against the jsQR decoder
```

## The button

`button.tpl` prints a `<button data-exp-share="<config URL>" data-exp-share-js="<module URL>"
data-exp-share-css="<stylesheet URL>">`. The URLs come from `ezurl` (siteaccess-aware) and `ezdesign` (the design
fallback finds the files, and a site may override them in its own design). Nothing on the button depends on the
page, so it is cache-block safe.

## The loader

`exp_share_loader.js` (classic script, ES5 syntax so it can live in any packed bundle):

1. Listens to `click`, and passively to `pointerover`, `focusin` and `touchstart`, on the document.
2. On the first intent on a `[data-exp-share]` element ("hint"): appends `<link rel="modulepreload">` for the
   module, `<link rel="preload" as="style">` for the stylesheet, and starts `fetch(config)`.
3. On a click ("load"): appends the stylesheet and a `<script type="module">` for `exp_share.js`, waits for the
   module to call `window.expShareReady(api)`, for the configuration and for the stylesheet, calls `api.init(config)`
   once, then `api.open(button)`. A failure resets the state so the next click retries.
4. Exposes `window.expShare.open()` and `window.expShare.copyLink()` (copies the canonical address inside the
   user's gesture, then loads the pop-up only to show the toast). Keyboard shortcut scripts call these.

A module script is used rather than `import()` so the loader stays valid in old parsers and packers.

## The pop-up module

`exp_share.js` builds one `<dialog class="exp-share-dialog">` on first use and re-renders its content per view:

- `grid()`: the header, the search row (when there are `searchFrom` actions or more), the grid. Actions come from
  `config.actions`, filtered by what the browser can do (`navigator.share`), ordered with the visitor's recent ones
  first (`localStorage`).
- `panel()`: a header with Back, and the panel's content (Mastodon form, QR, gist hint, pastebin confirmation).
- `onKey()`: focus trap, arrow keys, and Esc kept inside the dialog; the dialog's `cancel` event turns Esc in a
  panel into "back".
- `toast()`: a `popover="manual"` element in the top layer (visible above the modal), with a fallback class.
- `fitViewport()`: on phones a page wider than the screen widens the layout viewport; the sheet is pinned to the
  visual viewport through an adopted stylesheet with `--exp-share-vw/vx/vb/vh` (no `style` attribute).
- `markdown()`: DOM to Markdown for the gist (headings, paragraphs, lists, code, quotes, links, tables).

## The endpoint flow

```
browser                                  server (exp_share)                     pastebin
  |  GET  exp_share/token  (X-Exp-Share)    |                                      |
  |-------------------------------------->  | same origin? -> HMAC token           |
  |  POST exp_share/paste token,path,svc,1  |                                      |
  |-------------------------------------->  | same origin, token, confirm, service,|
  |                                         | path safe, budgets                   |
  |                                         | GET https://<own host><path>         |
  |                                         |   (no cookies, own redirects only)   |
  |                                         | main text -> Markdown, cap MaxBytes  |
  |                                         | POST ------------------------------> |
  |                                         | <------------------------- address   |
  |  <------------- {ok, url, removal}      | log line (service, path, address)    |
```

Errors: `disabled` 403, `method` 405, `origin` 403, `token` 403, `confirm` 400, `service` 400 (unknown) or 502
(the service failed), `path` 400, `rate` 429, `page` 400 (not public or no title).

## Settings flow

`expShare::config()` is the only place that turns INI into what the browser sees; the script reads nothing else.
`expShare::actions()` filters `Actions[]` against `KNOWN_ACTIONS` and drops `book`, `gist` and `pastebin` when they
are not configured.
