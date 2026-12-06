# Proposal: footer-one-ground

## Why

Board kvk/PtFooter (and every kvk Pt board that carries it) draws the footer as one block on the
footer colour, with the legal bar nested inside it on a deeper colour. portaliq paints the footer
colour on the content band, so the legal bar is a sibling of that band. A reader sees the same
picture, but compdiff pairs components by nesting depth: the board's colophon (depth 1) and the
live colophon (depth 0) never pair, and every kvk Pt board counts it as missing and extra (2 high).

## What changes

- An opt-in `--nldesign-website-footer-one-ground: on` (style query): the footer element takes the
  footer colour and the content band goes transparent, so the footer is one block holding both
  bands. A set that does not opt in keeps its footer exactly as it was.

## Impact

portaliq `css/site-theme.css` only. thematiq's kvk set opts in in a follow-up.
