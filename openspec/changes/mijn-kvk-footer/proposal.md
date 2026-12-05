# Mijn KVK footer

## Why

Board kvk/PtFooter (design-system #1380) draws the Mijn KVK footer as the designed footer: a brand column
with a line and the button "Contact en openingstijden", a contact column, "Snel naar" and "Over deze
website", and the demo line in the bottom band. The example site carried a short description and two
contact lines only.

## What changes

Configuration only: `mijn-kvk` writes the footer (`description`, `cta`, `contact`, `colophon`, Dutch and
English) and two footer menus (position 1). `tests/example-site.spec.mjs` accepts `/toegankelijkheid`,
the statement every portal serves.
