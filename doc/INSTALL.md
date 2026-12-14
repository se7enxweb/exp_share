# Installing exp_share

This guide takes a site from nothing to a working Share button, and ends with a check list. It assumes an
Exponential 6.x installation managed with Composer; a manual install is described too.

## 1. Requirements

| Need | Why |
|---|---|
| PHP 7.4 to 8.5 with `curl`, `dom`, `json`, `mbstring` | The pastebin endpoint fetches a page and posts it; everything else is static |
| Exponential 6.x with ezjscore | ezjscore bundles the button's styles and the loader into your design's packed files |
| HTTPS | Browsers offer the Clipboard API only on secure pages (a fallback copies on plain HTTP, but HTTPS is assumed) |
| Outbound HTTPS from the web server (pastebin action only) | The server posts to the pastebin; without it, disable the action |

## 2. Install the package

```bash
composer require se7enxweb/exp_share
```

Composer places the extension in `extension/exp_share` (the `exponential-legacy-installer` plugin does it).
To keep a git checkout instead of an archive, which makes local patches and `git describe` easy, ask for the
source for this one package in your root `composer.json`:

```json
"config": {
    "preferred-install": {
        "se7enxweb/exp_share": "source",
        "*": "dist"
    }
}
```

**Without Composer**: download the release archive of a tag from
<https://github.com/se7enxweb/exp_share/releases>, unpack it as `extension/exp_share`, and continue below.

## 3. Activate the extension

`settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_share
```

The extension brings its own `site.ini.append.php`, which

- lets every visitor, anonymous ones included, reach the three views `exp_share/config`, `exp_share/token` and
  `exp_share/paste` (`[RoleSettings] PolicyOmitList[]`), and
- registers its translations (`[RegionalSettings] TranslationExtensions[]=exp_share`).

## 4. Place the button

Anywhere in a template:

```smarty
{include uri='design:exp_share/button.tpl'}
```

Parameters, all optional:

| Parameter | Default | Effect |
|---|---|---|
| `class` | none | Extra classes on the `<button>`, for your design |
| `label` | `true()` | `false()` hides the word visually (it stays for screen readers): an icon-only button |
| `text` | "Share" (translated) | The button's word |

In a sidebar made of `menubox` boxes:

```smarty
{include uri='design:menubox/exp_share.tpl'}
```

The markup is identical on every page, so both may stand inside a `cache-block`.

## 5. Load the button's styles and the loader

exp_share adds two small files to the standard lists in its `design.ini.append.php`:

```ini
[StylesheetSettings]
CSSFileList[]=exp_share_button.css
[JavaScriptSettings]
JavaScriptList[]=exp_share_loader.js
```

A pagelayout that loads those lists through `ezcss_load()` and `ezscript_load()` needs nothing more.

### Designs with their own file lists

Some designs load lists of their own names (eZpedia's 2027 design loads `Ezpedia2027CSSFileList` and
`Ezpedia2027JavaScriptList`). Add the two files there, in your design's settings:

```ini
[StylesheetSettings]
MyDesignCSSFileList[]=exp_share_button.css
[JavaScriptSettings]
MyDesignJavaScriptList[]=exp_share_loader.js
```

Never add `exp_share.css`, `exp_share.js`, `exp_share_icons.js` or `exp_share_qr.js` to a list: the loader fetches
them when they are needed, and listing them would put them on every page.

## 6. Autoloads and caches

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-tag=ini
php bin/php/ezcache.php --clear-tag=template
php bin/php/ezcache.php --clear-id=template-block,content
```

Reload PHP-FPM (and restart any persistent PHP workers, such as Exponential Velocity) so the new classes and
settings are seen.

**Packed files.** ezjscore writes its bundles to `var/<site>/cache/public/{stylesheets,javascript}`. If your
installation names bundles after their file list rather than their content, a browser or CDN may keep serving the
old bundle: remove the two folders once (they are rebuilt on the next request) and purge their addresses at your
CDN.

## 7. Request shield (recommended)

With [exp_request_shield](https://github.com/se7enxweb/exp_request_shield) installed, copy
`extension/exp_share/rules/exp-share.rules` next to your main rule file (`settings/request-shield/`) and include it
right after `include exponential.rules`:

```
include     exponential.rules
include     exp-share.rules
```

Test the rules: `php extension/exp_request_shield/bin/request-shield test settings/request-shield/request-shield.rules`.
The file allows POST on `exp_share/paste` (the shield's default rules answer 405 to a POST anywhere else), keeps the
browser check away from the JSON views and counts pastes against a budget of five an hour per visitor. When the
budget is in the active rules, exp_share leaves the per-visitor count to the shield (see
[SECURITY](SECURITY.md#budgets)).

## 8. Check

1. A page shows the button; its HTML holds no `exp_share.js`.
2. `https://<site>/<siteaccess>/exp_share/config` answers JSON with your actions and translated strings.
3. Clicking the button opens the pop-up; Esc closes it; focus is back on the button.
4. "Copy link" shows "Copied", and the clipboard holds the address.
5. With the pastebin action enabled: the confirmation names the service; publishing returns an address.
6. The browser's network panel shows no request to another site until an action that goes there is clicked.

## Uninstalling

Remove the `include` lines from your templates, the extension from `ActiveExtensions[]`, any file names you added
to design lists, and `exp-share.rules` from the shield; then `composer remove se7enxweb/exp_share` and clear the
caches as in step 6. exp_share keeps no database tables. It leaves `var/<site>/exp_share/` (the token secret and the
paste counters), which may be deleted.
