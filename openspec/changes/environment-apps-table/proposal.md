# Proposal: environment-apps-table

## Why

Board conduction/PtEnvironment draws the apps of a client's environment as a
table: per app its mark and name, version, what is available, its state, its
use and one action, with "Plan alle updates" beside the heading. The page drew
them as the card of board conduction/PtHome, without the "Beschikbaar",
"Gebruik" and "Actie" columns and without the button (portaliq#5242, point 3).

## What changes

- The apps block (`nlOwnApps`) may take `display: table`. It then draws the
  board's columns, and an action column when an `actions` map gives a link for
  a row's state kind (`planned`, `trial`, `update`, `current`, or `default`).
- The block's server projection keeps a map prop two levels deep, so a map of
  links with their labels per language reaches the page.
- mijn-conduction's environment page draws its apps as that table, with
  "Plan alle updates", "Bekijk het plan" for a planned update and "Plan de
  update" for one that is ready.

## Out of scope

- A "Details" action per app: the site has no page per app yet.
- The address facts as key/value pairs (portaliq#5242, point 2).
