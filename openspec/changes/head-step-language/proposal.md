# Proposal: head-step-language

## Why

A record head button that runs a row action ("Zet op opgelost" on a Mijn Conduction ticket, change record-head-row-action) opens the action's step in the head. In English the button reads "Mark as resolved", but the step it opens was headed with the action's own Dutch label, "Zet op opgelost", next to English Continue and Cancel buttons. Found in the render check of ConductionNL/portaliq#5131; story ConductionNL/portaliq#5343.

## What changes

- The step a head button opens takes the button's own label, in the page language, as its heading.
- The action itself is not changed, and a button without a label keeps the action's label.

## Impact

- `src/site/lib/recordHead.js`: `headStepAction`.
- `src/site/pages/collections/ContributionPage.vue`: `runFromHead` hands the step that action.
- Node test in `tests/record-head.spec.mjs`.
