# Proposal: block-notes-limit

## Why

mijn-conduction places 13 block notes since the maintenance window card (#4997) was added. The portal schema allowed twelve, so `validate` turned red on main, and `PortalBlockNotes` drew only the first twelve: the thirteenth note, "Laatste wijzigingen" beside the environment, silently disappeared.

## What changes

- A portal may name at most 24 block notes instead of twelve, in the register schema (register 0.256.0, portal 0.139.0) and in `PortalBlockNotes::MAX`.
- mijn-conduction's "Laatste wijzigingen" note drops its line of text, as board conduction/PtEnvironment draws the list under its heading with no text. A note with a widget no longer needs one (#4997).

## Impact

Widening only: every portal that was valid stays valid and draws the same notes.

Story: ConductionNL/portaliq#5085.
