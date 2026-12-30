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

### Requirement: Facts may stand on a card (REQ-CDO-017)
The facts widget SHALL stand on a white card when the placement sets `card`, as the record list does; without it the facts SHALL be drawn as before.

#### Scenario: Betaalafspraken on a card
- GIVEN the invoices page of mijn-conduction, whose Betaalafspraken placement sets `card: true`
- WHEN it is opened signed in
- THEN Betaalafspraken stands on a white card beside the table

### Requirement: A documents list may show its total as a chip beside its heading (REQ-CDO-018)
The own-record list SHALL write `{year}` in its heading as the current year. When the placement names a `chip` and its sources name a `total` field, the list SHALL show beside its heading a chip with `{total}` written as the sum of that field over the rows it lists, in euros; while that sum is zero it SHALL show no chip. When a source names `totalStates`, only the rows whose status field holds one of those values SHALL count towards the sum, so unissued rows are not in it.

#### Scenario: Facturen 2026 with its total
- GIVEN the invoices page of mijn-conduction, whose list is labelled "Facturen {year}" with the chip "Totaal {total} zonder btw" over `netAmount`
- WHEN a client with invoices this year opens it signed in
- THEN the table's heading reads "Facturen" and the current year
- AND the chip beside it reads "Totaal", the sum of this year's amounts without VAT, and "zonder btw"

#### Scenario: A draft invoice is not in the total
- GIVEN the same list, whose sources name `totalStates` issued, overdue, disputed and paid
- WHEN the client's records hold a draft invoice with an amount this year
- THEN the chip's total leaves that amount out

#### Scenario: No invoice this year
- GIVEN the same list
- WHEN the client has no invoice dated this year
- THEN no chip is shown

### Requirement: A documents list may name its first column (REQ-CDO-019)
The own-record list SHALL head its first column with the placement's `documentHead`, written in the page language; without it the head SHALL read "Document". The yearly total SHALL be the chip of REQ-CDO-018 only, with no separate paragraph above the table repeating it.

#### Scenario: Factuur over the invoices
- GIVEN the Dutch invoices page of mijn-conduction, whose list sets `documentHead: "Factuur"`
- WHEN it is opened signed in
- THEN the first column of the table is headed "Factuur"
- AND no paragraph above the table repeats the total of the chip

#### Scenario: Invoice in English
- GIVEN the English invoices page, whose list sets `documentHead: "Invoice"`
- WHEN it is opened signed in
- THEN the first column of the table is headed "Invoice"

### Requirement: Facts may open with a badge (REQ-CDO-020)
The facts widget SHALL draw, above its list, a badge when the placement names `badge` with a `field` the record has a value for: a hex holding that value, with the badge's `title` and `text` beside it in the page language, where `{value}` is that value and `{<field>}` the value of that fact as the list shows it. Without a value it SHALL draw no badge.

#### Scenario: The payment term as a hex
- GIVEN the invoices page of mijn-conduction, whose Betaalafspraken placement names a badge over `paymentTermDays`
- WHEN a client with a 30-day term in contract CON-2024-031 opens it signed in
- THEN a hex reading 30 stands above the facts, beside "30 dagen betaaltermijn" and "Afgesproken in CON-2024-031. Standaard is 14 dagen."

#### Scenario: No term, no badge
- GIVEN the same placement
- WHEN the client's billing record has no payment term
- THEN no badge is drawn
