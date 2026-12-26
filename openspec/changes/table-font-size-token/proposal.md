# Proposal: table-font-size-token

## Why
The board commonground/PtInvoices draws the invoice table at 14px under a 17px page. On a site with a designed header, `site-theme.css` set every table in the main column to 1.0625rem, and `--utrecht-table-font-size` on `:root` never reached it, so the invoices read 17px.

## What changes
- That rule reads `--nldesign-website-table-font-size`, with 1.0625rem as fallback, so a set without the token keeps its tables as they were.
- mijn-commonground sets the token to 0.875rem (14px), as the board.

## Impact
- `css/site-theme.css` (one declaration), `lib/Settings/sites/mijn-commonground.json` (one token). Portal-level field on an installed portal: `portal.tokens['--nldesign-website-table-font-size']`.
