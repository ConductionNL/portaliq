## ADDED Requirements

### Requirement: A table row line runs unbroken

Every Utrecht table in the portal SHALL collapse its borders, so the line under a row runs from the first cell to the last without gaps.

#### Scenario: The invoices of a commonground client
- **GIVEN** a client opens the invoices page of mijn-commonground
- **WHEN** the invoice table draws
- **THEN** the table's border-collapse is collapse and each row line is one line

### Requirement: A set may draw a table's row title and open column as text

A collection table's row-title button SHALL take its block padding and wrapping from `--nldesign-website-table-title-padding-block` and `--nldesign-website-table-title-white-space`, and its open column button SHALL take its font size, minimum height and padding from `--nldesign-website-table-open-*`. A portal that sets none of them SHALL draw both buttons as before.

#### Scenario: Board-height invoice rows
- **GIVEN** mijn-commonground sets the title and open tokens to 0px padding and a 24px minimum height, and the title to nowrap
- **WHEN** a client opens the invoices page
- **THEN** the invoice number stays on one line and neither button makes a row taller than its text

#### Scenario: A portal without the tokens
- **GIVEN** mijn-conduction sets none of the open tokens
- **WHEN** a client opens a table with an open column
- **THEN** the open button keeps the 44px button height
