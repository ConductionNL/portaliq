# The menu bar may run edge to edge

## Why
Measured on boards kvk/PtStart, kvk/PtSignIn, kvk/PtHome, kvk/PtMessages and kvk/PtCompany (compdiff,
report 20261206-0119): the boards draw the header menu as one bar 1440 wide and 54 high (x 0, y 114),
its first item on the content edge (x 114) and 32 px between the items. Live, the menu is only as wide as
its items (x 114, 688 wide, 52 high) with 28 px between them, so compdiff cannot pair the tab strip and
reports it missing and extra on every board.

## What changes
- Generic, each optional and neutral when unset, on a portal with the designed header:
  - `--nldesign-website-nav-padding-inline`: a menu item's side room (fallback 14px, today's value).
  - `--nldesign-website-nav-bar-bleed`: how far the menu bar runs past its column on both sides; it takes
    the same room back as padding, so the items stay where they are (fallback 0px).
  - `--nldesign-website-nav-bar-min-width`: the menu bar's least width, so it can fill its column first
    (fallback auto).
- KVK configuration (thematiq kvk token set, separate PR): item room 16px, item padding-block 15px
  (54 px bar), bleed `max(0px, calc((100vw - 1212px) / 2))`, min width `calc(100% + 2 * bleed)`.
