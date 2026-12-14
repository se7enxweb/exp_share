# Security policy

## Reporting a vulnerability

Please report security problems **privately**, not in a public issue:

- GitHub: <https://github.com/se7enxweb/exp_share/security/advisories/new> (private vulnerability report), or
- email: info@se7enx.com, subject starting with `[exp_share security]`.

Include the version, a description, steps to reproduce and the impact you see. You do not need a full exploit.

## What happens next

| Step | Target time |
|---|---|
| Acknowledgement of your report | 3 working days |
| First assessment (confirmed or not, severity) | 10 working days |
| Fix released for a confirmed high or critical issue | 30 days |
| Fix released for a confirmed low or medium issue | next regular release, at most 90 days |

We keep you informed, agree on a disclosure date with you, and credit you in the release notes unless you prefer
otherwise. A fix is published as a new version (never by changing an existing tag) together with a GitHub security
advisory.

## Supported versions

| Version | Security fixes |
|---|---|
| 1.x (latest minor) | Yes |
| Older minors of 1.x | Upgrade to the latest 1.x |
| A previous major | For 12 months after the next major is released |

## Scope

In scope: the PHP code, the module views, the templates, the scripts and styles, the shipped settings and the
request-shield rules. Out of scope: the networks and pastebins themselves, and site-specific configuration (report
those to the site or the service).

The security design is described in [doc/SECURITY.md](doc/SECURITY.md).
