# Long-term compatibility

A share widget depends on things nobody here controls: browser APIs, social networks and free pastebin services.
This document says how exp_share is built to survive their changes, and what maintainers do when one happens.

## Principles

1. **Every action degrades on its own.** No action depends on another; a missing browser feature hides one tile or
   uses a fallback, never breaks the pop-up.
2. **External services are configuration, not code paths.** Networks are one line each; pastebins are INI groups
   with a type. Retiring one never changes a setting's meaning.
3. **Unknown ids are ignored.** A site's `Actions[]` or `Services[]` that still names something retired keeps
   working; the entry simply does nothing.
4. **No third-party code.** Nothing from a network is ever loaded, so a network changing its scripts cannot break,
   slow or track a site.

## Browser APIs

| API | Used for | Fallback when missing |
|---|---|---|
| `<dialog>` + `showModal()` | The modal | Required (all browsers since 2022); a browser without it cannot open the pop-up. A future replacement would be adopted in a minor release |
| ES modules, `<script type="module">` | Loading the pop-up | Required (all browsers since 2018) |
| Async Clipboard API | Copy actions | Hidden text area + `execCommand('copy')`; then a "Copy failed" message with the text selectable |
| `navigator.share` | `native` | The tile is not shown |
| Popover API | The toast above the modal | A class shows it in place |
| `light-dark()`, `@starting-style`, container queries, `:has()`, `color-scheme` | Default colours, entry animation, compact grid, selected service | Light colours, no animation, the normal grid, no highlight |
| `visualViewport`, adopted stylesheets | Pinning the bottom sheet on wide pages | `100%` sizes |
| `localStorage` | Recent actions, Mastodon server | Not remembered |

`document.execCommand('copy')` is deprecated but still everywhere; when browsers remove it the fallback becomes
"select the text", which already exists. Revisit this table every year.

## Social networks

Networks rename themselves, change share addresses, require logins, or close. Policy:

| Event | Response | Release |
|---|---|---|
| Share address changes, old one redirects | Update the address | Next patch or minor |
| Share address stops working | Update it if a public replacement exists, otherwise retire the action | Patch |
| Network renamed | Update label and icon; the action id stays | Minor |
| Network closes or stops accepting shares from the web | Retire the action (its id is ignored from then on) | Patch |
| A new network becomes widely used and has a public share address without scripts | Add an action, not enabled by default for one minor release if its future is unclear | Minor |

A site that cannot wait for a release removes the action from its `Actions[]`.

## Pastebins

Anonymous pastebins are run by volunteers and close or lock down regularly (on 2026-12-14 three of five candidates
were unusable). Policy:

- Ship only services checked within the last quarter; list the result in [ACTIONS](ACTIONS.md#the-services-shipped-checked-on-2026-12-14).
- Two or more services by default, of different operators, so one closing leaves a choice.
- A service that fails the quarterly check is removed from the default `Services[]` in the next patch release; its
  group may stay for sites that list it on purpose.
- New services must offer an anonymous HTTPS API, expiry, and ideally deletion; types are added in minor releases.
- If no anonymous service is left, the action hides itself (no services) and the docs say so.

## The quarterly check

1. For each network action, open its share address with a test page and confirm the network's composer shows the
   title and address.
2. For each pastebin: publish a harmless text through `exp_share/paste` on a test site, read it back, remove it where
   the service allows.
3. Update [ACTIONS](ACTIONS.md) with the date and result; open issues for anything that changed.

## Kernel and PHP

The PHP code avoids deprecated functions (for example `curl_close()`, deprecated in PHP 8.5, is not used) and is
linted and tested on every supported PHP and on the next one in CI. Kernel calls are limited to long-standing APIs
(see [LIFECYCLE](LIFECYCLE.md#support-matrix)).

## Icons and brand marks

Icons come from Bootstrap Icons and Simple Icons. When a brand changes its mark, update the icon set in a minor
release; old marks are not kept. Icons are monochrome by default and take a brand colour only on hover and focus,
which keeps the pop-up calm and limits the work when a brand changes colour.
