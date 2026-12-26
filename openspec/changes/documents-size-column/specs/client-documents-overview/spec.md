## ADDED Requirements

### Requirement: A document row may show its size (REQ-CDO-010)

A source of the own-record list MAY name `size`, the field that holds the document's size in bytes or as
words. The row SHALL write a number of bytes as KB, MB or GB with at most one decimal in the page
language, and words as they are. The table SHALL draw the size column only when at least one row has a
size.

#### Scenario: A size in bytes

- **GIVEN** a source that names `size` and a document of 1258291 bytes
- **WHEN** the table is drawn on a Dutch page
- **THEN** the row shows "1,2 MB" under Grootte

#### Scenario: No source names a size

- **GIVEN** sources that name no size
- **WHEN** the table is drawn
- **THEN** it has no size column

### Requirement: A document row may download and share (REQ-CDO-011)

A source of the own-record list MAY name `download` and `share`, fields that hold an address: a link on
this site or an https address. The row SHALL show a Download and a Share link for each address it holds
and ignore any other value. The table SHALL draw the Actions column only when at least one row has an
address.

#### Scenario: A row with a download and a share address

- **GIVEN** a source that names `download` and `share`, and a document that holds both addresses
- **WHEN** the table is drawn
- **THEN** the row shows a Download and a Share link under Acties

#### Scenario: No row has an address

- **GIVEN** sources that name no download or share field, or rows whose value is not an address
- **WHEN** the table is drawn
- **THEN** it has no Actions column
