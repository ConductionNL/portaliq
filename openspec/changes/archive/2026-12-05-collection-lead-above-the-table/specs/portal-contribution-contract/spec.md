## ADDED Requirements

### Requirement: A collection may lead its table with a sentence

A collection MAY declare `lead`: an object with a `one` text, a `many` text, or both, and optionally a `where` of a `field` and a list of string `values`. The normaliser MUST keep `one` only when it is a note's text (at most 1000 characters, every `{field}` or `{field:render}` place naming a field the collection projects in a known render), MUST keep `many` only when it is at most 1000 characters and `{count}` is its only place, MUST drop the key when neither is left or when its `where` holds no field or no value. Above its table the site MUST show `one` with its places filled from the row, when exactly one row the table shows matches the `where` (every row without a `where`), and `many` with `{count}` as the number of matching rows when more than one does; it MUST show nothing when no row matches, when the text for that number is not declared, or when a place of `one` has no value.

#### Scenario: Mijn Zuidwaard's invoice list says what is open
- GIVEN shillinq's salesInvoices declares a lead over the invoices whose `lifecycleState` is issued, overdue or disputed, "One invoice is open: {grossAmount:currency}, invoice {invoiceNumber}, to pay before {dueDate:date}."
- WHEN Wilma Brands opens Facturen with her paid down payment and her one open thermostat invoice of € 185
- THEN above the list she reads "Eén factuur staat open: € 185,00, factuur VF-2026-0318, te betalen voor <its due date>.", as board zuidwaard/PtInvoices opens the page
- @e2e exclude pinned by `tests/collection-lead.spec.mjs` and `CollectionLeadKeyTest`; checked live on Nextcloud 34 + PostgreSQL 16
