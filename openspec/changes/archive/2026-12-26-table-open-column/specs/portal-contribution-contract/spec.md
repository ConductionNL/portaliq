## ADDED Requirements

### Requirement: A table block column may open its row with one word

A collection table block's own column MAY have `render` `open` with a `word`
(per language in `words`, at most 40 characters). The portal SHALL draw that
word in every row as a button that opens the row, as the row's first cell
does, named for a screen reader with the word and the row's first cell. The
column's heading SHALL be for screen readers only. Without a word the column
SHALL read as text, a table that cannot open its rows SHALL draw no button,
and the CSV export SHALL leave the column out.

#### Scenario: An invoice opens from its papers cell

- **GIVEN** an invoices table block whose last column is `{field: id, label: Documenten, render: open, word: "pdf · UBL"}`
- **WHEN** the resident presses "pdf · UBL" on invoice F-2026-0412
- **THEN** the invoice opens with its papers, and a screen reader names the button "pdf · UBL, F-2026-0412"

#### Scenario: An open column without a word

- **GIVEN** a block column `{field: id, render: open}` without a word
- **WHEN** the portal lays out the table
- **THEN** the column reads as text and no button is drawn
