# Proposal: figure-state-first

## Why

Board commonground/PtStart draws each key figure as a card that opens with its state ("Alles werkt", "412 actief", "Bijna vol"), then the number, then the note ("gebruikers, 8 licenties vrij"). The card shows no separate label. Today a figures block always puts the label first with the chip beside it, so mijn-commonground reads "Gebruikers 412 actief" over the number. Story ConductionNL/portaliq#5086.

## What changes

- A figures overview block may set `stateFirst: true`. Each figure then opens with its state chip on its own line, then its value and note.
- The label stays in the markup, first in the reading order, so a screen reader still hears "Gebruikers, 412, 412 actief, gebruikers, 8 licenties vrij". It is hidden visually only.
- `PortalOverviewFigures` keeps `stateFirst` only as `true` and only on a figures block. Register 0.256.0, portal schema 0.139.0 document it, catalogued in en and nl.
- mijn-commonground's figures block sets it.

## Impact

- `src/site/components/mijn/FiguresBlock.vue`, `lib/Service/Cms/PortalOverviewFigures.php`, `lib/Settings/portaliq_register.json`, `lib/Settings/sites/mijn-commonground.json`.
- Portal-level field on an installed portal: `overview` (the figures block), applied by a site reload.
