# Documents table: size column

## Why

Board conduction/PtDocuments ends each document row with a size (GROOTTE). The own-record list had an
amount column but no way to write a file size, so a source that knows its documents' size could not show it.

## What changes

- A source of the own-record list may name `size`: a field holding a number of bytes or words. The row
  writes bytes as KB, MB or GB with one decimal in the page language ("1,2 MB") and words as they are.
- The table draws a "Grootte" / "Size" column only when a row has a size, as it does for the amount.
- Below 600 px the size stacks with the other cells of the card; an empty size draws nothing.

## Not in this change

The download and share actions of the board's ACTIES column, the white head band and cards, and the
invoices for a linked client stay in portaliq#5264. No source of mijn-conduction names a size yet, so the
column does not show on the installed portal until a source with a size is declared.
