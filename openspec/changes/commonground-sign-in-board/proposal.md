# Proposal: commonground-sign-in-board

## Why

Board commonground/PtSignIn draws the sign-in of mijn-commonground on a dark blue ground (rgb(20, 52, 98)) with an inset brand panel and a borderless white card. Today the page uses the yellow accent panel, a half-width panel without radius and a bordered card (portaliq#5789).

## What changes

- The split sign-in reads four more set tokens, each falling back to today's value: `--nldesign-website-signin-panel-width` (the panel's column), `-panel-margin`, `-panel-radius` and `-card-border-width`.
- `mijn-commonground.json` sets the page and panel ground to #143462, the panel text to white at 36 px, a 568 px panel with a 24 px radius, and a card with a 24 px radius and no border. Its panel no longer asks for the accent tone.

## Impact

- CSS: `css/site-theme.css` (split sign-in). Configuration: `lib/Settings/sites/mijn-commonground.json`. No PHP.
- Other portals are unchanged: without the tokens the split keeps two equal columns, a square panel and a 1 px card border.
