## ADDED Requirements

### Requirement: An open record page follows its record when the portal asks for it

A portal MAY set `caseRefreshSeconds`. When it is above 0 a record page MUST read
its record collection again at that interval (at least 5 seconds), in place,
without a loading state, so the record head, its status badge and the blocks over
the open record show a status the handler sets without a reload. It MUST NOT read
while the tab is hidden or the resident is sending something on the page. A failed
read MUST keep what the page shows. A steps block MUST read its steps again when
the open record's revision changes. At 0 the page MUST read once.

#### Scenario: The handler moves the case

- GIVEN portal mijn-kvk with caseRefreshSeconds 15 and a business on its case's record page
- WHEN the clerk moves the case to "In behandeling"
- THEN within 15 seconds the record head's badge and the steps block show the new status without a reload

#### Scenario: A read fails

- GIVEN a record page that follows its record
- WHEN a read of the record collection fails
- THEN the page keeps the record, its head and its steps as they were

#### Scenario: A portal without the setting

- GIVEN a portal without caseRefreshSeconds
- WHEN a resident opens a record page
- THEN the record collection is read once
