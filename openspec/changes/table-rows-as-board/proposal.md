# Proposal: table-rows-as-board

## Why
The board commonground/PtInvoices draws its invoice rows about 45px tall, with 12px 16px cell padding and one unbroken grey line under each row. Measured on a local render of mijn-commonground: rows 90px, no side padding, the row line broken between every cell, the invoice number wrapped over two lines ("CD-NW-" / "009") and the 'pdf · UBL' button 44px tall with button padding.

Three causes, none of them the set's:
- The portal does not load Utrecht's table CSS, so tables kept the browser's `border-collapse: separate` with 2px spacing.
- A row's open button (first cell) and the open column button keep the button's 44px height and padding; there was no token to draw them as the inline text and link the board shows.
- The open column had no token at all.

## What changes
- Every `.utrecht-table` in the portal draws `border-collapse: collapse`, as Utrecht's own table CSS does.
- The row-title button (`.pq-collection-table__select`) also reads `--nldesign-website-table-title-padding-block` and `--nldesign-website-table-title-white-space` (unset: the button's padding, normal wrapping).
- The open column button (`.pq-collection-table__open`) reads `--nldesign-website-table-open-font-size`, `-min-block-size`, `-padding-block` and `-padding-inline` (unset: as before).
- mijn-commonground sets the cell padding 16px, the row line #e3e3e3, the invoice number as muted one-line text (24px target) and 'pdf · UBL' at 13px with a 24px target, as the board.

## Impact
- `css/site-theme.css`, `lib/Settings/sites/mijn-commonground.json`. Portal-level fields on an installed portal: `portal.tokens` gains the 12 tokens named in tasks.md (a site reload applies them since beta.19).
- 24px stays at the WCAG 2.2 target size minimum (2.5.8).
