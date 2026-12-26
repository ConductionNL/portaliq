# A detail block words and renders its own fields

## Why

Board conduction/PtTicket shows when a ticket was reported as "Gemeld 9 december, 11:20". pipelinq
words that field "Ingediend" and renders it as a numeric date ("18-12-2026"), which is right for its
tickets table and for other portals. The label and the way the moment reads belong to one portal's
detail block, not to the app.

## What changes

- A new cell render `moment`: the day and month in words, the year only when it is not this year,
  then the time ("9 december, 11:20", "9 December 2025, 11:20").
- A `detail` blockLayout entry may carry `fieldWords`: `{field: {label, labels, render}}`, where
  `labels` is a text per language tag and `render` is one of text, date, datetime or moment. The
  detail card reads that label and render for that field over the app's column and field config.
- The server keeps plain field names with usable words only (`PortalBlockLayoutFacts`); the
  register schema describes the field.
- mijn-conduction's ticket details: `occurredAt` reads "Gemeld" (en "Reported") as a moment.

## Installed portals

`blockLayout` is a portal-level field: a site reload does not apply it. On an installed
mijn-conduction, PUT the ticket detail entry's `fieldWords` from `lib/Settings/sites/mijn-conduction.json`.
