# A record head writes a field as a moment

## Why

Board conduction/PtTicket opens a ticket with "Gemeld door Fatima el Idrissi op 9 december, 11:20.
Behandeld door Jules Bakker." The record head's intro fills `{occurredAt}` as a date in words
("21 december 2026"): the time of day is lost and the year is written where the board leaves it out.
The detail card got its own `moment` render in `detail-field-words`; the head's lines need the same.

## What changes

- A record head may name `moments`: up to four record fields its meta line and intro write as a
  moment, the day and month in words, the year only when it is not this year, then the time
  ("9 december, 11:20", "9 December 2025, 11:20"). A date without a time reads as its date.
- The template filler (`fillTemplate`) takes a `moments` option; the head passes its own.
- The server keeps `moments` as a list of plain field names (`PortalRecordHeadBadges`); the register
  schema describes it.
- mijn-conduction's ticket head names `occurredAt` as a moment.

## Installed portals

`recordHeads` is a portal-level field: a site reload does not apply it. On an installed
mijn-conduction, PUT the `clientRequests` head's `moments: ["occurredAt"]` from
`lib/Settings/sites/mijn-conduction.json`.
