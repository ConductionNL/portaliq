## ADDED Requirements

### Requirement: A placement may show its latest rows as cards (REQ-CDO-016)

A documents list whose `display` is `cards` SHALL show one card per row, whatever its status,
newest first and within its `limit`, instead of the table. Each card SHALL show what an open card
shows (REQ-CDO-015): the title, the status label, the amount, the description, the pay-by date and
the PDF and UBL links when the source names them. When the sources hold no row, the list SHALL show
its empty sentence. `open-cards` and `table` SHALL behave as before.

#### Scenario: Paid invoices get a card too
- **GIVEN** the documents page of `mijn-conduction` with the Facturen list on `display: cards` and `limit: 3`
- **AND** a client with one open and two paid invoices
- **WHEN** the client opens the page
- **THEN** Facturen shows three cards, newest first, each with its number, state and amount
- @e2e exclude covered by tests/own-record-list-open-cards.spec.mjs 'with display cards the widget draws a card per invoice, the paid one included' and tests/own-record-list-cards.spec.mjs 'cards shows every row, paid ones included, in the order given' (node); the look is checked by the 1440 and 390 px render on the story

#### Scenario: Open cards are unchanged
- **GIVEN** a list on `display: open-cards`
- **WHEN** it holds one open and two paid rows
- **THEN** it shows one card, for the open row
- @e2e exclude covered by tests/own-record-list-cards.spec.mjs 'open-cards still shows only the open rows' (node)
