# A messages block may show a notice for the open record's status

## Why

Board commonground/PtTicket draws a banner above the reply field of a ticket
that waits for the client: "Wacht op jou. Geef akkoord of stel een vraag, dan
gaan we verder." The ticket page cannot draw it: no block on a record page shows
only for a status of the open record, so the line would stand on every ticket
or on none (portaliq#5267, gap 6).

## What changes

- A messages block (`blockLayout[]`, type `messages`) MAY carry `askNotices`:
  a map from a status of the open record to a notice `{text, texts?}`, with
  `texts` per language. The site draws the notice for the record's status
  above the reply form, in the page language; any other status draws none.
- The status is read from the record's `status` field.
- `PortalBlockLayoutHistory` keeps `askNotices` (at most twelve statuses, text
  only, no markup), and `blockLayout.js` resolves it to the page language.
- mijn-commonground's ticket page sets the notice for `awaiting_customer`.

## Not in this change

Notices on other block types, and notices for fields other than `status`.
