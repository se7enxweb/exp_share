# Life cycle: versions, releases, support, deprecation, end of life

This document is the contract between exp_share and the sites that use it, written to hold for decades. When it
and the code disagree, the code is wrong or this document must be updated in the same release.

## Versioning

exp_share follows [Semantic Versioning 2.0](https://semver.org/): `MAJOR.MINOR.PATCH`.

| Change | Version |
|---|---|
| A fix that changes no public interface | PATCH |
| A new setting (with a default that keeps behaviour), a new action, a new pastebin type or service, a new token, a new translation, an action or service retired because it stopped working ([COMPATIBILITY](COMPATIBILITY.md)) | MINOR |
| Renaming or removing a setting, an action id, a template, a public CSS class or custom property, a view; raising the minimum PHP or Exponential version | MAJOR |

Each position counts on as an integer: 1.9.0 is followed by 1.10.0, never by 2.0.0 because of the digit.

### What is public interface

- Every setting in `exp_share.ini`, its name, its values and their meaning.
- Action ids and pastebin type names.
- The templates `design:exp_share/button.tpl` and `design:menubox/exp_share.tpl`, their parameters, and the
  `data-exp-share*` attributes of the button.
- The CSS custom properties `--exp-share-*` and the class names listed in [THEMING](THEMING.md#class-names-you-may-target).
- The views `exp_share/config`, `exp_share/token`, `exp_share/paste`, their methods and the documented JSON fields
  and error codes.
- `window.expShare.open()` and `window.expShare.copyLink()`.
- The rule names in `rules/exp-share.rules`.

Everything else (PHP class internals, file names of the on-demand scripts, private CSS properties starting with
`--_`) may change in any release.

## Releases

- Released from `main`. Every release is a git tag `vX.Y.Z` and a GitHub release, and appears on Packagist.
- **A published tag is permanent.** It is never moved, deleted or re-cut; a mistake is fixed by the next version,
  whose notes say what was wrong.
- Before tagging: the working tree is clean; CI is green on every supported PHP; `ezinfo.php` `Version`,
  `extension.xml` `<version>` and `composer.json` `version` all equal the new number (the shared CI checks this);
  the [CHANGELOG](CHANGELOG.md) has the entry; the version is chosen from the tags that exist
  (`git tag -l 'v*' --sort=version:refname`, `gh release list`), never from memory.
- Commit messages start with `Added:`, `Updated:`, `Removed:` or `Renamed:` so the changelog can be assembled.
- Release notes list user-facing changes, upgrade steps, and the PHP and Exponential versions tested.

## Support matrix

| exp_share | PHP | Exponential | Status |
|---|---|---|---|
| 1.x | 7.4, 8.0, 8.1, 8.2, 8.3, 8.4, 8.5 | 6.x | Supported |

- **New PHP versions** are added in a minor release as soon as CI passes on them. The CI also lints and tests on the
  next PHP while it is in development (informational job), so deprecations show up a year early.
- **Old PHP versions** stay supported for the whole major line. A major release may raise the minimum, never to a
  version newer than the oldest one still receiving security fixes from php.net at that date.
- **Exponential**: the extension uses only long-standing kernel APIs (`eZINI`, `eZURI`, `ezpI18n`, `eZSys`,
  `eZHTTPTool`, `eZExecution`, `eZDebug`, `eZLog`, ezjscore's packer). A new Exponential major is tested and added
  in a minor release.
- **Browsers**: current and previous major versions of Chrome, Edge, Firefox and Safari. Features newer than that
  (`light-dark()`, `@starting-style`, popovers, container queries) are used as enhancements with fallbacks, never as
  requirements for an action to work.

Security fixes go to the latest minor of the current major and, for twelve months after a new major, to the latest
minor of the previous one.

## Deprecation

1. A public interface item is marked deprecated in a minor release: the changelog says so, the docs say what to use
   instead, and the code logs an `eZDebug` warning when the old form is used.
2. It keeps working for at least one more minor release and at least six months.
3. It is removed only in the next major release, with a migration step in [UPGRADING](UPGRADING.md).

The one exception is external: when a network or pastebin stops working, its action or service is retired in the
next minor (or patch, if it errors) release, because keeping a broken one is worse for sites than removing it.
Unknown ids are ignored, so `Actions[]` and `Services[]` lists that still name it keep working.

## Maintenance tasks

| Every | Task |
|---|---|
| Release | The checks above |
| Quarter | Try every network share address and every pastebin with a harmless text ([COMPATIBILITY](COMPATIBILITY.md#the-quarterly-check)) |
| PHP release (each November) | Add the version to the CI matrix and the support matrix; read its deprecations |
| Year | Re-run Lighthouse before/after on a reference site and update [PERFORMANCE](PERFORMANCE.md); update the icon set if a brand changed its mark; review the translations queue |

## Archival and end of life

If exp_share is ever retired:

1. A final minor release states the end-of-life date (at least twelve months ahead), recommends a replacement if
   there is one, and keeps every existing action working.
2. Until that date, security fixes continue.
3. On that date the repository is archived on GitHub (read-only), the Packagist package is marked abandoned with
   the replacement named, and the README starts with an end-of-life notice. Tags and releases stay; sites can keep
   installing the last version.
4. Because the extension keeps no database tables, removing it from a site is the uninstall section of
   [INSTALL](INSTALL.md#uninstalling).

## Ownership

Maintainers and how decisions are made: [MAINTAINERS.md](../MAINTAINERS.md). Contributions:
[CONTRIBUTING.md](../CONTRIBUTING.md). Vulnerabilities: [SECURITY.md](../SECURITY.md).
