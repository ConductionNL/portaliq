# Proposal: conduction-access-details-board

## Why

Board conduction/PtCredentials draws the access details page with a summary line over the list, a
"Staat klaar" highlight for the first value that waits, and the names of the people who may view
under "Wie mag bekijken". mijn-conduction drew none of the three, while mijn-commonground already
does (block-note-above-its-block, block-note-from-a-row). Story portaliq#5232.

## What changes

- mijn-conduction's keepiq:credentialHandovers block gets the summary line ("Staat klaar: n ·
  Rotatie loopt: n · Verlopen: n"), the "Staat klaar" highlight with its "Nu bekijken" button, and
  the recipients named in "Wie mag bekijken", nl and en.
- Configuration only, in `lib/Settings/sites/mijn-conduction.json`, on the shape mijn-commonground
  already uses, so both portals keep one manifest shape for this page.

## Not in this change

The board's two head buttons (Vraag rotatie aan, Bekijk wat klaarstaat) and the "Logboek" timeline
need a rotation request form, an anchor and a log source; the signed-in render check at 1440 and
390 px needs the reference stack. Both stay on portaliq#5232.
