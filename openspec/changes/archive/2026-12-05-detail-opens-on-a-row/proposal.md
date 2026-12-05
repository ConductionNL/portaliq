# Proposal: detail-opens-on-a-row

## Why

Board zuidwaard/PtInvoices opens Facturen on the open invoice: its facts, the pay card and its papers, with the list beside it. A page with a list and a `detail` block on one collection showed nothing in the detail until the resident picked a row, so Mijn Zuidwaard's Facturen opened as a bare table (left FREE by documents-told-apart-in-the-layout).

## What Changes

- A `blockLayout` entry on a `detail` block MAY give `opensRow` (`field`, `in`): until a row is picked, the detail and the blocks that follow its row (the row's papers, the detailAction card) show the first row whose field holds one of the values, and the list marks it. Site (`openingRow` in `src/site/lib/blockLayout.js`, `selectedOf` in `ContributionPage.vue`), projection (`PortalBlockLayout`), portal schema (portal 0.68.0, register 0.175.0).
- Mijn Zuidwaard opens `salesInvoices` on the first invoice in `overdue`, `issued` or `disputed`.

## Not in this change

- "Al je facturen" in the side column (needs a compact rows display for a collection block).
