# Maintainers

## Who

| Role | Who | Contact |
|---|---|---|
| Lead maintainer | 7x (se7enx.com) | info@se7enx.com, GitHub `se7enxweb` |
| Security contact | 7x | GitHub private vulnerability reporting; info@se7enx.com |

Maintainers are listed here by role and organisation so the project outlives any single person. A maintainer change
is a pull request to this file, approved by an existing maintainer.

## Responsibilities

- Review and merge pull requests; keep CI green.
- Run the release procedure ([doc/LIFECYCLE.md](doc/LIFECYCLE.md#releases)) and keep Packagist in step (the GitHub
  hook updates it; check that a new tag appears there within minutes).
- Run the quarterly check of networks and pastebins ([doc/COMPATIBILITY.md](doc/COMPATIBILITY.md#the-quarterly-check)).
- Add each new PHP version to CI and the support matrix; keep the `next-php` job pointed at the version in
  development.
- Answer security reports within the times in [SECURITY.md](SECURITY.md).
- Keep the documentation accurate: a change in behaviour and its documentation land in the same release.

## Handbook

### Releasing

1. `git fetch --tags && git tag -l 'v*' --sort=version:refname | tail -5 && gh release list --limit 5`: choose the
   next number from what exists.
2. Update `ezinfo.php` `Version`, `extension.xml` `<version>`, `composer.json` `version`, and doc/CHANGELOG.md
   (move "Unreleased" under the new number and date).
3. Commit (`Updated: Version X.Y.Z`), push, wait for CI.
4. Tag that commit `vX.Y.Z` and push the tag; create the GitHub release with the changelog entry.
5. Check Packagist shows the version; install it on a test site from Packagist.

Never move, delete or re-cut a pushed tag. A mistake is fixed by the next version.

### Retiring a network or pastebin

Follow [doc/COMPATIBILITY.md](doc/COMPATIBILITY.md): remove it from the defaults, keep its id ignored, document the
date and reason, release a patch.

### Handing over

If you step down, name a successor in a pull request to this file, transfer any credentials through the
organisation (never in an issue), and stay reachable for a month. If no successor exists, follow the end-of-life
procedure in [doc/LIFECYCLE.md](doc/LIFECYCLE.md#archival-and-end-of-life).

### Decisions

Day-to-day decisions are made in pull requests. Changes to public interface, the support matrix or this file need
the lead maintainer's approval. Disagreements are settled by the lead maintainer, with the reasons written in the
pull request.
