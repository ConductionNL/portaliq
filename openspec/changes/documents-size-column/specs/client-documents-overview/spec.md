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
