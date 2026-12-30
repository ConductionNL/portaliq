# supplier-portal Specification

**Status**: in-progress
**Scope**: portaliq
**OpenSpec changes**:

- [portal-document-download](../../changes/archive/2026-07-23-portal-document-download/)
- [portal-inbox-v2](../../changes/archive/2026-07-23-portal-inbox-v2/)
- [wmebv-submission-receipts](../../changes/archive/2026-07-23-wmebv-submission-receipts/)
- [portal-notifications-dispatch](../../changes/archive/2026-07-24-portal-notifications-dispatch/)
- [inbox-read-receipt-on-request](../../changes/archive/2026-11-27-inbox-read-receipt-on-request/)
- [submission-row-actions](../../changes/archive/2026-11-29-submission-row-actions/)

## Purpose

Defines the subject-scoped document DOWNLOAD boundary of the `supplier-portal`
capability: a subject may retrieve a file attached to a contribution row they
own, after the SAME per-row ownership + tenant + trust re-verification as the
scoped single-object read, opt-in per collection (`filesDownload: true`,
mirroring the existing `filesUpload` upload opt-in), with strict
no-existence-oracle discipline — a non-existent file, a foreign-owned row, and
a non-opted-in collection all return the identical 404, and the raw stored
file path is never exposed. Closes the upload/download asymmetry: the portal
could already take documents in (`filesUpload` / `ContributionController::
uploadFile()`) but could not give them back before this. Related:
`portal-scoped-crud` (the scoped read boundary this mirrors) and
`portal-session-hardening-v2` (the audit ENTRY this change's audit hook call
feeds, once that change lands).

> **Note on canonical coverage**: this file was created by archiving
> `portal-document-download` — it currently reflects ONLY that change's
> requirements. The wider `supplier-portal` capability (contract v2, scoped
> CRUD, field projection, contribution-manifest v3, `filesUpload`, and others)
> is implemented and covered by its own OpenSpec changes, several of which are
> still open in `openspec/changes/` awaiting their own archive/sync pass — this
> file does not yet describe them. Treat this spec as partial until those land.

## Requirements

### Requirement: Scoped file download re-verifies ownership before serving a byte

The reader MUST expose `GET /portal/api/collections/{register}/{schema}/{id}/files/{fileId}`
that streams a file attached to the row `{id}` ONLY after re-verifying, against
OpenRegister, that the row is the subject's own by the IDENTICAL per-row ownership
+ tenant + trust boundary as the scoped single-object read. The row MUST be
re-fetched and its ownership confirmed BEFORE the file is resolved or streamed;
the client-supplied `id`/`fileId` MUST NEVER be trusted as a capability. On any
failure (OR error, missing OpenRegister, malformed row) it MUST fail closed to
"not found".

#### Scenario: A subject downloads a file on a row they own

- **GIVEN** a subject, an opted-in collection, a row they own, and a file attached to that row
- **WHEN** they request that file by `fileId`
- **THEN** ownership + tenant + trust are re-verified first, then the file streams with `Content-Disposition: attachment` and a sanitised filename
- Covered end to end by `tests/e2e/portal-document-download.spec.ts` ("a subject downloads a file on a row they own", anchored with `@e2e`), which uploads to an owned row and downloads the same bytes back. The SPA saves through a Blob URL, so the `Content-Disposition` / sanitised-filename half is pinned by `ContributionControllerTest::testDownloadStreamsOwnedFileAndInvokesAuditHookOnSuccess`.

#### Scenario: A file on a foreign-owned row is refused before it is resolved

- **GIVEN** a subject and a `fileId` on a row owned by a DIFFERENT subject or tenant
- **WHEN** they request it
- **THEN** ownership is re-verified first, the file is never resolved or streamed, and the response is 404
- @e2e exclude ownership-before-stream invariant — covered by PHPUnit (`ContributionControllerTest::testDownloadForeignOrAbsentObjectIs404BeforeAnyStream`); no distinct UI surface from the identical-404 scenario below.

### Requirement: Download is opt-in per collection, fail-closed

A collection MUST NOT serve files unless it declares `filesDownload: true`.
`PortalManifestNormaliser` MUST normalise `filesDownload` to a strict boolean
defaulting to `false`, exactly as it normalises `filesUpload` — a malformed or
absent value means `false`. A download request against a collection that has not
opted in MUST return the identical 404 as any other refusal.

#### Scenario: A non-opted-in collection serves no files

- **GIVEN** a collection without `filesDownload: true` (absent or malformed)
- **WHEN** a subject requests a file on one of its rows
- **THEN** the normaliser has set `filesDownload` to `false` and the request returns 404 — no file is served
- @e2e exclude opt-in gate — covered by PHPUnit (`PortalManifestNormaliserTest::testFilesDownloadIsCoercedToAStrictBoolean`, `ContributionControllerTest::testDownloadRequiresTheCollectionToOptIntoFileDownloads`); no UI surface.

### Requirement: A collection may list and serve only the files shared with the subject

A collection that declares `filesDownload: true` MAY also declare
`filesShared: true` (normalised like `filesDownload`, absent or malformed means
false). Such a collection SHALL list on its objects, and SHALL serve, only the
files shared with the subject: the subject's own uploads (tag
`portal:from-applicant`) and the files the organisation released (OpenRegister
holds a share for them). A file a handler keeps on the same object without
releasing it SHALL NOT be listed, and a download of it SHALL return the
identical 404 of a file that does not exist. A ticket carries the client's own
screenshot and the handler's internal notes in one folder; only the first
reaches the client (board conduction/PtTicket).

#### Scenario: The client sees their own screenshot, not the handler's note
@e2e exclude covered by ContributionControllerTest::testASharedFilesCollectionListsOnlyTheSubjectsUploadsAndReleasedFiles and ::testASharedFilesCollectionRefusesAnInternalFileWithTheIdentical404 (phpunit)

- **GIVEN** a collection with `filesDownload` and `filesShared`, and an owned object holding the client's upload `schermafbeelding-indexeren.png` and an unreleased handler note
- **WHEN** the client opens the object
- **THEN** `_files` lists the screenshot only
- **AND** a download of the handler note returns the identical 404 and streams nothing

### Requirement: Identical-404 discipline (no existence oracle)

The server MUST return the IDENTICAL 404 (same body) for a file that does not
exist, hangs off a row the subject does not own, or belongs
to a non-opted-in collection.
A subject MUST NOT be able to distinguish "file does not exist" from "not yours"
from "collection cannot serve files". The raw stored file path MUST NEVER be
exposed in any response.

#### Scenario: Non-existent, foreign, and non-opted-in all 404 identically

- **GIVEN** three requests — a non-existent `fileId`, a `fileId` on a foreign-owned row, and a `fileId` on a non-opted-in collection
- **WHEN** each is made by the subject
- **THEN** all three return an identical 404 body — no response distinguishes the three cases and no stored path leaks
- Covered by `tests/e2e/portal-document-download.spec.ts` ("a foreign or absent file 404s identically") at the API level, plus PHPUnit (`ContributionControllerTest::testDownloadRequiresTheCollectionToOptIntoFileDownloads`, `testDownloadForeignOrAbsentObjectIs404BeforeAnyStream`, `testDownloadNonExistentFileIs404IdenticalToOtherRefusals`) for the three-way identical body.

### Requirement: Download emits an audit hook

A successful download MUST invoke the audit hook so a `download` event can be
recorded append-only. The audit ENTRY schema and writer are delivered by
`portal-session-hardening-v2`; this change places the call so downloads are
covered the moment that change lands.

#### Scenario: A successful download calls the audit hook

- **GIVEN** the audit hook is available
- **WHEN** a subject successfully downloads a file
- **THEN** the download path invokes the audit hook with the verb `download` and the target register/schema/id (the entry is written by the audit service from `portal-session-hardening-v2`)
- @e2e exclude audit-hook placement — covered by PHPUnit (`PortalAuditHookTest`, `ContributionControllerTest::testDownloadStreamsOwnedFileAndInvokesAuditHookOnSuccess`) asserting the hook is called; the persisted entry is tested in `portal-session-hardening-v2`.

### Requirement: Unified inbox aggregates every inbox collection subject-scoped

The reader MUST expose `GET /portal/api/inbox` that aggregates every collection
declared `kind: inbox` across ALL of the subject's contributions. Each row MUST
pass the IDENTICAL per-row subject + tenant + trust verification as a normal
collection read (an inbox collection's `minTrust` is re-checked; a row failing
ownership/tenant is dropped). Rows MUST be merged across apps, sorted by
`receivedAt` descending, and each tagged with its source `appId` and label. The
endpoint MUST fail closed (missing OpenRegister, OR error, malformed row) to an
empty inbox, never leaking another subject's or tenant's messages.

#### Scenario: Messages from multiple apps merge into one sorted inbox

- **GIVEN** a subject with `kind: inbox` collections in two contributions, each holding messages they own
- **WHEN** they call `GET /portal/api/inbox`
- **THEN** all their messages are returned merged, sorted by `receivedAt` descending, each tagged with its source `appId` and label — and no message they do not own is included
- @e2e exclude the MULTI-CONTRIBUTION half of this scenario is not reachable from this suite: the only contribution a CI instance has is the demo `PortalContributionProvider`, so both seedable message rows land in the SAME register/schema (`portaliq/portalMessage`) — i.e. one contribution — and a browser test can therefore prove sorting and provenance-tagging but never the cross-app MERGE the scenario is about. `tests/e2e/portal-inbox.spec.ts` says so in its own body and deliberately does not anchor this scenario. Covered by `PortalInboxReaderTest::testMergesInboxCollectionsAcrossAppsSortedByReceivedAtDesc`, which drives two distinct contributions through the reader. Reaching it end-to-end needs a second contributing app installed on the CI instance.
- Previously this bullet claimed `tests/e2e/portal-inbox.spec.ts` covered the scenario "at the SPA level". It does not, and its own comments say why; the claim is corrected rather than carried forward.

#### Scenario: The unified inbox honours the per-row trust and tenant boundary

- **GIVEN** an inbox collection with a `minTrust` the subject's session does not meet, and a message row in a different tenant
- **WHEN** the subject calls `GET /portal/api/inbox`
- **THEN** the under-trust collection contributes nothing and the foreign-tenant row is dropped — the same boundary as a normal collection read
- @e2e exclude boundary invariant — covered by PHPUnit scope/trust matrix; no distinct UI flow

### Requirement: Tamper-proof mark-read

The writer MUST expose `PATCH /portal/api/inbox/{register}/{schema}/{id}/read`
that sets `read: true` on a message. It MUST re-verify ownership + tenant + trust
against OpenRegister BEFORE any write (the same boundary as the scoped update),
MUST change ONLY the `read` field (no other field is writable through this
endpoint), and MUST return an identical "not found" for a foreign-owned,
wrong-tenant, or non-existent id — no existence oracle. It MUST fail closed on OR
error.

#### Scenario: A subject marks their own message read

- **GIVEN** a subject and an unread message they own
- **WHEN** they PATCH that message's read endpoint
- **THEN** only `read` becomes `true`, all other fields are unchanged, and 200 is returned
- Covered by `tests/e2e/portal-inbox.spec.ts` (the read-state toggle assertion) at the SPA level, plus PHPUnit (`ContributionControllerTest::testMarkReadSetsOnlyTheReadFieldOnTheSubjectsOwnMessage`) for the writer/controller contract.

#### Scenario: A mark-read on a foreign message is an identical 404 with no write

- **GIVEN** a subject and a message id owned by a DIFFERENT subject or tenant, or non-existent
- **WHEN** they PATCH its read endpoint
- **THEN** ownership is re-verified first, the OpenRegister save is never called, and the response is an identical 404 in every case
- @e2e exclude write-IDOR / no-oracle invariant — pinned by PHPUnit asserting save never called; no UI surface

#### Scenario: Mark-read cannot write any field but read

- **GIVEN** a subject PATCHing their own message with a body that (against contract) includes other fields
- **WHEN** the update is applied
- **THEN** only `read` is set to `true`; any other field in the body is ignored
- @e2e exclude field-whitelist invariant — covered by PHPUnit; no UI surface

### Requirement: Unread count on the contributions payload

The `GET /portal/api/contributions` response MUST include the subject's total
unread inbox count (across all their inbox collections), computed with the same
per-row boundary, so the shell can render a badge without a second request. The
count MUST reflect only messages the subject owns.

#### Scenario: The contributions response carries the unread count

- **GIVEN** a subject with some unread and some read messages across their inbox collections
- **WHEN** they call `GET /portal/api/contributions`
- **THEN** the response includes an unread count equal to their own unread messages only
- Covered by `tests/e2e/portal-inbox.spec.ts` (the nav badge assertion) for the badge render, plus PHPUnit (`ContributionControllerTest::testIndexIncludesTheSubjectsUnreadCount`, `PortalInboxReaderTest::testUnreadCountCountsOnlyUnreadMessages`) for the count contract.

### Requirement: Optional 2:10 message metadata rendered when present

The SPA MUST render the optional message metadata fields `aard`, `rechtsgevolg`,
and/or `termijn` when a message carries them (WMEBV art 2:10 readiness for 2027).
When absent, nothing is rendered and no app is required to supply them. These
fields MUST be projected through the same field boundary as any other message
field.

#### Scenario: 2:10 metadata renders only when supplied

- **GIVEN** one message carrying `aard`/`rechtsgevolg`/`termijn` and one message without them
- **WHEN** the subject opens the inbox
- **THEN** the first message shows the nature / legal-effect / deadline; the second shows the inbox row with no such fields and no empty placeholders
- Covered by `tests/e2e/portal-inbox.spec.ts` ("merged inbox with unread badge, 2:10 metadata, and read-state toggle") asserting both the metadata render and its absence.

### Requirement: Session refresh rotates the token within an absolute cap

The server MUST expose `POST /portal/api/session/refresh`. Given a valid,
unexpired, not-yet-revoked bearer, it MUST mint a NEW session with a NEW `jti`,
revoke the OLD `jti` (so the previous bearer stops validating), and slide the
expiry forward — capped by an absolute maximum session lifetime (config, default
8h) measured from the original login. A refresh on a revoked, expired, or
past-the-cap bearer, or when the signing secret is unconfigured, MUST fail closed
with a generic error and mint nothing.

#### Scenario: A valid bearer refreshes and rotates its jti

- **GIVEN** a subject with a valid, unexpired bearer within the absolute lifetime
- **WHEN** they POST to `/portal/api/session/refresh`
- **THEN** a new bearer with a new `jti` and a slid-forward expiry is returned, and the old `jti` is revoked (the old bearer no longer validates)
- @e2e tests/e2e/portal-session-refresh.spec.ts

#### Scenario: Refresh past the absolute cap is refused

- **GIVEN** a bearer whose original login is older than the absolute maximum lifetime
- **WHEN** they attempt to refresh
- **THEN** the refresh fails closed with a generic error — the subject must re-authenticate — and no new token is minted
- @e2e exclude absolute-cap invariant — covered by PHPUnit; no UI surface

#### Scenario: Refresh on a revoked or expired bearer fails closed

- **GIVEN** a bearer that is revoked or already expired
- **WHEN** they attempt to refresh
- **THEN** the refresh fails closed, nothing is minted, and the response is the same generic error as any other rejection
- @e2e exclude fail-closed refresh — covered by PHPUnit; no UI surface

### Requirement: Public portal endpoints are rate limited

The server MUST apply Nextcloud anon rate-limit / brute-force-protection
attributes with conservative defaults to the public session endpoints (especially
`dev-login`) and the collection / create / update / action endpoints, so the
public surface is not brute-forceable. The limits MUST combine with, not replace,
the existing fail-closed middleware and `jti` revocation.

#### Scenario: Repeated dev-login attempts are throttled

- **GIVEN** an anonymous client hammering `POST /portal/api/session/dev-login`
- **WHEN** it exceeds the configured anon rate limit
- **THEN** further attempts within the window are throttled (429), not processed
- @e2e exclude rate-limit attribute — asserted by an integration/attribute test; no distinct UI flow

#### Scenario: The scoped-CRUD surface carries a limit

- **GIVEN** the collection / create / update / action endpoints
- **WHEN** their route methods are inspected
- **THEN** each declares an anon rate-limit posture with a sane default
- @e2e exclude posture check — covered by a static/attribute test; no UI surface

### Requirement: Append-only portal audit trail on every mutation, download, and session event

The server MUST record every portal mutation (`create`, `update`, `forward`),
every `download`, every confirmed task completion (`complete`) and every session
event (`login`, `logout`, `refresh`) as one row in OpenRegister's hash-chained
audit trail, with action `portaliq.<verb>`, the subject as the actor, the
session `jti`, the organisation, the target `appId`/`register`/`schema`/`id`
and the time. The row MUST be a fact record and MUST NOT carry payload content.
No portal-owned schema MAY hold these records: the `portalAuditEntry` schema is
retired and an upgrade MUST move every existing `portalAuditEntry` object into
the audit trail with its uuid and time before removing it. Audit writing MUST
NOT fail the audited action: a `record()` failure is caught, logged, and never
propagated. The audit count MUST be exposed count-only via `MetricsController`,
never the subjects.

#### Scenario: A mutation and a session event are both audited

- **GIVEN** a subject who logs in, creates an object, and logs out
- **WHEN** each action completes
- **THEN** OpenRegister's audit trail holds a `portaliq.login`, a `portaliq.create` (with the target register/schema/id) and a `portaliq.logout` row, each with the session `jti`, subject, organisation, and time, and none carries the object's payload
- @e2e exclude audit-record contract, covered by PHPUnit (`AuditTrailServiceTest`) across the write/session paths; no UI surface

#### Scenario: Existing proof records move into the audit trail

- **GIVEN** an instance holding `portalAuditEntry` objects from an earlier version
- **WHEN** the app is upgraded
- **THEN** each becomes an audit-trail row with its own uuid and time, the object is removed only after its row exists, a second run writes no row twice, and `portaliq_audit_entries_total` reports the same count per verb as before the upgrade
- @e2e exclude upgrade repair step, covered by PHPUnit (`MovePortalAuditEntriesTest`); no UI surface

#### Scenario: An audit write failure never reverses the action

- **GIVEN** an action whose audit `record()` throws
- **WHEN** the action completes
- **THEN** the action still returns its normal success, the audit failure is logged, and the action is not reversed
- @e2e exclude failure-isolation invariant — covered by PHPUnit; no UI surface

#### Scenario: The audit count is exposed count-only

- **GIVEN** some audit entries across verbs
- **WHEN** `MetricsController` output is read
- **THEN** it reports audit-entry counts (e.g. by verb) with no subject identity, target id, or payload exposed
- @e2e exclude metrics count-only — covered by PHPUnit; no UI surface

### Requirement: Automatic ontvangstbevestiging on a successful create-action

The server MUST generate a receipt message on every SUCCESSFUL portal
create-action (`ContributionController::create()` and the create branch of
`action()`): a
`portalMessage` in the SUBMITTING subject's inbox, scoped by `subjectRef` and
`organisation` exactly like any other subject-owned object, carrying a reference
id, an ISO-8601 timestamp, human-readable NL and EN body text at B1 language
level, and a copy of the WHITELISTED submitted field data (the same array the
writer persisted — never the raw client body). The receipt MUST be generated for
the subject who submitted, MUST NOT be generated on a failed create, and MUST NOT
be visible to any other subject or tenant.

#### Scenario: A successful submission produces a receipt in the subject's inbox

- **GIVEN** a subject with a `type: create` action they are entitled to
- **WHEN** they submit valid whitelisted field data and the domain object is created
- **THEN** a `portalMessage` receipt appears in that subject's inbox with a reference id, an ISO-8601 timestamp, NL + EN B1 body text, and a copy of the whitelisted submitted data
- Covered by `tests/e2e/wmebv-submission-receipts.spec.ts` ("a successful create-action submission produces a bilingual receipt in the inbox") at the SPA level, plus `SubmissionReceiptServiceTest::testSuccessfulRecordWritesAReceiptMessageAndALinkedProofLog` and `ContributionControllerTest::testSuccessfulCreateTriggersReceiptRecordWithWhitelistedMap` for the write/whitelist contract.

#### Scenario: The receipt copy carries only whitelisted fields

- **GIVEN** a create-action whose `fields` whitelist excludes a client-supplied extra key
- **WHEN** the receipt is generated
- **THEN** the data copy in the `portalMessage` contains only the whitelisted, persisted fields — the non-whitelisted key never appears in the receipt
- @e2e exclude data-copy invariant — covered by PHPUnit (`ContributionControllerTest::testCreateNeverPassesClaimsToTheWriter`, `SubmissionReceiptServiceTest`); no distinct UI surface

#### Scenario: A failed create produces no receipt

- **GIVEN** a create-action whose domain write is rejected (validation / OR error)
- **WHEN** the create fails
- **THEN** no receipt message and no proof log claiming delivery are written for that attempt
- @e2e exclude negative path — covered by PHPUnit (`ContributionControllerTest::testFailedDomainWriteNeverTriggersAuditOrReceiptRecord`, `testForbiddenCreateNeverTriggersReceiptRecord`); no UI surface

### Requirement: Proof-of-receipt log satisfying the WMEBV burden of proof

The server MUST write a `portalSubmission` log record for each successful
create-action: `subjectRef`, `organisation`, `appId`, `actionId`, `payloadCopy`
(the whitelisted submitted data), `receiptMessageRef` (linking to the generated
`portalMessage`), `submittedAt` (ISO-8601), and `deliveryStatus`. The record is
the append-only evidence the government relies on to prove receipt, and backs the
subject's right to a copy of their own submission log entries. It MUST be
subject-scoped and tenant-scoped, and MUST NOT be readable by another subject.

#### Scenario: Each submission is logged with a linked receipt

- **GIVEN** a successful create-action that generated a receipt
- **WHEN** the proof log is written
- **THEN** a `portalSubmission` record exists with the subject, organisation, appId, actionId, a whitelisted `payloadCopy`, `submittedAt`, and a `receiptMessageRef` pointing at the receipt `portalMessage`
- @e2e exclude log-record contract — covered by PHPUnit (`SubmissionReceiptServiceTest::testSuccessfulRecordWritesAReceiptMessageAndALinkedProofLog`); no UI surface

#### Scenario: The submission log is subject-scoped

- **GIVEN** two subjects in two tenants who each submitted
- **WHEN** either reads submission log entries
- **THEN** each sees only their own `portalSubmission` records — never the other subject's or another tenant's
- @e2e exclude tenant-isolation invariant — the write path stamps `subjectRef`/`organisation` server-side through the SAME `PortalObjectWriter::createObject()` scoping every other portal write uses (`PortalObjectWriterTest`); no dedicated read endpoint or UI surface exists for this schema yet

### Requirement: A receipt or log failure never loses the submission

The domain object create MUST remain the authoritative write. If receipt-message
generation or proof-log writing fails, the create MUST still return success, the
failure MUST be logged, and the proof log (or a minimal fallback record) MUST
capture `deliveryStatus: failed` so the receipt is retriable. A submission MUST
NEVER be dropped or reported as failed to the subject because a WMEBV side-effect
failed.

#### Scenario: Receipt write failure does not fail the submission

- **GIVEN** a create whose domain object write succeeds but whose receipt/log write then throws
- **WHEN** the request completes
- **THEN** the create returns 200, the failure is logged, and the submission is recorded with `deliveryStatus: failed` (retriable) — the subject's submission is never lost
- @e2e exclude failure-isolation invariant — covered by PHPUnit (`SubmissionReceiptServiceTest::testReceiptMessageWriteFailureStillWritesAFailedProofLogAndNeverThrows`, `testProofLogWriteFailureRetriesWithAMinimalFallbackRecord`, `testAThrownExceptionAnywhereIsNeverPropagatedAndStillYieldsAFallbackRecord`; writer throws, create still 200); no UI surface

### Requirement: Form data-minimisation — no non-mandatory field may be required

`PortalManifestNormaliser` MUST NOT let a field config alone make a field required. A field becomes required in exactly two ways: the action's schema requires it, on a create action, or the action names it in `requiredFields` (site-multi-step-forms REQ-SMF-023), which MUST only name fields from the action's own `fields` list. The server MUST refuse an empty required field (REQ-SMF-024), so the form never claims more than portaliq enforces.

#### Scenario: A manifest cannot elevate an optional field to required

- **GIVEN** a `fieldConfigs` entry `{someOptionalField: {required: true}}` where `someOptionalField` is NOT in the action schema's `required` set and NOT in the action's `requiredFields`
- **WHEN** the manifest is normalised
- **THEN** the `required` flag is dropped (the field stays optional) and the rest of the field config survives
- @e2e exclude normalisation guard, covered by PHPUnit (`PortalManifestNormaliserTest::testRequiredIsDroppedOnANonMandatoryField`, `testRequiredIsDroppedWhenSchemaIsUnresolvable`, `testRequiredIsDroppedWhenActionHasNoSchemaKey`); no UI surface

#### Scenario: An unresolvable schema makes nothing required

- **GIVEN** an action whose schema cannot be resolved and whose `fieldConfigs` mark two fields `required: true`, with no `requiredFields`
- **WHEN** the manifest is normalised
- **THEN** both fields lose their `required` flag and stay optional
- @e2e exclude normalisation guard, covered by PHPUnit (`PortalManifestNormaliserTest::testRequiredIsDroppedWhenSchemaIsUnresolvable`); no UI surface

#### Scenario: A genuinely mandatory field keeps its required flag

- **GIVEN** a `fieldConfigs` entry marking `required: true` on a field that IS in the schema's `required` set
- **WHEN** the manifest is normalised
- **THEN** the `required` flag is preserved
- @e2e exclude covered by PortalManifestNormaliserTest::testRequiredIsPreservedOnAGenuinelyMandatoryField (phpunit)

#### Scenario: An action names a required field from its own list

- **GIVEN** an action whose `fields` holds `onderwerp` and whose `requiredFields` names `onderwerp`, while its schema requires nothing
- **WHEN** the manifest is normalised
- **THEN** `onderwerp` carries `required: true`
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testTheWooRequestNamesItsFiveFields`

#### Scenario: An action cannot require a field outside its own list

- **GIVEN** an action whose `requiredFields` names `bsn`, which is not in its `fields`
- **WHEN** the manifest is normalised
- **THEN** `bsn` is dropped from `requiredFields` and no field config is added for it
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testOnlyTheActionsOwnAskedFieldsCanBeRequired`

### Requirement: Manifest notification rule keys drive an out-of-band email

The server MUST dispatch an email to the subject's `portalAccount.email` when a
`portalMessage` is created for a subject, OR a status-transition update
succeeds for a subject, AND the contributing app's manifest `notifications` list
declares a rule key matching that trigger. The email MUST be privacy-minimal: it MUST
carry only the organisation name, a generic subject/body, and a deep link into
the portal. It MUST NOT carry the message subject, body, case identifiers, or any
personal data beyond the recipient address. A contribution that declares no
matching rule key MUST NOT trigger an email. Unknown or malformed rule keys MUST
be ignored fail-closed.

#### Scenario: A declared rule key sends a content-free nudge

- **GIVEN** a subject with an email and a contribution whose manifest declares a matching notification rule key
- **WHEN** a `portalMessage` is created for that subject
- **THEN** an email is dispatched to `portalAccount.email` naming only the organisation and a deep link — no message subject, body, or case data
- @e2e exclude email content/delivery needs a mail-catcher not available in the apply pass — covered at unit level (`NotificationDispatchJobTest`: IMailer called with content-free template); `tests/e2e/portal-notifications-dispatch.spec.ts` covers the Playwright-observable half (deep link resolves; the create-action request is never blocked by dispatch)

#### Scenario: No matching rule key means no email

- **GIVEN** a contribution whose manifest declares no rule key matching the trigger
- **WHEN** a `portalMessage` is created or a transition succeeds
- **THEN** no email is dispatched
- @e2e exclude opt-in gate — covered by PHPUnit (`NotificationDispatchServiceTest`); no UI surface

#### Scenario: A subject with no email is not dispatched to

- **GIVEN** a subject whose `portalAccount.email` is unset
- **WHEN** a matching trigger fires
- **THEN** no email is attempted and the attempt is recorded as such (no send to an empty address)
- @e2e exclude null-email guard — covered by PHPUnit (`NotificationDispatchJobTest::testNoEmailRecordsAFailedAttemptWithoutSending`); no UI surface

### Requirement: Dispatch is decoupled from the request path

The email send MUST NOT run inline in the request that created the message or
completed the transition. The trigger MUST enqueue a background job
(`OCP\BackgroundJob\IJobList`); the send MUST happen in the job. A slow or failing
mail server MUST NOT slow or fail the subject's original request.

#### Scenario: A failing mail server does not fail the subject's action

- **GIVEN** a create-action / transition that fires a notification trigger AND a mail server that is slow or erroring
- **WHEN** the subject's request completes
- **THEN** the request returns its normal success without waiting on or failing because of the email; the send is attempted later in the background job
- @e2e exclude decoupling invariant — covered by PHPUnit (`NotificationDispatchServiceTest`: enqueue asserted, no inline send); `tests/e2e/portal-notifications-dispatch.spec.ts` asserts the create-action request completes promptly

### Requirement: Every dispatch attempt is logged

The server MUST write / update a `portalNotification` record per attempt:
`accountRef`, `ruleKey`, `channel`, `status` (sent | failed), `attempts`
(consecutive-failure counter), and `lastAttemptAt`. The record MUST be
subject-scoped and MUST NOT expose recipients to other subjects or tenants.

#### Scenario: A send and a failure are both logged

- **GIVEN** a dispatch job that runs
- **WHEN** the send succeeds, then on a later trigger the send fails
- **THEN** a `portalNotification` records `status: sent` for the first and `status: failed` with an incremented `attempts` for the second, each with `lastAttemptAt`
- @e2e exclude log contract — covered by PHPUnit (`NotificationDispatchJobTest`); no UI surface

### Requirement: Repeated failure flags an alternative-contact fallback

The server MUST flag the `portalAccount` `needs-alternative-contact` after N
consecutive failed attempts for an account (N configurable, small
default) — the WMEBV notificatieplicht fallback signal — and MUST surface the failure /
fallback counts count-only via the existing metrics endpoint. The metrics MUST
NOT expose which subjects or addresses failed.

#### Scenario: N consecutive failures set the fallback flag and a metric

- **GIVEN** an account whose notification has failed N consecutive times
- **WHEN** the Nth failure is recorded
- **THEN** the `portalAccount` is flagged `needs-alternative-contact` and the count is reflected count-only in `MetricsController` output — no recipient identity is exposed
- @e2e exclude fallback + metrics contract — covered by PHPUnit (`NotificationDispatchJobTest::testReachingTheThresholdFlagsNeedsAlternativeContact`, `MetricsControllerTest`); metrics assertion is count-only; no UI surface

### Requirement: Per-organisation OIDC broker configuration

Each organisation MUST be configurable with an OIDC broker: `issuer`, `clientId`,
`clientSecret`, `scopes`, a provider preset (`digid`|`eherkenning`|`eidas`|
`generic`), claim mappings (claim → `identityType`/`identityRef`/`subjectRef`/
`audience`), and a LoA→trust map onto `low|substantial|high`. The `clientSecret`
MUST be stored via app config and MUST NEVER be returned by any endpoint or
rendered in the SPA. An organisation without a configured provider MUST NOT offer
that login option.

#### Scenario: A configured provider is offered; an unconfigured one is not

- **GIVEN** an organisation configured with an `eherkenning` OIDC provider and no `digid`
- **WHEN** the SPA loads that org's login options
- **THEN** an eHerkenning button is shown and no DigiD button is shown; the client secret is never present in any response
- @e2e exclude the button-rendering assertion is written in `tests/e2e/portal-oidc-broker-login.spec.ts` (happy-path group) but requires a live Organisation with an OIDC broker config wired up first (see the file's header) — not run in the apply pass; the config-shape half (`resolve()`'s `oidcProviders` is secret-free and provider-gated) is covered by `PortalOrganisationConfigServiceTest`

### Requirement: A broker's discovery document can be fetched from a separate address

A provider's OIDC configuration MAY carry `discoveryUrl`, the absolute `http` or `https` address
of the broker's discovery document. When it is set, portaliq MUST fetch the discovery document
from that address instead of `<issuer>/.well-known/openid-configuration`, and MUST still require
the ID token's `iss` to equal the configured `issuer`. A `discoveryUrl` that is not an absolute
`http` or `https` address MUST be ignored.

#### Scenario: A broker reached on another address inside the container network

- **GIVEN** a `digid` provider with `issuer` `http://localhost:8180/realms/demo` and `discoveryUrl` `http://keycloak:8080/realms/demo/.well-known/openid-configuration`
- **WHEN** a login starts
- **THEN** portaliq fetches the discovery document from the `keycloak:8080` address, sends the browser to the authorization endpoint that document announces, and accepts only an ID token whose `iss` is `http://localhost:8180/realms/demo`
- @e2e exclude covered by OidcClientServiceTest::testDiscoverFetchesFromTheDiscoveryUrlWhenGiven and OidcClientServiceTest::testWrongIssuerIsRejected (phpunit)

#### Scenario: A malformed discovery address is ignored

- **GIVEN** a provider whose `discoveryUrl` is `file:///etc/passwd`
- **WHEN** a login starts
- **THEN** portaliq fetches `<issuer>/.well-known/openid-configuration` as if no `discoveryUrl` were set
- @e2e exclude covered by OidcClaimPresetGoldenTest::testJunkOverridesFallBack and OidcClientServiceTest::testDiscoverFetchesFromTheDiscoveryUrlWhenGiven (phpunit)

### Requirement: OIDC start builds a state + nonce + PKCE authorization request

`GET /portal/api/session/oidc/start?org=&provider=` MUST resolve the org+provider
config (fail closed if absent), generate `state`, `nonce`, and a PKCE
`code_verifier`/`code_challenge` (S256), persist them server-side single-use and
TTL-bounded keyed by `state`, and 302-redirect to the broker's authorization
endpoint with `state`, `nonce`, and `code_challenge`.

#### Scenario: Start redirects with state, nonce, and PKCE

- **GIVEN** an org with a configured provider
- **WHEN** a visitor hits `/portal/api/session/oidc/start?org=<slug>&provider=<p>`
- **THEN** they are 302-redirected to the broker authorization endpoint carrying `state`, `nonce`, and a S256 `code_challenge`, and the `state`→`{nonce, verifier, org, provider}` is stored single-use
- @e2e exclude authorization-request contract — covered by PHPUnit (redirect params, stored state); external redirect not e2e-drivable in-app

#### Scenario: Start on an unconfigured org/provider fails closed

- **GIVEN** an org/provider with no OIDC config
- **WHEN** start is called
- **THEN** it fails closed with a generic error and issues no redirect
- @e2e tests/e2e/portal-oidc-broker-login.spec.ts

### Requirement: OIDC callback validates the ID token and fails closed on every error

`GET /portal/api/session/oidc/callback` MUST look up the `state` (unknown /
reused / expired → fail closed), exchange the `code` with the stored PKCE
verifier, and validate the ID token with ALL of: `iss` equals the configured
issuer, `aud` contains the `clientId`, `nonce` equals the stored nonce, `exp`/
`iat` within skew, and an **RS256 signature** verified against the broker's
cached JWKS. `alg: none` MUST be rejected. ANY validation failure MUST return an
IDENTICAL generic error and mint NO session — no response distinguishes which
check failed.

#### Scenario: A valid callback mints a portal session

- **GIVEN** a callback with a valid `state`, exchangeable `code`, and an ID token passing all checks (iss, aud, nonce, exp, RS256 signature)
- **WHEN** the callback is processed
- **THEN** claims are mapped, the `portalAccount` is found-or-created, and an HS256 portal session is minted via `PortalSessionService::issueSession()` before redirecting to the SPA
- @e2e exclude the happy-path start→callback round trip against a stub broker is written in `tests/e2e/portal-oidc-broker-login.spec.ts` (skipped unless `OIDC_E2E_LIVE=1` — needs a live Organisation with an OIDC broker config wired up first, see the file's header) — not run in the apply pass; asserted at unit level against a stub broker + JWKS in `SessionControllerTest` and `OidcClientServiceTest`

#### Scenario: Every validation failure is an identical generic error

- **GIVEN** callbacks that each fail exactly one check — reused `state`, wrong `iss`, wrong `aud`, wrong `nonce`, expired token, bad RS256 signature, `alg: none`, or JWKS unavailable
- **WHEN** each is processed
- **THEN** each returns the IDENTICAL generic error, mints no session, and reveals nothing about which check failed
- @e2e exclude the state/CSRF-replay slice (missing state, unknown/never-issued state, broker-reported error) runs live against the API in `tests/e2e/portal-oidc-broker-login.spec.ts`; the iss/aud/nonce/exp/signature/`alg:none` slice needs a broker round trip and is covered by a PHPUnit validation matrix (`OidcClientServiceTest`) instead — no UI surface for those checks

#### Scenario: The subject reference is server-derived, never client-supplied

- **GIVEN** a callback whose token maps to a subject
- **WHEN** the account is found-or-created and the session minted
- **THEN** `subjectRef`/`identityRef` come only from the validated token claims per the org's claim map — a client-supplied subjectRef is never trusted
- @e2e exclude claim-derivation invariant — covered by PHPUnit; no UI surface

### Requirement: Broker LoA maps to portal trust, under-privileging on ambiguity

The broker's LoA / `acr` MUST map to the portal trust vocabulary
(`low|substantial|high`) via the per-org `loaMap`. An unmapped or missing LoA
MUST map to the LOWEST trust (`low`), never the highest. The minted session's
trust MUST be the mapped value, and downstream `minTrust` re-checks continue to
gate collections and actions unchanged.

#### Scenario: A recognised LoA maps to its trust; an unknown LoA maps to low

- **GIVEN** a `loaMap` mapping the broker's high assurance to `high`
- **WHEN** one callback presents that LoA and another presents an unmapped LoA
- **THEN** the first session gets trust `high` and the second gets trust `low` (under-privilege on ambiguity) — never the reverse
- @e2e exclude trust-mapping invariant — covered by PHPUnit; no UI surface

### Requirement: An account's own channel opt-out gates dispatch

`portalAccount` SHALL carry an optional `notificationChannels` object
(today just the `email` key). Before `NotificationDispatchJob` sends or
logs an attempt, it SHALL read `notificationChannels.email` from the
resolved account: a value of exactly `false` SHALL skip the attempt
entirely — no email sent, no `portalNotification` row written, and the
account's `needsAlternativeContact` fallback streak SHALL NOT be affected.
A missing key, or any other value, SHALL be treated as opted in
(fail-open), preserving today's behaviour for every existing account. The
bearer's own account SHALL be able to set this value through
`PATCH /portal/api/identity/details` (an optional `emailNotifications`
field), server-derived to the bearer's own account exactly as
`displayName`/`email` already are on that route.

#### Scenario: An opted-out account sends and logs nothing

- **GIVEN** a `portalAccount` with `notificationChannels: {"email": false}` and a matching trigger
- **WHEN** `NotificationDispatchJob` runs for that account
- **THEN** no email is sent, no `portalNotification` row is created, and the account's failure streak / `needsAlternativeContact` flag is unchanged
- @e2e exclude backend gate — covered by PHPUnit on `NotificationDispatchJobTest`; no UI surface

#### Scenario: An account with no opt-out set is sent to exactly as before

- **GIVEN** a `portalAccount` with no `notificationChannels` key (every account that existed before this change)
- **WHEN** a matching trigger fires
- **THEN** dispatch proceeds exactly as it did before this change (fail-open default)
- @e2e exclude regression guard — covered by PHPUnit on the existing `testSendsAContentFreeEmailAndLogsASentAttempt`, unmodified

#### Scenario: The bearer opts out of their own email channel

- **GIVEN** an authenticated portal session
- **WHEN** the bearer calls `PATCH /portal/api/identity/details` with `emailNotifications: false`
- **THEN** their own `portalAccount.notificationChannels.email` becomes `false`, and no other account's row changes
- @e2e exclude self-service write — covered by PHPUnit on `PortalSelfServiceServiceTest` and `PortalAccountSelfControllerTest`; no UI surface in this change (API-only, see proposal.md Out of Scope)

### Requirement: The portal shell MUST use the NL Design System component set and meet WCAG 2.1 AA

The public portal SPA SHALL render its UI through `@utrecht/component-library-react`
primitives and NL Design System CSS tokens matching the resolved
`RUNTIME_CONFIG.theme`, not bare unstyled HTML elements. Loading states SHALL
be announced to assistive technology via `aria-live` regions. Disabled controls
SHALL carry a programmatically associated explanation. No native
`window.prompt()`/`window.alert()`/`window.confirm()` dialog SHALL be used for
any user input or confirmation.

#### Scenario: Theme actually renders
- **GIVEN** `RUNTIME_CONFIG.theme` is `'utrecht'`
- **WHEN** the portal shell mounts
- **THEN** the rendered DOM carries the Utrecht/NL-DS token classes and the
  shell is visually themed, not browser-default styling

#### Scenario: Loading is announced to screen readers
- **GIVEN** a supplier expands a collection
- **WHEN** the collection's objects are being fetched
- **THEN** the loading state is exposed via an `aria-live="polite"` /
  `role="status"` region, not only visual `…` text
- @e2e exclude a loading state lasts too briefly to catch reliably in a browser; pinned by tests/portal-live-regions.spec.mjs (every "Loading…" on the site sits in a status region)

#### Scenario: Create-action input never uses a native prompt
- **GIVEN** a subject clicks a `type: create` action button
- **WHEN** the portal collects the action's declared fields
- **THEN** it renders a labelled, keyboard-operable inline form, never
  `window.prompt()`
- @e2e exclude covered by tests/portal-live-regions.spec.mjs 'the site uses no native prompt, alert or confirm dialog' (node, check:portal-live-regions)

### Requirement: The signed-in portal MUST meet WCAG 2.2 AA

Every page a signed-in resident reaches from the portal navigation SHALL
pass an automated WCAG 2.2 AA check with no serious or critical violation,
and SHALL be operable by keyboard alone. A message the portal shows after an
action, a save or an error, SHALL be announced: an error as an alert, any
other message as a status.

#### Scenario: The signed-in portal has no serious WCAG 2.2 AA violation
- **GIVEN** a signed-in resident
- **WHEN** axe-core checks each page in the portal navigation against WCAG 2.2 AA
- **THEN** it reports no serious or critical violation

#### Scenario: A keyboard user reaches the inbox and its settings
- **GIVEN** a signed-in resident who uses no mouse
- **WHEN** they press Tab through the portal
- **THEN** they reach the inbox, open it with Enter, and open its notification settings with Enter

#### Scenario: A save or an error is announced
- **GIVEN** a resident who saves a change on their case
- **WHEN** the portal says it was saved, or that it could not be
- **THEN** the message sits in a status region, or an alert region for an error, so a screen reader reads it without the resident looking for it
- @e2e exclude covered by node tests that read the rendered markup: `tests/branch-choice.spec.mjs` 'a chosen branch reloads with the new bearer, and a refusal says so and keeps the page' (error in a `role="alert"` region) and `tests/account-page.spec.mjs` 'site: the prompt for an address opens My account and stays away once dismissed' (`role="status"`)

### Requirement: An inbox collection names its own message fields (REQ-IMF-001)

A `kind: inbox` collection MAY declare `messageFields`, a map from the inbox's fields (`subject`, `body`, `receivedAt`, `readAt`, `attachments`) to plain field names of that collection. Portaliq SHALL copy each named field onto the inbox row it serves, under the inbox's own name, before it sorts the inbox and counts unread messages. With `readAt` named, the row SHALL be read when that field holds a value. A malformed entry SHALL be dropped, and on a collection that is not an inbox the whole key SHALL be dropped.

#### Scenario: A dossiq message shows its text and date
- **GIVEN** an inbox collection declaring `messageFields: {body: content, receivedAt: sentAt, readAt: readByRecipientAt}`
- **AND** a message with `content`, `sentAt` and no `readByRecipientAt`
- **WHEN** the resident reads their inbox
- **THEN** the row carries `body` and `receivedAt` from those fields, sorts by that date, and is unread
- @e2e exclude covered by PortalInboxReaderTest::testDeclaredMessageFieldsFillTheInboxRow and ::testMappedRowsSortByTheirOwnDate (phpunit)

#### Scenario: A message names its record's title beside its number
- **GIVEN** an inbox collection declaring `aboutField: caseReference` and `aboutTitleField: caseTitle`
- **AND** a message with `caseReference` LM-2026-00871 and `caseTitle` Verhuizing doorgeven
- **WHEN** the resident reads their inbox
- **THEN** the row carries `about` LM-2026-00871 and `aboutTitle` Verhuizing doorgeven, and the open message reads "hoort bij LM-2026-00871, Verhuizing doorgeven"
- @e2e exclude covered by InboxMessageFieldsTest::testApplyCopiesTheExtraFields (phpunit)

#### Scenario: A malformed declaration is dropped
- **GIVEN** a collection declaring `messageFields` with a value that is not a plain field name
- **WHEN** portaliq normalises the contribution
- **THEN** that entry is gone, and a collection that is not an inbox loses the whole key
- @e2e exclude covered by InboxMessageFieldsTest::testDropsAMalformedEntry and ::testDropsItOnANonInboxCollection (phpunit)

### Requirement: Mark-read writes the collection's own read field (REQ-IMF-002)

When an inbox collection names `readAt`, mark-read SHALL write the current time into that field and no other field. When it does not, mark-read SHALL write `read: true` as before. Nothing from the request body SHALL be written.

#### Scenario: A resident marks a dossiq message read
- **GIVEN** an inbox collection naming `readAt: readByRecipientAt`
- **WHEN** the resident marks one of their messages read
- **THEN** only `readByRecipientAt` is written, with the current time, and the message reads as read on the next load
- @e2e exclude covered by ContributionControllerTest::testMarkReadWritesTheDeclaredReadAtField, InboxMessageFieldsTest::testReadPayloadWritesTheNamedField and PortalInboxReaderTest::testReadAtMarksARowRead (phpunit)

### Requirement: Portaliq MUST authenticate suppliers via a separate bearer auth domain

Portaliq SHALL authenticate a supplier through eHerkenning (EH3) and mint a
bearer session carrying a server-derived `subjectRef`, `organisation`, and
trust level; it SHALL NOT rely on a Nextcloud session, and SHALL NOT trust any
client-supplied scope. Every `/portal/api/*` request SHALL be validated by a
middleware that fails closed (401) and injects the server-derived
`subjectRef`.

Sessions SHALL be signed with a secret **dedicated to the portal auth edge**,
generated on install and stored in app config; the edge SHALL NOT fall back to
Nextcloud's shared instance secret. Every issued session SHALL be recorded
server-side (a `portalSession` object) so it can be revoked before its natural
expiry; `resolveFromBearer()` SHALL treat a revoked or unknown session id
(`jti`) as invalid, exactly like a bad signature.

#### Scenario: Supplier logs in with eHerkenning

- **GIVEN** an unauthenticated visitor on the Portaliq shell for an Organisation
- **WHEN** they complete the eHerkenning (EH3) flow brokered by OpenConnector
- **THEN** Portaliq mints a bearer session with `subjectRef` + `organisation` +
  trust level derived from the assertion, signed with the portal's own
  dedicated secret, and records a `portalSession` object for it
- @e2e exclude the eHerkenning round trip needs a live broker; covered by PHPUnit (`OidcClaimMapperServiceTest::testTheEherkenningPresetIsABusinessSignin` for the trust and subject derived from the assertion, `PortalSessionServiceTest::testIssuedSessionIsRecordedAndResolvable` for the recorded `portalSession`)

#### Scenario: Missing or invalid session fails closed

- **GIVEN** a request to `/portal/api/*` with no bearer, an expired bearer, a
  bearer below the required trust level, or a bearer whose signature is
  invalid
- **WHEN** the middleware evaluates it
- **THEN** the request is rejected with 401 and no data is returned
- @e2e exclude covered by PortalAuthMiddlewareTest::testProtectedControllerWithoutSessionFailsClosed and PortalSessionServiceTest::testAMalformedOrForgedBearerResolvesToNoSubject (phpunit)

#### Scenario: The portal never mints or validates sessions without its own secret

- **GIVEN** a fresh Portaliq install where the install-time repair step has
  not yet run (or failed)
- **WHEN** `issueSession()` or `resolveFromBearer()` is called
- **THEN** the operation fails closed — no session is minted, no bearer is
  accepted — rather than silently signing with Nextcloud's shared instance
  secret
- @e2e exclude covered by PortalSessionServiceTest::testNoDedicatedSecretRefusesIssuanceAndResolution (phpunit)

#### Scenario: Logout revokes the session server-side

- **GIVEN** an authenticated supplier with an active bearer session
- **WHEN** they call `DELETE /portal/api/session` (logout)
- **THEN** that session's `portalSession` record is marked revoked, and the
  same bearer is rejected by `resolveFromBearer()` on any subsequent request,
  even before its natural expiry
- @e2e exclude covered by PortalSessionServiceTest::testRevokedJtiFailsClosedEvenWithValidSignature and ::testLogoutRevokesOnlyItsOwnSession, and SessionControllerTest::testLogoutRevokesTheCallersOwnSessionAndAlwaysReturnsOk (phpunit)

#### Scenario: An admin revokes every session for a compromised organisation

- **GIVEN** an admin suspects a supplier's device or Organisation is
  compromised
- **WHEN** they trigger "revoke all sessions" for that Organisation
- **THEN** every active `portalSession` for that Organisation is marked
  revoked and subsequently rejected by `resolveFromBearer()`, however many
  session rows the Organisation holds
- **AND** each revocation is audited as `admin-revoke` naming the admin
- @e2e exclude covered by PortalSessionServiceTest::testRevokeAllForOrganisationRevokesEveryActiveSession and ::testRevokeAllIsAuditedAsAnAdminRevocationNamingTheAdmin (phpunit)

#### Scenario: A revoke-all that cannot finish says so

- **GIVEN** OpenRegister cannot be read, or a session cannot be marked revoked
- **WHEN** the admin triggers "revoke all sessions"
- **THEN** the answer is an error (503) with the number revoked so far, and
  the admin screen shows that not every session was revoked
- @e2e exclude covered by PortalSessionServiceTest::testRevokeAllReportsAnUnreachableStoreAsIncomplete (phpunit)

### Requirement: The public site MUST render its own words through a locale-aware translation layer

The site's own user-visible words SHALL come from an English-keyed bundle (`src/shared/i18n/en.json`, `nl.json`), never a hard-coded Dutch literal and never Dutch used as the key. `createTranslator(locale)` in `src/shared/i18n/index.js` binds `t(key, vars?)` to one locale. An unknown or unsupported locale SHALL fall back to the English bundle, and an unknown key SHALL render as its English source text, never as an empty string. The server resolves the locale from the portal's declared locales and the first `Accept-Language` tag (`SiteShell`), and `PortalOrganisationConfigService::normaliseLocale()` keeps it to `nl` or `en`.

#### Scenario: A Dutch-speaking visitor sees Dutch
- **GIVEN** the resolved locale is `nl`
- **WHEN** the site renders its own words
- **THEN** each comes from `nl.json`

#### Scenario: An English-speaking visitor sees English
- **GIVEN** the portal declares `en` and the visitor's first `Accept-Language` tag is `en`
- **WHEN** the site renders the same words
- **THEN** each comes from `en.json`

#### Scenario: An unknown locale falls back to English, not to a blank string
- **GIVEN** the locale is an unsupported value such as `fr`
- **WHEN** the translator resolves its bundle
- **THEN** it uses the English bundle, and no word renders empty
- @e2e exclude covered by tests/site-i18n-bundles.spec.mjs 'an English or unknown locale reads the key itself' (node)

### Requirement: A contribution MUST be able to declare an endpoint-forwarding action

A `PortalContributionProvider` SHALL be able to declare an endpoint action `{id, label, endpoint, method?, minTrust?, fields?}` in addition to a create action. `endpoint` is an instance-local absolute path (it starts with `/`, carries no scheme and no protocol-relative `//`). The contributing app is the contribution's own `app` key, which is the `{appId}` segment of the forwarding route `POST /portal/api/actions/{appId}/{actionId}`, not a field on the action. Portaliq SHALL authorise an invocation the same way it authorises a create action: the action MUST appear in the subject's own aggregated contributions, its method MUST be allowed and its `minTrust` MUST be met. When the action declares `fields`, Portaliq SHALL rebuild the forwarded body server-side from only those fields; an action without `fields` relays the request body unchanged. Portaliq SHALL send a short-lived signed assertion (`X-Portal-Subject`, `use: "assertion"`) of the subject's server-derived `subjectRef` and `organisation` with the forward, and SHALL NOT forward any client-supplied `subjectRef` or `organisation`. The public site SHALL run the action through `src/site/lib/residentActions.js` (`postAction`, `forwardApi`) and show the answer of the contributing app, or follow its redirect.

#### Scenario: A supplier invokes a declared endpoint action

- **GIVEN** a contribution of app `procest` declares `{ id: "requestRenewal", label: "Verlenging aanvragen", endpoint: "/apps/procest/api/leverancier-portaal/renewals", method: "POST", fields: ["contractId", "note"] }` for the authenticated subject
- **WHEN** the subject invokes `requestRenewal` with a `contractId`, a `note` and a smuggled `subjectRef`
- **THEN** Portaliq forwards only `contractId` and `note`, with its own server-derived `subjectRef` and `organisation` in the signed assertion (never the client value), to the declared endpoint, and the domain app's own bearer-guarded logic decides whether to act on it
- **AND** the site shows the domain app's answer in a status region, or follows its redirect
- @e2e exclude covered by ContributionControllerTest::testARenewalForwardsOnlyItsDeclaredFieldsAndNeverTheSmuggledSubject and ContributionControllerTest::testActionForwardsWithAssertionAndRelaysResponse (phpunit)

#### Scenario: A subject cannot invoke an action outside their own contributions

- **GIVEN** a subject whose aggregated contributions do not declare an action with that `{appId}` and `{actionId}`
- **WHEN** they call `POST /portal/api/actions/{appId}/{actionId}` for that pair anyway
- **THEN** the request is rejected with 403 and nothing is forwarded
- @e2e exclude covered by ContributionControllerTest::testActionOutsideManifestIs403WithoutOutboundCall (phpunit)

#### Scenario: The domain app is unreachable or refuses the forward

- **GIVEN** an authorised endpoint action whose target cannot be reached
- **WHEN** Portaliq forwards the invocation
- **THEN** the caller receives a `502` with `{error: "forward_failed"}` and no transport detail
- **AND** a non-2xx answer of a reachable app is relayed with its own status, so the site can show it
- @e2e exclude covered by ContributionControllerTest::testActionTransportFailureIs502ForwardFailed (phpunit)

### Requirement: The test sign-in opens only on its own switch

`SessionController::devLogin()` MUST answer only when the app config
`portaliq`/`dev_login_enabled` is `yes`, and MUST issue trust `low`. System
`debug` MUST NOT open it. Every refusal MUST be a 404 marked for the bruteforce
throttler. The site MUST offer the test sign-in button only while the switch is
`yes`. It is unaffected by the OIDC edge.

#### Scenario: Debug mode does not open it
@e2e exclude PHPUnit: tests/Unit/Controller/SessionControllerTest.php and tests/Unit/Service/PortalRuntimeConfigResolverTest.php
- **GIVEN** an instance with `debug` on and no `dev_login_enabled`
- **WHEN** `POST /portal/api/session/dev-login` is called and the sign-in page is served
- **THEN** the call answers 404 and the page offers no test sign-in

#### Scenario: The switch opens it
- **GIVEN** `dev_login_enabled` is `yes`
- **WHEN** `POST /portal/api/session/dev-login` is called
- **THEN** a session at trust `low` is issued
- @e2e exclude covered by SessionControllerTest::testDevLoginMintsATokenWhenTheAppFlagIsExplicitlyEnabled (phpunit)

### Requirement: Staff can browse the portal sessions that were issued (REQ-CRG-001)

The admin app SHALL list every `portalSession` with its subject, audience, trust level, issue and expiry time and whether it was revoked, and SHALL open one session's detail from the list. Only staff who may administer portaliq SHALL reach the list. The list SHALL NOT show a bearer token.

#### Scenario: A clerk checks a revoked session
- **GIVEN** a session for `client` at trust `substantial` that an administrator revoked
- **WHEN** a clerk opens Sessions in the admin app
- **THEN** the row shows the subject, `client`, `substantial`, its issue and expiry time and that it was revoked, and no token
- @e2e exclude the list is manifest configuration; covered by tests/staff-session-message-lists.spec.mjs 'a session row shows who, audience, level, issue, expiry and whether it was revoked' and 'no session column carries the token, its id or a secret' (node, check:staff-session-message-lists)

### Requirement: Staff can browse and search every portal message (REQ-CRG-002)

The admin app SHALL list every `portalMessage` across all subjects, with the subject, whether it was read and when it was received, SHALL let staff search the list, and SHALL open one message's full record. A portal visitor SHALL NOT reach this list.

#### Scenario: A clerk finds a message sent to one resident
- **GIVEN** messages to several residents, one of them about case Z-2026-0042
- **WHEN** a clerk opens Messages and searches for Z-2026-0042
- **THEN** that message is listed with its subject, its read state and its received date, and opens to its full record
- @e2e exclude the list is manifest configuration and the search box is the index page's own; covered by tests/staff-session-message-lists.spec.mjs 'a message row shows its subject, recipient, read state and received date' and 'the Messages list opens one message in its detail page with the full record' (node, check:staff-session-message-lists)

### Requirement: The staff dashboard counts unread portal messages (REQ-CRG-003)

The admin dashboard SHALL show a tile with the number of `portalMessage` objects that are not read, counted when the dashboard loads.

#### Scenario: Three messages wait
- **GIVEN** three portal messages that no resident has read, and one that was read
- **WHEN** a member of staff opens the dashboard
- **THEN** the unread messages tile reads 3
- @e2e exclude the tile is a manifest entry with no UI logic of its own; covered by tests/dashboard-unread-messages-tile.spec.mjs 'the tile counts only the messages that are not read' (node, check:dashboard-unread-messages)

### Requirement: A submission receipt offers the answers as a PDF (REQ-CRG-005)

A receipt `portalMessage` written for a successful create SHALL offer a PDF that holds the reference, the moment of receipt and the submitted answers from its data copy, and nothing outside that copy. The PDF SHALL open only for the subject the receipt belongs to.

#### Scenario: A resident keeps a copy of her request
- **GIVEN** a resident who sent a Woo request and received a receipt with reference WMEBV-2026-0193
- **WHEN** she opens the receipt in her inbox and chooses the PDF
- **THEN** a PDF downloads with WMEBV-2026-0193, the moment of receipt and her answers
- @e2e exclude covered by SubmissionReceiptPdfTest::testTheOwnReceiptRendersItsReferenceMomentAndAnswers and SubmissionReceiptControllerTest::testTheOwnReceiptDownloads (phpunit)

#### Scenario: Another resident asks for it
- **WHEN** another signed-in resident requests that receipt's PDF
- **THEN** the portal answers 404 and renders nothing
- @e2e exclude refusal path with no UI surface. Covered by `SubmissionReceiptPdfTest::testAnotherResidentGetsNotFoundAndNothingRenders` and `SubmissionReceiptControllerTest::testEachRefusalHasItsStatus`.

### Requirement: A proof-log record names the submitted action as the resident read it

The `portalSubmission` record written after a successful submission SHALL carry `actionTitle`, the name of the submitted action as the resident read it when submitting: for a contributed create action, the `label` of the action declaration that authorised the submission; for a completed task, the task's title as shown in "Mijn taken" (`displayTitle`, else `title`). The title SHALL be stored as text in the language it was read in, never as a translation key. A title that is not a string or is blank after trimming SHALL NOT be written; a longer one SHALL be cut at 200 characters. The minimal fallback record SHALL carry the same title. Records written before this change SHALL NOT be rewritten; the Submissions list shows their action id.

#### Scenario: A create action's label is recorded
- **GIVEN** dossiq contributes a create action `{id: "meldingOpenbareRuimte", label: "Melding openbare ruimte"}` on a Dutch portal
- **WHEN** Sanne submits it
- **THEN** the `portalSubmission` record has `actionId` "meldingOpenbareRuimte" and `actionTitle` "Melding openbare ruimte"
- **AND** the Submissions list reads "Melding openbare ruimte"
- @e2e exclude covered by ContributionControllerTest::testSuccessfulCreatePassesTheActionsLabelAsItsTitle and SubmissionReceiptServiceTest::testTheProofLogNamesTheActionByItsTitle (phpunit)

#### Scenario: An endpoint action's label is recorded
- **GIVEN** a `type: create` endpoint action with `label` "Grof afval laten ophalen"
- **WHEN** the domain app answers 2xx to the forward
- **THEN** the proof-log record carries `actionTitle` "Grof afval laten ophalen"
- @e2e exclude covered by ContributionControllerTest::testActionWithTypeCreateAndSuccessfulForwardTriggersReceiptRecord and SubmissionReceiptServiceTest::testTheProofLogNamesTheActionByItsTitle (phpunit)

#### Scenario: A completed task is recorded by the task's title
- @e2e exclude covered by PHPUnit (`PortalTaskProxyControllerTest::testACompletionIsRecordedByTheTasksTitle`); the proof-log record carries actionId task.complete and the task's displayed title.
- **GIVEN** an open task whose "Mijn taken" title is "Stuur uw bewijsstuk"
- **WHEN** the resident completes it
- **THEN** the proof-log record has `actionId` "task.complete" and `actionTitle` "Stuur uw bewijsstuk"

#### Scenario: An action without a label leaves the title out
- **GIVEN** a create action declared without a `label`, or with a blank one
- **WHEN** it is submitted
- **THEN** the proof-log record has no `actionTitle` key and the list shows the action id
- @e2e exclude covered by SubmissionReceiptServiceTest::testABlankTitleIsNotWritten (phpunit)

#### Scenario: The fallback record keeps the title
- **GIVEN** a submission whose full proof-log write fails
- **WHEN** the minimal fallback record is written
- **THEN** it carries `deliveryStatus` "failed" and the same `actionTitle`
- @e2e exclude covered by SubmissionReceiptServiceTest::testTheFallbackRecordKeepsTheTitle (phpunit)

#### Scenario: Earlier submissions are not rewritten
@e2e exclude no write happens; the list's fallback is pinned by tests/submission-action-title.spec.mjs
- **GIVEN** a `portalSubmission` record written before this change, without `actionTitle`
- **WHEN** the app is updated
- **THEN** the record is unchanged and the Submissions list shows its action id

### Requirement: Every portal HTTP controller MUST have automated tests exercising its actual responses, not only its delegate services

`ContributionController`, `SessionController`, and `PortalPageController` SHALL each have a PHPUnit test file asserting on their real HTTP response (status code, JSON body shape, or response headers), covering both the success path and the documented error paths (401 unauthenticated, 403 unauthorised). A passing unit test on a service class (e.g. `PortalObjectReaderTest`) SHALL NOT be treated as coverage for the controller that calls it.

#### Scenario: IDOR guard is regression-tested
@e2e tests/e2e/portal-supplier-flow.spec.ts "a (register, schema) outside the subject's contributions is refused with 403, read or write"; PHPUnit ContributionControllerTest::testCollectionOutsideSubjectsManifestIs403IdorGuard
- **GIVEN** a subject entitled only to `(register: supplierTender, schema:
  supplierTender)`
- **WHEN** an automated test calls
  `ContributionController::collection('otherRegister', 'otherSchema')` with
  that subject
- **THEN** the test asserts a 403 response — not merely that a human once
  observed this manually (tasks.md T05's live probe)

#### Scenario: Ownership stamping is regression-tested
@e2e tests/e2e/portal-supplier-flow.spec.ts "an entitled collection answers 200, its row renders, and a smuggled subjectRef is not honoured"
- **GIVEN** a `create` request body containing a client-supplied `subjectRef`
  field that does not match the authenticated subject
- **WHEN** an automated test calls `ContributionController::create()`
- **THEN** the test asserts the object is written with the server-derived
  subject, never the client-supplied value — not merely that a human once
  probed this with a "smuggled" field (tasks.md T06's live probe)

#### Scenario: Debug-gated dev-login is regression-tested both ways
@e2e exclude the closed gate has no UI surface; covered by SessionControllerTest::testDevLoginReturns404WhenGateIsClosed and ::testDevLoginMintsATokenWhenTheAppFlagIsExplicitlyEnabled
- **GIVEN** the dev-login debug flag is enabled, then disabled
- **WHEN** an automated test calls `SessionController`'s dev-login endpoint in
  each state
- **THEN** it asserts a minted token in the enabled case and the gated
  (404/disabled) response in the disabled case — not only "works when I tried
  it once"

### Requirement: The supplier login → data → action flow MUST have a Playwright e2e test

An automated Playwright spec SHALL drive the real portal page through dev-login, a contribution read, a forbidden-collection 403, and a create action, per the supplier-portal spec's own T13 note ("@e2e T13 covers login → collections → action → notification").

#### Scenario: End-to-end supplier flow is automated
@e2e tests/e2e/portal-supplier-flow.spec.ts (all four tests)
- **GIVEN** a running Portaliq instance with the demo contribution
- **WHEN** the Playwright spec runs
- **THEN** it drives dev-login, lists contributions, reads an entitled
  collection, is refused a non-entitled one, and performs a create action —
  all through the real HTTP router, not direct service calls

### Requirement: A sender can ask for a read receipt on a message (REQ-IRR-001)

A `portalMessage` MAY carry `readReceiptRequested` (boolean, default false), `readAt` (date-time) and `sendingRef` (string). The writer of a message SHALL set `readReceiptRequested` and `sendingRef`. Mark-read SHALL NOT change `readReceiptRequested` or `sendingRef`, and nothing in the mark-read request body SHALL be written.

#### Scenario: A message asks for a receipt
- **GIVEN** an app that writes a `portalMessage` with `readReceiptRequested: true` and `sendingRef: "brief-groep-5b-2026-10-07"`
- **WHEN** the resident opens their inbox
- **THEN** the message is listed with both values unchanged
- @e2e exclude covered by PortalInboxReaderTest::testReceiptFieldsReachTheInboxRow (phpunit)

#### Scenario: The resident cannot withdraw the request
- **GIVEN** a message with `readReceiptRequested: true`
- **WHEN** the resident sends mark-read with `{readReceiptRequested: false}` in the body
- **THEN** the flag stays true and only the read fields are written
- @e2e exclude write-authorization invariant pinned by `ContributionControllerTest::testMarkReadNeverWritesTheReceiptRequest`; no UI surface

### Requirement: The read moment is recorded once, and only when asked (REQ-IRR-002)

Mark-read on a message with `readReceiptRequested: true` and no `readAt` SHALL write `read: true` and the current time into `readAt`. When `readAt` already holds a value, mark-read SHALL keep it. On a message without a request, mark-read SHALL write `read: true` only and MUST NOT write `readAt`. On an app's inbox collection that names `readAt` in `messageFields`, mark-read SHALL write the current time only when that field is empty.

#### Scenario: The first open is the moment
- **GIVEN** a message with a receipt request and no `readAt`
- **WHEN** the resident marks it read at 09.14 and again at 11.02
- **THEN** `readAt` holds 09.14
- @e2e exclude idempotency invariant pinned by `ContributionControllerTest::testMarkReadKeepsTheFirstReadMoment`

#### Scenario: No request, no moment
- **GIVEN** a message without a receipt request
- **WHEN** the resident marks it read
- **THEN** `read` is true and `readAt` stays empty
- @e2e exclude covered by InboxMessageFieldsTest::testNoRequestWritesNoMoment (phpunit)

### Requirement: The resident sees that a receipt was asked (REQ-IRR-003)

On the Berichten page a message with a receipt request SHALL show the line "Leesbevestiging gevraagd" before it is opened and "Leesbevestiging gevraagd: gelezen door de gemeente op {moment}" once the sender has read the receipt, as the Berichten board draws it (English: "Read receipt requested"). A message without a request MUST NOT show it. On an app's inbox, the line SHALL show when the collection names `readReceiptRequested` in `messageFields` and that field is true.

#### Scenario: A parent sees the notice before opening
- **GIVEN** a parent with a class letter that asks for a receipt
- **WHEN** she opens Berichten
- **THEN** the letter's card shows "Leesbevestiging gevraagd"
- @e2e exclude covered by tests/inbox-read-receipt.spec.mjs 'a message with a receipt request shows the notice, one without does not' and 'the notice is in Dutch for a Dutch page' (node)

### Requirement: Staff see when a message was read (REQ-IRR-004)

On the Portal Message page the "Gelezen" row SHALL show "nog niet" while the message is unread, and the `readAt` moment once it is set. A message with a receipt request SHALL show a row "Leesbevestiging" with "gevraagd", and its history SHALL list "Gelezen door {ontvanger}" at the `readAt` moment. A message without a request SHALL keep today's read badge and show no moment.

#### Scenario: A case handler sees the moment
- **GIVEN** a message to R. Mulder with a receipt request, read at 09.14
- **WHEN** a case handler opens the message page
- **THEN** "Gelezen" shows "vandaag, 09.14", "Leesbevestiging" shows "gevraagd", and the history has "Gelezen door R. Mulder"
- @e2e exclude covered by tests/inbox-read-receipt.spec.mjs 'the message page shows the read moment, the receipt request and the link to the sending' (node, check:inbox-read-receipt)

### Requirement: Staff see who read one sending (REQ-IRR-005)

Messages that share a `sendingRef` SHALL be one sending. The Portal Messages index SHALL accept a filter on `sendingRef` and show the columns "Ontvanger", "Gelezen" and "Gelezen op", with the count "{n} van {m} gelezen" above the table. The message page SHALL link to that filtered index from the "Ontvanger" row when the message has a `sendingRef`. Portaliq MUST NOT add an endpoint for this list: staff and sending apps read it through OpenRegister's object list, under OpenRegister RBAC.

#### Scenario: A teacher's letter to a class
- **GIVEN** 24 messages with `sendingRef: "brief-groep-5b-2026-10-07"`, 18 of them read
- **WHEN** a staff member follows "Alle ontvangers van deze verzending"
- **THEN** the index lists the 24 recipients, each with its read moment or "nog niet", under "18 van 24 gelezen"
- @e2e exclude covered by tests/inbox-read-receipt.spec.mjs 'the Portal Messages index counts the read messages of a sending it is filtered on' (node, check:inbox-read-receipt)

#### Scenario: Another organisation's sending stays hidden
- **GIVEN** a staff member of organisation A and a sending of organisation B
- **WHEN** she filters the index on B's `sendingRef`
- **THEN** the list is empty
- @e2e exclude OpenRegister RBAC and multitenancy, pinned in OpenRegister; portaliq adds no read path

### Requirement: An employee can register a failed receipt again

A `portalSubmission` row whose `deliveryStatus` is `failed` or `pending` SHALL offer "Register again" in its row menu on the Submissions list. Pressing it SHALL write the ontvangstbevestiging (`portalMessage`) for the record's own `subjectRef`, `organisation` and `payloadCopy`, set the record's `receiptMessageRef` to the new message and its `deliveryStatus` to `delivered`. The record's `submittedAt`, `payloadCopy`, `appId` and `actionId` SHALL NOT change. A write that fails SHALL leave `deliveryStatus` `failed` and tell the employee so. A `delivered` row SHALL NOT offer the action, and the endpoint SHALL refuse it with 409. Only a member of `portaliq-medewerkers` MAY call the endpoint; the check SHALL run before the record is read, and a record the caller cannot read SHALL answer 404.

#### Scenario: A failed receipt is registered again
- @e2e exclude covered by PHPUnit (`SubmissionReceiptRegisterAgainTest::testRegisterAgainWritesTheReceiptAndMarksTheRowDelivered`, `SubmissionAdminControllerTest::testAFailedRowIsRegisteredAgain`); the receipt write, the delivered mark and the untouched submittedAt are asserted, the row label is a UI string.
- **GIVEN** the submission "Grof afval laten ophalen" with `deliveryStatus` `failed` and no `receiptMessageRef`
- **WHEN** Pieter opens its row menu and chooses "Opnieuw registreren"
- **THEN** the resident's inbox holds the ontvangstbevestiging for that submission
- **AND** the row reads "Bevestigd" and its `submittedAt` is unchanged

#### Scenario: A delivered row cannot be registered twice
- **GIVEN** a submission with `deliveryStatus` `delivered`
- **WHEN** Pieter opens its row menu
- **THEN** the menu has no "Opnieuw registreren"
- **AND** a direct call to the endpoint answers 409 and writes nothing
- @e2e exclude covered by tests/submission-row-actions.spec.mjs 'Register again shows on a failed or pending row, never on a delivered one' (node) and SubmissionAdminControllerTest::testADeliveredRowIsRefused (phpunit)

#### Scenario: A retry that fails leaves the row failed
- @e2e exclude covered by PHPUnit (`SubmissionReceiptRegisterAgainTest::testAFailedRetryKeepsTheRowFailed`, `SubmissionAdminControllerTest::testAFailingRetryAnswersBadGateway`); the row stays failed and the answer carries the could-not-register message.
- **GIVEN** a failed submission whose receipt write throws again
- **WHEN** Pieter chooses "Opnieuw registreren"
- **THEN** the row still reads "Mislukt" and Pieter reads that the receipt could not be registered again

#### Scenario: Someone outside the staff group is refused first
- @e2e exclude covered by PHPUnit (`SubmissionAdminControllerTest::testANonStaffCallerIsRefusedBeforeAnyRead`); 403 with no record read and no receipt written.
- **GIVEN** a signed-in user who is not in `portaliq-medewerkers`
- **WHEN** they call the register-again endpoint for any id
- **THEN** the answer is 403 and no record is read or written

### Requirement: An employee can start a Talk conversation about a submission

While Talk (`spreed`) is installed, every row of the Submissions list SHALL offer "Conversation in Talk". It SHALL start a Talk room linked to the submission through OpenRegister's Talk integration, named after the submitted action and its receipt reference, and open it. A submission that already has a linked room SHALL open that room instead of starting another. Without Talk the entry SHALL NOT show.

#### Scenario: A conversation starts from the row
- **GIVEN** Talk is installed and the submission "Grof afval laten ophalen" has no linked room
- **WHEN** Pieter chooses "Gesprek in Talk"
- **THEN** a room named "Grof afval laten ophalen" with the submission's reference opens
- **AND** the submission lists that room under its Talk links
- @e2e exclude covered by tests/submission-row-actions.spec.mjs 'a conversation starts from the row, linked to the submission, and opens' (node)

#### Scenario: The second time opens the same room
- **GIVEN** the submission already has a linked room
- **WHEN** Pieter chooses "Gesprek in Talk" again
- **THEN** that room opens and no second room is made
- @e2e exclude covered by tests/submission-row-actions.spec.mjs 'the second time opens the linked room and makes no second one' (node)

### Requirement: An employee can link a submission to the request form it came through

Every row of the Submissions list SHALL offer "Link a form". It SHALL open a dialog listing the request forms (`portalFormBinding`) of the submission's portal; choosing one SHALL store its id on the submission as `formBinding`. The action SHALL write no other field. A `portalSubmission` update that changes any proof field (`subjectRef`, `organisation`, `appId`, `actionId`, `actionTitle`, `payloadCopy`, `submittedAt`) SHALL be refused.

#### Scenario: A form is linked
@e2e exclude covered by tests/submission-row-actions.spec.mjs ("linking a form writes formBinding only and shows the list again") and the write-guard unit test
- **GIVEN** the submission "Grof afval laten ophalen" without `formBinding` and the request form "Grof afval aanvragen" on its portal
- **WHEN** Pieter chooses "Formulier koppelen" and picks "Grof afval aanvragen"
- **THEN** the submission's `formBinding` is that form's id
- **AND** its proof fields are unchanged

#### Scenario: A proof field cannot be edited
- **GIVEN** any submission
- **WHEN** someone saves it with a different `payloadCopy`
- **THEN** the save is refused and the record is unchanged
- @e2e exclude covered by SubmissionWriteGuardListenerTest::testAProofFieldChangeIsRefused (phpunit, needs PORTALIQ_OPENREGISTER_LIB)

### Requirement: The submission row menu reads as the board

The row menu of the Submissions list SHALL list, in this order: Edit, Link a form, Conversation in Talk (while Talk is installed) and Register again (on a failed or pending row), and nothing else. A submission is a proof of receipt: the list SHALL NOT offer Copy or Delete, neither in a row menu nor as an action on a selection. A submission SHALL leave the log only through the retention and archival rules.

#### Scenario: The menu on a failed row
- **GIVEN** Talk is installed and a failed submission
- **WHEN** Pieter opens its row menu
- **THEN** it reads Bewerken, Formulier koppelen, Gesprek in Talk, Opnieuw registreren
- @e2e exclude covered by tests/submission-row-actions.spec.mjs 'the row menu reads Edit, Link a form, Conversation in Talk, Register again' (node), tests/submission-row-actions.spec.mjs 'Conversation in Talk shows only while Talk is installed' (node), tests/submission-row-actions.spec.mjs 'Register again shows on a failed or pending row, never on a delivered one' (node) and tests/submission-row-actions.spec.mjs 'every new string is in English and Dutch' (node)

#### Scenario: A submission cannot be copied or deleted from the list
- **GIVEN** any submission on the Submissions list
- **WHEN** Pieter opens its row menu, or selects rows and opens the list's Acties menu
- **THEN** neither menu offers Kopiëren, Verwijderen, Selectie kopiëren or Selectie verwijderen
- @e2e exclude covered by tests/submission-row-actions.spec.mjs 'a submission cannot be copied or deleted from the list' (node)

### Requirement: An app MUST be able to register a supplier portal contribution

Portaliq SHALL discover, at runtime, portal contributions declared by domain apps
(ADR-019-style) and aggregate them for the authenticated subject. A contribution
declares its audience, identity match, readable collections (OR register+schema),
client-facing actions, and notification rule keys. Portaliq SHALL render the
declared collections and actions without any app-specific code.

#### Scenario: procest registers its supplier contribution
- **GIVEN** procest exposes a `PortalContributionProvider` for audience `supplier` declaring collections `supplierTender` / `supplierContract` / `supplierInvoice`, actions `requestRenewal` / `submitAccreditation`, and notifications
- **WHEN** Portaliq resolves contributions for an authenticated supplier
- **THEN** the supplier sees their tenders, contracts, and invoices, and the declared actions — with no procest-specific code in Portaliq

### Requirement: Portal reads MUST go through OpenRegister, RBAC-scoped to the subject

Portaliq SHALL list and read a contribution's collections via OpenRegister's
objects API, scoped server-side to the subject's own reference and Organisation; it SHALL NOT call the
domain app for *listing* data (ADR-022). Actions (writes) SHALL call the app's
declared, bearer-guarded endpoints.

#### Scenario: A supplier sees only their own records
- **GIVEN** an authenticated supplier with `supplierRef = S1` in Organisation `O1`
- **WHEN** Portaliq reads the `supplierContract` collection via OpenRegister
- **THEN** only contracts where `supplierRef == S1` and `organisation == O1` are returned (subject and tenant isolation), and never another supplier's or another tenant's records
- @e2e exclude covered by PortalObjectReaderTest::testASupplierSeesOnlyTheirOwnContractsInTheirOwnOrganisation (phpunit)

### Requirement: The portal MUST be organisation-agnostic and white-label

Portaliq SHALL resolve per-Organisation presentation (name, logo, theme, IdP
config, feature flags) at runtime from the tenant's OpenRegister Organisation
record and hand it to the shell through Nextcloud's initial state; the shell SHALL contain no
organisation-specific literals (no "municipality"/"gemeente").

#### Scenario: One build serves two organisations differently
- **GIVEN** two Organisations `O1` and `O2` with different name/logo/theme
- **WHEN** a supplier of each opens the same Portaliq build
- **THEN** each sees their own Organisation's name, logo, and theme, from the runtime config, with no rebuild
- @e2e exclude covered by PortalRuntimeConfigResolverTest::testTwoPortalsRenderWithDifferentIdentity and PortalRuntimeConfigResolverTest::testThePortalsLogoReachesTheConfig (phpunit)

### Requirement: Staff actions on portal accounts and sessions are in the trail (REQ-RSP-013)

The portal audit trail SHALL also record what staff did to portal subjects: withdrawing an account, moving an account to another audience, revoking sessions and sending an emergency message. Each row SHALL name the staff member and the subject.

#### Scenario: An administrator revokes an organisation's sessions
- **WHEN** an administrator revokes every session of one organisation
- **THEN** the audit trail holds a row naming that administrator, the organisation and the revocation
@e2e exclude Unit: tests/Unit/Service/PortalSessionRevokerTest.php (admin-revoke rows naming the admin). Not built: withdrawing an account, moving an account to another audience and an emergency message write no audit row
