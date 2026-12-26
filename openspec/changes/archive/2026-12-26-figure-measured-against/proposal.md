# Figure measured against a second source

## Why

Board commonground/PtStart measures two key figures against what the client
contracted: Gebruikers reads "8 licenties vrij" under 412 users, Opslag reads
"van 2 TB" under 1,84 TB with a "Bijna vol" chip. The figure's own row (the
environment in stackiq) holds only what is used; the seats and the storage
belong to the subscription, a row of another app's collection. A figure could
read one source only, so these notes stayed fixed text and the storage chip
could not follow the quota.

## What changes

- A figure MAY carry `against`: a second source (`app`, `collection`, a
  required `field`, and optionally `aggregate`, `format`, `where`), read like
  a field figure.
- `noteFrom` gains two placeholders: `{against}`, the other value in its own
  format ("2 TB"), and `{left}`, what remains of it, never below zero ("8").
  A note with only these placeholders needs no row behind the figure. While
  the other source is unknown or unreadable the plain `note` stands.
- A state rule MAY carry `share: true`: its `from`/`below` then hold the
  figure's number as a percentage of the other value ("Bijna vol" from 90).
  A share rule never holds while the other value is unknown or zero.
- The block reads each collection once, the figure sources and the `against`
  sources together.
- `PortalOverviewFigures` keeps `against`, `PortalFigureStateRules` keeps
  `share`; the register documents both (register 0.238.0, portal 0.121.0).

## Not in this change

The data and the site config: shillinq's `subscriptions` collection does not
expose the contracted seats or storage yet, so mijn-commonground cannot name
them. A follow-up in shillinq (or the seed) adds those fields; the site then
sets `against` on its users and storage figures.
