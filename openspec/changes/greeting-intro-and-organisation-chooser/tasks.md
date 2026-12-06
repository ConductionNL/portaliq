# Tasks
- [x] greeting.js: `greetingLinePartsFor`, `greetingOrganisationFor`
- [x] GreetingBlock.vue: bold parts, organisation button, gap/line/max-width tokens; ContributionPage passes the portal keys
- [x] PortalShell carries `greetingLineStrong` and `greetingOrganisation`
- [x] Portal schema keys, register 0.181.0, portal 0.73.0
- [x] Own-area button padding-block token
- [x] mijn-kvk: organisation name bold, button "Organisatie: {organisationName}, eigenaar" to /mijn/details
- [x] Portal key `greetingCounts` (closedToday, yourTurn; one/other per language), register 0.193.0, portal 0.83.0; `PortalGreetingCounts` holds it to shape; the site counts over the overview's first cases block and sets the sentence after the line (`greetingCountsFor`); mijn-kvk words the board's sentence
- [ ] compdiff kvk-PtHome: organisation button present, greeting buttons at y 340, 48 high
  - Measured 6 Dec 2026 (live-3, kvk-PtHome on NC 34 + PG 16 with the kvk seed): the organisation button is there and both greeting buttons are 48 high, but they stand at y 315 against 340. The board's intro has a second, counted sentence ('Je inschrijving is vandaag afgerond en één zaak wacht op jou.') that mijn-kvk's `greetingLine` cannot say (it carries only the first), so the intro is one line short. Blocked on a greeting line with counts (NOTE in COORDINATOR-QUEUE.md).
