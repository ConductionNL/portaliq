# Proposal: the steps in a record card take the board's type

## Why
Board `kvk-PtStatus` (Mijn KVK, the case status page) draws the steps card 'Zo is het gegaan' with 16px titles at
weight 500 in every state, the title and its date on one left edge 16px right of the 32px marker, and a 2px line
between the markers, green under a done step. Live, the designed-header step rules drew 19px titles at 600/700,
20px from the marker with the date 4px further in, and a 3px line in the primary colour, so compdiff flags the step
row's font (19 vs 16) and weight (600 vs 500) (reports/kvk/20261206-2241, run 47709643900).

## What changes
- Inside `@container style(--nldesign-website-record-cards: on)` only, a step in a record card follows:
  - `--nldesign-website-record-step-heading-font-size` (16px) and `-heading-font-weight` (500), every state
  - `--nldesign-website-record-step-gap` (16px): marker to title, and the date on the title's left edge
  - `--nldesign-website-record-step-line-width` (2px), centred under `--denhaag-step-marker-size`, in the set's
    `--denhaag-step-marker-connector-(not-)checked-outline-color`
- A set that does not opt in to record cards (zuiddrecht, every set but kvk today) sees no change.

## Not in this change
The steps' own words (the board's description line per step, the five steps taken) are seed data (NOTE KH, 22:22
on 6 Dec).

## Also: the head's buttons are 44px
The board draws the head's 'Bevestiging downloaden' and 'Vraag stellen' 44px tall; live, the account button height
(48px, which board kvk/PtHome needs) applied. Inside the record-cards query only, a head button's minimum height
follows `--nldesign-website-record-head-button-min-height` (44px).

## Also: the date and the columns (live measurement, 7 Dec)
Measured live against the board, the step's date stood 29 under the marker's top at 15/400 in the muted colour
(board: 32, 15/300 at 1.5 in the text colour), and the main and aside columns were 12 apart (board: the card gap,
20) because the designed header's column gap is the more specific rule. Inside the record-cards query only, the
date follows `--nldesign-website-record-step-date-font-weight` (300) and `-date-line-height` (1.5) in the text
colour, and the columns' rule repeats the card gap.
