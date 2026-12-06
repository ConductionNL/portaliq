# A split inbox may open an attachment in a new tab

## Why
Board kvk/PtMessages draws the letter's Bijlage card with "Openen" beside "Downloaden". The split
inbox offers only "Downloaden" (kvk-PtMessages: 1 medium).

## What changes
- `inboxSplit.openFiles` (portal 0.79.0, register 0.188.0): an attachment of the open message offers
  "Openen" (secondary) beside "Downloaden".
- InboxPage opens a blank tab on the click (so no pop-up blocker stops it), then portalApi.openFile
  fetches the file through the same scoped download and shows it there; a failure closes the tab and
  says the download did not work.
- The buttons of a file card sit in one row (`.pq-inbox-split__file-actions`).
- mijn-kvk sets it.

## Impact
Off by default; other portals keep "Downloaden" only.
