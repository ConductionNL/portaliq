# Proposal: a portal may draw a tasks block as a checklist

## Why
Board kvk/PtStatus draws "Dit kun je nu doen" as a checklist: a square box per task, the done ones ticked and struck
through, a line under each title with a link at its end. The tasks block draws action rows only, so compdiff flags the
card's structure.

## What changes
- `blockLayout[].display: 'checklist'` on a `tasks` block: a square box before each row, the row's line under its
  title and its link (the row's own button label) at the end of that line.
- `blockLayout[].doneWhen` (`{field, in}`) on a `tasks` block: the rows whose field holds one of the values are ticked
  and struck through. Kept only as a field name and 1 to 20 values; on another block type it is dropped.
- Every measure is a `--nldesign-website-account-checklist-*` token whose fallback is the board's value.
- register 0.195.0, portal schema 0.85.0 (additive).
- mijn-kvk sets `display: 'checklist'` on its case page tasks block.
- tests/site-look/record-cards-finished-case.spec.mjs renders the record-card blocks with a finished-case fixture (5 of
  5 steps done, a checklist with a ticked task, facts as pairs, 4 documents), the proof that the generic blocks draw
  the board's finished state when the data holds it.

## Impact
Opt-in per portal: a tasks block without these keys draws exactly as before. Only mijn-kvk sets the display;
zuiddrecht.json and every other site are untouched.
