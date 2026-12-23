# A record head chip takes its look from the portal's tokens

## Why

Board conduction/PtTicket opens a ticket with three chips over the title: the status as a small
hexagon and its words in the status colour ("Wacht op jou", no pill), the priority in an outlined
mono pill with a hexagon in its colour ("P2") and the app in the same pill without a mark
("OpenCatalogi"). The record head draws every chip as the same filled tag, so the ticket head
reads like a plain label row. The tickets table already draws its badges from tokens per value and
per field; the head had no such hook.

## What changes

- `filledHead` returns `chips` beside `badges`: per chip its words, its field and its stored value.
- `chipLook(chip)` gives each chip custom properties that name only tokens: per value
  `--nldesign-website-record-badge-<value>-color` (else the table's `-table-badge-<value>-color`)
  and `-<value>-text-color`; per field a part (`background`, `border-width`, `padding-inline`,
  `font-family`, `font-size`, `font-weight`, `letter-spacing`, `text-transform`, `mark-size`,
  `mark-block-size`, `mark-gap`) over the head-wide `--nldesign-website-record-badge-<part>`.
- The chip draws a mark (`::before`) whose size and shape are tokens; unset, a chip reads as before.
- mijn-conduction sets the tokens for board conduction/PtTicket. No register or schema change.

## Installed portals

`tokens` is a portal-level field: a site reload does not apply it. On an installed mijn-conduction,
PUT the `--nldesign-website-record-badge-*` tokens and `--nldesign-website-record-head-badge-padding`
from `lib/Settings/sites/mijn-conduction.json`.
