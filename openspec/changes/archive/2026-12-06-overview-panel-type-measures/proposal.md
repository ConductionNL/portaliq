# The overview's closing row may take the website's title sizes and spacing

## Why
Measured on board kvk/PtHome (compdiff, report 20261206-0201): the closing row's panel titles take the
heading-3 measure 24/30 where the board has 22/26.4 for "Klopt je inschrijving nog?" and 20/24 for the
side column ("Je organisatie", "Zo herken je KVK", "Hulp nodig?"): 8 high flags over four cards. The
side column is spaced at 12 where the board has 10, the facts check's intro sits 13 under its title where
the board has about 19, and the tinted block lacks the board's 1px edge in its own tint.

## What changes
- Generic, each optional and neutral when unset (fallback = what the element takes today):
  - `--nldesign-website-account-check-title-font-size` / `-line-height` on the facts check's title.
  - `--nldesign-website-account-aside-title-font-size` / `-line-height` on every side column title.
  - `--nldesign-website-account-aside-gap` between a side column panel's title, terms and text
    (fallback 0.75rem).
  - `--nldesign-website-account-check-intro-gap` above the facts check's intro (fallback the small block space).
  - `--nldesign-website-account-aside-tint-border-width`: an edge in the tint's own colour on a tinted
    block (fallback 0).
- KVK configuration (thematiq kvk token set, separate PR): 22px/26.4px, 20px/24px, gap 10px, intro gap
  16px, tint edge 1px.
