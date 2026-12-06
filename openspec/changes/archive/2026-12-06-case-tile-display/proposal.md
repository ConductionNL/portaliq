# A cases block may draw its cases as tiles

## Why
Board kvk-PtHome shows "Waar staan je zaken" as three square white cards: the tag and case number on top, the title, the case type, the step and its name, one segment per step and a note. Live draws the Zuiddrecht folder (`compact`), stretched over the whole width when there is one case (compdiff: a missing 374x223 card, an extra 1164x240 one).

## What changes
- A cases block MAY declare `display: "tile"` (kept by `BoardKeys::casesKeys`): a square card on the own-area panel tokens with the tag left and the number right, the title as the card's one link, the case type, the step position with the status beside it (unless the tag reads it), one segment per step (done, current, the resident's turn, to do) and a note (how a closed case ended, else the day it is ready by).
- Tiles stand in columns from 300px that keep their width when there are fewer cases than columns.
- Optional tokens: `--nldesign-website-account-case-tile-gap`, `-tile-min-height`, `-tile-padding`, `-tile-title-font-size`, `-tile-title-font-weight`, `-tile-step-font-weight`, `-segment-gap`, `-segment-height`, `-segment-todo-color`, `-segment-done-color`, `-segment-current-color`, `-segment-turn-color`, `-tiles-gap` (all `--nldesign-website-account-case-*`), and `--nldesign-website-account-task-badge-success-color` / `-background`. The tag and meta reuse the task badge and meta tokens (task-rows-measures).
- mijn-kvk: "Waar staan je zaken" takes `display: "tile"`.

## Impact
A new display: blocks with `compact`, `row` or none render as before.
