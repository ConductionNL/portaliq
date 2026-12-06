# Dated task rows take their text from a list of rows, and their measures from the theme

## Why
On the Mijn KVK overview (board kvk-PtHome) each task row shows a line of text under its title. The kvk seed now stores a request's missing items as rows (`{item, received}`), as the schema wants, and a text field could only read plain strings, so the line disappeared and the panel measured 227 high instead of 295. compdiff also flags the badges (24 high, weight 500, their own colours on the board), the panel's rhythm (20/24 padding, 18px rows, a light divider) and the buttons (2px edge, no underline, 44px in a task row).

## What changes
- A dated-rows `textFields` entry MAY be a dotted path (`missingItems.item`): a list yields the named key of each of its rows. The projection keeps a path when the collection projects its first field.
- Optional tokens on the task rows, each falling back to today's value: `--nldesign-website-account-task-panel-padding-block`, `-row-padding-block`, `-first-row-padding-start`, `-divider-color`, `-title-font-size`, `-title-font-weight`, `-text-gap`, `-body-font-size`, `-body-font-weight`, `-body-line-height`, `-meta-color`, `-meta-font-weight`, `-meta-opacity`, `-date-day-font-family`, `-date-day-font-size`, `-date-day-line-height`, `-date-month-gap`, `-date-month-color`, `-date-month-opacity`, `-badge-padding`, `-badge-color`, `-badge-font-size`, `-badge-font-weight`, `-badge-line-height`, `-badge-warning-color`, `-badge-warning-background`, `-badge-info-color`, `-badge-info-background`, `-button-min-height` (all `--nldesign-website-account-task-*`).
- An own-area button takes a plain face (edge `--nldesign-website-account-button-border-width`, weight `--nldesign-website-account-button-font-weight`, no underline) only where the theme sets `--nldesign-website-account-button-plain: on` (a style query).
- mijn-kvk: `textFields: ["missingItems.item"]`.

## Impact
A theme that sets none of the tokens and a block with plain text fields render as before, so Zuiddrecht and the other portals are unchanged.
