# Record head row action

## Why

Board conduction/PtTicket draws "Zet op opgelost" in the head of an open
ticket. pipelinq declares that as the row action `resolveRequest` on
`clientRequests` (client-request-resolve), offered only while the ticket is
being handled. A record head's buttons could only open a call to action of
the page, so the portal could not draw the board's button.

## What changes

- A record head button (`recordHeads[].buttons`) may name a row action the
  open record offers: an update or endpoint action of the record's collection
  whose `rowWhen` the record meets. It runs on the open record, as the
  record's own row button would: a step under the head for an endpoint action
  or an update that asks input, at once for a transition without fields.
- A record read under a mandate offers no row action to its head.
- Mijn Conduction and Mijn commonground.nu give the ticket head the board's
  "Zet op opgelost" (en "Mark as resolved"), the ticket number as meta and
  "Gemeld op ... Behandeld door ..." as intro.
