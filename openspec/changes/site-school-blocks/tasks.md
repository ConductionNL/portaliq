# Tasks: site-school-blocks

## Wave 1: the website blocks (plan L2-1)

- [x] **T1**: `newsItem` 0.4.0 (`public`, `portal`, `audienceLabel`), register 0.59.0; `NewsController::create/update` accept them, `update` without `public` keeps the choice.
  - PHPUnit `NewsControllerTest::testCreatePutsAnItemOnOnePortalsWebsiteOnlyWithAPortal`, `::testUpdateWithoutTheWebsiteChoiceKeepsIt`; `PortaliqRegisterConfigTest` names 0.59.0.
- [x] **T2**: `PublicNewsReader`, `ContentNewsController`, routes `/api/content/news` and `/api/content/news/{id}`.
  - PHPUnit `PublicNewsReaderTest` (8: portal, flag, draft, single children, fields, photos, order and limit, intro) and `ContentNewsControllerTest` (5: cacheable for a visitor, limit, 401 on a sign-in only portal, private when signed in, 404).
- [x] **T3**: `nlQuickTasks`, `nlNewsList`, `nlNewsArticle`, `nlEventList`; `DateTile` and `dates.js`, `links.js`; `publicNews.js`.
- [x] **T4**: `nlSignIn` card display; `WidgetGrid` hands it `signInRoutes` and `signedIn`, and hands the news widgets `portal` and `routeParam`.
- [x] **T5**: `nlList` steps display.
- [x] **T6**: registry, metas (the editor's fields), `SITE_COMPOSITIONS` in the coverage record, the token allow-list.
  - node `tests/site-school-blocks.spec.mjs` (`check:site-school-blocks`, in `check:specs`); `check:widget-registry` gains the compositions test.
- [x] **T7**: chrome lane: pass `signInRoutes: this.signInRoutes` in `App.vue`'s `gridContext()`.
  - Done on this branch; node test "T7" in `tests/site-school-blocks.spec.mjs` asserts it.
- [x] **T8**: live check on a portal with the primary-school example set: each block next to its board.
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, learniq and thematiq development, learniq example set po on the wilgenboom set, as a visitor, beside wilgenboom/Home and wilgenboom/Artikel.
    - Home: `nlQuickTasks` draws one card of eight tiles (icon, label, chevron) pulled up over the hero with "Alles over praktische zaken"; `nlNewsList` the newest item as a card with its photo placeholder, date and "hele school", the intro, then three rows of date and title and "Al het nieuws"; `nlEventList` "Deze maand op school" with date tiles and "De hele schoolkalender"; `nlSignIn` as a card with heading, intro, three checks and "Inloggen met DigiD". `GET /api/content/news?portal=wilgenboom` answers the portal's public items only, newest first.
    - Article (`/nieuws/<id>`): `nlNewsArticle` owns the h1 with the date and audience above it, the intro, the body with its heading and the facts block (Wanneer, Waar, Meenemen, Helpen); `nlNewsList` compact as "Meer nieuws" with "Al het nieuws"; the sign-in card "Nieuws uit de groep van uw kind".
    - Board differences outside these blocks: the article has no photo, because the example item has no `image` (the home card shows learniq's declared `leadPlaceholder`); the sign-in card sits under the article where the board puts it at the top of the aside, and the "Nieuws" tag, the closing question line and "Nieuwsbrieven" are not declared (learniq's article page); "Meer nieuws" writes the date above the title where the board writes it under; the site asks `/api/content/page` for the article route first and logs one 404 in the console before the news route answers.

## Wave 2: the Mijn omgeving displays (plan L2-2)

- [x] **T10**: server keys: `DisplayKeys` (rows, bars, chips, richer cards, `statusTones`), `SchoolBlockKeys` (tasks highlight, segmented kpi, calendar tiles, greeting), `metaField` on a calendar source; `greeting` in the block registry.
  - PHPUnit `SchoolBlockKeysTest` (7, through the real `PortalManifestNormaliser`).
- [x] **T11**: `DateRows`, `GradeBars`, `MarkChips`, `SegmentedFigure`, `CalendarTiles`, `GreetingBlock`, each on demand; `ProgressCards` gains the status, note, coming-up part and initial; `TasksBlock` the highlight card; `KpiCards` the figure-tile look; `ContributionPage` routes them; `MijnHome` hands its heading to a greeting.
  - node `tests/site-school-displays.spec.mjs` (`check:site-school-displays`, in `check:specs`).
- [x] **T13**: `visibleFromField` on a collection (request of the learniq lane): `VisibleFromGate` in the collection list, the read by id and the inbox; the normaliser projects the field.
  - PHPUnit `VisibleFromGateTest` (3), `PortalInboxReaderTest::testAMessageWaitsForItsVisibleFromMoment`, `ContributionControllerTest::testARowBeforeItsVisibleFromMomentIsNotServed`.
- [ ] **T12**: live check on a portal with the primary-school example set, next to the MijnOverzicht, MijnLijst and Detail boards (the learniq lane declares the pages). — not run: needs a live instance
  - First live pass 29 Nov (NC 34.0.6 + PostgreSQL 16, OpenRegister main, portaliq + learniq development, `occ learniq:example-set:load po`). The po set gives no portal accounts and the guardians sign in with DigiD only, so the guardian was signed in the way a DigiD return would: a `portalAccount` (audience `parent`, subjectRef `po-ouder-007`, `claims.learniq.guardianRef` = Sanne Berkenberg's learner-profile uuid) in an organisation whose OpenRegister slug resolves, and a session minted by `PortalSessionService::issueSession` with trust `substantial`. Repeatable on any sandbox. Each page was compared with its board at 1440px.
  - Met: the Wilgenboom shell (header, menu groups Mijn Wilgenboom / Mijn kinderen / Regelen / Van school / Uw gegevens, footer), the greeting with date and "Afwezig melden", "Wat u nog moet doen" with the conversation task and "Tijd kiezen", "Mijn kinderen" cards, "Nieuw van school", "Deze maand"; the absence form; the child page's two buttons, attendance figures and reports.
  - Gaps against MijnOverzicht: (1) "Oudergesprekken" is listed three times under Regelen, once per child: learniq's `parentConferences` is now `perRecord` (one page per child), while REQ "A portal's layout may place a per-record page with all its rows" expects one "Oudergesprekken" with its count. The board settles it: fixed in learniq (learniq#2980: the conversations page switches between the children and is one menu item with its count; live, Regelen reads Afwezigheid, Oudergesprekken 1, Kalender). (2) The children in the menu read full name and "Groep 1" only; the board has the first name and "Groep 7 · Meester Daan" (learniq titleFields/subtitleFields, and the po groups carry no teacher). (3) An extra group "School · Verlof" the board does not draw. (4) "Overzicht" was not marked as the current item on `/mijn` (fixed in this PR: the menu marks the page shown as home, `home: true`). (5) Empty "Wacht op de school" and "Laatste cijfers" blocks show "Hier staat nog niets."; the board draws neither empty. (6) Child cards have no status line or "Binnenkort" (card-status-today, learniq #1839) and are not links. (7) "Deze maand" is a list under the news; the board puts a month grid beside the news. (8) News tags are outlined lower case ("hele school"); the board draws filled pills ("Hele school").
  - Gaps against MijnLijst (Afwezigheid): the page opens with the report form; the board opens with the year summary per child ("Dit schooljaar": afwezig, te laat, zonder toestemming) and the list of earlier reports, with "Afwezig melden" as a button.
  - Gaps against Detail: the breadcrumb ends "Cijfers en rapporten" instead of the child's name; a "Kies voor wie" chooser sits on the one-child page; the "is vandaag op school" line is missing. Fixed on the way, in learniq (learniq#2973): the message button read "Send a message" in English when the group has no teacher (`labelWhenEmpty` was not translated).

## Validation

- [x] **T9**: `openspec validate site-school-blocks --strict`
