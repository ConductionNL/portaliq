# change-proposal-queue Specification

## Purpose
A citizen or a colleague proposes a field change on a record. The proposal
queues on the record until a reviewer with write rights accepts or rejects
it. Portaliq owns the queue and the review surface. The owning app places
the leaf and sees an ordinary object update when a proposal is accepted.
Requested by the dossiq competitor analysis, finding B24.

## Requirements

### Requirement: A change proposal is a queued object on its subject (REQ-CPQ-001)

Portaliq SHALL declare a `changeProposal` schema with `subject`,
`proposedBy`, `channel`, `changes[]` (`property`, `currentValue`,
`proposedValue`), `note`, a lifecycle `queued`, `accepted`, `rejected`,
`withdrawn`, and `decidedBy`, `decidedAt`, `decisionReason`. `currentValue`
SHALL be a snapshot taken when the proposal is made.

#### Scenario: A proposal records what it saw
- **GIVEN** a case whose `applicantPhone` is `0612345678`
- **WHEN** a proposal for `applicantPhone` is made
- **THEN** the proposal stores `currentValue = 0612345678` and the proposed value, in `queued`
- @e2e exclude schema import and snapshot are backend invariants; covered by PHPUnit on `ProposalService::propose()`

### Requirement: Portal subjects and colleagues can propose, never edit (REQ-CPQ-002)

A portal subject SHALL propose through the contribution action
`propose-change`, limited to properties the contribution lists as
`proposable`, with `proposedBy` derived from the session. A logged-in user
with read but not write on the subject SHALL propose through
`POST /apps/portaliq/api/proposals`. A proposal naming a property not listed
as proposable SHALL be refused.

#### Scenario: A citizen proposes a new phone number
- **GIVEN** a citizen with a portal session on a case whose contribution lists `applicantPhone` as proposable
- **WHEN** the citizen submits `propose-change` for `applicantPhone`
- **THEN** a `queued` proposal exists with `channel = portal` and `proposedBy` from the session
- e2e: `tests/e2e/change-proposal-queue.spec.ts`

#### Scenario: A colleague who cannot read the record proposes nothing
- **GIVEN** a logged-in user without read on the case
- **WHEN** they propose a change on it through `POST /apps/portaliq/api/proposals` or the `portaliq-change-proposals` leaf
- **THEN** the request is refused and no proposal exists
- @e2e exclude authorization guard; covered by PHPUnit on `ProposalController::proposeAsColleague()` and `ChangeProposalsProvider::create()`

#### Scenario: A status field cannot be proposed
- **GIVEN** the contribution does not list `status` as proposable
- **WHEN** a citizen submits `propose-change` for `status`
- **THEN** the request is refused with 422 and no proposal exists
- @e2e exclude server-side allow-list; covered by PHPUnit on the action handler

### Requirement: Accept writes the subject as the reviewer (REQ-CPQ-003)

`ProposalService::accept()` SHALL refuse a reviewer without write rights on
the subject, SHALL write the proposed values to the subject through the
OpenRegister objects API as that reviewer in one update, and SHALL then
transition the proposal to `accepted`. When the subject's current value
differs from the snapshot, the review surface SHALL show both and require an
explicit confirm. `reject()` SHALL require a reason and SHALL touch only the
proposal. Portaliq SHALL NOT call the owning app.

#### Scenario: A handler accepts a proposal
- **GIVEN** a queued proposal and a reviewer with write on the case
- **WHEN** the reviewer accepts
- **THEN** the case carries the proposed value, its audit trail names the reviewer, and the proposal is `accepted`
- e2e: `tests/e2e/change-proposal-queue.spec.ts`
- @e2e exclude the value on the case is asserted by tests/e2e/change-proposal-queue.spec.ts 'a citizen proposes a change, it queues, and a reviewer accepts it onto the record'; the proposal closing as `accepted` with the reviewer as `decidedBy` by tests/Unit/Service/Proposals/ProposalServiceTest.php::testAcceptingWritesTheRecordThenClosesTheProposal (phpunit). The case's audit trail entry is written by OpenRegister under the reviewer's session, and no portaliq test reads it

#### Scenario: A reviewer without write rights is refused
- **GIVEN** a queued proposal and a user with read only on the case
- **WHEN** that user tries to accept
- **THEN** the service answers 403 and the proposal stays `queued`
- @e2e exclude authorization guard; covered by PHPUnit on `ProposalService::accept()`

### Requirement: The queue is a leaf on the subject (REQ-CPQ-004)

Portaliq SHALL register `portaliq-change-proposals` (kind `data-provider`,
storage `app-local`, `list` of queued proposals for the host object and
`create` appending one for the calling user) and
`portaliq-change-proposal-queue` (kind `render-surface`, `widget` and `tab`
under one id) through `RegisterLeafProvidersEvent` and `registerIntegration()`.
Neither leaf SHALL invoke any action in the consuming app (ADR-066 decision 2).

#### Scenario: dossiq shows the queue on a case
- **GIVEN** dossiq places `portaliq-change-proposal-queue` on its case detail page and one proposal is queued
- **WHEN** a handler opens the case
- **THEN** the widget lists the proposal with its diff and offers accept and reject
- e2e: `tests/e2e/change-proposal-queue.spec.ts`
- @e2e exclude covered by tests/proposal-queue-leaf.spec.mjs 'the queue is read for the host record', 'accepting posts to the accept route' and 'a reject without a reason is not sent' (node)

#### Scenario: Both halves agree
- **GIVEN** the leaves are registered
- **WHEN** gate-24 inspects the app
- **THEN** each id has a descriptor and a JS registration with the complete render pair
- @e2e exclude parity is checked mechanically by gate-24

### Requirement: A proposer can list their own proposals (REQ-CPQ-005)

`ProposalService` SHALL expose `mine(string $proposedBy): array`, returning
every `changeProposal` (any state) whose `proposedBy` equals the given
reference. `ProposalController` SHALL expose
`GET /portal/api/proposals/mine`, bearer-gated through
`PortalSessionService::resolveFromBearer()`, and SHALL pass that resolved
subject's own `subjectRef` as `$proposedBy` — never a client-supplied value.
An unauthenticated request SHALL receive 401 and no query SHALL be issued.

#### Scenario: A guardian lists their own queued and decided proposals
- **GIVEN** a portal session belonging to subject `subjectRef = guardian-1`
- AND two proposals exist, one `proposedBy: guardian-1` and one `proposedBy: guardian-2`
- **WHEN** the guardian calls `GET /portal/api/proposals/mine`
- **THEN** only the `guardian-1` proposal is returned, in any state
- @e2e exclude backend filtering contract — covered by PHPUnit on `ProposalService::mine()` and `ProposalController::mine()`

#### Scenario: An unauthenticated request is refused
- **GIVEN** no valid bearer token
- **WHEN** `GET /portal/api/proposals/mine` is called
- **THEN** the response is 401 and no OpenRegister read is issued
- @e2e exclude fail-closed auth guard — covered by PHPUnit on `ProposalController::mine()`

### Requirement: The portal SPA can submit and withdraw a proposal (REQ-CPQ-006)

The portal SPA SHALL render a `type: propose-change` action as a form
offering exactly the action's `proposable` fields, pre-filled from the
current row, plus a note. Submitting SHALL send only the fields whose value
changed from the pre-filled one, as `{property, proposedValue}` pairs, to
`POST /portal/api/proposals`. A queued proposal the same subject made SHALL
be withdrawable from the same surface via
`POST /portal/api/proposals/{id}/withdraw`.

#### Scenario: A guardian proposes a change to one field
- **GIVEN** a `propose-change` action whose `proposable` list includes `phone`, on a detail row currently showing `phone: 0600000000`
- **WHEN** the guardian changes `phone` to `0611111111` and submits with a note
- **THEN** the request body carries exactly `changes: [{property: "phone", proposedValue: "0611111111"}]` and the note, and no other field
- @e2e exclude covered by tests/propose-change.spec.mjs 'only the changed field is proposed' (node)

#### Scenario: A guardian withdraws a queued proposal
- **GIVEN** a queued proposal the guardian made, shown in their own proposals list
- **WHEN** the guardian withdraws it
- **THEN** `POST /portal/api/proposals/{id}/withdraw` is called and the list no longer offers a withdraw action on it
- @e2e exclude covered by tests/propose-change.spec.mjs 'withdrawing posts the proposal id to the withdraw route with the bearer' and 'the queue shows this record only, the state in words, and withdraws' (node)

### Requirement: A colleague who may read a record proposes from the queue widget (REQ-CPC-001)

`portaliq-change-proposal-queue` SHALL show a user who may review proposals on the record the queued proposals with accept and reject. It SHALL show a user who may read the record but not review proposals a form "Wijziging voorstellen" over the record's proposable properties, with that user's own proposals on the record below it. Submitting SHALL send only the changed properties to `POST /apps/portaliq/api/proposals`. A user who may not read the record SHALL see nothing.

#### Scenario: A colleague proposes a new phone number
- **GIVEN** a colleague with read but no review right on case 2026-0082, whose proposable properties are `applicantPhone` and `applicantEmail`
- **WHEN** they open the case, change `applicantPhone` in "Wijziging voorstellen" and submit with a note
- **THEN** a proposal is queued with only `applicantPhone`, channel `staff`, and it shows under their own proposals with a withdraw button
- e2e: `tests/e2e/change-proposals-reach-the-case-page.spec.ts`

#### Scenario: The form starts from the record
- **GIVEN** a colleague with read but no review right on case 2026-0082, who proposed a change there before
- **WHEN** they open the case
- **THEN** "Wijziging voorstellen" holds exactly the proposable properties, each prefilled with its current value, and a note
- **AND** below it their own proposals on this case are listed in any state, each queued one with a withdraw button
- @e2e exclude covered by tests/proposal-queue-widget.spec.mjs 'the form is prefilled with the values now' and 'the colleague lists their own proposals on the record' (node), tests/propose-change.spec.mjs 'the queue shows this record only, the state in words, and withdraws' (node)

#### Scenario: A reviewer sees the queue, not the form
- **GIVEN** a handler with the review right on the same case
- **WHEN** they open the case
- **THEN** the widget lists the queued proposal with accept and reject
- e2e: `tests/e2e/change-proposals-reach-the-case-page.spec.ts`
- @e2e exclude the handler's review right is asserted by tests/e2e/change-proposals-reach-the-case-page.spec.ts 'the colleague gets the form over the declared properties, the handler the queue' (`mayReview` true for the handler, false for the colleague), and the widget listing the queue with accept and reject by tests/proposal-queue-leaf.spec.mjs 'the queue is read for the host record' and 'accepting posts to the accept route' (node); no test renders the widget on a live case page

#### Scenario: A user who may not read the record
- **GIVEN** a user without read access to case 2026-0082
- **WHEN** the case page would place the widget
- **THEN** the widget shows nothing
- @e2e exclude covered by tests/proposal-queue-widget.spec.mjs 'a user who may not read the record sees nothing, a failure is an error' (node)

#### Scenario: The case page lists the tab for whoever may review or propose
- **GIVEN** a colleague with read but no review right on case 2026-0082, whose proposable properties are `applicantPhone` and `applicantEmail`
- **WHEN** the case page asks `GET /apps/portaliq/api/proposals/context` for the case
- **THEN** the answer carries `available: true`, so the Proposals tab is listed for them although the reviewer queue answers them 403
- **AND** a reader who may neither review nor propose there gets `available: false`, and the tab is absent
- @e2e exclude covered by ProposalControllerTest::testTheContextNamesTheReviewRightAndTheProposableValues and ProposalControllerTest::testTheContextIsNotAvailableToAReaderWhoMayNeitherReviewNorPropose (phpunit)

### Requirement: A colleague lists their own proposals on a record (REQ-CPC-002)

`GET /apps/portaliq/api/proposals/mine` with `register`, `schema` and `id` SHALL return the proposals on that record whose `proposedBy` is the signed-in user, in any state, and only when that user may read the record. A user who may not read it SHALL get 403 and no proposal.

#### Scenario: Only their own
- **GIVEN** two colleagues who each proposed a change on the same case
- **WHEN** one of them asks for their own proposals on it
- **THEN** only their proposal is returned
- @e2e exclude Backend filter; pinned by ProposalControllerTest

### Requirement: The colleague route takes the allow-list from the server (REQ-CPC-003)

`POST /apps/portaliq/api/proposals` SHALL ignore any `proposable` list in the request. It SHALL allow only the properties the owning app's contribution declares as `proposable` on a `propose-change` action for a collection on that register and schema, joined across audiences. A record whose register and schema no contribution declares a `propose-change` for SHALL take no colleague proposal, with 403 `not_proposable`.

#### Scenario: A property outside the declaration
- **GIVEN** dossiq declares `applicantPhone` as proposable on its cases
- **WHEN** a colleague posts a proposal for `status` with `proposable: ["status"]` in the request
- **THEN** the answer is 422 `property_not_proposable` and no proposal exists
- @e2e exclude Server-side allow-list; pinned by ProposalControllerTest
