## ADDED Requirements

### Requirement: A search field elsewhere on the page may narrow the table (REQ-CDO-013)

The site SHALL offer a search field widget, `nlSearchField`, with a `placeholder`, a `label` for
screen readers (the placeholder when absent) and a `target`. A documents list whose `searchFrom`
names that target SHALL narrow its rows by what the visitor types in the field, as its own search
does (REQ-CDO-005), and SHALL NOT draw a search field of its own. A list SHALL NOT react to a
field whose target it does not name. A field without a target SHALL NOT be drawn. Without
`searchFrom`, a list SHALL behave as before.

#### Scenario: The documents search on the right of the head band
- **GIVEN** the documents page of `mijn-conduction` with an `nlSearchField` on row 0, columns 8 to 12 (row 1 on the invoices pages, where a button stands beside the heading), its placeholder 'Zoek op naam of factuurnummer' and its target `mc-docs-all`
- **AND** the Alle documenten list with `searchFrom: mc-docs-all`
- **WHEN** a signed-in client opens the page at 1440 px
- **THEN** the search stands on the right of the white head band, level with the heading (board conduction/PtDocuments)
- **AND** the Alle documenten card shows no search field of its own
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'every mijn-conduction documents page puts the search on the right of its head band' (node); the place on the band is checked by the 1440 px render on the story

#### Scenario: The search field shows a magnifier
- **GIVEN** an `nlSearchField` with a target
- **WHEN** the page draws it
- **THEN** a magnifier stands at the start of the field, hidden from screen readers, and the typed text starts after it (board conduction/PtDocuments)
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'the search field draws a magnifier that screen readers skip' (node); the look is checked by the 1440 px render on the story

#### Scenario: Typing in the head band narrows the table
- **GIVEN** the same page, with an invoice 'Factuur F-2026-014' and an SLA in Alle documenten
- **WHEN** the client types 'f-2026' in the search in the head band
- **THEN** Alle documenten lists the invoice and not the SLA
- **AND** the open invoices card above it, which names no `searchFrom`, keeps every row
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'a query reaches the list that listens under the field's target, and no other' (node)

#### Scenario: A field without a target
- **GIVEN** an `nlSearchField` without a `target`
- **THEN** the page draws no field for it and announces nothing
- @e2e exclude covered by tests/documents-head-search.spec.mjs 'without a target nothing is announced and nothing listens' (node)

### Requirement: A documents list may draw its lede on the right of its heading (REQ-CDO-014)

A documents list (`nlOwnRecordList`) SHALL accept `ledeBeside`. With it, the list SHALL draw its
lede on the heading's line, on the right, and the lede SHALL wrap under the heading when the line
has no room. Without it, a list SHALL draw its lede under the heading as before.

#### Scenario: Facturen with its payment note on the right
- **GIVEN** the documents page of `mijn-conduction`, whose open invoices list has `ledeBeside`
- **WHEN** a signed-in client opens the page at 1440 px
- **THEN** 'Op factuur, geen automatische incasso.' stands on the right of the heading 'Facturen', on its line (board conduction/PtDocuments)
- **AND** the count line of Alle documenten stands on the right of its heading the same way
- @e2e exclude covered by tests/documents-lede-beside.spec.mjs 'the documents pages put the invoices note and the documents count beside their headings' (node); the place is checked by the 1440 px render on the story

#### Scenario: A narrow screen
- **GIVEN** the same page at 390 px
- **THEN** the lede wraps under its heading and nothing overflows the screen (board conduction/PtDocumentsPhone)
- @e2e exclude covered by tests/documents-lede-beside.spec.mjs 'a lede beside its heading wraps under it when the line is full' (node); the width is checked by the 390 px render on the story
