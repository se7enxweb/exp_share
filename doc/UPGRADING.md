# Upgrading

## General procedure

1. Read the [CHANGELOG](CHANGELOG.md) entries between your version and the target.
2. `composer update se7enxweb/exp_share` (or check out the new tag in a source install).
3. Compare your overrides of `button.tpl` and `menubox/exp_share.tpl` with the new templates.
4. If you copied `rules/exp-share.rules` to your shield folder, compare it with the new one and run the shield's
   `test`.
5. Regenerate autoloads when a class was added (`php bin/php/ezpgenerateautoloads.php -e`), clear the INI, template,
   template-block and translation caches, reload PHP-FPM and any persistent workers.
6. Remove the packed bundle folders if your packer keeps file-list-based names, and purge them at your CDN.
7. Run the checks of [INSTALL](INSTALL.md#8-check).

Patch releases (1.0.x) never need steps 3 and 4. Minor releases (1.x) may add settings with defaults and may add
or retire actions and pastebin services (see [COMPATIBILITY](COMPATIBILITY.md)); they never rename or remove a
setting. Major releases (2.0) list every breaking change with a migration step below.

## Version guides

### To 1.0.0

First release; nothing to migrate.

### Template for future guides

Each major release adds a section here: what changed, why, the exact INI, template, CSS or rule edits, and a check
that proves the migration worked. A setting renamed in a major release keeps working under its old name for the
whole previous minor line, with a warning in the debug output.
