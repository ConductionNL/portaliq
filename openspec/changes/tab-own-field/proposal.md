# Tab own field

## Why

Board commonground/PtTickets draws four tabs over the tickets: Open, Wacht op
jou, Gesloten and Storingen en onderhoud. The first three read the ticket's
status; the fourth reads what kind of request a ticket is (an outage). Tabs
over a collection table read one field for every tab (`tabs.field`), so the
fourth tab could not be drawn.

## What changes

- A tab of a collection table (`blockLayout[].tabs.items[]`) MAY name its own
  `field`, a plain field name; it then reads that field in place of the tabs'
  field, for its rows, its count and the counted line.
- `PortalBlockLayoutTabs` keeps a valid `field` and drops a bad one; the
  register schema documents it (register 0.242.0, portal 0.125.0).
- mijn-commonground adds the tab Storingen en onderhoud (requestType
  `storing`).

## Not in this change

pipelinq projects `requestType` on the client's tickets in its own PR; until
that release the tab reads 0.
