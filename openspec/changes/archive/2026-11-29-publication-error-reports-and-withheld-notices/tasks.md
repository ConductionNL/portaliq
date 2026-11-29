# Tasks: publication-error-reports-and-withheld-notices

Wave 2. Rows 6.15 and 6.16. Decision D9. Kind: code. Build rules:
`openspec/woo-build-rules.md`.

**Before starting**, read on opencatalogi `development`: `publication-detail-for-the-portal` and
`publication-withdrawal-aftercare` (merged or not, and the exact 410 body), and whether any change
exposes withheld documents with their grounds on the public read. Write the answers in the PR body. A
test marked **fails today** must be run on `origin/development` first and seen red.

## 1. Settings

- [x] 1.1 Declare `publicationErrorReports`, `publicationErrorReportOwner` and `showWithheldNotices` on
  `#portal`, defaults false and empty; refuse switching reports on without an existing owner. Bump the
  register version (REQ-PER-001, REQ-PER-003).
  - **fails today**: `tests/Unit/Service/PortalSettingsServiceTest.php` (or the service the portal
    form saves through) `testErrorReportsNeedAnOwner`, `testBothAreOffOnANewPortal`.

## 2. Error reports

- [x] 2.1 Schema `publicationErrorReport` (status `new`, `handled`, `not-applicable`, `closedAt`).
  `PublicationReportController::create()` on POST `/api/site/publication-reports` with `#[PublicPage]`,
  `#[NoCSRFRequired]`, `#[AnonRateLimit]` and `#[BruteForceProtection]`; it checks the setting, the
  publication through the anonymous public read, the length, and stores no IP or user agent. It
  notifies the owner through Nextcloud's `INotificationManager` with a notifier registered in
  `Application.php` (REQ-PER-002).
  - **fails today** (route absent): `tests/Unit/Controller/PublicationReportControllerTest.php`
    `testOffAnswers404`, `testAReportReachesTheOwnerGroup`, `testADraftIsRefusedAndNothingStored`,
    `testATooLongDescriptionIsRefused`, `testNoIpAddressIsStored` (assert the stored object's keys).
  - Through the caller: `tests/Unit/Notification/PublicationReportNotifierTest.php`
    `testTheNotificationLinksToTheReport`, and `ApplicationTest::testTheNotifierIsRegistered`.
  - Gate route-auth green; a throttling e2e is not needed, the attributes are asserted by reflection in
    `testTheRouteIsRateLimited`.
  - Built: `PublicationReportService` (submit, recipients, close, erase) over `PublicPublicationRead`
    (opencatalogi's public by-id route, called anonymously through `InstanceLoopback`); the controller
    answers 201 / 400 / 404 / 413 / 429; on top of `#[AnonRateLimit]` per address, a publication takes
    10 reports an hour from all addresses (`testAPublicationTakesTenReportsAnHour`). The notifier is
    `PublicationReportNotifier` (its own id), wired in `Application.php`, asserted in
    `PublicationReportWiringTest::testTheNotifierIsRegistered`. The site record carries
    `publications.errorReports` and `publications.withheldNotices`, never the owner.
- [x] 2.2 "Fout melden" on the publication page (a dialog in its own file under `src/site/dialogs/` or
  the site's equivalent), only when on (REQ-PER-002).
  - node test `tests/publication-report.spec.mjs` (wire into `check:specs`): `no button when off`,
    `the form posts publication, document and description`.
  - Built: `src/site/components/PublicationReport.vue` (the button) and `src/site/modals/PublicationReportModal.vue`
    (the dialog), words and the call in `src/site/lib/publicationReport.js`. The publication block shows it only when
    the site record's `publications.errorReports` is true; the grid sets that after the authored props.
- [x] 2.3 The admin queue for the owner: list, mark handled or not applicable. A daily `TimedJob` erases
  `contactEmail` 30 days after `closedAt` (REQ-PER-002).
  - unit `tests/Unit/BackgroundJob/EraseReportContactJobTest.php` `testTheAddressIsErasedAfter30Days`,
    `testAnOpenReportKeepsItsAddress`.
  - Through the caller: `ApplicationTest` or `info.xml` test that the job is registered.
  - Built: the manifest pages `PublicationReports` (index, filter New/All, row handlers Handled / Not applicable
    through `PublicationReportController::close`, owner only) and `PublicationReportDetail`, menu entry "Error reports"
    with the count of new reports; handlers in `src/lib/publicationReportActions.js`. `EraseReportContactJob` in
    `info.xml`, asserted by `EraseReportContactJobTest::testTheJobIsRegistered`. The list reads the schema's own
    authorization (staff group); the close is the owner's only.

## 3. Withheld notices

- [x] 3.1 On a 410 from the publication read, with the setting on, render a tombstone page with status
  410 from `{withdrawnAt, publicReason, title?}`; with it off, render not found (REQ-PER-003,
  REQ-PER-004).
  - **fails today**: node test `tests/publication-detail.spec.mjs` `a 410 with notices on shows the
    withdrawal`, `a 410 with notices off shows not found`, `a tombstone without a title shows none`.
  - Server side: the site route answers 410, not 200, for the tombstone; test it through the page
    controller: `testATombstoneAnswers410`.
  - Built: `withdrawalFrom()` / `withdrawalLines()` in `src/site/lib/publicationDetail.js` and the withdrawal view in
    `PublicationDetailBlock.vue`; server side `WithdrawnPublication` makes `PortalPageController::sitePath` answer 410
    for `/publicatie/<id>` when the anonymous read answers 410 and the portal shows withheld notices
    (`PortalPageControllerHostRootTest::testATombstoneAnswers410`). Until opencatalogi's
    `publication-withdrawal-aftercare` answers 410, the read answers 404 and the page stays not found.
- [x] 3.2 The "Niet openbaar gemaakt" list (REQ-PER-005). If no opencatalogi change exposes withheld
  documents with grounds on the public read, build the rendering against a fixture whose keys are
  written in the PR body as the proposed contract, leave this box open, and say in the PR body that
  6.16's second half waits on opencatalogi.
  - node test `two withheld documents list their grounds`, `notices off lists nothing`.
  - Rendering built (`withheldDocumentsOf()` in `src/site/lib/publicationDetail.js`, the "Niet openbaar gemaakt"
    section of `PublicationDetailBlock.vue`, both tests in `tests/publication-detail.spec.mjs`) against the contract
    opencatalogi plans but has not shipped: `withheld: [{position, grounds, title?, groundDetails?}]` on the public
    read (opencatalogi `publication-detail-for-the-portal` REQ-PDP-004, `woo-decision-shows-what-was-withheld`
    REQ-WDW-003). Left open: neither change is merged on opencatalogi `development`, so 6.16's second half waits on
    opencatalogi.
  - 25 Nov 2026: opencatalogi archived `publication-detail-for-the-portal` on 24 Nov, and its development answers
    `withheld: [{position, grounds, groundDetails: [{code, article, label}], title?}]`
    (`WithheldFromPublication`), the shape this rendering reads. Labels are empty until opencatalogi's refusal
    grounds resolve (`woo-decision-shows-what-was-withheld` 3.2); the code then reads alone, never a guessed label.
    Test `the shipped list with unresolved labels reads the codes alone` in `tests/publication-withdrawal.spec.mjs`.
    The live read stays 4.1.

## 4. Live

- [x] 4.1 Live check after merge on the dev instance: switch both on for one portal, send one error report
  anonymously, read the owner's notification, and open one withdrawn publication's link. Record each.
  - Run 25 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB with OpenRegister main, opencatalogi, dossiq, pipelinq and portaliq development and the Zuiddrecht example set; left open for the withdrawn link only.
    - Error reports, done: off by default a report answers 404; switching them on without an owner is refused (422 "Foutmeldingen hebben een eigenaar nodig: noem de gebruiker of groep die ze ontvangt."); with owner group `zuiddrecht-woo-en-informatie`, the publication page offers "Fout melden" with the document choice, the 2000-character hint and the optional e-mail with its 30-day sentence; sending says "Dank u. Uw melding is verstuurd naar de mensen die dit publiceren." (201). The stored `publicationErrorReport` has status `new`, `receivedAt` and no IP or user-agent field; group member Pieter has the notification 'Error report on "Overeenkomst levering en plaatsing verlichting fietspad Lindelaan" (Gemeente Zuiddrecht)' linking to `/publication-reports/<id>`. A description over 2000 characters answers 413, an unknown publication 404 (REQ-PER-001, REQ-PER-002).
    - Withdrawn link, not met: with `showWithheldNotices` on and the publication withdrawn (a depublication with public reason "Gepubliceerd in strijd met de AVG" and the publication's depublication date set through OpenRegister; opencatalogi's withdraw route refused admin and the Woo team member on this sandbox), opencatalogi's catalogue read `/api/zuiddrecht/<id>` answers 410 with the tombstone, but the federation read `/api/federation/publications/<id>`, the one the portal's publication page uses, answers 404, so the site shows "Publicatie niet gevonden" and never the notice (REQ-PER-004 needs the 410). Needs opencatalogi's federation read to answer the tombstone (410) as the catalogue read does, or the page to read through the catalogue route.
  - Run 29 Nov 2026 (live-portaliq-1) on a sandbox Nextcloud 34.0.6 + MariaDB, OpenRegister main, portaliq, opencatalogi, dossiq and pipelinq development, the Zuiddrecht example site and set; the withdrawn link, now met. opencatalogi's federation read answers the tombstone: "Inspectierapport openbare verlichting wijk Lindelaan 2026", withdrawn (archived after its first release, depublication date 20 November 2026), reads 410 `{id, withdrawnAt: "2026-11-20T10:00:00+00:00", publicReason: null}` on `/api/federation/publications/<id>` (200 before). With `showWithheldNotices` on, the portal's publication page says "Publicatie ingetrokken" and "Deze publicatie is ingetrokken op 20 november 2026", no title and nothing else of the record; with it off, "Publicatie niet gevonden" (REQ-PER-003, REQ-PER-004). The path link `/site/publicatie/<id>` answered 410.
  - Found and fixed: the link the site itself writes on a portal served by `?portal=` (`/site?portal=zuiddrecht&route=/publicatie/<id>`) answered 200: only `sitePath()` set the 410. `site()` now asks the same question of its `route` parameter; `PortalPageControllerHostRootTest::testATombstoneAddressedByItsRouteParameterAnswers410` (red before, green after); live 410, an open publication 200, the home page 200.
    - Withdrawn link, met 29 Nov 2026 (help-portaliq-2) on a sandbox Nextcloud 34 + PostgreSQL 16 with OpenRegister main and opencatalogi and portaliq development (`open-publicaties` installed): opencatalogi's federation read now answers the tombstone. A published publication given a past `depublicationDate` and a depublication with public reason "Gepubliceerd in strijd met de AVG" reads `410 {"id", "withdrawnAt": "2026-11-28T17:42:08+00:00", "publicReason": "Gepubliceerd in strijd met de AVG"}` on `/api/federation/publications/<id>`. With `showWithheldNotices` on, the portal's `/site/publicatie/<id>` answers **410** and the page shows "Publicatie ingetrokken", "Deze publicatie is ingetrokken op 28 november 2026", "Reden: Gepubliceerd in strijd met de AVG" (also through `?route=`); a never-valid id answers 200 with "Publicatie niet gevonden". With the setting off, the same withdrawn link shows "Publicatie niet gevonden", 200 (REQ-PER-003, REQ-PER-004).

## 5. Verify and deliver

- [x] 5.1 `TMPDIR` set to a sibling directory beside the clone.
  - A step of the build runs (#2449, #2710, #2778), all merged; nothing is left to run under it.
- [x] 5.2 While building, run `./vendor/bin/phpunit -c phpunit-unit.xml --no-coverage --filter` on the
  touched classes and `node --test` on the touched node tests. Judge PHPUnit by the `Tests:` line.
- [x] 5.3 Before push, once: `COMPOSER_PROCESS_TIMEOUT=0 composer check:strict`, then `npm run lint`,
  `npm run format`, `npm run check:l10n-js`, `npm run check:schema-l10n`, `npm run check:manifest`,
  `npm run check:register`, `npm run check:specs` and `npm run build:site`, plus any other leg
  `code-quality.yml` requires. Then hydra's `scripts/run-hydra-gates.sh --base origin/development`;
  count the gates that ran.
  - Ran: PHPUnit 5222 tests, 0 failures (5194 at the start of this build); phpstan, psalm, phpmd and phpcs on the
    touched lib files; `lint`, `check:l10n-js`, `check:register`, `check:manifest-v2`, `build:site` green;
    `check:specs` green except `check:notices`, `check:site-look` and `check:page-help`, which fail on
    `development` too; `check:manifest`, `check:schema-l10n` and `format` fail on `development` as well. Hydra gates:
    87 of 87 applicable ran; none of the failures names a file of this change.
- [x] 5.4 Project coverage of the added statements: no coverage driver runs locally, so take the base percentages from the last green push run on `development`, intersect its clover uncovered lines with the lines you add, and say in the PR body that the number is arithmetic, not a local green.
  - Arithmetic, not a local green (29 Nov 2026, help-portaliq-2): the `coverage-report` of the last `development` push run with one (98b08b62, 29 Nov 12:53Z) gives the project 42050 of 43618 statements (96.41%). The change's own classes: `EraseReportContactJob` 5/5, `PublicationReportController` 39/41, `PortalReportOwnerGuardListener` 7/7, `PublicationReportNotifier` 21/22, `PortalReportOwnerCheck` 11/11, `PublicPublicationRead` 28/30, `PublicationReportSwitch` 2/2, `WithdrawnPublication` 9/12, and `PublicationReportService` **0/139**: 122 of 269 (45.4%). The service is driven by `PublicationReportControllerTest` and `EraseReportContactJobTest`, which named it only under `@uses`, so its lines were never credited; both now name it under `@covers` (23 tests, 55 assertions green), and the next push run gives its number.
- [x] 5.5 One PR, `--base development`. Merge, never rebase. No `Co-Authored-By`. Done means merged on
  `development` with CI green. 6.15 and 6.16 then read `yes` (build) as opt-in features (6.16's list
  half as stated in 3.2), and `production` only with a store release.
  - Built in #2449 (merged on `development` 20 Nov 2026), with #2710 and #2778 after it; this delivery PR ticks 4.1, 5.1 and 5.4.
