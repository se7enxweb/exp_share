# Contributing to exp_share

Thank you for helping. This guide covers how to propose changes so they can be merged quickly and kept working for
years.

## Before you start

- For a bug, open an issue with the version, PHP version, browser, steps and what you expected.
- For a new action, a new pastebin type or a behaviour change, open an issue first: actions and settings are public
  interface ([doc/LIFECYCLE.md](doc/LIFECYCLE.md#what-is-public-interface)).
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_share.git
cd exp_share
php tests/run.php                       # kernel-free tests
for f in classes/*.php modules/exp_share/*.php; do php -l "$f"; done
```

For the browser parts, install the extension on a test site from your clone (Composer `path` repository or a
symlink) and go through [doc/TESTING.md](doc/TESTING.md#before-a-release-manual).

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, no constructor promotion, no union types); no deprecated functions of
  the newest PHP.
- The loader stays ES5 syntax and does no work on page load.
- No third-party script, style, font or image, ever. Icons are inline paths.
- No `style` attributes; theming through `--exp-share-*` tokens; logical CSS properties.
- Every visible string through `expShare::strings()` (PHP) and the translation catalogues.
- A new action needs: an id in `expShare::KNOWN_ACTIONS`, its behaviour in `exp_share.js`, an icon, a label string,
  a line in doc/ACTIONS.md and doc/CONFIGURATION.md, and a test where it has server-side logic.
- A new pastebin type needs: the type in `expSharePastebin::TYPES` and `post()`, a documented INI group, a
  successful test against the live service (described in the pull request), and the service listed with its check
  date in doc/ACTIONS.md.

## Commits and pull requests

- Small, focused commits. Messages start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed and
  why.
- Update the docs in the same pull request as the code. Add a line to doc/CHANGELOG.md under an "Unreleased"
  heading.
- CI must be green.

## Translations

Edit `translations/<locale>/translation.ts` (context `extension/exp_share`). Keep `%service` placeholders. The
shipped translations are machine-made; native-speaker corrections are very welcome.

## License

By contributing you agree that your contribution is licensed under the GNU General Public License v2.0 or any later
version, like the rest of the project.
