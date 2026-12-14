# Forking, vendoring and patching

exp_share is GPL-2.0-or-later. You may fork it, change it and distribute your version under the same license.

## Prefer configuration and overrides

Most needs are met without touching the extension:

| Need | Without forking |
|---|---|
| Fewer or other actions | `Actions[]` |
| Another pastebin of a known type | a `[Pastebin_<id>]` group |
| Your colours and shapes | `--exp-share-*` tokens ([THEMING](THEMING.md)) |
| Different button markup | override `exp_share/button.tpl` in your design |
| Different labels | your own translation of the context `extension/exp_share` |
| A replaced script or stylesheet | the same file name in your design overrides exp_share's (the `ezdesign` lookup) |

## Patching a site's copy

Install from source (`"preferred-install": {"se7enxweb/exp_share": "source"}`), make a branch in
`extension/exp_share`, commit your patch, and keep it rebased on new tags. Send fixes upstream as pull requests so
the patch can be dropped.

## Vendoring without Composer

Copy a release archive into `extension/exp_share` and record the tag in your own repository. On upgrade, replace
the whole folder (do not merge files by hand) and re-apply your overrides from your design.

## A full fork

- Rename the package (`yourvendor/exp_share`) and the extension folder only if both versions must live side by side;
  then rename the module, the settings file and the CSS prefix too, or they will collide.
- Keep the license, the copyright lines and the icon credits.
- Keep `KNOWN_ACTIONS`, the INI and the JSON configuration in step when adding an action; add a test to
  `tests/run.php`.
- If your fork is for one site only, a site extension that includes exp_share's templates and adds its own panel is
  usually less work than a fork.
