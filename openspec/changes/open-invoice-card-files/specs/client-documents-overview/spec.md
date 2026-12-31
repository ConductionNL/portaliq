## ADDED Requirements

### Requirement: An open card opens its released pdf and UBL file (REQ-CDO-016)

When a documents list shows open cards and a card's row names no `download` or `ubl` address, the
list SHALL read that row's released documents through the portal api once, and the card SHALL offer
the first pdf as PDF and the first XML file as UBL, known by mime type or else by file name. Each
SHALL open through the portal api's document download for that row, and the document's file
reference SHALL NOT be written into the page. A card whose row has no such file SHALL NOT offer it,
and a failed read SHALL leave the card without files.

#### Scenario: The invoice's released pdf and UBL on its card
- **GIVEN** the Facturen list of `mijn-conduction` on `display: open-cards`
- **AND** an open invoice whose released files are its pdf and its UBL file
- **WHEN** the client opens the documents page
- **THEN** the invoice's card offers PDF and UBL
- **AND** choosing PDF downloads the invoice's pdf through the portal
- @e2e exclude covered by tests/own-record-list-card-files.spec.mjs 'the first pdf and the first XML entry are the card files', 'a card file opens through the api download, with the invoice as owner' and 'a card without a file address shows the PDF and UBL it read from the invoice' (node); the look is checked by the 1440 and 390 px render on the story

#### Scenario: No released file
- **GIVEN** an open invoice with no released pdf or XML file, or whose documents cannot be read
- **WHEN** its card is drawn
- **THEN** the card offers no PDF and no UBL
- @e2e exclude covered by tests/own-record-list-card-files.spec.mjs 'a row without released files gets no card files' and 'each card row reads its own documents, and a failed read gives no files' (node)
