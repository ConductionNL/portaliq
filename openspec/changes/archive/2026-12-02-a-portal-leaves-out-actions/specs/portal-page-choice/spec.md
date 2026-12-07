## ADDED Requirements

### Requirement: A portal leaves out actions it does not offer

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
