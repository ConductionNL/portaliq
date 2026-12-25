# The page head opens a behind-button form once

## Why

On Mijn Conduction's Tickets page "Nieuw ticket" shows twice: as the primary button beside the
title (pageHeads `organisationRequests`, action `createRequest`) and again as the stray button of
the behind-button action block under the tickets card. Board conduction/PtTickets draws it once,
in the head. The export button already follows that rule (`exportOverTable`).

## What changes

- An action block that keeps its form behind a button (`behindButton`) draws no button of its own
  when a page head button names the same call to action. The head button opens the form, as it
  already did; cancelling closes it.

## Installed portals

No portal-level field changes: the rule reads the `pageHeads` and `blockLayout` an installed
mijn-conduction already has.
