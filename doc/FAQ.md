# FAQ

**Does exp_share track visitors or load anything from social networks?**
No. It has no analytics, no counters, no network scripts, no cookies. A network sees a visitor only when the visitor
opens its share page.

**Why not show the network buttons directly on the page?**
Because most visitors never share, and a row of brand buttons on every page costs attention and bytes. One quiet
button and a complete pop-up gives the same reach with none of the weight.

**Can I show only an icon?**
`{include uri='design:exp_share/button.tpl' label=false()}`.

**Can I put the button in several places?**
Yes. Every button opens the same pop-up.

**Can I add my own action?**
Site-specific actions are best done in your own template next to the button. A generally useful action is welcome
as a pull request ([ACTIONS](ACTIONS.md#adding-replacing-or-dropping-an-action)).

**Why does "Post to GitHub Gist" not create the gist itself?**
GitHub requires an account for gists, and exp_share never handles credentials. It copies the page as Markdown and
opens the gist page; the visitor pastes and creates it in their own account.

**Is the pastebin action safe for members-only pages?**
Yes. The server fetches the page as an anonymous visitor; a page that is not public is refused. The visitor's own
session is never used for the text.

**Can I switch the pastebin action off?**
`[PastebinSettings] Enabled=false`, or leave `pastebin` out of `Actions[]`.

**The pastebin I like is not listed.**
If it has an anonymous HTTPS API of one of the three types, add a `[Pastebin_<id>]` group. Otherwise open an issue
with its API documentation.

**What does "Copy for Slack" do differently?**
It copies the title in Slack's bold markup and the address on its own line, which Slack turns into a preview.

**Does it work without JavaScript?**
The button does nothing without JavaScript. The same actions are a browser feature away (address bar, print).

**Does it work in right-to-left languages?**
Yes, the pop-up mirrors itself and the arrow keys follow the reading direction. It ships with Arabic, Persian, Hebrew
and Urdu translations.

**The translations look machine-made.**
They are, as a starting point. Corrections are welcome as pull requests to `translations/<locale>/translation.ts`.

**Will a network disappearing break my site?**
No. Its action is retired in the next release; until then the link simply leads to whatever the network shows.
Remove it from `Actions[]` if you prefer. See [COMPATIBILITY](COMPATIBILITY.md).

**How do I add a keyboard shortcut?**
Call `window.expShare.copyLink()` or `window.expShare.open()` from your own key handler. eZpedia uses `c` for copy
link.
