# Mijn KVK footer

## Why

Board kvk/PtFooter (design-system #1380) draws the Mijn KVK footer as the designed footer: a brand column
with a line and the button "Contact en openingstijden", a contact column, "Snel naar" and "Over deze
website", and the demo line in the bottom band. The example site carried a short description and two
contact lines only.

## What changes

Generic: a portal may name its own light logo for the dark footer band (`logoInverse`; an example site
names it as `logoInverseAsset`, bound like `logoAsset`). The site states it after the set's light logo; a
portal without one keeps the set's. A portal that follows the house style drops it with its other brand
fields.

Configuration: `mijn-kvk` writes the footer (`description`, `cta`, `contact`, `colophon`, Dutch and
English) and two footer menus (position 1), and the white KVK mark `example-sites/kvk-logo-light.svg`. `tests/example-site.spec.mjs` accepts `/toegankelijkheid`,
the statement every portal serves.
