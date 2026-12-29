# Proposal: figure-subset-counts

## Why

Board commonground/PtStart draws the Tickets figure as "4" with the note "open tickets, 1 wacht op jou". A figure can count its rows and fill a note from the one row behind its value, but it cannot count part of its rows. So the note could only say "open tickets", and the client could not see that a ticket waits on them.

## What changes

- A figure MAY declare `counts`: at most three entries of `{field, values, as}`, the same shape as a page head's `counts`. Each counts the rows of the figure's source whose `field` holds one of `values`, over all rows of the source.
- A figure MAY declare `noteCounted` (per language in `noteCounteds`), a note that names those counts as `{as}`. It shows while the figure has a value and every count it names is above zero. Otherwise the figure's plain `note` stands, so the page never says "0 wacht op jou".
- mijn-commonground's Tickets figure counts the tickets with status `awaiting_customer` and reads "open tickets, 1 wacht op jou".
- Register 0.258.0, portal 0.141.0. Additive: a portal without `counts` draws as before.

## Out of scope

The board's "1 gepland" chip on the same card. pipelinq's client requests have no planned status, so there is nothing to count yet.

Story: ConductionNL/portaliq#5086.
