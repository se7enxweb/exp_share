# Testing and CI

## What is tested

| Test | Where | Runs |
|---|---|---|
| PHP syntax on 7.4 and 8.0 to 8.5 | Shared extension CI (`se7enxweb/.github`, `extension-ci.yml`) | Every push and pull request |
| `php tests/run.php` on the same versions: path safety, page-to-Markdown, the paste cap, action and service filtering, the HTTPS rule | Shared CI (`test-command`) | Every push |
| PHP syntax and tests on the next PHP (8.6 while in development) | Job `next-php`, informational | Every push |
| `extension.xml` well-formed; `ezinfo.php`, `extension.xml`, `composer.json` versions equal | Shared CI | Every push |
| Script syntax of the loader and the three modules | Job `javascript` | Every push |
| QR encoder: six texts from 1 to 1500 bytes encoded and decoded by jsQR | Job `javascript` (`tests/js/qr-roundtrip.mjs`) | Every push |

`tests/run.php` stubs `eZINI` and `ezpI18n`, so it needs neither the kernel nor a database.

## Before a release (manual)

On a test installation, in a real browser at 390 and 1440 px, light and dark, a left-to-right and a right-to-left
siteaccess:

1. The button is present and 32 px high; the page's HTML has no `exp_share.js`; no request to another host before
   the click.
2. The pop-up opens; focus is inside; Tab 40 times stays inside; Esc closes; focus returns; a backdrop click closes.
3. Copy link puts the canonical address on the clipboard and shows "Copied".
4. Each network link matches the table in [ACTIONS](ACTIONS.md#networks).
5. The QR code decodes to the address.
6. The pastebin flow publishes on at least one service; the paste holds title and address and nothing private;
   remove it.
7. No console error, no horizontal overflow in the dialog.
8. Lighthouse before/after as in [PERFORMANCE](PERFORMANCE.md).

These checks were automated with Playwright for 1.0.0 (126 checks); a contributor may script them the same way.

## Keeping CI healthy

- The shared workflow is pinned to `@main` of `se7enxweb/.github`; a change there reaches every extension at once and
  is tested on one caller first.
- When a PHP version is released, the shared workflow gains it; move `next-php` to the following version.
- `actions/checkout`, `setup-node` and `setup-php` versions are bumped once a year or when GitHub deprecates one.
- A failing `next-php` job is a warning for the next PHP, not a release blocker; open an issue.
- Tests must not use the network. The QR test installs `jsqr` from npm in CI only.
