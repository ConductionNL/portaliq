# The apps block may draw as a grid of tiles

## Why
Board commonground/PtStart draws "Apps" as tiles: a mark over each app's name, four in a row, with
"Beheren" beside the heading and no rule under it. The apps widget drew a plain list (one line per app)
or the conduction/PtHome card (a row per app with version and state).

## What changes
- `nlOwnApps` takes `display: "grid"`: the card's head (label, link) and empty text, then the apps as tiles
  (mark over name, no version or state), the lede line under the tiles. Columns, gap and name size are
  theme tokens (`--nldesign-website-own-apps-grid-columns` default 4, `-grid-row-gap`, `-grid-column-gap`, `-grid-name-font-size`);
  the mark keeps the card's mark tokens. `card` and the plain list are unchanged.
- mijn-commonground's Apps widget: `display: "grid"`, link "Beheren" / "Manage" to its environment page,
  an empty text in nl and en.

The board's per-app coloured icons need an icon per app in stackiq's apps list; until then the mark is the
app's initials in the set's mark colour (left as a gap).
