# Proposal: a note's figure may draw as a line with a bar of the term

## Why
Board kvk/PtStatus draws "Termijn" as one line ("Klaar op dag 9 van 14" at the start, "uiterlijk 9 december" at the
end) with a bar under it that shows how far the term has run. A note filled from the record draws its figure large
("Dag 5 van 5" at 28px), so the card reads differently from the board.

## What changes
- `blockNotes[].figureDisplay: 'bar'` on a note filled from the record: the figure is a line (15/500) with its figure
  note at the end, and under it a bar filled to the term's day over its days. Without a running term the line draws
  and the bar does not. `large` (the default) keeps today's figure.
- `termProgress(record, term, today)` gives the fraction, counted as `termValues` counts the day.
- Every measure is a token with the board's value as fallback: `--nldesign-website-note-figure-line-*`,
  `--nldesign-website-note-bar-height` (8px), `-radius` (0), `-track`, `-fill` (falls back to the set's checklist done
  colour, then currentColor).
- register 0.198.0, portal schema 0.88.0 (additive).
- mijn-kvk's Termijn note sets `figureDisplay: 'bar'`.

## Impact
Opt-in per note: a note without the key draws as before, and every other site's notes project byte-identically
(checked against development). Zuiddrecht is untouched.
