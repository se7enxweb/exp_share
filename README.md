# Exponential Share (exp_share)

One quiet **Share** button for any Exponential site. A click opens a grid of every way to pass the page on:
copy the link, the title, a Markdown link or a citation, the phone's own share sheet, email, the social networks,
a QR code, print, a GitHub Gist or an anonymous pastebin. The page itself carries only the button and a loader of
about 1 KB; everything else arrives when a visitor reaches for the button, so page speed stays where it was.

![The Share pop-up, light and dark](doc/images/popup-light-dark.png)

| | |
|---|---|
| Package | `se7enxweb/exp_share` on [Packagist](https://packagist.org/packages/se7enxweb/exp_share) |
| Extension folder | `extension/exp_share` |
| License | GNU General Public License v2.0 or any later version |
| PHP | 7.4, 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 (8.6 checked ahead in CI) |
| Exponential | 6.x (and every kernel with ezjscore, `eZINI`, `eZURI::transformURI` and `ezpI18n`) |
| Browsers | Current Chrome, Edge, Firefox and Safari, desktop and mobile; newer CSS is used as an enhancement only |
| Translations | 44 languages, machine translated, open for review |

## Contents

- [Why](#why)
- [Quick start](#quick-start)
- [What the visitor gets](#what-the-visitor-gets)
- [Every action](#every-action)
- [Configuration](#configuration)
- [Theming](#theming)
- [Privacy](#privacy)
- [Performance](#performance)
- [Accessibility](#accessibility)
- [Security](#security)
- [Life cycle and support](#life-cycle-and-support)
- [FAQ](#faq)
- [Documentation](#documentation)

## Why

Share widgets usually cost more than they give: tracking scripts from every network, a row of brightly coloured
buttons on every page, render-blocking styles, layout shift when the counters arrive. exp_share takes the opposite
road:

- **Minimal on the page.** One small button of fixed size. No icons sprite, no counters, no third-party script.
- **Powerful in the pop-up.** Twenty-one actions, recently used ones first, a search field, keyboard navigation,
  a bottom sheet on phones, light and dark, right-to-left.
- **Private by construction.** Nothing is sent to any other site until the visitor picks that site. Network links
  are plain addresses of the networks' public share pages.
- **Fast.** The pop-up's script, styles, icons and strings load on demand: prefetched on the first hover, focus or
  touch of the button, run on the click. The QR encoder loads only when the QR action is opened.

## Quick start

```bash
composer require se7enxweb/exp_share
```

Activate it (`settings/override/site.ini.append.php`):

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_share
```

Put the button where you want it, in any template:

```smarty
{include uri='design:exp_share/button.tpl'}
```

or, in a sidebar made of "menubox" boxes, the box variant:

```smarty
{include uri='design:menubox/exp_share.tpl'}
```

Regenerate the autoloads and clear the caches:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini
php bin/php/ezcache.php --clear-tag=template
```

That is all for a design that loads `[StylesheetSettings] CSSFileList[]` and `[JavaScriptSettings]
JavaScriptList[]`: exp_share adds its button styles and loader to both lists. A design with lists of its own names
adds the two files there (see [INSTALL](doc/INSTALL.md#designs-with-their-own-file-lists)). The full walk-through,
with the request-shield rule and a check list, is [doc/INSTALL.md](doc/INSTALL.md).

## What the visitor gets

![The button in a sidebar, the pop-up on a phone](doc/images/button-and-sheet.png)

- **The button**: an icon and the word "Share" (or the icon alone), 32 px high, in your design's colours.
- **The pop-up**: a modal dialog with a grid of actions. On screens narrower than 36 rem it is a bottom sheet.
- **Recently used first**: the four actions a visitor used last move to the front (kept in their browser only).
- **Search**: with ten or more actions a search field filters the grid as one types; Enter runs the first match.
- **Feedback**: a copy action turns its icon into a check mark and shows a short "Copied" toast.
- **Sub-panels**: Mastodon (the visitor's own server, remembered), the QR code, the GitHub Gist hint and the
  pastebin confirmation open inside the dialog, with a Back button.
- **Keyboard**: Tab and Shift+Tab stay inside, the arrow keys move through the grid (mirrored in right-to-left),
  Home and End jump, Esc goes back from a panel and closes the dialog, focus returns to the button.

## Every action

| Action id | What it does | Leaves the site? |
|---|---|---|
| `copy_link` | Copies the page's address (its canonical address when it has one) | No |
| `copy_title_link` | Copies the title and the address, one per line | No |
| `copy_markdown` | Copies `[Title](address)` | No |
| `copy_citation` | Copies `Title. Site. address (retrieved YYYY-MM-DD).` | No |
| `copy_slack` | Copies `*Title*` and the address, the way Slack formats a shared link | No |
| `native` | Opens the device's own share sheet (shown only where the browser offers one) | The visitor chooses |
| `email` | Opens the mail program with subject and body filled in (`mailto:`) | No request is made |
| `x` `bluesky` `linkedin` `facebook` `reddit` `hackernews` `telegram` `whatsapp` | Open the network's public share page in a new tab, title and address filled in | Only when clicked |
| `mastodon` | Asks for the visitor's Mastodon server once (remembered), then opens its share page | Only when sent |
| `qr` | Draws a QR code of the address in the page (the encoder is part of exp_share) | No |
| `print` | Opens the page's print layout (`/layout/set/print/...`), from which the browser saves a PDF | No |
| `book` | A link to a book or collection page of the site (hidden until configured) | No |
| `gist` | Copies the page as Markdown and opens gist.github.com to paste it; no token is asked for or stored | Only when opened |
| `pastebin` | After an explicit confirmation, publishes the page's public text on an anonymous pastebin and copies the paste's address | Yes, after confirmation |

How each one works, what it sends and how to add, replace or drop one: [doc/ACTIONS.md](doc/ACTIONS.md).

## Configuration

Everything lives in `exp_share.ini`. Override it in `settings/override/exp_share.ini.append.php` or per
siteaccess. The most used settings:

```ini
[ShareSettings]
# the actions and their order (recently used ones move to the front for each visitor)
Actions[]
Actions[]=copy_link
Actions[]=native
Actions[]=x
Actions[]=mastodon
Actions[]=qr
MastodonDefaultInstance=mastodon.social
BookURL=/books/our-handbook
BookLabel=Handbook

[PastebinSettings]
Enabled=true
Services[]
Services[]=bpa_st
RateLimitPerHour=5
```

Every setting, its default, its effect and an example: [doc/CONFIGURATION.md](doc/CONFIGURATION.md).

## Theming

The pop-up uses custom properties with sensible defaults that follow the page's `color-scheme`. Map them to your
design's tokens in your own stylesheet and both themes follow:

```css
:root {
    --exp-share-bg: var(--my-surface);
    --exp-share-fg: var(--my-text);
    --exp-share-accent: var(--my-link);
    --exp-share-radius: var(--my-radius);
}
```

The button and the box are templates you can override like any other. Every token and recipe:
[doc/THEMING.md](doc/THEMING.md).

## Privacy

- No request to any other site happens on page load, on hover, or on any copy action.
- Network actions are ordinary links to the networks' public share pages, opened with `noopener noreferrer`.
- "Recently used" and the Mastodon server are kept in the visitor's own browser (`localStorage`), never sent.
- The pastebin action shows exactly what will become public, and where, before anything is sent. The server then
  fetches the page **as an anonymous visitor, without any cookie**, so nothing private can ever reach the pastebin.

Details for your privacy statement: [doc/PRIVACY.md](doc/PRIVACY.md).

## Performance

Measured with Lighthouse 12 (mobile, simulated throttling) on eZpedia, without and with exp_share, on 2026-12-14:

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

What loads when, and how to keep it that way: [doc/PERFORMANCE.md](doc/PERFORMANCE.md).

## Accessibility

A native modal `<dialog>` with a label, a focus trap, Esc, focus return, arrow-key grid navigation, visible focus
rings, `prefers-reduced-motion`, `forced-colors`, right-to-left mirroring, live-region announcements for "Copied"
and the pastebin status, and touch targets of at least 44 px on phones. See
[doc/ACCESSIBILITY.md](doc/ACCESSIBILITY.md).

## Security

The pastebin endpoint is POST only, same-origin only (Origin, `Sec-Fetch-Site` and a custom header), protected by
a form token without sessions, rate-limited per visitor and per site (or by a request-shield budget), size-capped,
and it publishes only what an anonymous visitor can read. Report a vulnerability as described in
[SECURITY.md](SECURITY.md); the design is in [doc/SECURITY.md](doc/SECURITY.md).

## Life cycle and support

exp_share follows semantic versioning; settings names, action ids, template names and CSS custom properties are a
public interface that changes only in a major version, after a deprecation period. Social networks and pastebins
come and go; the extension is built so that one can be dropped or added in a minor release without breaking any
site. Read [doc/LIFECYCLE.md](doc/LIFECYCLE.md) for the version and support policy and
[doc/COMPATIBILITY.md](doc/COMPATIBILITY.md) for the long-term plan for browser APIs, networks and pastebins.

## FAQ

**Does it track visitors?** No. It has no analytics, no counters and no third-party code.

**Can I show the icon only?** Yes: `{include uri='design:exp_share/button.tpl' label=false()}`.

**Can a network be removed?** Yes, leave it out of `Actions[]`. Nothing else changes.

**Will it slow my pages down?** The page gets a fixed-size button, a few lines of CSS and a loader of about 1 KB.
See the numbers above.

More: [doc/FAQ.md](doc/FAQ.md).

## Documentation

| Document | For |
|---|---|
| [INSTALL](doc/INSTALL.md) | Installing, activating, placing the button, checking the result |
| [CONFIGURATION](doc/CONFIGURATION.md) | Every setting with its default and an example |
| [ACTIONS](doc/ACTIONS.md) | Each action: how it works, what it sends, how to add, replace or drop one |
| [THEMING](doc/THEMING.md) | Tokens, template overrides, examples |
| [PRIVACY](doc/PRIVACY.md) | What is sent where, and when |
| [PERFORMANCE](doc/PERFORMANCE.md) | What loads when; the Lighthouse numbers |
| [ACCESSIBILITY](doc/ACCESSIBILITY.md) | Keyboard, screen readers, motion, contrast |
| [SECURITY](doc/SECURITY.md) | The pastebin endpoint, token, budgets, request-shield rule |
| [INTERNALS](doc/INTERNALS.md) | Loader, on-demand modules, endpoint flow, files |
| [TROUBLESHOOTING](doc/TROUBLESHOOTING.md) | Symptoms and fixes |
| [UPGRADING](doc/UPGRADING.md) | Moving between versions |
| [LIFECYCLE](doc/LIFECYCLE.md) | Versioning, releases, deprecation, support matrix, end of life |
| [COMPATIBILITY](doc/COMPATIBILITY.md) | Browser APIs, networks and pastebins over the years |
| [TESTING](doc/TESTING.md) | Tests, CI and their upkeep |
| [FORKING](doc/FORKING.md) | Forking, vendoring, patching |
| [GLOSSARY](doc/GLOSSARY.md) | Terms used in these documents |
| [FAQ](doc/FAQ.md) | Questions that come up |
| [CHANGELOG](doc/CHANGELOG.md) | What changed in each version |
| [CONTRIBUTING](CONTRIBUTING.md), [MAINTAINERS](MAINTAINERS.md), [SECURITY](SECURITY.md) | Working on the project |

## Credits

Icons: [Bootstrap Icons](https://icons.getbootstrap.com/) (MIT) and, for Hacker News,
[Simple Icons](https://simpleicons.org/) (CC0). The QR code encoder is exp_share's own. Brand names belong to
their owners; exp_share links to their public share pages and is not endorsed by them.
