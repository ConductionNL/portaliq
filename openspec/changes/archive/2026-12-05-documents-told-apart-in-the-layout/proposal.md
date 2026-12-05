# Proposal: documents-told-apart-in-the-layout

## Why

Board zuidwaard/PtInvoices draws Facturen in two columns: the open invoice, its pay card and its own papers in the main column; "Al je facturen", "Betaalbewijzen" and "Vragen over een factuur?" in the side column. shillinq's page `salesInvoices` carries two `documents` blocks on one collection: the shown invoice's papers (documents-follow-the-detail-row) and the papers of the paid ones gathered in one card (`together`, documents-of-some-records-in-one-card). A `blockLayout` entry names a block by type, collection, app, page and the app's display; neither documents block has a display, so a portal could not place one aside without the other. Mijn Zuidwaard declared no `blockLayout`, so the page drew in one column.

## What Changes

- A `blockLayout` entry MAY name `blockTogether` (boolean): true names only the documents block that gathers several rows in one card, false only one that does not; left out, either (as before). Site (`src/site/lib/blockLayout.js`), projection (`PortalBlockLayout`) and the portal schema (portal 0.66.0, register 0.173.0).
- Mijn Zuidwaard lays out `salesInvoices`: the together documents aside as "Betaalbewijzen" ("Proofs of payment"), a side-column note "Vragen over een factuur?" (nl + en); the list, the open invoice, its pay card and its own papers stay in the main column.

## Not in this change

- The board's "Al je facturen" in the side column: the list is a table there, too wide for the side column (its amount column is cut off at 1440), and a portal cannot yet give a collection block a compact rows display. It stays in the main column above the invoice.
- The board opens on the open invoice; the page still waits for the resident to choose one.
- "Zo zit het met de bedragen" (a project ledger no collection holds yet) and the paper line "pdf · 7 november · iDEAL".
- The board's "klus ZI-2026-0917" line under "Al je facturen" and its paid / still-to-pay totals.
