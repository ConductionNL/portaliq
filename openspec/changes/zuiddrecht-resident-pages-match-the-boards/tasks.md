# Tasks: The Zuiddrecht resident pages match the boards

## 1. Spec
- [x] 1.1 Proposal and the two spec deltas.

## 2. Server
- [x] 2.1 `lib/Contribution/BoardKeys.php`: the board keys, each kept only when well formed; wired into the list, school, record and resolver normalisers.
- [x] 2.2 Portal schema: `residentMenu.groups` and `myCases.display`; register 0.67.0, portal 0.12.0.
- [x] 2.3 The Zuiddrecht example site declares its menu groups and the rows display.

## 3. Client
- [x] 3.1 CaseCard compact and row displays, the info tone, the number and due day on the card data.
- [x] 3.2 CasesBlock "Alle zaken" beside the heading; TasksBlock highlight tone and due line; InboxBlock plain list.
- [x] 3.3 DocumentsBlock upload; DetailCard heading and timeline switch; CitizenCase actions display.
- [x] 3.4 ContributionPage record eyebrow and h1; registry and breadcrumb; MyCasesPage rows and tab roles.
- [x] 3.5 Resident menu groups from the portal, with an Overzicht item; App.vue hands them in.

## 4. Tests
- [x] 4.1 `tests/Unit/Contribution/BoardKeysTest.php`.
- [x] 4.2 `tests/zuiddrecht-resident-boards.spec.mjs` (`check:resident-boards`): each display, each moved thing's route, and the unchanged default render.
- [x] 4.3 `tests/example-site.spec.mjs`: the Zuiddrecht portal's menu groups and rows display.

## 5. Verify
- [x] 4.4 A `cta` tile's `groupHeading` and `groupLead` (`CtaBlockNormaliser`, register 0.139.0, portalPage 0.14.0): the run of tiles it opens is a section under that heading with the line under it (`QuickTiles`). PHPUnit `CtaBlockNormaliserTest`, node `tests/tiles-heading.spec.mjs`. dossiq declares it on its first start tile, and the other start points (Melding doen, Verhuizing doorgeven, Afspraak maken) come from the apps that own them (dossiq lane).
- [x] 4.5 "Recent": an `inbox` block's `display: recent` (`BoardKeys::inboxKeys`, `InboxBlock`) lists the messages about a record with their first line and day, and "Alles gezien" marks them read. Node `tests/zuiddrecht-resident-boards.spec.mjs`, PHPUnit `BoardKeysTest`. dossiq places the block on the resident overview (dossiq lane). "Mijn dossiers" waits: the board draws only its loading state, so what a dossier lists is not drawn yet.
- [ ] 5.1 Live on :8097 with dossiq declaring the keys (named in the PR), board beside render at 1440 and 390. — not run: needs a live instance with dossiq
  - Pass 29 Nov 2026 (live-portaliq-1), Mijn overzicht only, left open: sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, dossiq (which declares the keys: `display: compact`, `showAll`, `yourTurn: [applicant]`, `dueInLine`, `record.under: cases`), pipelinq, opencatalogi, decidiq, buildiq and thematiq development, the Zuiddrecht example set and site, Sanne by the demo sign-in, beside portaliq/MijnOverzicht at 1440 and 390. Matches: the greeting, the highlight task with its due line ("uiterlijk 12 december"), "Lopende zaken" with "Alle zaken" beside its heading, "Nieuwe berichten" with "Alle berichten", the menu in the portal's groups with Overzicht first. Differs from the board, for the next pass:
    - "Wat u nog moet doen" stands twice: a task list of three rows above the greeting, and the highlight under it; the board has only the highlight under the greeting (same at 390).
    - The case cards draw as plain cards with a progress bar: no folder look and no "Wacht op u" tag, although dossiq declares `display: compact` and `yourTurn`.
    - No "Wat kan ik regelen" tiles (Melding doen, Woo-verzoek indienen, Verhuizing doorgeven, Afspraak maken); one button "Informatie opvragen (Woo-verzoek)" instead.
    - The highlight task has no action button ("Document toevoegen") and no case line ("Voor uw aanvraag parkeervergunning").
    - The e-mail prompt stands above the acting-for bar; the board puts the bar first.
    - "Mijn dossiers" and "Recent" are not on the page (other changes).
  - Second pass 30 Nov 2026 (live-portaliq-1; sandbox NC 34.0.6 + PostgreSQL 16, OpenRegister main, portaliq, dossiq, pipelinq, opencatalogi and buildiq development, the Zuiddrecht set and site, Sanne by the demo sign-in, unthemed because thematiq is not installed): since the first pass "Wat u nog moet doen" stands once, and the case cards have the folder look with "Wacht op u". Fixed here: the acting-for bar now stands first in the content column, above the e-mail prompt, at 1440 and 390 (`AccountArea.vue`, node test in `tests/mijn-home.spec.mjs`). Still different from the board: the highlight task has no "Document toevoegen" button and no case line; no "Wat kan ik regelen" tiles (one "Informatie opvragen (Woo-verzoek)" button); "Wacht op u" is plain text, not the board's chip, and the cards carry no status chip ("Ontvangen"); "Mijn dossiers" and "Recent" are not on the page (other changes).
  - Fixed after the second pass (helper-portaliq-1, 30 Nov 2026): "Wacht op u" in a folder card is the board's amber pill (#FFF4DE in #7A4F00, board MyOverview "Lopende zaken"), the set's warning status badge colours first, so it stays a chip on an install without the set (`CaseCard.vue`, node test in `tests/zuiddrecht-resident-boards.spec.mjs`). The board draws one chip per card, the status ("Ontvangen") only when nothing waits on the resident, as `boardTag` does; a card without a status chip there means the row carried no readable status label (a status uuid only), a dossiq data point for the next live pass.
  - Fixed after the second pass (helper-portaliq-2, 2 Dec 2026): the highlight task's "Document toevoegen" button was missing because no page shows dossiq's `vragenAanU` as a list or record page, so the row had no route. A task row without a page of its own now opens the record a page lists it under (`belongingRecordRoute()` in `src/site/pages/inbox/contributedTasks.js`, the rule "Mijn taken" already used): dossiq's case page shows `vragenAanU` under its case with `recordField: case`, so the button opens that case page, where the question is answered and "Stukken" takes the document. Tests in `tests/contributed-task-sources.spec.mjs` and `tests/zuiddrecht-resident-boards.spec.mjs`. Still open for the next live pass: the case line ("Voor uw aanvraag parkeervergunning") needs dossiq to project a case title on the request row (portaliq shows any `subtitleFields` already), and the "Wat kan ik regelen" tiles.
  - Live pass 2 Dec 2026 (pq-live, local instance: Nextcloud 34.0.6 on PostgreSQL 16, OpenRegister main, portaliq development, dossiq, thematiq, opencatalogi, pipelinq and buildiq development; Zuiddrecht example site and set; Sanne by the example-resident demo sign-in; board beside render at 1440 and 390): Mijn overzicht beside board MyOverview. Left open.
    - Fixed here: the case folders were white on Zuiddrecht. thematiq's public bridge sets `--denhaag-case-card-background-color` to the page background for every set but Den Haag, and the folder read that token first; it now takes the set's light primary first (`CaseCard.vue`). Live, the folders are the board's light blue with the tab, and the status chips stand out again.
    - Now as the board: greeting, the highlight task with "Document toevoegen" and its due line, "Lopende zaken" as folders with "Wacht op u" and status chips, "Nieuwe berichten".
    - Still beside the board: the highlight task has no case line; no "Wat kan ik regelen" tiles (one "Informatie opvragen (Woo-verzoek)" card); "Mijn dossiers" and "Recent" are not on the page (other changes); the folders stand three to a row where the board draws two.
    - Checked for content 2 Dec 2026 (pq-content): none of the four is seed data, so the example set was not changed for them.
      - The case line: the task row is dossiq's `aanvullingsverzoek` (`vraag-bouwtekening`, which names its case); the `vragenAanU` collection projects only the request's own fields, so "Voor uw aanvraag ..." needs dossiq to project the case title on the row and name it in `subtitleFields` (dossiq lane).
      - "Wat kan ik regelen": the tiles are dossiq's `cta` blocks, one per start point with a page (`PortalPages::residentOverviewBlocks`), and dossiq offers one start point, the Woo request. The board's heading, its line "Dit kunt u meteen online regelen." and the tiles Melding doen, Verhuizing doorgeven and Afspraak maken need a declared block heading and start points from the apps that own those requests (dossiq lane, and a renderer that groups the `cta` tiles under one heading: pq-forms lane).
      - "Mijn dossiers" and "Recent": no block renders either today (the overview has no dossier list or recent-changes block), so they wait on renderer blocks (pq-forms lane) before any content can fill them.
