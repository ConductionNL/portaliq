# Proposal: block-note-in-its-card

## Why

On board conduction/PtEnvironment, the storage and users bars ("Opslag", "Gebruikers") sit inside the Kerngegevens card, under the facts. The portal can only place a note above or under its block, so the bars drew as a separate block below the card (ConductionNL/portaliq#5242).

## What changes

- A block note may say `in: card`. The own area then draws the note's widgets inside the card of a block drawn as pairs, after the pairs.
- Under any other block, a note with `in: card` stands under it, as every note did before.
- mijn-conduction's "Opslag en gebruikers" note moves into the Kerngegevens card.
