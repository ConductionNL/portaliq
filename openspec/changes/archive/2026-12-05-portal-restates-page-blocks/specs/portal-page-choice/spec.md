## ADDED Requirements

### Requirement: A portal may restate the blocks of a page it shows
A portal's navigation entry for a page MAY carry `blocks`. On that portal the page MUST show those blocks instead of its own, resolved against the page's own contribution. Blocks that do not resolve MUST drop; when none is left the page MUST keep its own blocks. A portal whose entry carries no `blocks` MUST show the page as the app declares it.

#### Scenario: The business portal draws its own overview
- GIVEN dossiq contributes page `overzicht` with a greeting, tasks and cases block
- AND portal mijn-kvk lists `{page: "dossiq:overzicht", blocks: [greeting with date, tasks as rows, cases]}`
- WHEN a business account opens /mijn on mijn-kvk
- THEN the overview shows mijn-kvk's blocks
- AND the same account's page on another portal shows dossiq's blocks

#### Scenario: Blocks that do not resolve
- GIVEN a portal restates page `cases` with one block naming collection `nowhere`
- WHEN the aggregate is arranged
- THEN the page keeps the blocks its app declared

#### Scenario: Reordering the menu keeps restated blocks
- GIVEN a stored entry for a page with `blocks`
- WHEN the administrator saves a new order that names the page without `blocks`
- THEN the stored entry keeps its `blocks`
