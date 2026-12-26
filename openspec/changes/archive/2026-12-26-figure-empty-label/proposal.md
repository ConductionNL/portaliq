# Proposal: figure-empty-label

## Why

A figures block with `stateFirst` (figure-state-first, board commonground/PtStart) hides each figure's label visually, because the state chip and the note identify the card. An empty figure has neither: no chip, because a state stands only over a real value, and no note, because an empty figure does not repeat itself. On a portal whose sources are not read yet, mijn-commonground shows five cards that read only "Nog niet gemeten", "Nog niet bekend" (three times) and "Geen open tickets", and nothing says which is which. Found while rendering the overviews for portaliq#5128. Story ConductionNL/portaliq#5287.

## What changes

- In a `stateFirst` block, only a figure that shows a state chip hides its label visually. A figure without a chip keeps its label visible above its value.
- The markup order and what a screen reader hears do not change.

## Impact

- `src/site/components/mijn/FiguresBlock.vue` (a `pq-figures__figure--stated` class on a figure with a chip, and the hiding rule scoped to it).
- `tests/figure-state-first.spec.mjs`.
- No register, schema or site file change; nothing to apply on an installed portal.
