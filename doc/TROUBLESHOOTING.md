# Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| No button on the page | The extension is not active, `Enabled=false`, or the template does not include it | Check `ActiveExtensions[]`, `exp_share.ini`, the `include`; clear the INI and template caches |
| Button shows, nothing happens on click | The loader is not on the page | Add `exp_share_loader.js` to the script list your pagelayout loads ([INSTALL](INSTALL.md#5-load-the-buttons-styles-and-the-loader)); clear the packed files |
| Button unstyled | `exp_share_button.css` is not in your stylesheet list, or an old packed bundle is served | Add it; remove the bundle folders and purge them at your CDN |
| Click spins, then nothing; console: 404 on `exp_share.js` | `ezdesign` cannot find the file (the extension is not in `DesignExtensions[]`) | exp_share's `design.ini` adds it; clear the INI cache |
| Console: 403 on `exp_share/config` | `PolicyOmitList[]` missing (an old `site.ini` override replaces the list) or `Enabled=false` | Add `PolicyOmitList[]=exp_share/config` (and `token`, `paste`) to your override |
| Strings in English on another siteaccess | Translations not loaded | `TranslationExtensions[]=exp_share` (shipped); clear the translation cache; check the siteaccess's `Locale` has a catalogue |
| "Copy failed" | The page is not HTTPS, or the browser refused the clipboard | Serve HTTPS; the text area fallback needs a user gesture, which actions have |
| Copy works, no toast | A site rule hides `[popover]` elements | Do not style `[popover]` globally, or allow `.exp-share-toast` |
| Pop-up looks broken (thick icons, underlined title) | A design rule styles bare elements (`svg`, `h2`, `input`) globally | exp_share resets the common ones; scope your rule or add a reset under `.exp-share-dialog` ([THEMING](THEMING.md#site-rules-that-leak-into-the-pop-up)) |
| Bottom sheet off screen on a phone | The page is wider than the screen | exp_share pins the sheet to the visible area; fix the page's overflow anyway |
| Pastebin: "Too many pastes" | A budget was reached | Wait an hour, or raise `RateLimitPerHour` / the shield budget |
| Pastebin: "could not be reached" (502 `service`) | The service is down, changed its API, or blocks your server | Try it with `curl`; drop it from `Services[]`; see `var/log/warning.log` |
| Pastebin: 400 `page` | The page is not public, or the server cannot fetch it (DNS, CDN rules, a login redirect) | Fetch the page from the server with `curl -A exp_share/1.0`; set `PageResolve`; check request-shield |
| Pastebin: 403 `origin` | A proxy strips `Origin` or rewrites the host; or the request did not come from the page | Pass `Origin` and `Host` through unchanged |
| Pastebin: 403 `token` | The visitor's address changed between token and paste (mobile network switch), or the secret was deleted | Try again |
| Pastebin: 405 from the shield | `exp-share.rules` not included | Include it after `exponential.rules` and run the shield's `test` |
| Paste holds menus or tables of contents | `ContentXPath[]` too wide | Point it at the main column; add `SkipXPath[]` entries |

## Where to look

- Browser: the console and the network panel (filter `exp_share`).
- Server: `var/log/exp_share.log` (published pastes), `var/log/warning.log` (failed services), the request-shield
  log for 405/429.
- `curl -s https://<site>/<siteaccess>/exp_share/config | python3 -m json.tool` shows exactly what the pop-up gets.
