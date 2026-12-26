# Proposal: environment-handover-list

## Why

Board conduction/PtEnvironment draws the "Toegangsgegevens" card in the side column of the environment page with "2 staan klaar" beside its heading and one line per open handover. The portal shows only the card's text and a link, so a client cannot see which keys and passwords wait for them before opening the credentials page (portaliq#5293, split from portaliq#5242).

## What changes

- A new widget `nlOwnHandovers` lists the visitor's own keepiq `credentialHandovers` that still wait for them (sent, viewed and not yet confirmed, rotation requested). Each line shows the label, who sent it, and its expiry or state. Beside the heading it shows how many are ready to view.
- It reads only the label, status, names and dates of a row. keepiq's list carries no secret value, and the widget never reads one.
- Without open handovers the widget draws nothing, so the card keeps its text and link.
- mijn-conduction places it in the access-details card of the environment page.

## Impact

- New: `src/site/widgets/nlOwnHandovers/`, its strings in `src/site/components/mijn/strings.js`, its entry in design D5 (`tests/widget-tokens.spec.mjs`).
- Changed: `lib/Settings/sites/mijn-conduction.json` (the access-details card).
