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
- A search field widget, `nlSearchField`, that narrows a documents list elsewhere on the page. The
  list names the field's target in its new `searchFrom` and then draws no field of its own.
- The six documents pages put the search ('Zoek op naam of factuurnummer', on the contracts pages
  'Zoek op naam of contractnummer') on the right of the head band, aimed at their Alle documenten
  list.

## Not in this change
The linked client's invoices and the 390 px render against board conduction/PtDocumentsPhone; both
follow on the same story.
