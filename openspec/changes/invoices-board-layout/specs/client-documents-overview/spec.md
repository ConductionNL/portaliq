## ADDED Requirements

### Requirement: The invoices page is laid out as board PtInvoices
The signed-in invoices page SHALL show the invoices table without a folder rail or search field, with the payment terms and the question card beside it on the right, and the question card SHALL offer its button to ask about an invoice.

#### Scenario: PtInvoices layout
- GIVEN a signed-in client of mijn-conduction with invoices
- WHEN the invoices page is opened at 1440 px
- THEN there is no folder rail and no search field
- AND Betaalafspraken and "Klopt er iets niet?" stand to the right of the table
- AND "Klopt er iets niet?" shows the button "Vraag stellen over een factuur"
