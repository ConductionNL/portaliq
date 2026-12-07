# Proposal: a steps block may draw only the steps a case reached, with a count line

## Why
Board kvk/PtStatus draws "Zo is het gegaan" with only the steps the case went through, and "5 van 5 stappen klaar" at
the right of the heading. The steps block draws every status of the case type, including the ones the case never
reached and ends it did not take (Wacht op aanvulling, Geweigerd, Ingetrokken), and has no count. compdiff flags the
card's structure.

## What changes
- `blockLayout[].reached` (boolean) on a `steps` block: true draws only the steps that are done or current.
- `blockLayout[].count` (with `counts` per language) on a `steps` block: a line at the end of the heading row, with
  `{done}` (the steps done) and `{total}` (the steps drawn) filled in. Token: none; the line reads 14px at weight
  300 in the muted text colour, as board kvk/PtStatus draws it (amended after the live measurement).
- On another block type both keys are dropped; `reached` is kept only as true.
- register 0.194.0, portal schema 0.84.0 (additive).
- mijn-kvk sets both on its case page steps block ("{done} van {total} stappen klaar").

## Impact
Opt-in per portal: a steps block without these keys draws exactly as before. Only mijn-kvk sets them; zuiddrecht.json
and every other site are untouched.
