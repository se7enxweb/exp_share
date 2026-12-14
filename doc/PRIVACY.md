# Privacy

This page lists every piece of data exp_share handles, where it goes and when, so a site can describe it accurately
in its privacy statement. In short: **nothing leaves the visitor's browser for another site until the visitor picks
that site, and the server only ever publishes what anybody can already read.**

## On page load and on hover

| What | Where | When |
|---|---|---|
| The button (HTML, a few CSS lines, the ~1 KB loader) | Your site | With the page |
| `exp_share.js`, `exp_share_icons.js`, `exp_share.css`, `exp_share/config` | Your site | First hover, focus or touch of the button (preloaded), used on the click |

No cookie is set by exp_share. No request goes to any other host. No identifier is created.

## In the visitor's browser

| Key (`localStorage`) | Holds | Purpose |
|---|---|---|
| `exp-share-recent` | Up to eight action ids, most recent first | "Recently used first" |
| `exp-share-mastodon` | A Mastodon server name | Proposed next time |

Neither is ever sent anywhere. Visitors clear them with the site's data in their browser. In private windows they
last as long as the window.

## Per action

| Action | Data leaving the browser | To |
|---|---|---|
| Copy actions, QR, print, book | None (the clipboard is the visitor's) | - |
| `native` | Title and address, to the app the visitor picks | The visitor's choice |
| `email` | None; the mail program opens with subject and body | - |
| Networks, Mastodon | The page's title and address in the share URL, plus whatever the network knows from its own cookies | The network, when the visitor opens the link |
| `gist` | None by exp_share; the visitor pastes into GitHub | GitHub, by the visitor |
| `pastebin` | See below | Your server, then the pastebin |

## The pastebin action

1. Before anything is sent the visitor reads: "The title, address and public text of this page will be published on
   <service>, where anyone can read it. Nothing else is sent." and must click "Publish publicly".
2. The browser sends to **your** server: a form token, the page's path, the service id. Cookies of your site travel
   with this same-site request as with any other, but are not used for the text.
3. Your server fetches the page **without any cookie**, as an anonymous visitor, and posts the main text (title,
   address, text as Markdown, at most `MaxBytes`) to the pastebin, with exp_share's own User-Agent.
4. The pastebin receives the request from your server's address, not the visitor's.
5. Your server writes one log line, `var/log/exp_share.log`: the service, the path and the paste's address. No
   visitor address, no cookie, no user name.
6. For the per-visitor budget the server keeps a file named after a hash of the visitor's address, holding the times
   of their pastes in the last hour (`var/<site>/exp_share/rate/`). Entries older than an hour are dropped when the
   file is next used.

Pastes are public at the service and expire there (bpa.st: one week by default, with a removal link given to the
visitor; dpaste.com: seven days by default). Each service's own privacy terms apply to what it stores.

## The form token

`exp_share/token` returns an HMAC of the current half hour and a hash of the visitor's address, made with a random
secret kept in `var/<site>/exp_share/secret`. It is not stored anywhere and identifies nobody.

## Text for a privacy statement

> Our pages have a "Share" button. It loads nothing from other companies. If you choose to share to a social
> network, your browser opens that network's own share page with this page's title and address. If you choose to
> publish a page on a public pastebin, our server sends only the page's public title, address and text to that
> service, after you confirm. Your browser remembers the share actions you used last and your Mastodon server, on
> your device only.
