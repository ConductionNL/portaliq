# Proposal: a note's button in a record card keeps the note's height

## Why
Board `kvk-PtStatus` draws the "Behandeld door" card's 'Vraag stellen' button 40px tall. Live it is 48px
(reports/kvk/20261207-0445, run 47748602566): the account button rule (`.pq-site .pq-account
.utrecht-button--secondary-action`, `--nldesign-website-account-button-min-height`, 48px for board kvk/PtHome) is more
specific than the note's own `--nldesign-website-note-action-min-height` in BlockNote.vue, so the note's height never
applied.

## What changes
- Inside `@container style(--nldesign-website-record-cards: on)` only, a note's action button on a record page
  follows `--nldesign-website-note-action-min-height` (40px, the board's value) with no block padding.
- A set that does not opt in to record cards (zuiddrecht, every set but kvk today) sees no change.
