# Proposal: rows-callout

## Why

Board zuidwaard/PtProject ends the card "Geld en subsidie" with a callout
under the money lines: when the subsidy is paid out and which year's amounts
apply. The text belongs to the client's project, so it is data, but a rows
block could only show it as the sub line of one row.

## What changes

- A rows block may declare `calloutField`. A row's text in that field stands
  as a callout at the foot of the block (info mark, light tint, role note),
  not in the row.

## Impact

- `DisplayKeys.php` keeps `calloutField` for rows; `displays.js` gives each
  row its `callout`; `DateRows.vue` draws the callouts after the list.
- Any contributing app may use it; planninq's client money lines use it for
  the subsidy payout note.
