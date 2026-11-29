---
kind: code
---

# Proposal: contributed-blocks-keep-one-heading

## Why

learniq's live run of De Wilgenboom's guardian overview (school-portals-match-their-boards T7, 29 Nov 2026) found three reds on the phone, all in how portaliq draws a contributed page:

- the children's cards (`display: cards`) never show their block's `label`, so "Mijn kinderen" stood only in the desktop side menu and vanished on the phone;
- the conversations and the permission slips are two `tasks` blocks, so "Wat u nog moet doen" stood twice where the board draws one heading over both;
- the phone menu toggle's count badge ("2 nieuw") was white on the theme's accent; on a light accent (De Wilgenboom's yellow) that is 1.8:1, a serious axe finding.

## What changes

- A `cards` block is headed by its label like every other collection block (the existing requirement "A collection block keeps its own heading").
- A `tasks` block without a label continues the block above it: its rows stand without a heading, and with nothing to do it shows nothing (no second empty state).
- The phone toggle badge reads the set's count-badge colours (`--thematiq-badge-background-color`, `--thematiq-badge-color`), as the menu's own badges already do.

## Impact

- `src/site/pages/collections/ContributionPage.vue`, `src/site/components/mijn/TasksBlock.vue`, `css/site-theme.css`.
- learniq drops the label of its permission-slip tasks block (learniq, same day).
