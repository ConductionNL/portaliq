# Invoices page: the heading says what is open and by when to pay

## Why

Board conduction/PtInvoices heads the invoices page with a sentence worked out from the client's own
invoices: "Eén factuur open, betaal voor 5 januari". mijn-conduction's page only said "Facturen", so the
client had to find the open invoice and its due date in the list (portaliq#5245).

## What changes

- A status-line clause may name `earliest`, a date field. `{earliest}` in its state is the earliest date
  that field holds among the rows the clause counts, written as day and month in the page language
  ("5 januari", "January 5"). A state that names `{earliest}` while no counted row has a date says
  nothing, so a half sentence never shows.
- A clause may also name `inYear`, a date field that keeps only this year's rows, and its state may say
  `{value}` (the figure as a key figure writes it, with prefix and decimals) and `{year}`.
- A heading (`nlHeading`) may carry such a clause as `state`. Signed in, the grid hands the heading the
  shell's data (only a heading with a state gets it), the heading reads the clause's collection when the
  visitor's contributions declare it, and says the state when a rule holds, its first letter capitalised
  (Dutch "Eén", not "Één"). Signed out, while the rows are unknown, or when no rule holds, it reads its
  `text` as before.
- A paragraph (`nlParagraph`) may carry a `state` the same way; heading and paragraph share
  `ownStateMixin.js`.
- mijn-conduction's invoices pages (Dutch and English) say "geen factuur open", "één factuur open, betaal
  voor {earliest}" or "{count} facturen open, betaal de eerste voor {earliest}" over the issued and
  overdue salesInvoices and their dueDate, and the lead paragraph says the agreed payment term from
  shillinq's myBilling against Conduction's standard of 14 days. A line above the table says this year's total without VAT
  ("Facturen 2026 · totaal € 41.880,00 zonder btw"), the table moving one row down.

## Not in this change

The render at 1440 and 390 px stays as the
next task of portaliq#5245. The pay-by and description columns are portaliq#5505.
