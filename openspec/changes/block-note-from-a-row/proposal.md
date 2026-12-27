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

## Out of scope

The highlight's "Bekijk de API-sleutel" button. Revealing is a sensitive row action in keepiq
(`revealCredential`, per item, trust substantial); a note button opens only calls to action of the
page, so the button needs a way to open a row's action from a note. That is the next step.
