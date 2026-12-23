# Proposal: block-note-widget-display

## Why
The board conduction/PtEnvironment puts "Onderhoudsvenster" at the top of the side column: the next planned maintenance as a card with a hexagon over its corner, an eyebrow, the moment as its title, what it means, and two buttons ("Lees het draaiboek", "Verzet"). That card already exists: `nlOwnMaintenance` with `display: card` and `mark: hex`, the "Volgende stap" card on PtHome. A side note can draw a live widget, but always inside its own note card and only with a text, so the card would stand in a second frame under an extra heading.

## What changes
- A side note may say `display: widget`: the note draws its live widget alone, without its own ground, edge or padding. A note's `text` is no longer required in the schema; the server and site already leave out a note with neither text nor widget.
- mijn-conduction's environment page gets that note above "Toegangsgegevens": `nlOwnMaintenance` from stackiq `clientMaintenance`, as a card with the hexagon, label "Maintenance window" (nl "Onderhoudsvenster", catalogued in the mijn strings for nl, en, fr, de), buttons "Lees het draaiboek" (the maintenance page, which holds the plan) and "Verzet" (`/onderhoud-verplaatsen`).
- Register 0.245.0, portal schema 0.128.0 (above every version the open portaliq PRs claim, the highest being 0.244.0 / 0.127.0 on #4994).

## Impact
- `lib/Service/Cms/PortalBlockNotes.php`, `src/site/components/mijn/blockNotes.js`, `src/site/components/mijn/BlockNote.vue`, `src/site/components/mijn/strings.js`, `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-conduction.json`.
- Portal-level field on an installed portal: `portal.blockNotes` (the new note, before the "Toegangsgegevens" note).
