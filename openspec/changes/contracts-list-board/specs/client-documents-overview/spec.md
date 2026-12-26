## ADDED Requirements

### Requirement: The own-record list may name its columns

An own-record list SHALL draw the columns its `columns` option names, in that order, each with the heading given for the reader's language. A column is one of `title`, `folder`, `date`, `term`, `amount`, `status` and `action`. A `term` cell SHALL read the row's date to its `until` date. An `action` cell SHALL link to the row. Without `columns` the list SHALL draw its present columns.

#### Scenario: The contracts table has the board's columns
@e2e exclude covered by the widget's unit test and the board render on the sandbox stack
- **GIVEN** the contracts page of mijn-conduction with `columns` Contract, Looptijd, Per maand, Status and Acties
- **WHEN** a signed-in customer opens it in Dutch or in English
- **THEN** the table shows those five columns in that order, with the term, the amount per month and the status read from each contract

#### Scenario: A list without columns is unchanged
@e2e exclude covered by the widget's unit test
- **GIVEN** an own-record list without `columns`
- **WHEN** it is drawn
- **THEN** it shows the columns Document, Folder, Date, Amount (when a source names an amount) and Status

### Requirement: The own-record list may raise a banner for a row in a given status

An own-record list with a `highlight` option SHALL show a banner above its table for the first row whose status is the highlight's status. The banner's title and line SHALL fill `{title}` and `{until}` from that row, and its action SHALL open the row. Without such a row it SHALL show no banner.

#### Scenario: A contract waits for a signature
@e2e exclude covered by the widget's unit test and the board render on the sandbox stack
- **GIVEN** the contracts page, and a quote of the customer's organisation with status `sent`
- **WHEN** the customer opens the page
- **THEN** a banner above the table names that quote as waiting for their signature, with the action "Lees en teken" (English: "Read and sign") that opens it

#### Scenario: Nothing waits for a signature
@e2e exclude covered by the widget's unit test
- **GIVEN** no quote of the organisation has status `sent`
- **WHEN** the customer opens the page
- **THEN** no banner is shown
