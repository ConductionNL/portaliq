# Proposal: a record card's head takes the board's type

## Why
Board `kvk-PtStatus` (Mijn KVK, the case status page) draws the head card with a 24px status badge (13px, weight
500, 4px 10px), 10px between the meta line, the title and the intro, a 32px title at line height 1.2 and a 17px
light intro at line height 1.5, at most 720px wide. Live, the record-cards head drew the badge from the generic
record head (14px, 3px 10px), the title at line height 1.15 and the intro at the body size (16px, weight 400), so
compdiff flags the head card's title inset (63 vs 60) and its first line's font (reports/kvk/20261206-2241,
run 47709643900).

## What changes
- Inside `@container style(--nldesign-website-record-cards: on)` only: the head's badge, title line height and
  intro type follow new tokens whose defaults are the board's values:
  - `--nldesign-website-record-head-badge-font-size` (13px), `-badge-font-weight` (500), `-badge-line-height`
    (16px), `-badge-padding` (4px 10px)
  - `--nldesign-website-record-head-title-line-height` (1.2)
  - `--nldesign-website-record-head-intro-font-size` (17px), `-intro-font-weight` (300), `-intro-line-height` (1.5)
  - `--nldesign-website-record-head-titles-max-width` (720px)
- A set that does not opt in to record cards (zuiddrecht, every set but kvk today) sees no change.

## Not in this change
The case's own words and state (HR-2026-0412 is running in the seed, the board draws it finished) are seed data
(NOTE KH, 22:22 on 6 Dec).
