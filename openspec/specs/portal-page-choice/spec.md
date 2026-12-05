# portal-page-choice Specification

**Status**: implemented
**Scope**: portaliq
**OpenSpec changes**:

- [operate-pages-per-portal-and-client](../../changes/archive/2026-11-28-operate-pages-per-portal-and-client/)
- [a-portal-leaves-out-actions](../../changes/archive/2026-12-02-a-portal-leaves-out-actions/)

## Purpose

An organisation chooses which contributed pages each of its portals shows,
and a clerk chooses which pages and records one client sees. From pipelinq
matrix row `portal-menu-choice`, owned by portaliq.

## Requirements

### Requirement: A portal shows the pages its administrator chose, in the chosen order (REQ-PGC-001)

When a portal carries a navigation choice for the subject's audience, the
contributions answer for that portal SHALL leave out the pages marked hidden
and SHALL order the listed pages as listed, with pages not in the list after
them. A portal without a choice SHALL answer as before.

#### Scenario: The quotes page is left out of one portal
- **GIVEN** portal `open-tilburg` with pipelinq's quotes page hidden for the `client` audience
- **WHEN** a client signs in to `open-tilburg` and the portal loads its contributions
- **THEN** the menu shows no quotes page, and the same client on another portal of the organisation without that choice still sees it

#### Scenario: A newly installed app stays visible
- **GIVEN** the same portal choice, made before an app that contributes a "Documents" page was installed
- **WHEN** the client loads the portal
- **THEN** "Documents" is in the menu, after the pages the choice lists

### Requirement: A client sees only the pages and records left to them (REQ-PGC-002)

A portal account MAY carry a staff-set list of hidden pages. For that
account the contribution aggregate SHALL leave out those pages and every
collection that no remaining page shows, so every collection, object and
action route refuses those collections for that account as it refuses an
undeclared one. The account holder MUST NOT be able to change the list.

#### Scenario: One business client does not see its invoices
- **GIVEN** the account of "Bakkerij De Kroon B.V." with pipelinq's invoices page hidden
- **WHEN** the bakery's user opens the portal and then calls the invoices collection route directly
- **THEN** the menu has no invoices page and the collection route refuses the request, while another client's account still sees and reads its invoices
- @e2e exclude the direct API call is pinned by ContributionControllerTest; the menu half is covered by tests/e2e/operate-pages-per-portal-and-client.spec.ts

#### Scenario: A client cannot unhide a page
- **GIVEN** the same account
- **WHEN** its user sends `hiddenPages: []` through the self-service account update
- **THEN** the list is unchanged
- @e2e exclude whitelist seam; pinned by the self-service PATCH test

### Requirement: The administrator makes the portal choice on the portal's page (REQ-PGC-003)

The portal detail page in the portaliq admin SHALL list, per audience, the
pages the installed apps contribute, with a control to show or hide each and
to move it up or down, and SHALL say that hiding a page on a portal is not
access control.

#### Scenario: An administrator reorders the menu
- **GIVEN** an administrator on the detail page of portal `open-tilburg`
- **WHEN** they move "My cases" above "Invoices" for the `client` audience and save
- **THEN** a client's menu on `open-tilburg` lists "My cases" before "Invoices"

### Requirement: A portal leaves out actions it does not offer (REQ-PGC-004)

A portal MAY list actions of the installed apps in `hiddenActions`, each as
`app:actionId`. The aggregate the portal serves a signed-in visitor MUST NOT carry
a listed action; every other action, also one with the same id from another app,
MUST stay. A page of that app whose blocks are all listed actions (a start page) MUST
leave the aggregate with them, so no tile or link opens it; a page with any other block
stays. An entry that is not `app:actionId` text MUST name nothing. Leaving an
action out is presentation only, not access control.

#### Scenario: The ministry portal offers no parking permit

- GIVEN dossiq offers "Parkeervergunning aanvragen" (`startParkeervergunningBewoners`) and "Bezoekersuren kopen" (`startBezoekersurenKopen`)
- AND portal mijnoverheid-voorbeeld lists `dossiq:startParkeervergunningBewoners` and `dossiq:startBezoekersurenKopen` in `hiddenActions`
- WHEN Esther van Dam opens her overview there
- THEN "Wat kan ik regelen" offers neither action
- @e2e exclude Aggregate filter; pinned by ActionChoiceTest and ActionChoiceTest::testAStartPageOfAHiddenActionGoesWithIt; checked live 2 Dec 2026

#### Scenario: Another portal on the same instance still offers them

- GIVEN portal zuiddrecht without `hiddenActions`
- WHEN Sanne de Vries opens her overview there
- THEN both parking actions are offered as before
- @e2e exclude Aggregate filter; pinned by ActionChoiceTest::testNothingListedChangesNothing

### Requirement: A portal may restate the blocks of a page it shows (REQ-PGC-005)

A portal's navigation entry for a page MAY carry `blocks`. On that portal the page
MUST show those blocks instead of its own, resolved against the page's own
contribution. Blocks that do not resolve MUST drop; when none is left the page MUST
keep its own blocks. A portal whose entry carries no `blocks` MUST show the page as
the app declares it. Saving a new order MUST keep the stored `blocks` of an entry.

#### Scenario: The business portal draws its own overview

- GIVEN dossiq contributes page `overzicht` with a greeting, tasks and cases block
- AND portal mijn-kvk lists `{page: "dossiq:overzicht", blocks: [greeting with date, tasks as rows, cases]}`
- WHEN a business account opens /mijn on mijn-kvk
- THEN the overview shows mijn-kvk's blocks
- AND the same account's page on another portal shows dossiq's blocks
- @e2e exclude Aggregate arrangement; pinned by PageChoiceTest::testMijnKvkRestatesTheDossiqOverview and PageChoiceTest::testAPortalRestatesThePageBlocks

#### Scenario: Blocks that do not resolve

- GIVEN a portal restates page `cases` with one block naming collection `nowhere`
- WHEN the aggregate is arranged
- THEN the page keeps the blocks its app declared
- @e2e exclude Aggregate arrangement; pinned by PageChoiceTest::testRestatedBlocksThatDoNotResolveLeaveThePageAsItWas

#### Scenario: Reordering the menu keeps restated blocks

- GIVEN a stored entry for a page with `blocks`
- WHEN the administrator saves a new order that names the page without `blocks`
- THEN the stored entry keeps its `blocks`
