# The own area may take the website's type and top spacing

## Why
Measured on board kvk/PtHome (compdiff, report 20261206-0048): the overview tiles' titles are drawn in
Roboto with a 28 px line box where the board has Ciutadella 20/24 (12 high flags over six tiles), the
greeting heading has a 52 px line box where the board has 43.2 (36 × 1.2), and the whole column starts
24 px higher than the board, which keeps the title 48 px under the header.

## What changes
- Generic, each optional and neutral when unset:
  - `--nldesign-website-quick-tile-label-font-family` on the own area's quick tiles (fallback: inherit,
    today's face).
  - `--nldesign-website-account-greeting-line-height` on the greeting's h1 (fallback: Utrecht's
    `--utrecht-heading-1-line-height`, then inherit: exactly what the heading computes today).
  - `--nldesign-website-account-content-padding-block-start` on the own area's content column (fallback 0,
    the column has no top padding today).
- KVK configuration (thematiq kvk token set, separate PR): Ciutadella face and 24px line box for the tile
  titles, 43.2px greeting line box, 24px content top padding.
