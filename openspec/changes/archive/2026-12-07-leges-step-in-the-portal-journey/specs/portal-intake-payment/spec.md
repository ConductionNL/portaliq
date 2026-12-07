# portal-intake-payment Delta: leges-step-in-the-portal-journey

**Status**: draft
**Scope**: the `payment` step of an intake journey on the portal site (ADR-085 Decision 8, shillinq leges-at-intake 2.2, decision 7 Dec 2026 10:36:31Z option (b)).

## ADDED Requirements

### Requirement: A journey's payment step is answered through the portal's own forward (REQ-IPS-008)

The portal site SHALL render a `payment` journey step of provider `shillinq` with a renderer of its own bundle. The renderer SHALL ask for the step's outcome through the portal's row-action forward for the object an earlier step wrote (`POST /portal/api/collections/{register}/{schema}/{id}/actions/{action}`, `action` from the step, default `journeyPaymentStep`), so the resident's browser never calls shillinq and the forward proves the row and signs the subject assertion. The request SHALL carry the run id and the request id the run recorded for the step before, and SHALL NOT carry an amount. Only a 2xx answer naming `noFee`, `complete`, `blocked` or `unpriced` SHALL become the step's outcome; any other answer SHALL keep the resident on the step with a retry.

#### Scenario: The fee is looked up for the written application
- **GIVEN** a journey whose earlier step wrote application `A` in register `r`, schema `s`
- **WHEN** the resident reaches its `payment` step of provider `shillinq`
- **THEN** the site posts to `/portal/api/collections/r/s/A/actions/journeyPaymentStep` with the portal bearer, the run id and no amount
- **AND** the answer's outcome and request id become the step's outcome

#### Scenario: A refused or failed lookup is no outcome
- **GIVEN** the forward answers 403, 502 or an outcome outside the four
- **WHEN** the step renders the answer
- **THEN** no outcome is emitted and the resident can try again

#### Scenario: A required fee holds the resident until paid
- **GIVEN** the step answers `blocked`
- **WHEN** the resident has paid and checks again
- **THEN** the next answer `complete` becomes the step's outcome

### Requirement: A portal page runs a published journey through a portal-session proxy (REQ-IPS-009)

The portal SHALL offer a site page kind `journey` whose menu entry names a published OpenRegister journey as `page.journey`; the page SHALL mount nextcloud-vue's `CnJourney` for it. Because a resident holds a portal bearer and not a Nextcloud session, the portal SHALL proxy the journey and its run: `GET /portal/api/journeys/{journeyId}` (the journey, without OpenRegister's storage metadata), `POST …/runs/answer`, `POST …/runs/save` and `GET …/runs/resume`, calling OpenRegister's journey-run service in process. The proxy SHALL run only a journey that a published `portalFormBinding` names as its `journeyRef`; any other journey id SHALL answer 404 on every route and reach nothing (decision 7 Dec 2026, option a). Every object a step commits to that binding's destination (`destination.register` and `destination.schema`) SHALL be stamped server-side, right after the commit, with the subject in `destination.subjectField` and the account values `destination.fromAccount` names; a value from the answers SHALL never outlast a stamp, and a write to any other register or schema keeps what the journey wrote. The subject SHALL come from the portal bearer only and SHALL be the run's asserted owner `portal:<subjectRef>`, so the run and what its steps write are the subject's and only that subject resumes it; a save SHALL mint no resume token. Without a portal session every route SHALL answer 401 and reach nothing; OpenRegister's refusal SHALL keep its status and body; without OpenRegister a route SHALL answer 503. While the page is on screen the run store's requests SHALL carry the portal bearer and no Nextcloud request token, and the browser SHALL NOT call OpenRegister.

#### Scenario: A resident answers a writing step
- **GIVEN** a signed-in resident on the journey page of published journey `J`
- **WHEN** they complete a step that declares writes
- **THEN** the site posts the step's answers to `/portal/api/journeys/J/runs/answer` with the portal bearer
- **AND** OpenRegister commits the writes owned by `portal:<subjectRef>` and the written object reaches the `payment` step

#### Scenario: The written application is the resident's
- **GIVEN** published binding `B` naming journey `J`, destination `dossiq`/`case` with `subjectField` `portalSubject`
- **WHEN** resident `bsn:1` answers a writing step whose answers carry `portalSubject: bsn:999`
- **THEN** the committed case carries `portalSubject: bsn:1`, so the resident's own lists and the `payment` step find it

#### Scenario: A journey no binding publishes is not run
- **GIVEN** journey `K` that no published binding names
- **WHEN** a signed-in resident asks any of the four journey routes for `K`
- **THEN** the answer is 404 and OpenRegister's run service is not called

#### Scenario: Another resident cannot resume the run
- **GIVEN** resident A saved a run of journey `J`
- **WHEN** resident B asks `/portal/api/journeys/J/runs/resume`
- **THEN** the answer is 404, the same as for no run at all

#### Scenario: No session reaches nothing
- **GIVEN** a request without a portal bearer
- **WHEN** it asks any of the four journey routes
- **THEN** the answer is 401 and OpenRegister's run service is not called
