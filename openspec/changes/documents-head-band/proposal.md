# Proposal: documents-head-band

## Why
Board conduction/PtDocuments draws the documents page's eyebrow, heading and lead in a white head
band that runs to both edges of the window, with a rule under it, above the grey page ground. The
site can paint rows on a band, but only on the light primary tone or in two halves, so the head of
the documents pages stood on the page ground. Story ConductionNL/portaliq#5264.

## What changes
- A row band may take a third tone, `surface`: the page's surface colour with a rule under the band.
  A set may name `--nldesign-website-band-surface` and `--nldesign-website-band-surface-rule`.
- The six documents pages of mijn-conduction (Documenten, Contracten and Facturen, nl and en) put
  their head rows 0 and 1 on a surface band.

## Not in this change
The search on the right of the head band ('Zoek op naam of factuurnummer'): the search stays in the
"Alle documenten" card for now and moves in a follow-up change on the same story.
