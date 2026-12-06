# Proposal: a detail block may draw its facts as pairs, with one link beside its heading

## Why
Board kvk/PtStatus draws "Wat KVK heeft vastgelegd" as two columns of facts, each a small grey label over its value in
bold, with no rule under the heading or between the facts, and "Al je gegevens" at the right of the heading. The
detail block only draws its facts as ruled rows (label left, value right), and a laid-out block has no heading link.
compdiff flags the card on structure, a separator the board lacks and a missing heading action.

## What changes
- `blockLayout[].display` takes `pairs` on a `detail` block: the facts draw as label-over-value pairs in two columns
  (one column under 36em), without rules. Tokens: `--nldesign-website-record-pairs-row-gap` (20px),
  `-column-gap` (24px), `-key-font-size` (0.8125rem), `-key-font-weight` (normal), `-key-color` (muted),
  `-value-font-weight` (bold).
- `blockLayout[].link` (`{label, labels, route}`) on a `detail` block: one in-site link at the end of the heading.
  A route out of the site (`//...`, `https://...`) is left out; on another block type the key is dropped.
- register 0.192.0, portal schema 0.82.0 (additive).
- mijn-kvk sets both on its case page detail block (route `/mijn/details`).

## Impact
Opt-in per portal: a detail block without `display: 'pairs'` or `link` draws exactly as before. Only mijn-kvk sets
them; zuiddrecht.json and every other site are untouched.
