# Proposal: environment-handover-list-commonground

## Why

Board commonground/PtEnvironment draws the "Toegangsgegevens" card in the side column with "2 staan klaar" beside its heading and a line for each open handover. mijn-commonground shows only the card's text and a link, so a client cannot see which keys and passwords wait for them before opening the credentials page (portaliq#5269). mijn-conduction already has the list through the widget `nlOwnHandovers` (environment-handover-list).

## What changes

- mijn-commonground places the existing `nlOwnHandovers` widget in the access-details card of its environment page, the same way mijn-conduction does: the widget draws the heading with the count, the card keeps its text and link.
- The card's own title goes, because the widget draws the heading.

## Impact

- Changed: `lib/Settings/sites/mijn-commonground.json` (the access-details block note), `tests/environment-handover-list.spec.mjs` (checks both sites).
- No new widget, no schema change, no register version bump.

## Also

- The side column gains the planned-update card of the board: the existing `nlOwnMaintenance` widget under the heading "Update gepland" ("Update planned"), above the access-details card, with the link to move it. The heading is a new string in all four site catalogues.
