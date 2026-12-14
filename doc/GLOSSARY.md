# Glossary

| Term | Meaning here |
|---|---|
| Action | One entry of the pop-up's grid, identified by an action id such as `copy_link` |
| Anonymous fetch | The server reading a page of its own site without any cookie, as a visitor who is not signed in |
| Bottom sheet | The pop-up's form on narrow screens: anchored to the bottom edge, full width |
| Budget | A limit on how many pastes may be made in an hour, per visitor or per site |
| Canonical address | The page's `<link rel="canonical">` address, used for sharing when present |
| ezjscore packer | The kernel component that joins a design's listed CSS and JS files into bundles |
| Focus trap | Keeping keyboard focus inside the dialog while it is open |
| Form token | The value `exp_share/token` returns and `exp_share/paste` requires; proves the request came from the site's own page |
| Hint | The loader's first reaction to a visitor's intent (hover, focus, touch): asking the browser to fetch the pop-up early |
| Loader | `exp_share_loader.js`, the only exp_share script on a page |
| Menubox | A sidebar box in Exponential designs; `menubox/exp_share.tpl` is exp_share's |
| On demand | Loaded only when needed: after the visitor reaches for the button, or opens the QR action |
| Panel | A view inside the dialog that replaces the grid, with a Back button (Mastodon, QR, gist, pastebin) |
| Pastebin | A web service that publishes text at a new address; exp_share uses anonymous ones |
| Public interface | Names and behaviour that change only in a major version ([LIFECYCLE](LIFECYCLE.md#what-is-public-interface)) |
| Request shield | `exp_request_shield`, the firewall extension deciding requests before the kernel starts |
| Retired | An action or service removed because it stopped working; its id is ignored from then on |
| Service type | How exp_share talks to a pastebin: `pinnwand`, `dpaste_com` or `raw` |
| Siteaccess | Exponential's per-site and per-language configuration, often a path prefix such as `/en` |
| Toast | The short "Copied" message |
| Token (CSS) | A custom property such as `--exp-share-accent` used for theming |
| Visual viewport | The part of the page the visitor actually sees, which on a phone can be smaller than the layout |
