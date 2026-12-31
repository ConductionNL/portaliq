## ADDED Requirements

### Requirement: A placement may show each open row as a card (REQ-CDO-015)

A documents list whose `display` is `open-cards` SHALL show one card per row whose status one of
its sources names in `openStatuses`, newest first and within its `limit`, instead of the table.
Each card SHALL show the row's title (linked when the source has an `href`), its status label, its
amount, its description and its pay-by date when the source names them, and a PDF link and a UBL
link when the row's `download` and `ubl` fields hold an https address or a path on the site. A row
whose status is not open SHALL NOT get a card. When the sources hold rows but none is open, the
list SHALL show its empty sentence. Without `display`, or with any other value, the list SHALL
draw its table as before.

#### Scenario: Each open invoice on its own card
- **GIVEN** the documents page of `mijn-conduction` with the Facturen list on `display: open-cards` and `openStatuses` `issued` and `overdue`
- **AND** a client with one paid, one overdue and one issued invoice
- **WHEN** the client opens the page
- **THEN** Facturen shows two cards, the issued invoice first, each with its number, state, amount, note and pay-by date
- **AND** the paid invoice has no card
- @e2e exclude covered by tests/own-record-list-open-cards.spec.mjs 'only rows whose status the source calls open get a card, newest first' and 'a card row carries its status, amount, description, pay-by date and files' (node); the look is checked by the 1440 and 390 px render on the story

#### Scenario: PDF and UBL on the card
- **GIVEN** an open invoice whose source names `download` and `ubl` fields
- **WHEN** its card is drawn
- **THEN** the card offers PDF and UBL links to those addresses
- **AND** an address that is neither https nor a path on the site is not offered
- @e2e exclude covered by tests/own-record-list-open-cards.spec.mjs 'a UBL address that is not https or on the site is dropped' (node)

#### Scenario: No open invoice
- **GIVEN** a client whose invoices are all paid
- **WHEN** the documents page is opened
- **THEN** Facturen says 'Je hebt geen openstaande facturen.' and shows no card
- @e2e exclude covered by tests/own-record-list-open-cards.spec.mjs 'a client whose invoices are all paid reads the empty sentence and sees no card' (node)
