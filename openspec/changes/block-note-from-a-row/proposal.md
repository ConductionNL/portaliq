# Proposal: block-note-from-a-row

## Why

Board commonground/PtCredentials draws a "Staat klaar" highlight above the list: the first access
detail that waits to be viewed, when it expires, and a warning to open the password vault first.
A note can be filled from the open record, but a list page has no open record, and a block took
only one note. Builds on block-note-above-its-block (portaliq#5596). Part of portaliq#5380.

## What changes

- A block may carry several notes: every note above it (`at: top`) in the portal's order, and the
  first one under it.
- A note at a block with `fromRecord` MAY name `fromRow: {field, in}`: it is filled from the first
  of the block's rows whose field is one of those values, and draws nothing while the rows are
  unknown or no row matches.
- mijn-commonground places "Staat klaar" above keepiq's list: the label of the first handover with
  status `sent`, its expiry in words, and the vault warning, in Dutch and English.

- The note's button (`action`) opens the block's row action of that name for the row the note was
  filled from, through the page's own row-action path (`onRowAction`), so keepiq's sensitive
  `revealCredential` keeps its trust step and its dialog. The highlight reads "Nu bekijken".

## Out of scope

The board words the button after the item ("Bekijk de API-sleutel"); note labels take no
placeholders, so it reads "Nu bekijken" for now.
