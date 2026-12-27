## ADDED Requirements

### Requirement: A limited collection block whose heading links on draws no second link

A `collection` block that shows fewer rows than it holds (`limit`) MUST lead to all of them once. When the block declares a `headLink`, the link beside its heading is that way, and the portal MUST NOT draw a second "see all" link under its rows. A block without a `headLink` keeps the link under its rows.

#### Scenario: Open tickets on the start page
- GIVEN mijn-commonground's start page with the "Open tickets" block on pipelinq's `clientRequests`, `limit: 3` and `headLink` "Alle tickets" to the tickets page
- AND Gemeente Noorderwaard has four open tickets
- WHEN Sanne de Vries opens the start page
- THEN the block shows three tickets and "Alle tickets" beside its heading, and no "Bekijk alle verzoeken van je organisatie" under them
- @e2e exclude covered by tests/mijn-lists.spec.mjs 'a limited table whose heading links on draws no second link under its rows' (node); the signed-in render is in the progress comments of portaliq#5266

#### Scenario: A block without a heading link
- GIVEN a `collection` block on `parentGrades` with `limit: 3` and no `headLink`, and eight grades
- WHEN the overview shows it
- THEN "Bekijk alle cijfers" under the rows leads to the collection's own page
- @e2e exclude covered by tests/mijn-lists.spec.mjs 'a limited table shows its first rows and leads to all of them' (node)

### Requirement: A block's empty lead says no counted line

A `collection` block MAY declare `lead` as an empty list. The portal MUST then show no counted line above the block's rows, also when the collection declares one. The collection's own page keeps its line.

#### Scenario: The start page leaves the tickets line out
- GIVEN pipelinq's `clientRequests` declares the line "4 open. 1 wacht op je antwoord. 1 ticket buiten de afgesproken tijd."
- AND mijn-commonground's "Open tickets" block declares `"lead": []`
- WHEN Sanne de Vries opens the start page, in Dutch or in English
- THEN no counted line stands above the three tickets, as on board commonground/PtStart
- @e2e exclude covered by tests/collection-lead.spec.mjs 'a block lead stands for its collection lead, in the page language (board conduction/PtHome)' (node); the signed-in render is in the progress comments of portaliq#5266
