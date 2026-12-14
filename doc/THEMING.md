# Theming

exp_share has two visual parts: the **button**, which lives in your page, and the **pop-up**, which is appended to
`<body>` when it is first opened. Both are styled with CSS custom properties that have sensible defaults, so the
extension fits a site with no theming at all and takes on your design with a handful of lines.

## How the defaults work

Every colour default is written with `light-dark()`, so it follows the page's `color-scheme`. A site that switches
themes by setting `color-scheme: dark` on `html` (directly or through a `data-theme` attribute) gets the dark pop-up
automatically. A site without `color-scheme` gets the light one.

The pop-up never sets colours from a site's other classes: it reads only `--exp-share-*` properties. Map them to your
design's tokens on `:root` (or `html`) in a stylesheet that is on the page anyway (your main bundle), so the pop-up
is themed from its first frame.

## Tokens of the pop-up

| Property | Default (light / dark) | Used for |
|---|---|---|
| `--exp-share-bg` | `#ffffff` / `#1f2227` | Dialog background |
| `--exp-share-fg` | `#1f1f1f` / `#e4e6e9` | Text, monochrome icons; the toast's background |
| `--exp-share-muted` | `#5e5e5e` / `#a9aeb5` | Tile labels, hints, placeholder |
| `--exp-share-border` | `#dcdcdc` / `#3a4048` | Dialog and field borders, separators |
| `--exp-share-tile-bg` | `#f6f6f7` / `#262a30` | Icon discs, fields, the warning box |
| `--exp-share-tile-hover-bg` | `#ececef` / `#2f343b` | A tile under the pointer |
| `--exp-share-accent` | `#0066cc` / `#6cb4ff` | Primary buttons, links, selected service |
| `--exp-share-on-accent` | `#ffffff` / `#16181c` | Text on the accent |
| `--exp-share-danger` | `#a1281f` / `#f08a80` | The "Publish publicly" button, the warning edge, errors |
| `--exp-share-success` | `#13723a` / `#6fd08f` | The check mark, "Published" |
| `--exp-share-focus` | the accent | Focus rings |
| `--exp-share-radius` | `14px` | Dialog corners |
| `--exp-share-radius-sm` | `10px` | Tiles, fields, buttons |
| `--exp-share-shadow` | a soft double shadow | Dialog and toast |
| `--exp-share-backdrop` | `rgba(0, 0, 0, .4)` | The backdrop behind the dialog |
| `--exp-share-font` | `inherit` | Font family |
| `--exp-share-speed` | `.14s` | All transitions (set `0s` to turn motion off for everyone) |

Brand colours appear only on hover and keyboard focus of a network tile and are not tokens; each has a light and a
dark value chosen for contrast. Override one with a rule of your own, e.g.
`.exp-share-a-linkedin { --_brand: #004182; }`.

## Tokens of the button

| Property | Default | Used for |
|---|---|---|
| `--exp-share-btn-bg` | `transparent` | Background |
| `--exp-share-btn-fg` | `inherit` | Text and icon |
| `--exp-share-btn-border` | `currentColor` | Border |
| `--exp-share-btn-hover-bg` | a 12 % grey | Hover background |
| `--exp-share-btn-radius` | `999px` | Corners |

The button is 2 rem high at every size, so it never moves the layout when fonts load.

## Example: map a design's tokens

```css
:root {
    --exp-share-bg: var(--surface);
    --exp-share-fg: var(--text);
    --exp-share-muted: var(--text-muted);
    --exp-share-border: var(--border-soft);
    --exp-share-tile-bg: var(--surface-sunken);
    --exp-share-tile-hover-bg: var(--surface-raised);
    --exp-share-accent: var(--link);
    --exp-share-on-accent: var(--on-link);
    --exp-share-radius: var(--radius);
    --exp-share-radius-sm: var(--radius-small);
    --exp-share-font: var(--font-ui);
    --exp-share-btn-border: var(--border-soft);
    --exp-share-btn-fg: var(--link);
}
```

Because your tokens already switch between light and dark, so does exp_share. This is how eZpedia themes it.

## Example: a solid button

```css
.exp-share-btn {
    --exp-share-btn-bg: var(--brand);
    --exp-share-btn-fg: #fff;
    --exp-share-btn-border: var(--brand);
    --exp-share-btn-hover-bg: var(--brand-dark);
}
```

## Example: icon-only button in a toolbar

```smarty
{include uri='design:exp_share/button.tpl' label=false() class='toolbar-button'}
```

## Template overrides

| Template | Override it to |
|---|---|
| `design:exp_share/button.tpl` | Change the markup of the button everywhere (keep the `data-exp-share*` attributes) |
| `design:menubox/exp_share.tpl` | Change the sidebar box |

Override them in your design (`design/<yours>/templates/exp_share/button.tpl`) or with `override.ini`. The pop-up
is built by script and has no template; theme it with the tokens and, if needed, with rules scoped to
`.exp-share-dialog`.

## Class names you may target

`.exp-share-btn`, `.exp-share-btn-icon`, `.exp-share-btn-label`, `.exp-share-dialog`, `.exp-share-head`,
`.exp-share-title`, `.exp-share-search`, `.exp-share-grid`, `.exp-share-tile`, `.exp-share-a-<action id>`,
`.exp-share-tile-icon`, `.exp-share-tile-label`, `.exp-share-panel`, `.exp-share-primary`, `.exp-share-secondary`,
`.exp-share-warn`, `.exp-share-qr`, `.exp-share-toast`. These are public interface (see
[LIFECYCLE](LIFECYCLE.md#what-is-public-interface)); classes not listed here are internal.

## Site rules that leak into the pop-up

The pop-up is appended to `<body>`, so a design's element rules reach it. exp_share neutralises the usual ones inside
the dialog (SVG strokes, heading borders and margins, list markers, field paddings). If your design styles another
bare element globally and it shows in the pop-up, scope your rule (`main h2 { ... }`) or add a reset under
`.exp-share-dialog`.

## Right to left

Everything uses logical properties (`inline-start`, `block-end`): in an `dir="rtl"` page the pop-up mirrors by
itself, the Back arrow points the other way and the arrow keys follow the reading direction.
