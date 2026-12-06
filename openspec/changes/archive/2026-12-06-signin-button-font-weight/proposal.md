# Proposal: the sign-in card's button may take the set's weight

## Why
On a site with a designed header the outline sign-in card's button is set in 600. Board kvk/PtStart draws the "Inloggen" button of the "Mijn KVK" card in 500. compdiff reads a 600 label as a title row and flags the button on kvk-PtStart ("header (title row) absent / present").

## What changes
- A generic token `--nldesign-website-signin-button-font-weight` sets the weight of the outline sign-in card's button on a designed site.
- Without it the button stays 600, so every other set and demo is unchanged.
- The kvk set (thematiq) sets it to 500.
