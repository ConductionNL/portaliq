# Proposal: block-note-above-its-block

## Why

Board commonground/PtCredentials draws a summary line over the list of access details: how many
wait to be viewed, how many rotations run and how many expired. A portal note today stands under
its block, in the side column, in the row under the page or on the action card. None of those
places is above the list, so the line could not be drawn where the board puts it (portaliq#5380,
gap 1 of rc-4's progress note).

## What changes

- A note without a `place` may say `at: top`: it then stands above its own block instead of under
  it. Without `at` it stands under its block, as every block note did before.
- A block note may count the rows of its block (`counts`), as a side-column note already does, and
  is drawn only once those rows are known.
- mijn-commonground places the counted summary line above keepiq's `credentialHandovers` list, in
  Dutch and English.
- A count may name instead of number: `names: {field}` reads the distinct values of a field over
  the rows as a list in the page language. "Wie mag bekijken" names the administrators from the
  `recipients` keepiq already answers on every row.

The backend already keeps `at: top` and `counts` on every note; it now also keeps a `names` part,
and the register describes both. Content stays configuration over the generic page (ADR-109, ADR-017).

## Out of scope

The board's plural wording ("2 staan klaar, 1 rotatie loopt") needs plural words for a count, which
notes do not have; the line reads "Staat klaar: 2 · Rotatie loopt: 1 · Verlopen: 1" until they do.
The other gaps of portaliq#5380 (the "Staat klaar" highlight, the log and the head buttons) are separate steps of that story.
