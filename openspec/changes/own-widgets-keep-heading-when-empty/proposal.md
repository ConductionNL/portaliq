# The usage and facts blocks keep their heading when they have nothing to show

## Why
Board commonground/PtStart draws "Opslag en gebruikers" and "Contract en facturen" as headed cards. A
signed-in render of mijn-commonground (portaliq#5266) showed both as a bare "Er is hier nog niets te zien."
when the visitor had no rows yet, and the same for a failed read: the usage widget (`nlOwnUsage`) and the
facts widget (`nlOwnFacts`) drew their heading only when they had lines. The visitor could not tell which
block was empty. The health, apps and tickets blocks on the same page already keep their heading.

## What changes
- The support line above the footer may carry `translations[locale]`, projected by the server and read in
  the page language by the signed-in area; mijn-commonground gives it English words.
- `nlOwnUsage` and `nlOwnFacts` draw their heading, with its link, in every signed-in state: with lines,
  with nothing to show yet and when the read failed. Signed out they still show only the sign-in prompt.
- No change to what they read or to the words of the empty and failed lines.
