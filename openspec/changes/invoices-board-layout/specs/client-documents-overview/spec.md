## ADDED Requirements

### Requirement: The invoices page is laid out as board PtInvoices
The signed-in invoices page SHALL show the invoices table without a folder rail or search field, with the payment terms and the question card beside it on the right, and the question card SHALL offer its button to ask about an invoice.

#### Scenario: PtInvoices layout
- GIVEN a signed-in client of mijn-conduction with invoices
- WHEN the invoices page is opened at 1440 px
- THEN there is no folder rail and no search field
- AND Betaalafspraken and "Klopt er iets niet?" stand to the right of the table
- AND "Klopt er iets niet?" shows the button "Vraag stellen over een factuur"

### Requirement: A document list draws its folder column only when a row sits in a folder
The own-record list SHALL draw its folder column only when at least one of its rows names a folder, so a list of one kind of document, such as the invoices of board PtInvoices, shows no folder column.

#### Scenario: Invoices without a folder column
- GIVEN the invoices page lists the client's invoices from a source that names no folder
- WHEN the page is opened
- THEN the table has no folder column
- AND the documents page, whose sources name their folders, still shows its folder column

### Requirement: A source may list only the rows of this year
A source of the own-record list MAY name a date field as `inYear`; the list SHALL then keep only the rows of that source whose date falls in the current year, so the invoices table of board PtInvoices shows this year's invoices beside the yearly total.

#### Scenario: Invoices of this year
- GIVEN the invoices source names `inYear: invoiceDate`
- AND the client has invoices dated this year and last year
- WHEN the invoices page is opened
- THEN the table lists only this year's invoices
- AND a source without `inYear` still lists all its rows

### Requirement: The line under the heading may name the total of the rows
The line under the own-record list's heading MAY carry `{total}`; it SHALL then show the sum of the amounts of the rows the table draws, in euros in the page language, and SHALL be left out while no row has an amount.

#### Scenario: Total beside the invoices heading
- GIVEN the invoices list's line reads "Totaal {total} zonder btw" and its source names `inYear: invoiceDate`
- WHEN the invoices page is opened
- THEN the line shows the sum of this year's invoice amounts
- AND a list without amounts shows no line
