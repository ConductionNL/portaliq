# The organisation button's label may take the set's colour

## Why
compdiff 20261206-0707 (kvk-PtHome) flags the colour of the button "Organisatie: Bakkerij De Gouden Korst, eigenaar": #343434 on the board, black live, because the button inherits the page's text colour.

## What changes
- `--nldesign-website-account-greeting-organisation-color`, falling back to the inherited colour as today.

## Impact
A set without the token renders as before.
