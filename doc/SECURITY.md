# Security design

exp_share has one part that acts on the server's behalf: the pastebin endpoint. Everything else is static files
and links. This page describes the threats considered and the defences in place. To report a vulnerability, see
[SECURITY.md](../SECURITY.md) at the top of the repository.

## The three views

| View | Method | Answer | Cache |
|---|---|---|---|
| `exp_share/config` | GET | Settings and translated strings for the siteaccess | `public, max-age=ConfigMaxAge` |
| `exp_share/token` | GET | `{"token": ...}` | `no-store` |
| `exp_share/paste` | POST only (405 with `Allow: POST` otherwise) | `{"ok": true, "url", "removal", "service"}` or `{"ok": false, "error"}` | `no-store` |

All answer JSON with `X-Content-Type-Options: nosniff`. They are open to anonymous visitors through
`[RoleSettings] PolicyOmitList[]`; the configuration is public by nature.

## Threats and defences

| Threat | Defence |
|---|---|
| Another site makes a visitor's browser publish pages (cross-site request forgery) | `token` and `paste` require the `X-Exp-Share` header (a cross-site form cannot send it, and a cross-site script would need a CORS preflight that is never granted), `Sec-Fetch-Site: same-origin` when the browser sends it, and an `Origin` naming this host when sent. `paste` also requires the form token, which only a same-origin script can read |
| Replaying a stolen token | The token is an HMAC-SHA256 of the half hour and a hash of the visitor's address, with a random 256-bit secret; it is valid for 30 to 60 minutes and only from that address |
| Publishing private content (drafts, members-only pages, personal data in the page) | The server never uses the visitor's text or session. It fetches the path **without cookies**, as an anonymous visitor; a page that is not 200 for anonymous visitors is refused |
| Server-side request forgery through the path | Only a path is accepted (starts with `/`, no `//`, no `\`, no `.` or `..` segment, no control or space characters, at most 2048 bytes); the host is always the site's own (`eZSys::serverURL()`); after redirects the final host must be the site's own again |
| Using the site as a free anonymous paste relay for arbitrary text | The text is always the site's own public page, never text from the request |
| Flooding a pastebin from the site's address | A budget per visitor (5 an hour by default, or the request-shield budget) and per site (60 an hour); `confirm=1` is required |
| Oversized pastes | `MaxBytes` (64 KiB); the page fetch refuses pages above 4 MiB |
| Slow services | Connect timeout 5 s, `Timeout` and `PageTimeout` in seconds |
| A pastebin answering with a hostile address | Only an `https://` address on the service's own host is passed to the visitor; links open with `noopener noreferrer` |
| Configuration pointing at plain HTTP | Service addresses must be `https://`; cURL is limited to HTTPS for posting |
| Script injection through titles | The pop-up builds its DOM with `textContent` and attributes, never with HTML strings from the page; icons are constants |

## Budgets

Two counters, both sliding one-hour windows kept in small files under `var/<site>/exp_share/rate/` with file
locks:

- **Per visitor**: `RateLimitPerHour` pastes per client address (the kernel's `eZSys::clientIP()`, so trusted
  proxies are honoured). Skipped when the request shield counts instead.
- **Per site**: `RateLimitSitePerHour` pastes for the whole site, always.

A refused request gets 429 with `Retry-After: 3600`.

### With request-shield

`rules/exp-share.rules` gives the shield:

```
[EXP-SHARE-POST]    allow POST **/exp_share/paste
[EXP-SHARE-API]     api-path **/exp_share/**
[EXP-SHARE-NOCHECK] challenge-exempt **/exp_share/**
[EXP-SHARE-BUDGET]  limit sharepastes 5/hour at **/exp_share/paste
```

With `UseRequestShieldBudget=auto` (the default) exp_share sees whether the active main rule file holds
`EXP-SHARE-BUDGET` or includes `exp-share.rules` next to it, and if so leaves the per-visitor count to the shield,
which decides before the kernel starts. While the shield is paused, exp_share counts again.

## The page fetch

- cURL, HTTP or HTTPS to the site's own host, `Cookie:` sent empty, exp_share's User-Agent.
- Redirects are followed (at most five) with a cookie store that lives only for this fetch: some sites send a
  visitor without cookies through a silent single sign-on check first. The final address must be on the site's
  own host.
- With request-shield, the request carries the shield's own-request signature (`X-Exp-Self`), so the site's pace
  limits do not answer it with a browser check. The signature is bound to the host and path.
- `PageResolve` pins the host to an address (for a single server behind a CDN).

## Secrets

`var/<site>/exp_share/secret` is created on first use with 64 hexadecimal characters from `random_bytes()` and mode
0600. Deleting it invalidates every token in circulation; a new one is made on the next request.

## What exp_share never does

- It never asks for, receives or stores a GitHub token or any account credential.
- It never loads a script, style, font or image from another host.
- It never sets a cookie.
