# The actions

Each action has an id (used in `[ShareSettings] Actions[]`), a label, an icon, and one of three kinds of behaviour:
**copy** (writes text to the clipboard), **link** (an ordinary `<a>` the visitor follows) or **panel** (opens a
sub-panel inside the dialog). This page says, for each one, what it does, what leaves the visitor's browser and
when, and how to change the set.

Common to all of them:

- **The page's title** is the page's `og:title`, else its first `<h1>`, else the document title.
- **The page's address** is its `<link rel="canonical">` when it has one, else the address in the address bar
  without the `#fragment`.
- **Copying** uses the asynchronous Clipboard API on secure pages; where it is refused, a hidden text area and
  `document.execCommand('copy')` are used. If both fail the visitor sees "Copy failed. Select the text and copy it."
- **Links that leave the site** open in a new tab with `rel="noopener noreferrer"`: the network does not learn which
  page of yours sent the visitor through the `Referer` header (the address is in the share URL, by design).

## Copy actions

| Id | Copies | Example |
|---|---|---|
| `copy_link` | the address | `https://example.org/en/news/launch` |
| `copy_title_link` | title, newline, address | `Our launch`<br>`https://example.org/en/news/launch` |
| `copy_markdown` | a Markdown link (square brackets removed from the title) | `[Our launch](https://example.org/en/news/launch)` |
| `copy_citation` | title, site name, address, the date it was retrieved | `Our launch. Example. https://example.org/en/news/launch (retrieved 2026-12-14).` |
| `copy_slack` | the title in Slack's bold, newline, the address (Slack unfurls it) | `*Our launch*`<br>`https://example.org/en/news/launch` |

The word "retrieved" is translated; the site name comes from `CitationSiteName` or `SiteName`. Nothing leaves the
browser. A copied action turns its icon into a check mark for a moment and shows the "Copied" toast.

## native

Calls `navigator.share({ title, url })`: the operating system's share sheet (phones, tablets, some desktops). The
tile is only shown where the browser has `navigator.share`. What happens next is the visitor's choice in their
own system. If they cancel, nothing happens.

## email

A `mailto:` link with the title as subject and the title and address as body. The visitor's mail program opens; no
request is made by the browser.

## Networks

All are plain links to public share pages; no script of any network is loaded, ever.

| Id | Address (values URL-encoded) |
|---|---|
| `x` | `https://x.com/intent/tweet?text=<title>&url=<address>` |
| `bluesky` | `https://bsky.app/intent/compose?text=<title> <address>` |
| `linkedin` | `https://www.linkedin.com/sharing/share-offsite/?url=<address>` |
| `facebook` | `https://www.facebook.com/sharer/sharer.php?u=<address>` |
| `reddit` | `https://www.reddit.com/submit?url=<address>&title=<title>` |
| `hackernews` | `https://news.ycombinator.com/submitlink?u=<address>&t=<title>` |
| `telegram` | `https://t.me/share/url?url=<address>&text=<title>` |
| `whatsapp` | `https://wa.me/?text=<title> <address>` |

The network learns the shared address and title when the visitor opens the link, and whatever its own cookies tell
it about the visitor; that is the nature of sharing to a network and the reason nothing is loaded before the click.

## mastodon

Mastodon has no single address: each person is on their own server. The tile opens a panel that asks for the
server (proposed: the visitor's last one, else `MastodonDefaultInstance`). The name is checked to be a host name,
remembered in the visitor's browser (`localStorage`, key `exp-share-mastodon`) and used to open
`https://<server>/share?text=<title> <address>`. Nothing is sent before the visitor submits.

## qr

Opens a panel with a QR code of the address, black on white with the standard quiet zone, so any camera reads it in
light and dark themes. The encoder (`exp_share_qr.js`, byte mode, error correction level M, versions 1 to 40) is
exp_share's own and is loaded only when this panel opens. No image service is used.

## print

A link to the page's print layout: `PrintPath` plus the page's path after the siteaccess, for example
`/en/layout/set/print/news/launch`. The kernel renders the page with the print pagelayout; the browser's print
dialog saves it as PDF. If your site has no print layout, remove the action.

## book

A link to `BookURL` (through the siteaccess, like `ezurl`), labelled `BookLabel`. Hidden while `BookURL` is empty.
Use it for a handbook, a collection or a "read offline" page.

## gist

GitHub no longer accepts anonymous gists, and exp_share never asks for or stores a token. The action therefore:

1. turns the page's main text (`ContentSelector`, minus `SkipSelector`) into Markdown in the browser, with the
   title and address on top, and copies it;
2. opens a panel saying so, with a button that opens `https://gist.github.com/` in a new tab;
3. the visitor pastes and creates the gist in their own GitHub account (public or secret is their choice).

If the copy fails, the panel shows the Markdown in a text area to copy by hand. Nothing is sent by exp_share.

## pastebin

Publishes the page's public text on an anonymous pastebin and gives the visitor the paste's address.

1. The panel lists the configured services and says, before anything happens: "The title, address and public text
   of this page will be published on <service>, where anyone can read it. Nothing else is sent."
2. Only "Publish publicly" sends a request: first `GET exp_share/token`, then `POST exp_share/paste` with the
   token, the page's **path**, the service id and `confirm=1`.
3. The server fetches that path of its own host **as an anonymous visitor, without any cookie** (following the
   site's own redirects, with a cookie store of that fetch only), takes the main text (`ContentXPath[]` minus
   `SkipXPath[]`), turns it into Markdown, caps it at `MaxBytes` and posts it.
4. The answer shows the paste's address (copied to the clipboard when the browser allows it) and, where the service
   gives one, a "Remove this paste" link.

Because the text is fetched by the server as anybody would see it, a signed-in editor sharing a page they can see
unpublished drafts of cannot leak anything: a page that is not public is refused (`error: page`).

### Service types

| Type | Request | Answer used |
|---|---|---|
| `pinnwand` | `POST <Url>` JSON `{"expiry": Expiry, "files": [{"lexer": Lexer, "content": text}]}` | `link`, `removal` |
| `dpaste_com` | `POST <Url>` form `content, title, syntax, expiry_days` | the body (the paste's address) |
| `raw` | `POST <Url>` with the text as body (`text/plain`) | the body |

Only an `https://` address on the service's own host is passed back to the visitor.

### The services shipped, checked on 2026-12-14

| Service | Type | Kept | Why |
|---|---|---|---|
| bpa.st | pinnwand | yes | Anonymous JSON API, expiry, a removal link |
| dpaste.com | dpaste_com | yes | Anonymous API v2, expiry in days (no removal link) |
| paste.rs | raw | no | Answered 400 to every anonymous paste |
| dpaste.org | - | no | Its API now answers with a browser check page |
| 0x0.st | - | no | Uploads switched off by its operator |
| termbin | - | no | TCP only, not HTTP |

Each was tried with a harmless text and the test pastes removed (bpa.st) or left to expire (dpaste.com).

## Adding, replacing or dropping an action

- **Drop one**: leave its id out of `Actions[]` (start the list with an empty `Actions[]` line). Nothing else
  changes; the visitor's "recently used" list simply ignores ids that are gone.
- **Reorder**: list them in the order you want; set `RecentCount=0` to keep that order for everyone.
- **Another pastebin**: add a `[Pastebin_<id>]` group with one of the three types and put the id in `Services[]`.
  Try the API first with `curl` and a harmless text.
- **A pastebin goes away**: remove its id from `Services[]`. If none is left, the action disappears by itself.
- **A network goes away or changes its share address**: a release of exp_share removes or updates the action; until
  then leave it out of `Actions[]`. See [COMPATIBILITY](COMPATIBILITY.md) for the policy.
- **A new network**: actions are defined in `exp_share.js` (`NETWORKS`), with an icon in `exp_share_icons.js` and an
  id in `expShare::KNOWN_ACTIONS`. Propose it as a pull request ([CONTRIBUTING](../CONTRIBUTING.md)); a site-only
  action is better done as a template override of the button that opens your own panel.
