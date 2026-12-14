# Configuration reference

All settings live in `exp_share.ini`. Never edit `extension/exp_share/settings/exp_share.ini.append.php`: an update
replaces it. Override in `settings/override/exp_share.ini.append.php` (every siteaccess) or
`settings/siteaccess/<name>/exp_share.ini.append.php` (one siteaccess). After a change clear the INI cache
(`php bin/php/ezcache.php --clear-tag=ini`); the pop-up reads its settings from `exp_share/config`, which browsers
may keep for `ConfigMaxAge` seconds.

A list setting is replaced, not extended, when you start it with an empty line (`Actions[]`).

## [ShareSettings]

| Setting | Default | Meaning |
|---|---|---|
| `Enabled` | `true` | `false` removes the button from every template and closes the three views (403) |
| `Actions[]` | all 21, see below | The actions of the pop-up, in this order. Unknown ids are ignored, duplicates dropped |
| `RecentCount` | `4` | How many recently used actions move to the front, per visitor. `0` keeps the configured order |
| `SearchThreshold` | `10` | The search field appears when there are at least this many actions. `0`: never |
| `MastodonDefaultInstance` | `mastodon.social` | The server proposed to a visitor who has not named their own |
| `PrintPath` | `/layout/set/print` | The print layout. The page's path (after the siteaccess) is appended |
| `BookURL` | empty | A book or collection page of the site (site-relative). Empty hides the `book` action |
| `BookLabel` | `Book` | The `book` action's label, translated in the context `extension/exp_share` |
| `Gist` | `enabled` | `disabled` hides the `gist` action |
| `CitationSiteName` | empty | The site's name in citations. Empty: `site.ini [SiteSettings] SiteName` |
| `ContentSelector` | `main` | CSS selector of the page's main text, for the gist's Markdown |
| `SkipSelector` | empty | CSS selector (a list is fine) of parts of it to leave out, such as a table of contents |
| `ConfigMaxAge` | `600` | Seconds browsers and proxies may keep `exp_share/config` |

Known action ids, in the default order: `copy_link native copy_title_link copy_markdown copy_citation copy_slack
email x mastodon bluesky linkedin facebook reddit hackernews telegram whatsapp qr print book gist pastebin`.
What each does: [ACTIONS](ACTIONS.md).

Example, a short list for a corporate site:

```ini
[ShareSettings]
Actions[]
Actions[]=copy_link
Actions[]=native
Actions[]=email
Actions[]=linkedin
Actions[]=qr
Actions[]=print
RecentCount=0
SearchThreshold=0
```

## [PastebinSettings]

| Setting | Default | Meaning |
|---|---|---|
| `Enabled` | `true` | `false` hides the `pastebin` action and closes `exp_share/token` and `exp_share/paste` |
| `Services[]` | `bpa_st`, `dpaste_com` | The services offered, in this order; each needs a group `[Pastebin_<id>]` |
| `MaxBytes` | `65536` | The largest paste. A longer page is cut at a line end and ends with `[...]` |
| `RateLimitPerHour` | `5` | Pastes per visitor address and hour (counted here unless the request-shield budget is active) |
| `RateLimitSitePerHour` | `60` | Pastes for the whole site per hour, always counted here. `0`: no limit |
| `UseRequestShieldBudget` | `auto` | `auto`: when the shield's active rules hold `EXP-SHARE-BUDGET` (or include `exp-share.rules`), the shield counts per visitor. `disabled`: always count here |
| `Timeout` | `10` | Seconds for the pastebin's answer |
| `PageTimeout` | `15` | Seconds for fetching the page itself |
| `PageResolve` | empty | Fetch the site's own page through this address instead of DNS (for example `127.0.0.1` on a single server behind a CDN) |
| `ContentXPath[]` | `//main`, `//article`, `//body` | XPath of the page's main text; the first that matches is used |
| `SkipXPath[]` | none | XPath, relative to the main text, of parts to leave out |
| `UserAgent` | `exp_share/1.0 (+https://github.com/se7enxweb/exp_share)` | Sent to the pastebin and with the page fetch |

### A service group: [Pastebin_<id>]

| Key | Needed | Meaning |
|---|---|---|
| `Name` | yes | Shown to the visitor, in the confirmation |
| `Type` | yes | `pinnwand`, `dpaste_com` or `raw` (see [ACTIONS](ACTIONS.md#pastebin)) |
| `Url` | yes | The API address; must be `https://` |
| `Expiry` | pinnwand | `1day` or `1week` |
| `Lexer` | pinnwand | Syntax highlighting, default `markdown` |
| `ExpiryDays` | dpaste_com | Days until the paste expires, default 7 |
| `Syntax` | dpaste_com | Default `text` |
| `Info` | no | A page about the service, returned in the configuration for your own templates |

The shipped groups:

```ini
[Pastebin_bpa_st]
Name=bpa.st
Type=pinnwand
Url=https://bpa.st/api/v1/paste
Expiry=1week
Lexer=markdown

[Pastebin_dpaste_com]
Name=dpaste.com
Type=dpaste_com
Url=https://dpaste.com/api/v2/
ExpiryDays=7
Syntax=text
```

Example, one service only, shorter expiry, a single server behind a CDN:

```ini
[PastebinSettings]
Services[]
Services[]=bpa_st
RateLimitPerHour=3
PageResolve=127.0.0.1

[Pastebin_bpa_st]
Expiry=1day
```

## Stability of these names

Setting names, their meanings and the action ids are a public interface: they change only in a major version, after
at least one minor release that warns about the change in the changelog. A setting may gain values in a minor
release. See [LIFECYCLE](LIFECYCLE.md#what-is-public-interface).
