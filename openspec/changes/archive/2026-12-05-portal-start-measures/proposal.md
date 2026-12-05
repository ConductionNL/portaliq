# The start page's measures after the first run

## Why
The first compdiff run of board kvk/PtStart (5 Dec 2026) found the page title at 36px instead of the
set's 44px, the task tiles' names at 18px instead of 20px, the list of checks in black instead of the
website text colour and the sign-in card's button in the primary colour where the board draws the
action colour.

## What changes
- An `nlHeading` at level 1 takes `--nldesign-website-heading-1-font-size` when a set names it.
- The tiles look keeps its own name size and gives its heading `--nldesign-website-heading-2-font-size`.
- A list of checks writes in `--nldesign-website-color-text` when a set names it.
- The outline sign-in card's button takes `--nldesign-website-signin-button-color` when a set names it.

Each falls back to today's value, so a set that names none is unchanged. KVK names them in thematiq's
kvk set.
