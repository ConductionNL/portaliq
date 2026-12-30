## ADDED Requirements

### Requirement: A source may list only this year's rows (REQ-CDO-015)
A source of the own-record list that says `thisYear: true` SHALL put in the table, and in the count of its lede, only the rows whose date falls in the current calendar year. A row without a date SHALL be left out. A source without `thisYear` SHALL keep all its rows.

#### Scenario: This year's invoices
- GIVEN a signed-in client with invoices dated this year and last year
- WHEN the invoices page lists them through a source with `thisYear: true`
- THEN the table shows only the invoices dated this year
- AND the lede counts only those

#### Scenario: A source without thisYear
- GIVEN a source without `thisYear`
- WHEN the table is drawn
- THEN it lists the rows of every year

### Requirement: A documents list may leave out its folder column (REQ-CDO-016)
The own-record list SHALL draw its folder column unless the placement sets `hideFolder`; then neither the column head nor the cells SHALL be drawn.

#### Scenario: Invoices without a Map column
- GIVEN the invoices page of mijn-conduction, whose list sets `hideFolder: true`
- WHEN it is opened signed in
- THEN the table has no Map column
