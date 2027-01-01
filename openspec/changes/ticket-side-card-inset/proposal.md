# A side note may carry its own inset

## Why

Board conduction/PtTickets draws the three cards beside the tickets list ("Storing? Bel direct.", "Je afspraken", "Deze maand") with 24 px inner spacing. The site's other side cards draw 20 px, and `tests/page-ground-surfaces.spec.mjs` pins the site token `--nldesign-website-note-aside-padding` at 20 px for them. Changing the site token would move every other page's side cards, so the tickets page needs its own value (story portaliq#5790, measured on workspace-demo run 53122521220: 20 px against the drawn 24).

## What changes

- A note in `blockNotes` may say `inset`: one to four px or rem lengths, as CSS padding. The side card then uses it; without one it keeps the set's inset. Any other value is ignored, so a note cannot carry arbitrary CSS.
- mijn-conduction gives its three ticket side cards `inset: 24px`.
- The register describes `inset` (version 0.290.0).

## Out of scope

The other flags of the PtTickets measurement (the Tickets card title row, its side padding and the table width) stay with portaliq#5790.
