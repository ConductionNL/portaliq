# A collection table block names its own words per value

## Why

Board conduction/PtTickets reads ticket priorities as P1 to P4, the scale of Conduction's support
agreements. pipelinq names them Urgent, Hoog, Normaal and Laag for every portal, and those words
are right for a municipality's or an installer's portal. The words belong to one portal's table,
not to the app.

## What changes

- A `collection` blockLayout entry may carry `valueLabels`: `{field: {value: word}}`. The words
  replace the app's words for those values in that table only: on the column (the cell and its
  badge) and on the field config (the filter choices and the card).
- The server keeps plain field names with string words only (`PortalBlockLayoutValueLabels`);
  the register schema describes the field.
- mijn-conduction's tickets table reads priorities as P1 (urgent), P2 (high), P3 (normal) and P4 (low).

## Installed portals

`blockLayout` is a portal-level field: a site reload does not apply it. On an installed
mijn-conduction, PUT the tickets entry's `valueLabels` from `lib/Settings/sites/mijn-conduction.json`.
