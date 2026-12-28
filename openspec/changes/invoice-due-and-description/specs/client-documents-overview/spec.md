## ADDED Requirements

### Requirement: A document row may show a pay-by date and a description (REQ-CDO-012)

A source of the own-record list MAY name `due`, the field that holds the date by which the row is to be
paid, and `description`, the field that holds a short text about the row. The row SHALL write the due date
as a date in the page language and the description as it is. The table SHALL draw the pay-by column and
the description column each only when at least one row has a value for it, and the search over the table
SHALL also match a row's description.

#### Scenario: An open invoice shows when to pay it and what it is for

- **GIVEN** a source that names `due: dueDate` and `description: invoiceNote`
- **AND** an invoice with dueDate 2027-01-05 and invoiceNote "SLA Plus december"
- **WHEN** the table is drawn on a Dutch page
- **THEN** the row shows the date in words under Betalen voor and "SLA Plus december" under Omschrijving

#### Scenario: No source names a due date or a description

- **GIVEN** sources that name neither `due` nor `description`
- **WHEN** the table is drawn
- **THEN** it has no pay-by column and no description column

#### Scenario: The search finds a row by its description

- **GIVEN** the table above with search on
- **WHEN** the visitor types "december"
- **THEN** only the rows whose description, title, note, folder or status contains it remain
