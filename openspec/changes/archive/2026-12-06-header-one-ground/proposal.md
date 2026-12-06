# Proposal: header-one-ground

## Why

Board kvk/PtHeader draws the header as one white block (`<header>` with a white ground) that holds
the brand stripe, the grey utility bar, the lockup row and the tab row. portaliq leaves the
`<header>` transparent and paints white on the lockup band (`.ac-header__navigation-main`). On a
white page that is the same picture, but on the signed-in pages the page ground is grey: the board's
header reads as a 1440x168 card and the live header does not, so compdiff counts it missing on
kvk-PtHome, kvk-PtMessages and kvk-PtCompany (1 high each), and the header's own measurements never
run.

## What changes

- An opt-in `--nldesign-website-header-one-ground: on` (style query): the header element takes the
  header colour and the lockup band goes transparent, so the header is one block holding its bands.
  A set that does not opt in keeps its header exactly as it was.

## Impact

portaliq `css/site-theme.css` only. thematiq's kvk set opts in in a follow-up.
