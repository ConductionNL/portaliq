# Proposal: maintenance-card-window-range

## Why
The board conduction/PtEnvironment titles the "Onderhoudsvenster" card with the window's time span ("Donderdag 18 december, 20:00 tot 22:00") and names the new versions in its text ("Nextcloud 32, Dossiq 2.5 en OpenRegister 3.2."). Its "Lees het draaiboek" button opens the window's runbook. The `nlOwnMaintenance` card titled the update and its start ("Nextcloud 32.0.0, donderdag 18 december, 20.00 uur") and its links were fixed addresses only.

## What changes
- `nlOwnMaintenance` prop `cardTitle: 'window'`: the card titles the window's span (start and end on the same day; otherwise the old title stays) and its text starts with the products and their short versions, joined in the page language.
- A card link may name `field`: the window field that holds its address (stackiq projects `runbookUrl`); without an http(s) address there it falls back to its own `href`.
- `{day}, {from} to {to}` catalogued in nl, en, fr, de.

## Impact
- `src/site/widgets/nlOwnMaintenance/maintenance.js`, `NlOwnMaintenance.vue`, `src/site/components/mijn/strings.js`. No register change.
- mijn-conduction's environment note (#4997) then sets `cardTitle: "window"` and `field: "runbookUrl"` on "Lees het draaiboek" (portal-level `blockNotes`).
