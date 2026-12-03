## ADDED Requirements

### Requirement: An open case page follows the status when the portal asks for it

A portal MAY set `caseRefreshSeconds`. When it is above 0 the case page MUST read
the case again at that interval (at least 5 seconds) and show the new status
without a reload or a loading state. It MUST NOT read while the tab is hidden or
the resident is editing, sending or confirming. At 0 the page MUST read once.

#### Scenario: The handler moves the case

- GIVEN portal mijn-kvk with caseRefreshSeconds 15 and a business on its case page
- WHEN the clerk moves the case to "In behandeling"
- THEN within 15 seconds the page shows "In behandeling" without a reload

#### Scenario: A portal without the setting

- GIVEN a portal without caseRefreshSeconds
- WHEN a resident opens a case page
- THEN the case is read once
