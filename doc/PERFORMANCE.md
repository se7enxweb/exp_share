# Performance

exp_share is built so that a page with the Share button is as fast as the same page without it. This page explains
what loads when, gives the measurements, and lists what to keep in mind when changing the extension.

## What loads when

| Moment | What | Size (gzip) |
|---|---|---|
| Page load | The button's HTML (about 900 bytes, inline SVG icon) | in the page |
| Page load | `exp_share_button.css`, inside your design's packed stylesheet | about 0.6 KB |
| Page load | `exp_share_loader.js`, inside your design's packed script | about 1.4 KB |
| First hover, focus or touch of the button | `<link rel=modulepreload>` of `exp_share.js`, `<link rel=preload>` of `exp_share.css`, `fetch(exp_share/config)` | 7.9 + 3.7 + about 0.9 KB |
| Click | `exp_share.js` runs, imports `exp_share_icons.js`; the stylesheet is applied | + 5.4 KB |
| QR action opened | `exp_share_qr.js` | 3.0 KB |
| Pastebin action confirmed | `exp_share/token`, `exp_share/paste` | JSON |

The button has a fixed height (2 rem), so it never shifts the layout. The loader only attaches three passive event
listeners; it runs no code on load beyond that, so it adds no long task. No request goes to another host.

## Measurements

Lighthouse 12, mobile form factor, simulated throttling, on eZpedia (`/en/ez/main_page` and the article
`/en/exp/webhooks`), 2026-12-14. The rows "analytics blocked" repeat the measurement with the site's Google Analytics
blocked in both states, which removes the largest source of noise:

| Page | exp_share | Performance | LCP | TBT | CLS | Bytes |
|---|---|---|---|---|---|---|
| Main page | without | 91 | 1582 ms | 358 ms | 0 | 254 399 |
| Main page | with | 86 | 1621 ms | 513 ms | 0 | 254 592 |
| Article | without | 92 | 2629 ms | 0 ms | 0 | 62 190 |
| Article | with | 94 | 2406 ms | 62 ms | 0 | 63 524 |
| Main page, analytics blocked | without | 80 | 1683 ms | 762 ms | 0 | 68 653 |
| Main page, analytics blocked | with | 82 | 1661 ms | 555 ms | 0 | 68 601 |
| Article, analytics blocked | without | 88 | 1328 ms | 72 ms | 0 | 61 186 |
| Article, analytics blocked | with | 96 | 1299 ms | 228 ms | 0 | 61 149 |

Each row is the median of three runs; "without" and "with" were measured in alternating rounds on the same server
within the same half hour (the button hidden and its CSS and loader taken out of the lists for "without"), from a
second machine, so both states share the same load. LCP and CLS are unchanged; the page grows by at most 1.4 KB.
TBT and the score move in both directions between identical runs: the long tasks are the page's analytics and HTML
parsing, while the packed script that holds the loader spends the same 50 to 90 ms with and without it.

Bytes are Lighthouse's "total byte weight" for the page load. A first, sequential before/after on the busy web
server itself (load 20, caches cold right after the deploy) showed LCP 1.3 s before and 2.6 to 3.0 s after; the
alternating measurement above shows that difference came from the host and the cold caches, not from exp_share. Measure
alternating rounds from a machine that is not serving the site, as described below.

## Keeping it fast

- Never add `exp_share.css`, `exp_share.js`, `exp_share_icons.js` or `exp_share_qr.js` to a design's file lists.
- Keep the button outside of render-blocking custom fonts or images; it has no dependency on them.
- `ConfigMaxAge` lets browsers keep the configuration; raise it on a busy site.
- If your packer names bundles after their file list rather than their content, purge the bundle addresses at
  your CDN after an update (see [INSTALL](INSTALL.md#6-autoloads-and-caches)).
- A change to the loader must keep it free of work on load: only event listeners, no DOM queries beyond what an
  event needs. Its size budget is 1.5 KB gzip; the CI prints the sizes ([TESTING](TESTING.md)).

## How to measure your own site

```bash
npx lighthouse@12 https://example.org/ --only-categories=performance --form-factor=mobile \
  --throttling-method=simulate --output=json --output-path=before-1.json
```

Run alternating rounds (without, with, without, with ...) at least three times each, from a machine that does not
serve the site, and compare the medians of Performance, LCP, TBT, CLS and total bytes.
