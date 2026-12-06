# A menu item may take a fixed box, a gap and a shadow mark

## Why
Measured on boards kvk/PtStart, kvk/PtSignIn, kvk/PtHome, kvk/PtMessages and kvk/PtCompany (compdiff,
report 20261206-0426): the board draws each menu item as a 52 px box with no vertical padding and the
label on its own 19.2 px line, 4 px between the items, and marks the page on screen with a 4 px inset
shadow. Live, an item is 15 + 24 + 15 px of padding and line, the list has no gap and the page on screen
carries a separate 4 px bar, so the tab strip shows five flags on every Pt board.

## What changes
- Generic, each optional and neutral when unset, on a portal with the designed header:
  - `--nldesign-website-nav-gap`: room between the menu items (fallback: the design system's list gap).
  - `--nldesign-website-nav-item-height`: a menu item's height (fallback auto).
  - `--nldesign-website-nav-item-display`: `flex` centres the label in that height (fallback block).
  - `--nldesign-website-nav-current-bar-size`: the bar under the item on screen (fallback 4px; the
    in-line bar of a set with `--nldesign-website-nav-current-in-line` keeps its formula).
  - `--nldesign-website-nav-current-shadow`: a shadow on the item on screen (fallback none).
- KVK configuration (thematiq kvk token set, separate PR): gap 4px, item height 52px, display flex,
  padding-block 0, padding-inline 14px, line height 19.2px, bar 0px, shadow `inset 0 -4px 0 #aa418c`.
