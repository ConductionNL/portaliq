## Why
A ticket's page in the client portal does not yet look like board conduction/PtTicket (portaliq#5335): the head has no band or overflow button, and the Tijdlijn has no card.

## What changes
- A head band and an overflow menu on the record head, set by the portal (tokens `--nldesign-website-record-head-band-*`, head `menu`).
- A timeline block may stand in a card (`card: true`).
- mijn-conduction sets both on the ticket page.
- Still open, continued by the next run: the reply card with the attachment line, the extra "Reageren" in Details, and the "Hoort bij" card.

## Impact
portaliq site bundle and the register (schema 0.269.0). No other app changes.
