# Mijn commonground's start page matches board PtStart

## Why

The 29 Dec 2026 measurement of the conduction demo (`./demo measure conduction`) reports 22 high flags on board commonground/PtStart for `/apps/portaliq/site/mijn?portal=mijn-commonground` (story ConductionNL/portaliq#5788). Two groups come from the look of shared components rather than from the page: the service tiles under "Gezondheid van je omgeving" are rounded 12px where the board draws 6px, and the status labels ("In behandeling", "Betaald") are outlined 14px badges with a 4px radius where the board draws borderless 12px pills with a 12px radius.

## What changes

- A tile of a collection drawn as `display: tiles` takes its radius from `--nldesign-website-collection-tile-border-radius`, falling back to the set's `--utrecht-border-radius-md` as before.
- The portal token filter (`PortalTokenCss`) lets the NL Design System components' own `--nl-*` tokens through, so a portal can set a data badge's shape; before, they were dropped.
- mijn-commonground's figures draw their state ("Alles werkt", "412 actief") as plain toned text over the number, as the board does, instead of a filled chip.
- A tile's status mark takes its radius and clip path from tokens; mijn-commonground draws the house diamond the board draws.
- mijn-commonground's "Volgende update" card gets the 1px edge the board draws.
- mijn-commonground's tokens set the tile radius to 6px, the status badge shape to a pill (no edge, 12px radius, 12px text) and the neutral status tone to the board's blue ("In behandeling").

Content stays configuration over generic widgets (ADR-109, ADR-017): no page-specific component.

## Not in this change

The title rows and content inset of the service and counter tiles, the footer band and the extra tab row: they follow in the same story.
