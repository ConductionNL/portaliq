## ADDED Requirements

### Requirement: A collection table on the overview may head a column itself

A `collection` block of the declared overview MAY list a column in `columns` as an object
`{field, label, labels}` beside plain field names. The server MUST keep such a column under the
same rules as a table block's own column (a plain field name, each field once, at most twenty) and
drop one without a plain field name. The site MUST draw the collection's column for that field with
the block's heading laid over it, read in the page language: `labels[<lang>]` when it is set, else
`label`. Plain names keep picking the collection's columns as before.

#### Scenario: The overview's Open tickets heads its first column Ticket

- **GIVEN** mijn-conduction's "Open tickets" block lists `{field: "title", label: "Ticket", labels: {en: "Ticket"}}`, `status`, `agreement` and `handlerName`
- **AND** the tickets collection heads `title` "Onderwerp"
- **WHEN** the client opens `/mijn` in Dutch or in English
- **THEN** the table's first column reads "Ticket", followed by the collection's Status, Afspraak and Behandelaar columns

#### Scenario: A column without a plain field name is dropped

- **GIVEN** an overview collection block whose `columns` holds `{field: "bad name"}` and `{label: "no field"}` beside `title`
- **WHEN** the overview is projected for the site
- **THEN** only `title` is kept
