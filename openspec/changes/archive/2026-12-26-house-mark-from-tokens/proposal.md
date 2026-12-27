# The house mark takes its shape from the portal's tokens

## Why

The hexagon is Conduction's mark and no other set's. Eight marks in the site bundle drew it as a
fixed `clip-path`, so every portal showed Conduction hexagons: on mijn-commonground the 'Hoort bij'
rows of an open ticket (board commonground/PtTickets), the state mark of a figure on PtStart, the
heading eyebrow and the account, team and maintenance marks. Commonground draws its own marks as
diamonds (its tab counts, list numbers and people initials already take that shape from tokens).

## What changes

- One token, `--nldesign-website-house-mark-clip-path`, gives the shape of the house mark: the
  heading eyebrow (App.vue), the figure state mark, the greeting eyebrow, the link rows mark, the
  own-account, own-team and maintenance marks. Unset, the mark is a plain block (`none`).
- mijn-conduction sets it to the pointy-top hexagon, so Conduction reads as before.
- mijn-commonground sets it to its diamond.
- No register or schema change.

## Installed portals

`tokens` is a portal-level field: on an installed mijn-conduction and mijn-commonground, PUT
`--nldesign-website-house-mark-clip-path` from `lib/Settings/sites/<portal>.json` (or reload the
site where the reload applies portal-level fields).
