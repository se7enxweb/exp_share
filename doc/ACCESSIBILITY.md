# Accessibility

exp_share aims at WCAG 2.2 level AA. This page lists what is in place and how to check it.

## The button

- A real `<button type="button">` with `aria-haspopup="dialog"` and a `title`; the visible word is its name (an
  icon-only button keeps the word for screen readers).
- 32 px high with padding; focus ring of 2 px with an offset (`--exp-share-focus`).
- While the pop-up is loading for the first time the button carries `aria-busy="true"`.

## The dialog

- A native modal `<dialog>` opened with `showModal()`: the rest of the page is inert, screen readers announce a
  dialog named by its heading ("Share this page").
- Focus moves into the dialog (the search field, or the first action) and returns to the button on close.
- Tab and Shift+Tab cycle inside the dialog.
- Esc goes back from a sub-panel to the grid, and closes the dialog from the grid. The page's own Esc handlers
  (menus) do not see this Esc.
- A click on the backdrop closes the dialog.
- In the grid: the arrow keys move between actions (left and right follow the reading direction), Up from the first
  row goes to the search field, Home and End jump to the first and last action, Enter or Space runs one.
- In the search field: typing filters, Enter runs the first match, Down moves into the grid. "No matching action"
  is shown when nothing matches.
- Every action is a link or a button with its visible label as name; icons are `aria-hidden`.
- "Copied", errors and the pastebin's progress are announced through live regions (`role="status"`).
- The pastebin choice is a radio group with a label; the warning is tied to the publish button with
  `aria-describedby`.
- The QR code has `role="img"` and a label that includes the address, which is also printed below it.

## Sizes, contrast, motion

- Phones: the dialog is a bottom sheet; tiles are at least 76 px high, the close and back buttons 44 px.
- Default colours meet 4.5:1 for text in both themes; brand colours appear only on hover and focus and were picked
  in light and dark variants.
- `prefers-reduced-motion: reduce` removes every transition and the press effect.
- `forced-colors: active` (Windows high contrast) draws borders in system colours.
- Text follows the page's font size; the layout reflows down to 320 px wide.

## Checking

1. Keyboard only: Tab to the button, Enter, arrows, Esc; focus must come back to the button.
2. A screen reader (NVDA, VoiceOver): the dialog's name, each action's name, "Copied" announced.
3. 200 % zoom and 320 px width: no horizontal scrolling inside the dialog.
4. Dark theme and Windows high contrast.
