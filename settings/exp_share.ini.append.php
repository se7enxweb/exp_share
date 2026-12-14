<?php /* #?ini charset="utf-8"?
# exp_share settings. Override them in settings/override/exp_share.ini.append.php or a siteaccess; never edit
# this file in place (an update replaces it). Every setting is described in doc/CONFIGURATION.md.

[ShareSettings]
# enabled|disabled: disabled removes the button and closes the module views
Enabled=true
# The actions of the pop-up, in this order. Recently used ones move to the top for each visitor (RecentCount).
# Known: copy_link copy_title_link copy_markdown copy_citation copy_slack native email x mastodon bluesky
# linkedin facebook reddit hackernews telegram whatsapp qr print book gist pastebin
Actions[]
Actions[]=copy_link
Actions[]=native
Actions[]=copy_title_link
Actions[]=copy_markdown
Actions[]=copy_citation
Actions[]=copy_slack
Actions[]=email
Actions[]=x
Actions[]=mastodon
Actions[]=bluesky
Actions[]=linkedin
Actions[]=facebook
Actions[]=reddit
Actions[]=hackernews
Actions[]=telegram
Actions[]=whatsapp
Actions[]=qr
Actions[]=print
Actions[]=book
Actions[]=gist
Actions[]=pastebin
# How many recently used actions move to the top (0: keep the order above)
RecentCount=4
# The search field shows when the pop-up has at least this many actions (0: never)
SearchThreshold=10
# The Mastodon server proposed until the visitor names their own (remembered in their browser)
MastodonDefaultInstance=mastodon.social
# The print layout: the page's address is appended (the kernel's layout set "print", settings/layout.ini)
PrintPath=/layout/set/print
# A book or collection page of the site (site-relative); empty hides the "book" action
BookURL=
# Its label, translated in the context extension/exp_share
BookLabel=Book
# enabled|disabled: "Post to GitHub Gist" (copies the page as Markdown and opens gist.github.com; no token)
Gist=enabled
# The site's name in citations; empty uses site.ini [SiteSettings] SiteName
CitationSiteName=
# CSS selector of the page's main text, for "Copy as Markdown" of the article and the gist
ContentSelector=main
# CSS selector of parts of it to leave out (table of contents, toolbars ...); empty: none
SkipSelector=
# Seconds browsers and proxies may keep exp_share/config
ConfigMaxAge=600

[PastebinSettings]
# enabled|disabled: the "Post to a pastebin" action and the exp_share/paste endpoint
Enabled=true
# The services offered, in this order (groups [Pastebin_<id>] below). Each was checked to accept anonymous
# pastes when this version was released; see doc/ACTIONS.md for how to add, replace or drop one.
Services[]
Services[]=bpa_st
Services[]=dpaste_com
# Largest paste in bytes; a longer page is cut at a line end with a note
MaxBytes=65536
# Pastes per visitor address and hour (when the request-shield budget is not active) and for the whole site
RateLimitPerHour=5
RateLimitSitePerHour=60
# auto: use the request-shield budget EXP-SHARE-BUDGET when the shield's active rules hold it (rules/exp-share.rules),
# else count here. disabled: always count here.
UseRequestShieldBudget=auto
# Seconds for the pastebin's answer and for fetching the page
Timeout=10
PageTimeout=15
# Fetch this site's own page through this address instead of DNS (127.0.0.1 on a single server); empty: DNS
PageResolve=
# XPath of the page's main text for the paste: the first that matches is used
ContentXPath[]
ContentXPath[]=//main
ContentXPath[]=//article
ContentXPath[]=//body
# XPath (relative to the main text) of parts to leave out of the paste
SkipXPath[]
UserAgent=exp_share/1.0 (+https://github.com/se7enxweb/exp_share)

# pinnwand (https://bpa.st): anonymous JSON API, gives a removal link, pastes expire
[Pastebin_bpa_st]
Name=bpa.st
Type=pinnwand
Url=https://bpa.st/api/v1/paste
# 1day or 1week
Expiry=1week
Lexer=markdown
Info=https://bpa.st/

# dpaste.com: anonymous API v2, pastes expire after ExpiryDays, no removal link
[Pastebin_dpaste_com]
Name=dpaste.com
Type=dpaste_com
Url=https://dpaste.com/api/v2/
ExpiryDays=7
Syntax=text
Info=https://dpaste.com/api/v2/

*/ ?>
