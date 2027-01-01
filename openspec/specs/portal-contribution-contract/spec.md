# portal-contribution-contract Specification

**Status**: in-progress
**Scope**: portaliq
**OpenSpec changes**:

- [contract-v2](../../changes/contract-v2/)
- [field-projection](../../changes/field-projection/)
- [reverse-scope-join](../../changes/reverse-scope-join/)
- [portal-scoped-crud](../../changes/portal-scoped-crud/)
- [contribution-manifest-v3](../../changes/archive/2026-09-29-contribution-manifest-v3/)
- [portal-status-transitions](../../changes/archive/2026-09-29-portal-status-transitions/)
- [assignment-portal-file-upload](../../changes/assignment-portal-file-upload/)
- [portal-take-assessment](../../changes/portal-take-assessment/)
- [portal-scope-list-membership](../../changes/portal-scope-list-membership/)
- [action-summary-sentence](../../changes/archive/2026-11-29-action-summary-sentence/)
- [card-status-today](../../changes/archive/2026-11-29-card-status-today/)
- [life-domain-theme-pages](../../changes/archive/2026-12-03-life-domain-theme-pages/) _(archived 2026-12-03)_

## Purpose

Defines contribution contract v2 as enforced by portaliq (the hub side of the
ADR-046 amendment, 2026-07-06): how the registry discovers multi-audience
providers, how trust levels gate what a subject sees and may do, how a
collection selects its scoping value (subjectRef, a server-managed claim, or a
one-hop `via` join in either direction — forward by outer id or reverse by the
outer `scopeField` value), how a collection projects verified rows down to a
declared `fields` whitelist, and how declared endpoint actions are forwarded
server-to-server with a signed subject assertion. Contract v1 (single
audience, subjectRef-only scoping, create-only actions) was proven live by the
`supplier-portal` change; every v2 field is optional with v1-equivalent
defaults. Related: ADR-046 (canonical contract text, hydra), ADR-005
(fail-closed security), ADR-022 (reads via OpenRegister, never via the domain
app).

## Requirements

### Requirement: A row's sub line may name a day only when it is today or tomorrow

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY end
in `:soon`. When its value is a day that is today or tomorrow, the portal SHALL
write the page language's word for it ("vandaag", "morgen"). For any other day,
or a value that is no day, the part of the sub line that holds the place SHALL
be left out, as for any empty place.

#### Scenario: The answer is due today

- **GIVEN** an open-tickets list whose sub line reads "{reference} · {handlerName} werkt eraan · {agreement.dueAt:soon} antwoord"
- **AND** ticket T-2026-0412, handled by Joris, whose answer is due today at 17:00
- **WHEN** the list shows it on a Dutch page
- **THEN** its sub line reads "T-2026-0412 · Joris werkt eraan · vandaag antwoord"

#### Scenario: The answer is due later

- **GIVEN** the same list and ticket T-2026-0420, handled by Joris, whose answer is due in two days
- **WHEN** the list shows it
- **THEN** its sub line reads "T-2026-0420 · Joris werkt eraan"

### Requirement: A collection table may write a foot line under its rows

A collection table MAY declare `foot` with `sentence` (per language in
`sentences`), in which `{count}` stands for the rows the table shows after its
limit and `{all}` for the rows its tab, search and filters hold, and with
`sumField`, a field of the rows, and `sumLabel` (per language in
`sumLabels`). The portal SHALL write under the table one line: the sentence on
the left and, when a sum field is declared and at least one held row carries a
number in it, the label and the total of that field over the held rows as an
amount in euros on the right. Without such a row the portal SHALL leave the
total out rather than write a zero. A foot without a sentence and without a
well formed sum field SHALL be ignored.

#### Scenario: The invoices of a client

- **GIVEN** an invoices table with foot sentence `{count} van {all} facturen`, sum field `grossAmount` and sum label `Totaal`
- **WHEN** the table holds four invoices of € 1.000,10, € 920,20, € 11.000,00 and € 5,00 and shows the first three
- **THEN** the line under the table reads "3 van 4 facturen" on the left and "Totaal: € 12.925,30" on the right

#### Scenario: No amount to add up

- **GIVEN** the same foot
- **WHEN** no held invoice carries a gross amount
- **THEN** the line reads only "3 van 4 facturen", without a total

### Requirement: Multi-audience provider discovery

`PortalContributionRegistry` MUST prefer a duck-typed `getAudiences(): array`
on a discovered provider when that method exists, and MUST fall back to
`getAudience(): string` otherwise (v1 compatibility). A provider MUST be
consulted exactly when the subject's audience is contained in the provider's
audience list; `getContribution(array $subject)` receives the subject and
branches on `$subject['audience']`. The audience vocabulary is an open string
set — the registry MUST NOT restrict it to an enum.

#### Scenario: A multi-audience provider serves two audiences

- GIVEN a provider exposing `getAudiences()` returning `["client", "supplier"]`
- WHEN contributions are aggregated for a subject with audience `supplier`
- THEN the provider is consulted and its contribution appears in the manifest
- AND aggregating for a subject with audience `client` also consults it
- @e2e exclude backend registry contract — covered by PHPUnit aggregation matrix, no distinct UI flow

#### Scenario: A v1 single-audience provider keeps working

- GIVEN a provider exposing only `getAudience()` returning `supplier`
- WHEN contributions are aggregated for a `supplier` subject
- THEN the provider is consulted exactly as under contract v1
- AND aggregating for a `client` subject does not consult it
- @e2e exclude backward-compatibility contract — covered by the existing PHPUnit registry suite kept green

### Requirement: Trust ordering and manifest filtering

Portaliq MUST order trust levels `low < substantial < high`. A collection or
action MAY declare `minTrust`; a missing `minTrust` MUST default to `low`. A
missing or unrecognised subject `trust` value MUST be treated as `low`
(fail-closed), and an unrecognised `minTrust` value MUST render the entry
unsatisfiable (dropped for every subject). The aggregated manifest returned to
the subject MUST exclude every collection and action whose `minTrust` exceeds
the subject's trust.

#### Scenario: A low-trust subject does not see substantial-trust entries

- GIVEN a contribution declaring a collection with `minTrust: substantial` and an action with `minTrust: high`
- WHEN a subject whose session carries `trust: low` fetches `/portal/api/contributions`
- THEN neither the collection nor the action appears in the returned manifest
- AND a subject with `trust: high` sees both
- @e2e exclude backend filtering contract — covered by PHPUnit trust matrix; SPA renders whatever the manifest returns

#### Scenario: Unknown trust values fail closed

- GIVEN a session minted with a legacy or unknown trust string (for example `dev` or `EH3`)
- WHEN the manifest is aggregated
- THEN the subject is treated as `trust: low`
- AND entries with an unrecognised `minTrust` value are excluded for every subject
- @e2e exclude fail-closed normalisation — covered by PHPUnit, not a UI flow

### Requirement: Server-side trust enforcement on read, create, and action

Portaliq MUST enforce `minTrust` server-side and fail closed on every data
path — collection read, object create, and endpoint-action forward — so a
client crafting a direct request cannot bypass the manifest filter. A request
against an entry whose `minTrust` exceeds the subject's trust MUST be rejected
with 403 and MUST NOT touch OpenRegister or the domain app.

#### Scenario: Direct read below the trust threshold is rejected

- GIVEN a collection declared with `minTrust: substantial`
- WHEN a subject with `trust: low` calls `GET /portal/api/collections/{register}/{schema}` directly
- THEN the response is 403 and no OpenRegister query is issued
- AND the same subject calling the create or action endpoint for a `minTrust: substantial` entry also receives 403
- @e2e exclude authorization contract — covered by PHPUnit fail-closed matrix and Newman 403 contract; the UI only offers entries the manifest contains

### Requirement: Server-managed claim map and scopeClaim scoping

The `portalAccount` schema MUST carry a server-managed `claims` object
property shaped `{appId: {claimName: uuid}}` (generalising pipelinq's
`linkedContactId`). A collection MAY declare `scopeClaim` addressing one claim
— either `"appId.claimName"` (explicit) or a bare `"claimName"` (resolved in
the contributing app's own namespace). When `scopeClaim` is declared, the
reader MUST resolve the scoping value server-side from the subject's own
`portalAccount` object and use it against the collection's `scopeField`;
without `scopeClaim` the scoping value remains the subject's `subjectRef`.
Claims MUST never be read from client input, and a client-supplied `claims`
field MUST never reach an OpenRegister write. If the addressed claim is absent
for the subject, the collection MUST contribute zero rows (fail-closed empty,
not an error).

#### Scenario: A collection scopes by a linked-contact claim

- GIVEN a subject whose `portalAccount.claims` contains `{"pipelinq": {"linkedContactId": "00000000-0000-0000-0000-000000000000"}}`
- AND a pipelinq collection declaring `scopeClaim: "linkedContactId"` with `scopeField: "contact"`
- WHEN the subject reads that collection
- THEN only rows whose `contact` equals `00000000-0000-0000-0000-000000000000` are returned, each re-verified per row
- @e2e exclude backend scoping contract — covered by PHPUnit claim-resolution suite; requires seeded claims, no distinct UI surface

#### Scenario: An absent claim yields an empty collection, not an error

- GIVEN a subject whose `portalAccount` has no claim for the addressed `appId.claimName`
- WHEN the subject reads a collection declaring that `scopeClaim`
- THEN the response is 200 with zero objects
- AND no unscoped OpenRegister query is issued
- @e2e exclude fail-closed-empty contract — covered by PHPUnit, indistinguishable from an empty collection in the UI

### Requirement: One-hop via join scoping

The reader MUST support one declared join per collection —
`via: {register, schema, scopeField, targetField, match?}` (optional). It MUST
first resolve join rows in `via.register`/`via.schema` whose `via.scopeField`
(dot-path allowed for nested properties) equals the collection's scoping value,
per-row verified; MUST collect the `targetField` references from the verified
join rows into a set; and MUST apply that set to the outer rows the way the
optional `match` discriminator selects:

- **`match: 'id'`** (the DEFAULT when absent) — *forward*: return only outer
  objects whose own `id`/`uuid` is in the set, verified per row. This is the
  original A5 behaviour, unchanged.
- **`match: 'scopeField'`** — *reverse*: return only outer rows whose value at
  the collection's own `scopeField` (dot-path allowed) is in the set — scalar
  equality, OR strict element-wise membership for a multi-value field (ANY
  element in the set matches; no loose comparison). An outer row whose
  `scopeField` value is absent or null MUST be excluded (never treated as a
  wildcard).

The join pre-pass (per-row dot-path verification, the row cap, and the tenant
check) MUST be identical in both directions and is the security boundary; the
per-row organisation verification MUST also be applied to the outer rows in
both directions. `match`, when present, MUST be exactly `'id'` or
`'scopeField'` — any other value MUST fail the whole `via` closed (zero rows +
logged warning), exactly like a structurally invalid `via`. An empty verified
join set MUST yield zero rows in BOTH modes (fail-closed empty, never all
rows). Exactly one hop is supported: a `via` declaration nested inside another
`via`, or a structurally invalid `via`, MUST yield zero rows. The join pre-pass
and outer read MUST apply the same `_rbac: false` / `_multitenancy: false` +
per-row organisation verification discipline as direct reads. Field projection,
when declared, MUST run AFTER this filtering in both modes.

#### Scenario: A case is readable because a role row links the subject

- GIVEN join rows in `zaken`/`rol` where `betrokkeneIdentificatie.inpBsn` equals the subject's scoping value and `zaak` references target UUIDs
- AND a collection on `zaken`/`zaak` declaring that `via` (no `match`, or `match: "id"`)
- WHEN the subject reads the collection
- THEN only `zaak` objects whose `id`/`uuid` appears in the verified join set are returned
- AND a `zaak` not referenced by any of the subject's join rows is never returned even if OpenRegister returns it
- @e2e exclude backend join contract — covered by PHPUnit forward-via suite (join match, target membership, foreign-row drop) plus an explicit `match:"id"` ≡ absent pin; no portaliq UI change

#### Scenario: A guardian reads grades via a reverse scopeField join

- GIVEN join rows in `scholiq`/`learnerProfile` where `guardianRefs` contains the subject's scoping value and `learnerRef` references the guardian's children
- AND a collection on `scholiq`/`gradeEntry` with `scopeField: "learnerRef"` declaring that `via` with `match: "scopeField"`
- WHEN the subject reads the collection
- THEN only `gradeEntry` rows whose own `learnerRef` is one of the verified children is returned, each re-checked per row and by tenant
- AND a grade for a child the subject does not guardian is never returned even if OpenRegister returns it
- @e2e exclude backend reverse-join contract — covered by the PHPUnit reverse-match matrix (scalar + array-element match, foreign-row drop); requires scholiq schemas, no distinct portaliq UI flow

#### Scenario: A multi-value scopeField matches on any element

- GIVEN a reverse (`match: "scopeField"`) collection whose outer rows carry a multi-value `scopeField` (e.g. `learnerRefs: [...]`)
- WHEN the subject reads the collection
- THEN a row is returned iff AT LEAST ONE element of its `scopeField` is in the verified set (strict, element-wise), and excluded when none is
- @e2e exclude strict-membership invariant — pinned by a dedicated PHPUnit case; no UI surface

#### Scenario: Reverse match never widens

- GIVEN a reverse (`match: "scopeField"`) collection AND a subject whose verified join set is empty, OR outer rows whose `scopeField` is absent/null
- WHEN the subject reads the collection
- THEN the response is 200 with zero rows — an empty set skips the outer read entirely, and an absent/null `scopeField` value is excluded (never a wildcard)
- @e2e exclude fail-closed-empty contract — covered by PHPUnit, indistinguishable from an empty collection in the UI

#### Scenario: More than one hop, or a malformed match, fails closed

- GIVEN a collection whose `via` is structurally invalid, attempts a nested join, or carries a `match` value other than `"id"`/`"scopeField"`
- WHEN the subject reads the collection
- THEN the response is 200 with zero objects and a warning is logged
- @e2e exclude defensive validation — covered by PHPUnit, no UI surface

### Requirement: Endpoint bearer-forward actions

Portaliq MUST support actions declared as `{id, label, endpoint, method,
minTrust?}` and MUST expose `POST /portal/api/actions/{appId}/{actionId}` which:
fails closed 401 without a valid bearer (PortalAuthMiddleware); returns 403
unless an action with that id, a non-empty `endpoint`, and an allowed `method`
exists in the **subject's own aggregated manifest** for that app (same
authorisation pattern as the existing create path) and its `minTrust` is
satisfied; forwards the request server-to-server (`OCP\Http\Client\IClientService`)
to the declared endpoint with the declared method, attaching a short-lived
(~60 seconds) HS256-signed `X-Portal-Subject` JWT assertion carrying
`subjectRef`, `audience`, `organisation`, `trust`, and `jti`, signed with the
instance secret via the existing `PortalJwtService` secret sourcing; and
relays the domain app's response status and JSON body to the caller. The
subject identity forwarded MUST come only from the validated session, never
from client input.

#### Scenario: A declared action is forwarded with a signed assertion

- GIVEN a contribution declaring action `{id: "requestRenewal", endpoint: "/apps/EXAMPLE_APP/api/portal/renewals", method: "POST"}`
- WHEN an authenticated, sufficiently trusted subject calls `POST /portal/api/actions/EXAMPLE_APP/requestRenewal`
- THEN portaliq calls the declared endpoint server-to-server with an `X-Portal-Subject` HS256 assertion (TTL ≈ 60s) carrying the session's subjectRef/audience/organisation/trust/jti
- AND the domain app's response status and body are relayed to the caller
- @e2e exclude server-to-server forward — covered by PHPUnit (authorisation, assertion claims/TTL, relay) with a stubbed HTTP client; no receiving app ships in this change

#### Scenario: An action outside the subject's manifest is rejected

- GIVEN an `{appId, actionId}` pair that does not appear in the subject's own aggregated manifest (unknown id, missing endpoint, or unmet `minTrust`)
- WHEN the subject calls the action endpoint
- THEN the response is 403 and no server-to-server request is made
- @e2e exclude authorization contract — covered by PHPUnit fail-closed matrix and Newman 403 contract

### Requirement: Subject assertions are not portal sessions

The `X-Portal-Subject` assertion MUST be distinguishable from a portal session
token (a dedicated claim marks it as an assertion), and
`PortalSessionService::resolveFromBearer` MUST reject an assertion presented
as an `Authorization` bearer — a relayed or leaked assertion can never be
replayed as a portal session (ADR-005).

#### Scenario: An assertion presented as a bearer fails closed

- GIVEN a freshly minted, unexpired `X-Portal-Subject` assertion
- WHEN it is presented as `Authorization: Bearer <ASSERTION_JWT_HERE>` to any protected portal endpoint
- THEN the request is rejected with 401
- @e2e exclude token-confusion guard — covered by PHPUnit fail-closed test, not a UI flow

### Requirement: Read-side field projection

The portal read path MUST support an optional `fields: [string, ...]`
member on a collection declaration — a whitelist of top-level row property
names. Any collection `kind` (including `inbox`) may declare it. When
`fields` is declared, every returned row MUST contain ONLY: the declared
properties that exist on the row, plus the row identifier(s) — the flat `id`
and `uuid` properties when present, and, when the row carries an `@self`
envelope, a reduced `@self` containing only its `id`/`uuid` members.
Projection MUST be applied AFTER per-row verification and BEFORE the rows
are returned, on every read path (direct, `via`-joined, and any
single-object/detail read the reader gains later), and MUST NOT influence
which rows are returned. A declared field that does not exist on a row MUST
simply be absent from the output (pure whitelist — no error). `scopeField`
values MUST NOT be included unless declared. When `fields` is absent, the
full row MUST be returned unchanged (backward compatible); when `fields` is
present but malformed (not a list of non-empty strings), the row MUST
project to identifiers-only — a declared projection intent never fails open
to the full row (ADR-005).

#### Scenario: A collection declares fields and rows are projected

- GIVEN a collection declaring `fields: ["title", "status"]` over rows that also carry `subjectRef`, `organisation`, and `internalNotes`
- WHEN the subject reads the collection
- THEN each returned row contains only `title`, `status`, and the row identifier(s)
- AND `internalNotes` and the `scopeField` value (`subjectRef`) are absent
- @e2e exclude backend row-shaping contract — covered by the PHPUnit projection matrix; the SPA renders whatever properties arrive, no distinct UI flow

#### Scenario: The row identifier is never stripped

- GIVEN a collection declaring `fields: ["title"]` over rows carrying flat `id`/`uuid` or an `@self` envelope
- WHEN the subject reads the collection
- THEN each returned row retains its flat `id`/`uuid` and, when only the envelope carries them, a reduced `@self` with only `id`/`uuid`
- AND detail links built from `id`/`uuid` keep resolving
- @e2e exclude identifier-preservation invariant — pinned by a dedicated PHPUnit test; no portaliq detail UI ships in this change

#### Scenario: Unknown declared fields project to absent

- GIVEN a collection declaring `fields: ["title", "notAProperty"]`
- WHEN the subject reads the collection
- THEN rows contain `title` (plus identifiers) and no `notAProperty` key
- AND the response is 200 — a stale declaration never becomes an error
- @e2e exclude tolerant-whitelist contract — covered by PHPUnit, indistinguishable from a normal read in the UI

#### Scenario: No fields declaration keeps full rows

- GIVEN a collection without a `fields` declaration
- WHEN the subject reads the collection
- THEN rows are returned exactly as before this change (full verified rows)
- @e2e exclude backward-compatibility contract — covered by the existing reader suite kept green plus an explicit full-row PHPUnit case

#### Scenario: A malformed fields declaration fails closed to identifiers-only

- GIVEN a collection whose `fields` is declared but malformed (e.g. a string, or a list of non-strings)
- WHEN the subject reads the collection
- THEN rows contain only their identifier(s) — never the full row
- @e2e exclude fail-closed narrowing — covered by PHPUnit, no UI surface for a malformed manifest

#### Scenario: An inbox collection may declare fields

- GIVEN a `kind: "inbox"` collection declaring `fields: ["subject", "read"]`
- WHEN the subject reads it through the same collection endpoint
- THEN message rows are projected exactly like any other collection (declared fields + identifiers; `body` absent)
- @e2e exclude same code path as list projection — covered by a PHPUnit controller pass-through case; inbox rendering itself is unchanged

### Requirement: Scoped single-object read

The reader MUST expose a single-object read that returns ONE object by id,
scoped to the subject by the SAME per-row ownership boundary as the list read.
It MUST resolve the scoping value identically to the list read (a declared
`scopeClaim` → the server-resolved claim from the subject's own portalAccount,
else the subjectRef; an absent or malformed claim MUST fail closed to "not
found" WITHOUT fetching the object). It MUST fetch the object by id, then
re-check ownership: for a direct collection `row[scopeField]` MUST match the
scoping value under the shared direct scope rule (equal for a single value,
strict membership for a list, never on any other shape) and the tenant MUST
match; for a `via` collection the object MUST
pass the one-hop join membership (the identical verified pre-pass, `match`
mode, and tenant discipline as the list read). Field projection, when declared,
MUST run before returning. An object owned by a different subject, in a
different tenant, not a join member, with an absent/malformed claim, or with an
id that does not exist MUST ALL return the identical "not found" result — there
MUST be NO existence oracle. The read MUST fail closed (missing OpenRegister,
OR error, malformed row) to "not found". The controller MUST answer
`GET .../collections/{register}/{schema}/{id}` with the object (200) or 404,
after authorising the collection exactly like the list read (manifest
membership honouring `?collection=`, plus the matched collection's `minTrust`
re-checked — 403 before any OpenRegister call). Added by the
`portal-scoped-crud` change (ADR-062 Phase 1); list membership added by
`portal-scope-list-membership`.

#### Scenario: A subject reads its own object by id

- GIVEN a collection the subject is entitled to AND an object whose `scopeField` equals the subject's scoping value
- WHEN the subject requests that object by id
- THEN the object is returned (200), projected to the collection's `fields` when declared
- @e2e exclude backend single-read contract — covered by the PHPUnit reader/controller matrices; no distinct portaliq UI flow

#### Scenario: A subject reads an object it shares through a list scope field

- GIVEN a direct collection whose `scopeField` is a list AND an object whose list contains the subject's scoping value
- WHEN the subject requests that object by id
- THEN the object is returned (200); an object whose list does not contain the value, or is empty, is 404
- @e2e exclude backend single-read contract; asserted in tests/Unit/Service/PortalObjectReaderTest.php::testReadObjectMatchesAListScopeFieldByMembership

#### Scenario: A foreign-owned or absent id is an identical 404

- GIVEN a subject AND an id that either belongs to a DIFFERENT subject/tenant, is not a join member, or does not exist
- WHEN the subject requests that id
- THEN the response is 404 with the identical body in every case — no existence oracle
- @e2e exclude no-oracle security invariant — covered by PHPUnit (foreign-owner, foreign-tenant, non-member, non-existent) all returning null → 404; no UI surface

### Requirement: Scoped verified update

The writer MUST expose a verified update that patches ONE object by id, and
MUST re-verify ownership against OpenRegister BEFORE any write: it MUST re-read
the row by id and confirm `row[scopeField]` matches the subject's reference
under the shared direct scope rule (equal for a single value, strict membership
for a list, never on any other shape) AND
the tenant matches (the SAME boundary as the reader's per-row check); if the
row is not the subject's — foreign owner, wrong tenant, or non-existent id — it
MUST return "not found" and MUST NOT call the OpenRegister save at all. The
client-supplied id MUST NEVER be trusted as a capability. On an owned row it
MUST merge only the already-whitelisted fields onto the existing object,
re-stamp the scope field AFTER the merge so a patch can never move the row out
of the subject's scope (a verified list is re-stamped with the stored list
itself, a single value with the subject's reference), keep the stored
organisation exactly as it is (the tenant is stamped on create only: an update
MUST NOT overwrite it and MUST NOT add one where the stored object has none,
whatever the subject's portal or the payload says), and save with the id
preserved
so OpenRegister UPDATES rather than creates. The update MUST fail closed (OR
error, missing OpenRegister) to "not found". The controller MUST answer
`PATCH .../collections/{register}/{schema}/{id}` after authorising a declared
`{id, type: 'update', register, schema, fields, minTrust?}` action (403 if
none; the matched action's `minTrust` re-checked before any write) and
whitelisting the request body to the action's `fields` (the scope field is
never whitelisted, and `claims` is always dropped); a null result is 404, no
existence oracle. This closes the write-side IDOR concern
(Conduction/portaliq#16). Added by the `portal-scoped-crud` change; list
membership added by `portal-scope-list-membership`.

#### Scenario: A subject patches its own object

- GIVEN a `type: update` action for a collection the subject is entitled to AND an object the subject owns
- WHEN the subject PATCHes whitelisted fields on that object by id
- THEN only the whitelisted fields change, unrelated fields are preserved, the scope field is re-stamped, and OpenRegister updates the row (id preserved)
- @e2e exclude backend update contract — covered by the PHPUnit writer/controller matrices; no distinct portaliq UI flow

#### Scenario: An update leaves the stored organisation alone

- GIVEN an object the subject owns that has no organisation, AND a subject whose portal has one
- WHEN the subject updates it (a withdrawal, an amendment, a row action)
- THEN the saved object still has no organisation; an object that had one keeps it, and an organisation in the payload changes nothing
- @e2e exclude backend write contract, covered by PHPUnit `tests/Unit/Service/PortalObjectWriterOrganisationTest.php`; no distinct UI surface

#### Scenario: A patch to a foreign-owned id is refused before any write

- GIVEN a subject AND an id that belongs to a DIFFERENT subject or tenant
- WHEN the subject PATCHes that id
- THEN ownership is re-verified against OpenRegister FIRST, the write is refused (the OpenRegister save is never called), and the response is 404 — closing Conduction/portaliq#16
- @e2e exclude write-IDOR security invariant — pinned by a PHPUnit test asserting the save is never called for a foreign id; no UI surface

### Requirement: Frozen assertion wire format

The A6 `X-Portal-Subject` assertion wire format MUST be treated as frozen
for receiver-side verifiers: header exactly `{"alg": "HS256", "typ": "JWT"}`
and the claim set `sub`, `audience`, `organisation`, `trust`, `jti`, `use`
(literal `"assertion"`), `iat`, `exp`, `iss` (literal `"portaliq"`), with
`exp - iat` equal to the 60-second assertion TTL. When the forwarded action
declares a `scopeClaim`, the assertion MUST carry exactly one additional
claim, named after that claim and holding the value resolved server-side
from the subject's portal account. When the originating session acts for a
company branch, the assertion MUST carry one optional `branch` claim holding
that branch number, after the nine frozen claims and before a scope claim; a
session without a branch MUST NOT carry it, and no action may declare
`branch` as its `scopeClaim`. The assertion MUST NOT carry any other claim. A
unit test MUST pin every element of that shape so any drift fails loudly
before it can break domain-app verifiers templated against it.

#### Scenario: The assertion shape is pinned

- GIVEN a freshly minted `X-Portal-Subject` assertion for an action with no `scopeClaim`
- WHEN its header and claims are decoded
- THEN the header is exactly `{"alg": "HS256", "typ": "JWT"}` and the claim keys are exactly `sub`, `audience`, `organisation`, `trust`, `jti`, `use`, `iat`, `exp`, `iss` with `use = "assertion"`, `iss = "portaliq"`, and `exp - iat = 60`
- @e2e exclude wire-format pin, a PHPUnit compatibility test by definition; no UI or HTTP surface

#### Scenario: A declared scope claim adds exactly one claim

- GIVEN an action declaring `scopeClaim: "signerEmail"` and a subject whose account resolves it
- WHEN the assertion for that forward is decoded
- THEN the claim keys are the nine frozen keys plus `signerEmail`, and nothing else
- @e2e exclude wire-format pin; PHPUnit

#### Scenario: A branch session adds the optional branch claim

- GIVEN a session acting for branch `000012345678`
- WHEN an assertion for one of its forwards is decoded
- THEN the claim keys are the nine frozen keys plus `branch` holding `000012345678`, and a declared scope claim follows after it
- AND an assertion for a session without a branch carries the nine frozen keys only
- @e2e exclude wire-format pin; PHPUnit `PortalJwtServiceTest::testABranchSessionAddsExactlyTheOptionalBranchClaim` and `PortalSessionServiceTest::testAssertionCarriesTheSessionBranchOnlyWhenThereIsOne`

#### Scenario: An action cannot declare branch as its scope claim

- GIVEN an action declaring `scopeClaim: "branch"`
- WHEN the manifest is normalised or an assertion is minted for it
- THEN the scope claim is refused as reserved and no forged `branch` value reaches the assertion
- @e2e exclude wire-format pin; PHPUnit `PortalJwtServiceTest::testAnEmptyBranchAddsNothingAndBranchIsNoScopeClaim`

### Requirement: Manifest UI configuration is presentation-only

The manifest MAY carry UI-configuration keys (collection `columns`/`detail`/
`defaultSort`/`defaultFilters`; action `fieldConfigs`/`optionsProviders`/
`submitLabel`/`successMessage`; contribution `pages`), consumed by the portal
frontend for rendering ONLY. They MUST NOT influence the action `fields`
whitelist, collection scoping, or read-side field projection. All keys are
optional; a `PortalManifestNormaliser` sanitises them fail-closed after trust
filtering, in the aggregate, and never throws.

#### Scenario: A field config never widens the create whitelist

- GIVEN an action whose `fields` whitelist is `["title"]` and a `fieldConfigs`
  entry marking `status` visible/required
- WHEN the manifest is normalised
- THEN the `status` config is removed and a submit still accepts only `title`
- @e2e exclude Normaliser fail-closed contract — the assertion is that presentation config CANNOT widen a server-side whitelist, which is decided in PortalManifestNormaliser before any render. Pinned by PortalManifestNormaliserTest::testFieldConfigForNonWhitelistedFieldIsDropped and, on the submit half, ContributionControllerTest::testActionWithDeclaredFieldsForwardsOnlyThoseFieldsIgnoringSmuggledOnes. A browser can only observe the field it was already allowed to see.

#### Scenario: A column naming a projected-away field never leaks it

- GIVEN a collection projecting `["title","status"]` and a column for `internalNotes`
- WHEN the collection is read and rendered
- THEN rows carry only title/status/identifiers and the column renders blank
- @e2e exclude The load-bearing half is a NEGATIVE on the wire — the projected-away value must never reach the client — and an empty table cell is the same pixel whether the field was withheld or merely absent, so a browser assertion cannot tell the leak from the non-leak. Pinned where it is decidable: PortalObjectReaderTest::testProjectionReturnsOnlyDeclaredFieldsPlusIdentifierAfterVerification and ::testProjectionKeepsReducedEnvelopeIdentifierAndDropsUnknownDeclaredFields.

### Requirement: Scoped option providers

An action field MAY declare an `optionsProvider`: `static` (`options[]`) or
`collection` (`{register,schema,labelField,valueField}`, populated by the portal
through the SUBJECT-SCOPED `/portal/api/collections/{register}/{schema}` endpoint,
so it can only offer values the subject may already read). Any other shape, or a
provider for a non-whitelisted field, MUST be dropped fail-closed.

#### Scenario: A collection dropdown is scoped to the subject

- GIVEN a `collection` optionsProvider for `procest/supplierContract`
- WHEN the form is rendered for subject `s1`
- THEN the options are exactly the `supplierContract` rows `s1` may read
- @e2e exclude The claim is that a dropdown can offer NOTHING the subject may not already read — it is the scoped collection endpoint doing the work, and proving it in a browser needs a second subject's rows to exist and be shown absent, which is an assertion about data that is not there. Pinned by PortalManifestNormaliserTest::testOptionsProvidersValidateStaticAndCollectionAndDropMalformed for the provider shape, and by the scoping suite in PortalObjectReaderTest for what the endpoint may return.

### Requirement: Page composition with resolvable, same-contribution blocks

A contribution MAY declare `pages` of typed `blocks` (`collection`, `action`,
`detail`, `richText`, `cta`). Every `collection`/`action` reference MUST resolve
within the SAME contribution AFTER trust filtering; an unresolved/unknown block
is dropped, a zero-block page is dropped, and a contribution with no valid pages
gets one synthesised default page per `listable` collection (v2 rendering).

#### Scenario: A cross-contribution or trust-dropped reference is refused

- GIVEN a page block referencing another app's collection, or a trust-dropped action
- WHEN the manifest is normalised
- THEN the block is dropped (and its page too, if that empties it)
- @e2e exclude Normaliser fail-closed contract, asserted on the manifest structure before any page is rendered; the browser-visible consequence is a page that does not exist, which is not a thing a Playwright locator can be pointed at. Pinned by PortalManifestNormaliserTest::testPageBlocksResolveWithinContributionAndUnknownAreDropped and ::testAbsentPagesSynthesiseOneDefaultPerListableCollection.

### Requirement: v2 manifests are unchanged by normalisation

A manifest with no v3 keys MUST pass through with collections and actions
byte-identical, aside from an additive synthesised `pages` array.

#### Scenario: A pure v2 manifest round-trips

- GIVEN a v2 contribution (no v3 keys)
- WHEN normalised
- THEN every collection/action is unchanged and a default `pages` array is added
- @e2e exclude A byte-identity claim about a data structure ("unchanged aside from an additive pages array"). A browser sees a rendered page, which is precisely the thing that is allowed to differ, so it cannot witness the invariant. Pinned by PortalManifestNormaliserTest::testV2ManifestRoundTripsWithOnlyAdditivePages.

### Requirement: Server-enforced status transitions

A `type: update` action MAY declare `set` — a map of WHITELISTED field → fixed
value the SERVER applies over the client body (after whitelisting, before the
write). A collection MAY declare `rowActions`: entries resolving by id to a
`type: update` action or to an endpoint row action in the same contribution,
rendered as per-row buttons. An entry MAY be a string id or an object with an
`id`; only the id is read. A collection MAY also declare the singular
`rowAction` string, which SHALL be read as one more entry. An endpoint row
action is an action with a non-empty instance-local `endpoint` that is not a
`create`, `update` or `propose-change` action and that declares `rowField`, a
field name matching `^[a-zA-Z][a-zA-Z0-9_]*$`; an endpoint action without a
well-formed `rowField` SHALL NOT resolve as a row action. The `PATCH` update
endpoint accepts `?action=<id>` to select which update action to apply. The
transition target is tamper-proof (the client can never choose an arbitrary
value); malformed `set`/`rowActions` are dropped fail-closed; ownership
re-verification and scope re-stamp still run.

#### Scenario: A transition target cannot be tampered with

- GIVEN an update action `close` with `fields: [status]` and `set: {status: closed}`
- WHEN the subject PATCHes their own row with `?action=close` and body `{status: "hacked"}`
- THEN the saved `status` is `closed` (server `set` overrides the client) and 200 is returned
- @e2e exclude The attack is a HAND-CRAFTED body — the portal UI never offers a way to send `status: "hacked"`, so driving this through the browser would prove the UI is well behaved, not that the server is. It is an API-level tamper assertion. Pinned by PortalManifestNormaliserTest::testSetKeepsOnlyWhitelistedScalarTransitionValues and the PATCH-path cases in ContributionControllerTest.

#### Scenario: rowActions and set fail closed

- GIVEN `set: {status: closed, subjectRef: other}` and `rowActions: [close, createTicket, ghost]`
- WHEN normalised
- THEN `set` keeps only `{status: closed}` and `rowActions` keeps only `[close]`
- @e2e exclude Normaliser fail-closed contract asserted on the manifest structure — the browser-visible consequence is a button that is not rendered and a field that is not written, both absences. Pinned by PortalManifestNormaliserTest::testRowActionsResolveOnlyToUpdateActionsInContribution and ::testMalformedSetIsDropped.

#### Scenario: An endpoint action with a rowField resolves as a row action

- GIVEN an endpoint action `pay` with `rowField: invoiceId`, and a collection declaring `rowAction: pay` and `rowActions: [{id: close}]`
- WHEN normalised
- THEN the collection's `rowActions` is `[close, pay]` and carries no `rowAction` key
- @e2e exclude Normaliser contract on the manifest structure. Pinned by tests/Unit/Contribution/RowActionResolverTest.php::testSingularRowActionAndObjectEntriesResolve.

#### Scenario: An endpoint action resolves as a row action

- GIVEN an endpoint action `sign` with `rowField: signingRequestId` and `rowActions: [{id: sign}]`
- WHEN normalised
- THEN `rowActions` keeps `sign` with kind `endpoint`
- @e2e exclude Normaliser contract; pinned by PortalManifestNormaliserTest

#### Scenario: An endpoint action without a rowField is not a row action

- GIVEN an endpoint action `pay` with no `rowField`, or with `rowField: "invoice id"`, named by a collection's `rowAction`
- WHEN normalised
- THEN the collection carries no `rowActions` and no `rowAction`, and `pay` stays in the contribution's `actions`
- @e2e exclude The browser-visible consequence is a button that is not rendered, an absence. Pinned by tests/Unit/Contribution/RowActionResolverTest.php::testAnEndpointActionWithoutAWellFormedRowFieldIsNotOffered.

### Requirement: Scoped file attachment on a subject-owned object

`POST /portal/api/collections/{register}/{schema}/{id}/files` (multipart field
`file`) attaches a subject-uploaded file to an existing object. The collection
MUST opt in explicitly with `filesUpload: true` — an absent or false flag is a
403 and no attach is attempted. Ownership MUST be re-verified through the same
scoped read the collection declares (`scopeField` / `scopeClaim` / `via`)
BEFORE the file is accepted; a foreign or absent id is a single 404 with
nothing written, carrying no body that distinguishes the two. The file lands in
the object's OpenRegister folder through OR's shared `FileService` (ADR-022,
never through `IRootFolder` directly); portaliq is the trusted scoper, so OR
RBAC is bypassed only after portaliq's own scope check has passed. `PortalFileWriter`
owns the attach and is the only writer on this path.

#### Scenario: A subject attaches a file to a row they own

- GIVEN a collection declaring `filesUpload: true` and a row the subject owns
- WHEN the subject uploads a file through the portal's upload block
- THEN the file is attached to that object via OR's file service
- AND the upload block reports the attachment and the file appears on the row
- Covered end to end by `tests/e2e/portal-document-download.spec.ts` ("a subject downloads a file on a row they own", anchored with `@e2e`): it uploads through the detail card's upload block on an owned row, waits for the block's confirmation, and finds the file in the row's download list.

#### Scenario: A non-opted-in collection and a foreign id both refuse before any write

- GIVEN a collection WITHOUT `filesUpload`, and separately a foreign/absent id
  on a collection that has it
- WHEN an attach is attempted against either
- THEN the first is 403 and the second is 404
- AND `PortalFileWriter::attachFile()` is never reached in either case
- @e2e exclude Fail-closed ordering, not a UI surface — the assertion is that the writer is NEVER CALLED (`expects($this->never())->method('attachFile')`), which is observable only at the seam. Pinned by ContributionControllerTest::testUploadRequiresTheCollectionToOptIntoFileUploads and ::testUploadForeignOrAbsentObjectIs404BeforeAnyAttach; a browser can see the status code but not that no write was attempted.

### Requirement: An action MUST be able to declare which of its fields are references

A `type: create` or `type: update` action SHALL be able to declare
`crossRefs`: a map from a whitelisted field name to the `register`, `schema`
and `scopeField` the value in that field must resolve inside, with an
optional `required` flag and an optional `scopeClaim`. A declaration that is
malformed, that names a field the action does not whitelist, or that omits
any of the three required keys SHALL remove the ACTION from the manifest
rather than only the declaration.

#### Scenario: A sound declaration survives normalisation
@e2e exclude {a manifest shape, asserted in tests/Unit/Contribution/CrossRefConfigNormaliserTest.php::testASoundDeclarationIsKept}

- **GIVEN** a create action whitelisting `tegenZaakId` and declaring it as a
  reference to `dossiq/case` scoped by `portalSubject`
- **WHEN** the manifest is normalised
- **THEN** the action SHALL keep its declaration with `required` resolved

#### Scenario: A guard that could not be read takes its action with it
@e2e exclude {a manifest shape, asserted in tests/Unit/Contribution/CrossRefConfigNormaliserTest.php::testAMalformedDeclarationDropsTheAction}

- **GIVEN** a create action declaring a reference with no `schema`
- **WHEN** the manifest is normalised
- **THEN** the action SHALL be absent from the manifest

#### Scenario: A guarded action is never anonymous
@e2e exclude {a manifest shape, asserted in tests/Unit/Contribution/CrossRefConfigNormaliserTest.php::testAGuardedActionLosesItsAnonymousFlag}

- **GIVEN** a create action declaring both `crossRefs` and `anonymous: true`
- **WHEN** the manifest is normalised
- **THEN** the action SHALL keep its references and lose `anonymous`

### Requirement: A declared cross reference must resolve inside the subject's own scope

Before a create or an update reaches storage, Portaliq SHALL resolve every
declared reference in the write body through the subject-scoped read. A
reference that does not resolve SHALL refuse the whole write with HTTP 403,
`error: cross_ref_refused` and the field that failed. A declared reference
the client left out SHALL refuse only when it is `required`.

#### Scenario: A citizen names somebody else's case

- **GIVEN** a create action declaring `tegenZaakId` as a reference to the
  citizen's own cases
- **WHEN** the body names a case that is not theirs
- **THEN** the write SHALL be refused and nothing SHALL be stored

#### Scenario: A citizen names their own case

- **GIVEN** that same action
- **WHEN** the body names a case the citizen may already read
- **THEN** the write SHALL proceed
- @e2e exclude {the happy path of the above; asserted in tests/Unit/Service/PortalCrossRefGuardTest.php::testAReferenceInsideTheSubjectsScopePasses}

#### Scenario: A required reference that was left out

- **GIVEN** an action declaring `tegenZaakId` as required
- **WHEN** the body omits it
- **THEN** the write SHALL be refused naming that field
- @e2e exclude {asserted in tests/Unit/Service/PortalCrossRefGuardTest.php::testARequiredReferenceThatIsAbsentRefuses}

### Requirement: An action MUST be able to declare a file field

A `type: create` or `type: update` action SHALL be able to mark a whitelisted
field as a file field with `fieldConfigs.<field>.type: file`, plus optional
`multiple` (boolean), `accept` (extensions such as `.pdf` or MIME types such as
`image/*`) and `maxSizeMb` (1 to 50). The normaliser SHALL keep `type` only when
its value is `file` and the action is a create or update action, SHALL coerce
`multiple` to a strict boolean, SHALL drop every malformed `accept` entry and
keep at most 20, and SHALL clamp `maxSizeMb` into 1 to 50. A file config on a
field outside the whitelist SHALL be dropped with the rest of that config, as
every field config already is.

#### Scenario: A sound file field survives normalisation
@e2e exclude {a manifest shape, asserted in tests/Unit/Contribution/ActionConfigNormaliserFileFieldTest.php::testASoundFileFieldIsKept}

- **GIVEN** a create action whitelisting `attachmentRefs` with `fieldConfigs.attachmentRefs = {type: file, multiple: true, accept: [".PDF", "image/*"], maxSizeMb: 20}`
- **WHEN** the manifest is normalised
- **THEN** the config SHALL keep `type: file`, `multiple: true`, `accept: [".pdf", "image/*"]` and `maxSizeMb: 20`

#### Scenario: A malformed file config fails closed
@e2e exclude {a manifest shape, asserted in tests/Unit/Contribution/ActionConfigNormaliserFileFieldTest.php::testMalformedFileKeysAreDroppedOrClamped}

- **GIVEN** a field config `{type: "file", accept: ["pdf", "<script>", 7], maxSizeMb: 900}` and another `{type: "upload"}`
- **WHEN** the manifest is normalised
- **THEN** the first SHALL keep `type: file` with no `accept` and `maxSizeMb: 50`
- **AND** the second SHALL carry no `type` at all

#### Scenario: A file field on an endpoint action is not a file field
@e2e exclude {a manifest shape, asserted in tests/Unit/Contribution/ActionConfigNormaliserFileFieldTest.php::testAFileTypeOnAnEndpointActionIsDropped}

- **GIVEN** a `type: endpoint` action with a field config `{type: file}`
- **WHEN** the manifest is normalised
- **THEN** that config SHALL carry no `type`

### Requirement: A file field MUST never be written from a request body

On every create path (authenticated and anonymous) and on update, Portaliq
SHALL remove every declared file field from the whitelisted request body before
the write. Only the scoped field upload SHALL write a file field, with a
reference Portaliq produced itself.

#### Scenario: A typed reference is removed before the write
@e2e exclude {the attack is a hand-crafted body the portal form never sends; asserted in tests/Unit/Controller/ContributionControllerFileFieldTest.php::testCreateDropsATypedFileFieldValue and ::testUpdateDropsATypedFileFieldValue}

- **GIVEN** a create action whose `attachmentRefs` is a file field
- **WHEN** the client posts `{assignmentId: "a1", attachmentRefs: ["/admin/files/secret.pdf"]}`
- **THEN** the object SHALL be written with `assignmentId` only

### Requirement: A subject MUST be able to upload into a declared file field of an object they own

`POST /portal/api/collections/{register}/{schema}/{id}/fields/{field}?action=<id>`
(multipart part `file`) SHALL attach one file to the object and write its
reference into the field. The request SHALL name the action; it SHALL be one of
the subject's own create or update actions for this register and schema, and
the field SHALL be a declared file field of it, else 403 before any read.
The action's `minTrust` SHALL be re-checked (403). Ownership SHALL be proven
the way the action writes it: for a create action the stored scope field SHALL
equal the subject reference that create stamps, for an update action the value
SHALL resolve through the action's `scopeClaim`. A foreign or absent object
SHALL be one 404 with nothing attached. For a create action the object SHALL
have been created within the last 30 minutes (403 `upload_window_closed`).
The file SHALL be checked against `accept` (415) and `maxSizeMb` (413, default
20) before it is attached. After the attach, the Nextcloud file id SHALL be
written as a string: appended when the field is `multiple` and the schema
property is an array, else as the only value. A field already holding 20
references SHALL refuse with 409.

#### Scenario: A pupil attaches work to the submission they just created
@e2e exclude {no contribution on the e2e instance declares a `type: file` field (the demo register ships none), so there is no live form to drive this endpoint through; asserted in tests/Unit/Controller/PortalFieldFileControllerTest.php::testUploadAttachesAndAppendsTheReference}

- **GIVEN** a create action `createSubmission` with file field `attachmentRefs` (`multiple: true`) and a submission the subject created a minute ago holding `["4702"]`
- **WHEN** the subject uploads `essay.pdf` naming `action=createSubmission`
- **THEN** the file SHALL be attached to that submission through `PortalFileWriter`
- **AND** `attachmentRefs` SHALL be `["4702", "<new file id>"]`

#### Scenario: Every refusal happens before any attach
@e2e exclude {fail-closed ordering observable only at the seam (the writer is never called); asserted in tests/Unit/Controller/PortalFieldFileControllerTest.php::testForeignObjectIs404BeforeAnyAttach, ::testUndeclaredFieldIs403BeforeAnyRead and ::testCreateWindowClosedRefusesBeforeAnyAttach}

- **GIVEN** a field that is not a declared file field, a foreign object id, and an object the create action made an hour ago
- **WHEN** an upload is attempted against each
- **THEN** the answers SHALL be 403, 404 and 403 `upload_window_closed`
- **AND** `PortalFileWriter::attachFile()` SHALL never be reached

#### Scenario: Type and size are checked before the attach
@e2e exclude {needs crafted file bodies; asserted in tests/Unit/Service/PortalFileFieldPolicyTest.php::testAcceptMatchesExtensionOrMime and ::testSizeAboveTheLimitIsRefused}

- **GIVEN** a file field with `accept: [".pdf"]` and `maxSizeMb: 1`
- **WHEN** the subject uploads `run.exe`, then a 2 MB `essay.pdf`
- **THEN** the answers SHALL be 415 and 413, with nothing attached

### Requirement: The generic portal form MUST render a file field as a file picker

`SchemaForm` SHALL render a declared file field as a labelled file input
(honouring `multiple` and `accept`), SHALL leave it out of the create body,
SHALL refuse a picked file above `maxSizeMb` before anything is saved, and after
a successful create SHALL upload the picked files one at a time to the field
upload endpoint. When a file does not attach, the form SHALL keep the created
record and SHALL name the files that did not attach.

#### Scenario: The form renders a picker, not a text box

- **GIVEN** an action whose `attachmentRefs` is a file field with `multiple: true` and `accept: [".pdf"]`
- **WHEN** the form renders
- **THEN** `attachmentRefs` SHALL be an `<input type="file" multiple accept=".pdf">` with its label

#### Scenario: Create first, then upload each file

- **GIVEN** two picked files and a create that succeeds
- **WHEN** the second upload fails
- **THEN** the create body SHALL not contain the file field
- **AND** both uploads SHALL target the created object's id
- **AND** the form SHALL name the second file as not attached

### Requirement: A direct scope field MUST match a single value or strict list membership

Wherever portaliq checks a row's own `scopeField` against the subject's scoping
value on a direct (non-`via`) path, the check SHALL be one shared rule: the
list read, the single-object read, the portalAccount lookup behind
`scopeClaim`, and the ownership re-read of the verified update. A stored single
value SHALL match when it is a string or an integer equal to the scoping value.
A stored list SHALL match when at least one element is a string or an integer
equal to the scoping value. The rule SHALL NOT match, and the row SHALL be
dropped as not the subject's, when the scoping value is empty, the stored value
is absent or null, the list is empty, the value is an associative array, or the
value is any other shape. Matching SHALL be strict: no loose comparison, no
substring, no nested list. The tenant check SHALL still apply after a match.

#### Scenario: A list that contains the subject's ref is returned
@e2e exclude {backend scope rule with no UI flow of its own; asserted in tests/Unit/Service/PortalObjectReaderTest.php::testListScopeFieldContainingTheRefIsReturned}

- **GIVEN** a direct collection with `scopeField: "learnerRefs"` AND a row with `learnerRefs: ["other", "learner-1"]`
- **WHEN** the subject whose scoping value is `learner-1` reads the collection
- **THEN** the row SHALL be returned

#### Scenario: A list without the subject's ref is dropped
@e2e exclude {isolation invariant with no UI surface; asserted in tests/Unit/Service/PortalObjectReaderTest.php::testListScopeFieldWithoutTheRefIsDropped}

- **GIVEN** a row with `learnerRefs: ["other", "someone-else"]`
- **WHEN** the subject whose scoping value is `learner-1` reads the collection
- **THEN** the row SHALL NOT be returned

#### Scenario: An empty list is dropped
@e2e exclude {fail-closed invariant with no UI surface; asserted in tests/Unit/Service/PortalObjectReaderTest.php::testEmptyListScopeFieldIsDropped}

- **GIVEN** a row with `learnerRefs: []`
- **WHEN** any subject reads the collection
- **THEN** the row SHALL NOT be returned

#### Scenario: A single value still matches as before
@e2e exclude {unchanged single-value contract; asserted in tests/Unit/Service/PortalObjectReaderTest.php::testSingleValueScopeFieldStillMatches}

- **GIVEN** a direct collection with `scopeField: "subjectRef"` AND rows with `subjectRef: "s1"` and `subjectRef: "s2"`
- **WHEN** subject `s1` reads the collection
- **THEN** only the `s1` row SHALL be returned

#### Scenario: Any other shape fails closed
@e2e exclude {fail-closed invariant with no UI surface; asserted in tests/Unit/Service/PortalObjectReaderTest.php::testOtherScopeShapesFailClosed}

- **GIVEN** rows whose scope field is an associative array containing the ref as a value, a nested list containing the ref, null, or absent
- **WHEN** the subject reads the collection, OR a subject with an empty scoping value reads it
- **THEN** no row SHALL be returned

### Requirement: A write MUST keep a verified list and stamp a list for an array scope field

On the verified update, when the row's stored scope value is a list that the
shared rule matched, the writer SHALL re-stamp the scope field with that stored
list after the merge, so a patch can neither drop the other members nor add
any; a client value for the scope field SHALL never win. On a single stored
value the writer SHALL re-stamp the subject's scoping value exactly as before.
On create, the writer SHALL stamp `[subjectRef]` when the target schema
declares the scope field as `type: array`, and the single `subjectRef`
otherwise, including when the schema cannot be read. Every path that writes
through the verified update (the contribution update, mark-read, status
transitions and the scoped file upload) SHALL inherit this rule.

#### Scenario: An update on a list that contains the ref keeps the list
@e2e exclude {backend write contract with no UI flow of its own; asserted in tests/Unit/Service/PortalObjectWriterTest.php::testUpdateOnAListScopeFieldContainingTheRefKeepsTheList}

- **GIVEN** a row with `learnerRefs: ["learner-1", "learner-2"]`
- **WHEN** subject `learner-1` patches a whitelisted field, and the body also carries `learnerRefs: ["intruder"]`
- **THEN** the save SHALL happen with `learnerRefs: ["learner-1", "learner-2"]`

#### Scenario: An update on a list without the ref is refused before any write
@e2e exclude {write-IDOR invariant with no UI surface; asserted in tests/Unit/Service/PortalObjectWriterTest.php::testUpdateRefusesAListScopeFieldWithoutTheRef}

- **GIVEN** a row with `learnerRefs: ["learner-2"]` or `learnerRefs: []`
- **WHEN** subject `learner-1` patches it
- **THEN** the result SHALL be "not found" AND the OpenRegister save SHALL NOT be called

#### Scenario: A create on an array scope field stamps a one-element list
@e2e exclude {backend write contract with no UI flow of its own; asserted in tests/Unit/Service/PortalObjectWriterTest.php::testCreateStampsAOneElementListForAnArrayScopeField}

- **GIVEN** a create action with `scopeField: "learnerRefs"` on a schema that declares `learnerRefs` as `type: array`
- **WHEN** subject `learner-1` creates an object, and the body also carries `learnerRefs: ["intruder"]`
- **THEN** the object SHALL be saved with `learnerRefs: ["learner-1"]`

#### Scenario: A create on any other scope field stamps the single value
@e2e exclude {unchanged single-value contract; asserted in tests/Unit/Service/PortalObjectWriterTest.php::testCreateStampsTheSingleValueWhenTheSchemaIsNotAnArray}

- **GIVEN** a create action whose schema declares the scope field as `type: string`, or whose schema cannot be read
- **WHEN** subject `s1` creates an object
- **THEN** the object SHALL be saved with the scope field set to `s1`

### Requirement: A collection MUST be able to declare a timed task driven by five endpoint actions

A collection with `kind: timedTask` SHALL carry a `timedTask` block naming the
ids of five actions in the same contribution: `available`, `start`, `answer`,
`submit` and `result`. Each named action SHALL be an endpoint action (an
instance-local `endpoint`). When any of the five is missing, names an action
that does not exist in the contribution after trust filtering, or names an
action without an endpoint, the normaliser SHALL remove the `timedTask` block
and the `kind`, so the collection renders as an ordinary list.

#### Scenario: A sound timed task survives normalisation
@e2e exclude {a manifest shape; asserted in tests/Unit/Contribution/TimedTaskConfigNormaliserTest.php::testASoundTimedTaskIsKept}

- **GIVEN** a collection `studentTests` with `kind: timedTask` and a block naming five endpoint actions of the same contribution
- **WHEN** the manifest is normalised
- **THEN** the collection SHALL keep `kind: timedTask` and the five action ids

#### Scenario: A block naming a missing or non-endpoint action is dropped
@e2e exclude {a manifest shape; asserted in tests/Unit/Contribution/TimedTaskConfigNormaliserTest.php::testABrokenTimedTaskFallsBackToAList}

- **GIVEN** a `timedTask` block whose `submit` names a trust-dropped action, and another whose `answer` names a `type: create` action without an endpoint
- **WHEN** the manifest is normalised
- **THEN** neither collection SHALL carry `kind` or `timedTask`

### Requirement: An endpoint action MUST be able to receive the subject's scope from the server

An endpoint action SHALL be able to declare `subjectField` (a field name
matching `^[a-zA-Z][a-zA-Z0-9_]*$`). When it does, the forward SHALL resolve the
action's scope value the way reads do (its `scopeClaim` from the subject's own
portal account, else the subject reference) and SHALL set that value in the
forwarded JSON body under `subjectField`, over any value the client sent, with
the body built from the action's `fields` whitelist (none declared means an
empty whitelist). When the value does not resolve, the forward SHALL answer 403
and SHALL NOT call the endpoint. A malformed `subjectField` SHALL remove the
action from the manifest.

#### Scenario: The learner reference comes from the server, not the browser
@e2e exclude {the attack is a hand-crafted body; asserted in tests/Unit/Controller/ContributionControllerSubjectFieldTest.php::testTheResolvedScopeOverridesAClientValue}

- **GIVEN** an endpoint action with `subjectField: learnerRef` and `scopeClaim: learnerRef`
- **WHEN** a pupil forwards it with `learnerRef: "someone-else"` in the body
- **THEN** the domain app SHALL receive the learnerRef resolved from the pupil's own account

#### Scenario: An unresolvable scope never reaches the domain app
@e2e exclude {an absence of an outbound call; asserted in tests/Unit/Controller/ContributionControllerSubjectFieldTest.php::testAnUnresolvableScopeIs403WithoutForwarding}

- **GIVEN** that action and a subject whose account has no `learnerRef` claim
- **WHEN** the subject forwards it
- **THEN** the answer SHALL be 403 and no request SHALL be made

### Requirement: The portal MUST let a subject take a timed task

For a `timedTask` collection the portal SHALL list the tasks `available`
returns and the subject's attempts, SHALL start an attempt through `start`
(asking for an access code when a task says it needs one), SHALL show one
question at a time with its renderer (choice, inline choice, text entry,
extended text, order, match, and a text answer for any other type), SHALL save
each answer through `answer` when it changes and when the subject navigates,
SHALL show which answers are not yet saved, SHALL count down to the attempt's
`deadlineAt` corrected by `serverNow`, SHALL submit through `submit` when the
subject confirms or the countdown reaches zero, and SHALL show the `result`
response read-only, or that the result is not released yet.

#### Scenario: A timed attempt from start to submit
@e2e exclude {learniq does not ship the endpoints yet, so no live contribution declares a timed task; the flow is driven against a fake api in tests/timed-task.spec.mjs::runs an attempt from start to submit}

- **GIVEN** a task with a 20 minute deadline and three questions
- **WHEN** the pupil starts it, answers two questions and submits
- **THEN** each answer SHALL be sent once per change with the attempt id and item id
- **AND** submit SHALL flush any unsaved answer before it is sent

#### Scenario: The countdown follows the server's deadline
@e2e exclude {a clock computation; asserted in tests/timed-task.spec.mjs::counts down from the server deadline, not the client clock}

- **GIVEN** a server that says it is 09:00:00 with a deadline of 09:37:30, and a client clock five minutes ahead
- **WHEN** the countdown is computed
- **THEN** it SHALL read 37:30

#### Scenario: Every item type renders its own control
@e2e exclude {rendered with react-dom/server in tests/timed-task.spec.mjs::renders a control per item type}

- **GIVEN** one item of each supported type and one hotspot item
- **WHEN** the question screen renders each
- **THEN** choice SHALL be radio buttons, inline choice a select, text entry an input, extended text a textarea, order a list with move buttons, match a select per source, and hotspot a text answer

### Requirement: A row-scoped forward MUST prove the row before it forwards

The portal SHALL serve `POST /portal/api/collections/{register}/{schema}/{id}/actions/{actionId}`
(optional `?collection=` to pick one of several collections on one schema). It
SHALL answer 401 without a subject. It SHALL answer 403, with no read and no
forward, when the collection is not in the subject's own aggregate, when its
normalised `rowActions` does not name `actionId`, when `actionId` is not an
endpoint row action of the same contribution, when the collection's or the
action's `minTrust` is not met, or when the endpoint is not an instance-local
path with an allowed method. It SHALL then read the row with the collection's
own scope (`scopeField`, `scopeClaim`, `via`) and answer a single 404, with no
forward, when the row is not the subject's or does not exist. The forwarded
body SHALL be built from the action's `fields` whitelist only (none declared
means an empty body), SHALL carry the proven row's id under the action's
`rowField` over any client value, and SHALL carry the resolved scope under a
declared `subjectField` (403 with no forward when it does not resolve). The
portal SHALL record one audit entry with verb `forward`, SHALL relay the domain
app's status and JSON body, and SHALL answer 502 on a transport failure.

#### Scenario: The row id reaching the domain app is the row the subject owns

- GIVEN the parent collection `salesInvoices` scoped by `customerId` on the claim `customerMasterId`, and the endpoint row action `pay` with `rowField: invoiceId`
- WHEN a guardian posts to the row-scoped forward for their own invoice with body `{invoiceId: "someone-elses", amount: 1}`
- THEN shillinq receives exactly `{invoiceId: "<the proven row id>"}` and the portal relays shillinq's `{checkoutUrl}`
- @e2e exclude The attack is a hand-crafted body; the portal UI sends no body at all. Pinned by tests/Unit/Controller/PortalRowActionControllerTest.php::testTheProvenRowIdIsStampedAndTheClientBodyIsIgnored.

#### Scenario: A row the subject does not own is never forwarded

- GIVEN the same collection and action
- WHEN a guardian posts to the row-scoped forward for an invoice id their scope does not read
- THEN the answer is 404 and no request reaches shillinq
- @e2e exclude An absence of an outbound call for another person's row, which needs a second subject's data to exist; pinned by tests/Unit/Controller/PortalRowActionControllerTest.php::testARowOutsideTheScopeIs404WithoutForwarding.

#### Scenario: An action the collection does not offer on rows is refused

- GIVEN a collection whose `rowActions` does not name `pay`, or a subject below the action's `minTrust`
- WHEN the subject posts to the row-scoped forward for `pay`
- THEN the answer is 403 and no row is read
- @e2e exclude An API-level refusal the UI never triggers; pinned by tests/Unit/Controller/PortalRowActionControllerTest.php::testAnActionTheCollectionDoesNotOfferIs403 and ::testTrustBelowTheActionIs403.

### Requirement: An endpoint row action MUST be offered only on the rows its rowWhen names

An endpoint row action MAY declare `rowWhen`: `{field, in}` with `field` a
field name and `in` a non-empty list of scalar values. A malformed `rowWhen`
SHALL keep the action from resolving as a row action. The portal SHALL show
the row button only on a row whose `field` holds one of the listed values, and
the row-scoped forward SHALL answer 409 `not_offered`, with no forward, for a
row that does not match, read after the scope check.

#### Scenario: A paid contribution offers no pay button and cannot be paid again

- GIVEN `pay` with `rowWhen: {field: state, in: [issued, partially-paid, overdue]}`
- WHEN the guardian's list holds one `issued` and one `paid` contribution, and the guardian posts to the row-scoped forward for the paid one
- THEN only the issued row shows the button, and the forward answers 409 with no request to shillinq
- @e2e exclude covered by PortalRowActionControllerTest::testARowOutsideRowWhenIs409WithoutForwarding (phpunit) and tests/row-action-offers-redirects-and-links.spec.mjs 'a row action is offered on every row without conditions, else only where they hold' (node)

### Requirement: A collection MUST be able to name a notice field

A collection MAY declare `noticeField`, a field name. A malformed value SHALL
be dropped. When the selected row carries non-empty text in that field, the
portal SHALL show it as a notice above the detail fields and in the confirm
step of a row action; a row without it SHALL show no notice.

#### Scenario: A voluntary contribution says so before the guardian pays

- GIVEN the parent `salesInvoices` collection with `noticeField: invoiceNote`, and a voluntary contribution whose `invoiceNote` reads "This contribution is voluntary. Your child takes part whether you pay or not."
- WHEN the guardian opens it, and when the guardian presses its pay button
- THEN the sentence is shown as a notice in the detail card and in the confirm step
- AND a contribution that is not voluntary shows no notice

### Requirement: The portal MUST let a guardian pay a school contribution from its row

For an endpoint row action, the portal SHALL ask the subject to confirm first,
showing the action's label and the row's notice. On confirm it SHALL post to
the row-scoped forward with no body. When the answer is 2xx and carries a
`redirectUrl` or `checkoutUrl` that is an absolute `https:` URL, the portal
SHALL send the browser there; any other URL SHALL NOT be followed and the
portal SHALL say the next page could not be opened. A 2xx without a URL SHALL
show that it worked and reload the collection. A 503 or 502 SHALL say the step
is not available now; a 403, 404 or 409 SHALL say it can no longer be done for
this item. Portaliq SHALL NOT read, compute or send an amount.

#### Scenario: A guardian goes to the checkout for a contribution

- GIVEN a guardian with audience `parent`, an issued school contribution, and shillinq answering `{checkoutUrl: "https://pay.example.nl/checkout/abc"}`
- WHEN the guardian presses the row's pay button and confirms
- THEN the browser goes to `https://pay.example.nl/checkout/abc`

#### Scenario: A checkout URL that is not https is not followed

- GIVEN a 2xx answer carrying `checkoutUrl: "javascript:alert(1)"` or `"http://pay.example.nl"`
- WHEN the portal handles the answer
- THEN the browser stays on the portal and the guardian reads that the next page could not be opened
- @e2e exclude A hostile answer no real receiver sends; asserted by tests/row-action.spec.mjs::redirectTarget refuses anything but https.

#### Scenario: Online payment is switched off at the school

- GIVEN shillinq answers 503 `{status: "deferred"}` because no payment provider is bound
- WHEN the guardian confirms
- THEN the guardian reads that the step is not available now and stays on the list
- @e2e exclude A provider state the test instance cannot switch; asserted by tests/row-action.spec.mjs::outcome maps each status to one message.

### Requirement: A cell holding a list shows one value per line

When a collection cell's value is a list of plain values (strings or numbers), the portal table and the site table MUST show each value on its own line, never joined with a comma. Values that are not lists MUST render as before.

#### Scenario: Report card grades read one per line
- GIVEN a report card row whose `gradeLines` is `["Rekenen: 7,9", "Taal: 8,3"]`
- WHEN a guardian opens "My child's report cards"
- THEN "Rekenen: 7,9" and "Taal: 8,3" appear on separate lines
- @e2e exclude covered by tests/array-cells.spec.mjs 'the site table renders one line per value of a list cell' (node)

### Requirement: An attached action MUST be able to name one collection and its own app (REQ-ATO-001)

An endpoint action whose `attachTo` carries a `collection` SHALL be listed in
`attachedActions` only on that collection of `attachTo.app` (and schema). A
`collection` that is not a plain name SHALL attach nothing. `attachTo.app` MAY
be the declaring app itself. A forward that names `actionApp` SHALL be
authorised as an attached action, whatever app it names, so an action attached
to its own app's collection forwards without being one of that collection's
`rowActions`.

#### Scenario: pipelinq's reply lands on the questions only
- **GIVEN** pipelinq offers `replyToQuestion` with `attachTo: { app: "pipelinq", schema: "ticket", collection: "myQuestions" }` and has collections `ownRequests` and `myQuestions` on `ticket`
- **WHEN** the aggregate is resolved
- **THEN** `myQuestions` lists `replyToQuestion` and `ownRequests` does not
- test: PHPUnit `tests/Unit/Contribution/AttachedActionResolverTest.php` ("attach to collection narrows to that collection")
- @e2e exclude covered by tests/Unit/Contribution/AttachedActionResolverTest.php ("attach to collection narrows to that collection") (phpunit, named by this scenario)

#### Scenario: The reply is forwarded with the proven question
- **GIVEN** the resident's question is waiting for them
- **WHEN** they send "Dank u, nog een vraag." on it
- **THEN** pipelinq receives `{ ticket: <question id>, message: "Dank u, nog een vraag." }`, never a ticket id from the browser
- test: PHPUnit `tests/Unit/Controller/PortalRowActionControllerTest.php` ("an action attached to its own collection forwards")
- @e2e exclude covered by tests/Unit/Controller/PortalRowActionControllerTest.php ("an action attached to its own collection forwards") (phpunit, named by this scenario)

#### Scenario: A forged listing on another collection
- **GIVEN** a request names `replyToQuestion` on `ownRequests`
- **WHEN** the forward looks the action up
- **THEN** nothing is found and the answer is 403
- test: PHPUnit `tests/Unit/Contribution/AttachedActionResolverTest.php` ("the forward lookup honours the collection")
- @e2e exclude covered by tests/Unit/Contribution/AttachedActionResolverTest.php ("the forward lookup honours the collection") (phpunit, named by this scenario)
- @e2e exclude covered by PortalRowActionControllerTest::testAnUnlistedAttachedActionIsForbidden (phpunit)

### Requirement: An attached action MUST carry its rowWhen to the renderer (REQ-ATO-002)

The listing of an attached action SHALL carry its `rowWhen`. A renderer SHALL
leave the action off a record whose field does not hold one of the listed
values. The forward SHALL refuse such a record with 409 and forward nothing.

#### Scenario: The reply shows while the question waits for the resident
- **GIVEN** `replyToQuestion` has `rowWhen: { field: "status", in: ["awaiting_customer"] }`
- **WHEN** the resident opens a question with status `awaiting_customer`, and then one with status `converted`
- **THEN** the first shows "Reageren op het antwoord" and the second does not
- test: `tests/attached-actions.spec.mjs` ("an attached action shows only on the rows its rowWhen names")

#### Scenario: A reply on a converted question
- **GIVEN** a question with status `converted`
- **WHEN** a client forwards `replyToQuestion` on it anyway
- **THEN** the answer is 409 and nothing is forwarded
- test: PHPUnit `tests/Unit/Controller/PortalRowActionControllerTest.php` ("an attached action outside its rowWhen is 409")
- @e2e exclude covered by tests/Unit/Controller/PortalRowActionControllerTest.php ("an attached action outside its rowWhen is 409") (phpunit, named by this scenario)

### Requirement: A claim-scoped create stamps the claim

When a `create` action declares `scopeClaim`, the writer MUST stamp the action's `scopeField` with the claim value resolved server side from the subject's own `portalAccount`, over any client value, exactly as the read path resolves it. When the claim is absent the create MUST be refused with 403 and nothing written. Without `scopeClaim` the stamp MUST remain the subject's `subjectRef`.

#### Scenario: A guardian's absence report carries the guardian's learniq reference

- GIVEN a guardian whose portal account carries `claims.learniq.guardianRef`
- AND learniq's action `createExcuseRequest` with `scopeField: submittedByRef` and `scopeClaim: guardianRef`
- WHEN the guardian reports their child absent
- THEN the stored report's `submittedByRef` is the guardian's learniq reference
- @e2e exclude covered by ActionScopeResolverTest::testTheReportCarriesTheGuardiansLearniqReference (phpunit); the browser flow stays in learniq `tests/e2e/po-parent-flows.spec.ts`

#### Scenario: No claim, no write

- GIVEN a subject whose portal account lacks the declared claim
- WHEN they submit the create action
- THEN the answer is 403 and nothing is written
- @e2e exclude covered by ContributionControllerTest::testAClaimScopedCreateWithoutTheClaimIsRefused (phpunit)

### Requirement: A collection MAY group its rows by a declared field

A contribution collection MAY declare `groupByField`, the row field whose value groups the rows. The normaliser MUST keep it only when it is a non-empty string naming one of the collection's projected `fields`, or any field when the collection projects none, and MUST drop it otherwise. When a collection keeps `groupByField` and its rows carry two or more distinct values, the portal MUST show one table per value, each under its own heading. The heading MUST be the name of the row with that id in the contribution's `guardianAudience.children` collection when there is one, else the value itself; rows without a value MUST come last under a heading reading "Other". With fewer than two groups the portal MUST show one table, as without the key.

#### Scenario: A guardian with two children sees one table per child
- GIVEN learniq's `parentGrades` declares `groupByField: 'learnerRef'` and `guardianAudience.children: 'parentChildren'`
- AND a guardian has grades for two children
- WHEN the guardian opens their child's grades
- THEN they see one table per child, each headed by the child's name

#### Scenario: One child shows one table
- GIVEN the same collection and a guardian with one child
- WHEN they open the grades
- THEN they see one table without a child heading

#### Scenario: A group field the rows do not carry is dropped
- GIVEN a collection projecting `fields: ['value']` that declares `groupByField: 'learnerRef'`
- WHEN the manifest is normalised
- THEN `groupByField` is dropped
- @e2e exclude covered by PortalManifestNormaliserTest::testAGroupByFieldIsKeptOnlyWhenItNamesAProjectedField (phpunit)

### Requirement: A page MAY be the record page of a collection

A contribution page MAY declare `record` with a `collection` id and optional `titleFields`. The normaliser MUST keep `record` only when its collection resolves in the same contribution, and MUST keep `titleFields` only as a list of non-empty strings. The portal MUST open such a page on the rows of that collection. Choosing a row MUST open the record: a heading with the record's title fields, a way back to the list when there is more than one row, and the page's other blocks. With exactly one row the portal MUST open that record directly. A record link to a row outside the subject's own rows MUST open nothing of it and say so.

#### Scenario: A guardian opens one child
- GIVEN learniq's "Mijn kinderen" page declares `record: {collection: 'parentChildren'}`
- AND a guardian with two children opens it
- WHEN she picks Vera
- THEN she sees a heading "Vera Hulstkamp", a button back to her children, and Vera's blocks

#### Scenario: A record page whose collection is unknown keeps its blocks but loses `record`

- GIVEN a page declaring `record: {collection: 'unknown'}`
- WHEN the manifest is normalised
- THEN the page has no `record` key

### Requirement: A block on a record page MAY narrow its rows to the open record

A `collection`, `kpi` or `calendar` block (per calendar source) MAY declare `recordField` and `recordKey` (default `id`). On an open record the portal MUST show only the rows whose `recordField` value equals the record's `recordKey` value, or, when the row holds a list there, contains it. A block or source MAY also declare `recordGroupsField`: a row that names groups there MUST show only for the open record's groups (the rows of the contribution's `guardianAudience.groups` collection that link to the record), or, without an open record, for the groups of every row of that collection; a row that names no group shows for everyone. The narrowing MUST only ever subset the rows the server already scoped to the subject.

#### Scenario: A school trip for another group stays off Vera's page
- GIVEN school events for the whole school, for Vera's group and for another group, and a source with `recordGroupsField: 'cohortIds'`
- WHEN Vera's record is open
- THEN the school-wide event and her group's event show, the other group's does not
- @e2e exclude covered by tests/record-page.spec.mjs "group-bound rows show for the record's groups, school-wide rows for everyone" (node)

#### Scenario: Only Vera's report cards show on Vera's page
- GIVEN `parentReportCards` rows for two children and a block with `recordField: 'learnerRef'`
- WHEN Vera's record is open
- THEN only the rows whose `learnerRef` is Vera's id show

### Requirement: A kpi block MUST show figure cards from one row

A `kpi` block names a collection and `cards`, each with a `field`, a `label`, and optional `unit`, `details` (a list of `{field, label}`) and `highlight`. The normaliser MUST drop a card without a field or label and the block when no card survives. `pick: {field, direction}` chooses the row with the highest (`desc`) or lowest (`asc`) value of that field; without `pick` the first row counts. Without a row the portal MUST say there are no figures yet. An optional `caption: {field, label}` MUST show under the heading which value the cards read (for example the school year). A highlighted card MUST be marked in text, not by colour alone.

#### Scenario: A guardian reads her child's absence figures
- GIVEN an attendance summary row with 5 absent days, 3 with permission and 2 without, and 4 late arrivals of 35 minutes
- WHEN the kpi block renders
- THEN she reads "5 days" with "3 with permission, 2 without permission", "4 times" with "35 minutes", and the unexcused card is marked as needing attention

### Requirement: A calendar block MUST show dated rows as a list and a month

A `calendar` block names `sources`, each with a `collection`, a `startField`, a `titleField` or a fixed `title` (a row without a title value takes the fixed one), an optional `endField`, an optional `kind` label, an optional `only: {field, in}` that keeps only the rows whose field holds one of the listed values, and an optional `expand: {field, startField, endField, titleField}` that turns each element of a list field into its own item. The normaliser MUST drop a source whose collection does not resolve, and the block when no source survives. The portal MUST show the items from today onward as a list grouped by month, and a month view with previous and next buttons, both reachable by keyboard and readable on a phone.

#### Scenario: Holidays, school events and conference times share one calendar
- GIVEN school events, a report period holding holidays, and a booked conference time
- WHEN the guardian opens the calendar
- THEN she sees each as one item with its date and its kind, in date order

### Requirement: A news block MUST show the subject's latest news

A `news` block MAY declare `limit` (1 to 20, default 3). The portal MUST show that many of the newest items of the subject's news feed. On an open record it MUST show only items whose target names the record's school (the contribution's `guardianAudience.schoolField`), one of its groups (`guardianAudience.groups`) or the record itself.

#### Scenario: Vera's page shows the news for her school and group
- GIVEN a feed with an item for Vera's school, one for her group and one for another group
- WHEN Vera's record is open
- THEN the news block shows the first two
- @e2e exclude covered by tests/record-page.spec.mjs 'the news block shows the news for this child only' (node)

### Requirement: A collection block MAY label its rows from a second collection

A `collection` block MAY declare `lookups`, each with `as`, a `collection` of the same contribution, a `matchField`, a `valueField`, and optional `recordField`, `values` (a map from value to label) and `fallback`. The normaliser MUST drop a lookup that misses a name or whose collection does not resolve. The portal MUST write under `as`, on each row, the `valueField` of the first row of the lookup collection whose `matchField` holds the row's id (narrowed to the open record through `recordField`), labelled through `values`, else `fallback`.

#### Scenario: Homework shows whether the child handed it in
- GIVEN three assignments of Vera's group and her submissions for two of them
- WHEN her homework table renders with a lookup `as: 'status'` over her submissions
- THEN the rows read "Ingeleverd", "Open" and "Te laat ingeleverd"

### Requirement: The site MUST ask the portal API in the site's language

The site MUST send its own language as `Accept-Language` on every read of the portal API, so a contributing app that answers in the reader's language (learniq's parent sections) answers a Dutch site in Dutch, whatever language the visitor's browser prefers.

#### Scenario: A guardian on an English browser reads learniq's sections in Dutch
- GIVEN the Wilgenboom site is Dutch and the guardian's browser prefers English
- WHEN the site reads her contributions
- THEN the request carries `Accept-Language: nl` and learniq's sections read "Mijn kinderen"

### Requirement: The portal API MUST ask contributing apps in the portal's language

When portaliq asks an app for its contribution, the app MUST see the portal's language, without a change to `getContribution(array $subject)`. Of the portal's declared `locales`, the one the request asks for (`Accept-Language`, which the site sets to its own language) MUST be used; otherwise the portal's first locale. The portal is the one the site names (`X-Portaliq-Portal`), else the one for the host, else the subject's organisation's. Portaliq MUST set Nextcloud's `forceLanguage` request parameter to that language for the duration of the provider call only and MUST put it back afterwards, also when the provider throws. An instance-wide `force_language` and a `forceLanguage` the request carries itself MUST win. Without a portal or locales, Nextcloud MUST choose as before.

#### Scenario: A Dutch portal asked from an English browser
- GIVEN the Wilgenboom portal declares `locales: ['nl']`
- AND a request for its contributions carries `Accept-Language: en-US`
- WHEN learniq's provider translates its section labels
- THEN it translates them to Dutch, and after the call the request no longer forces a language
- @e2e exclude pinned by `ContributionLanguageTest::testTheRegistryAsksEachProviderInThePortalsLanguage`; the mechanism was checked against Nextcloud 34's own L10N factory (forced `nl` translates core "Settings" as "Instellingen", and the next lookup is English again)

### Requirement: A column may show a Nextcloud user by name

A collection column MAY declare `"render": "user"`, meaning its value is a Nextcloud user id or a list of user ids. Portaliq MUST replace each such value with that user's display name on the server, in the collection list and in the single-object read, before the row is answered. A value that names no user on the instance, or that is not a user id, MUST be answered as `''`. The user id MUST NOT appear in the answer.

#### Scenario: A parent reads the teacher's name
- GIVEN learniq declares the column `{ "field": "handledBy", "render": "user" }` on a guardian's absence reports
- AND a report's `handledBy` is the user id `po-leerkracht-09`, whose display name is "Meester Jansen"
- WHEN the guardian opens the absence reports
- THEN the column reads "Meester Jansen" and the answer holds no `po-leerkracht-09`
- @e2e exclude pinned by `ContributionControllerUserNamesTest` (list and object answers); a browser sees only the name, which any text column also shows

#### Scenario: A value that names no user
- GIVEN a `render: "user"` value that names no user on the instance
- WHEN the row is answered
- THEN the value is `''`

### Requirement: A column and a form field may declare how their values read

A contribution collection column MAY declare `valueLabels`, and so MAY an action's field config: a map from a raw value to the label a resident reads. The normaliser MUST keep only string labels that are not blank, on string or integer keys. It MUST drop a value longer than 100 characters, a label longer than 200, and every entry after the hundredth. It MUST drop the key when nothing usable is left. The site MUST show a column's label for a value in its table cell and on the detail card, and MUST show the value as before when it has no label. When portaliq offers a field's schema `enum` or `oneOf` as a select, a declared label MUST win over the generated label and the `oneOf` title. The option MUST still submit the raw value. A label MUST NOT add a value the schema does not offer.

#### Scenario: A guardian reads the status of an absence report in Dutch
- GIVEN learniq's `parentExcuseRequests` column `lifecycle` declares `valueLabels: {"approved": "Goedgekeurd", "submitted": "Ingediend"}`
- AND a report with `lifecycle: approved`
- WHEN the guardian opens "Afwezigheidsmeldingen van mijn kind" on the site
- THEN the status cell reads "Goedgekeurd"
- AND a status without a label reads as the stored value

#### Scenario: The absence form offers its kinds in Dutch and submits the raw value
- GIVEN the action `createExcuseRequest` field config `reasonKind` declares `valueLabels: {"illness": "Ziekte"}`
- AND the schema property `reasonKind` has `enum: ["illness", "medical-appointment"]`
- WHEN the manifest is normalised
- THEN the select offers `{value: "illness", label: "Ziekte"}` and `{value: "medical-appointment", label: "Medical appointment"}`
- @e2e exclude covered by tests/Unit/Contribution/ValueLabelsNormaliserTest.php::testAFieldsValueLabelsLabelItsEnumOptions (phpunit)

#### Scenario: A malformed map is dropped
- GIVEN a column declaring `valueLabels: "approved"`, or a map whose labels are not strings
- WHEN the manifest is normalised
- THEN the column keeps its field, label and render, without `valueLabels`
- @e2e exclude pinned by `ValueLabelsNormaliserTest::testAColumnKeepsItsValueLabels` and `::testTheMapIsFailClosed`

### Requirement: A create writes through the action it names

A create MUST be matched to the subject's `create` action by the id the client sends as `actionId`, among the actions declared for the requested register and schema. An id that matches none of them MUST be refused with 403 and nothing written. When no id is sent, a single matching action MUST be used as before, and two or more MUST be refused with 400 `action_required` and nothing written. The portal frontend MUST send the id of the action whose form was filled in.

#### Scenario: A complaint is filed as a complaint

- GIVEN two create actions on one schema, a request form and a complaint form with different `defaults`
- WHEN a resident submits the complaint form
- THEN the object is written with the complaint form's defaults and whitelist
- @e2e exclude the THEN is which action's defaults and whitelist the stored object carries, which no portal page shows; PHPUnit `ContributionControllerTest::testCreateWritesThroughTheActionItNames`

#### Scenario: An unknown action id is refused

- GIVEN a create naming an id the subject has no create action for on that register and schema
- WHEN it is submitted
- THEN the answer is 403 and nothing is written
- @e2e exclude covered by ContributionControllerTest::testCreateNamingAnUnknownActionIsRefused (phpunit)

#### Scenario: Two actions and no id is refused, not guessed

- GIVEN two create actions on one schema
- WHEN a create arrives without an action id
- THEN the answer is 400 `action_required` and nothing is written
- @e2e exclude covered by ContributionControllerTest::testCreateWithoutAnIdBetweenTwoActionsIsRefusedNotGuessed (phpunit)

#### Scenario: One action and no id keeps working

- GIVEN exactly one create action on a schema
- WHEN a create arrives without an action id
- THEN it is written through that action
- @e2e exclude covered by ContributionControllerTest::testCreateWithoutAnIdAndOneActionStillWorks (phpunit)

### Requirement: An anonymous create writes through the form it names

An anonymous create (no portal session) MUST be matched the same way, among the `anonymous: true` create actions for the requested register and schema only. Every active landing-page form is its own anonymous create action on `landingPageSubmission` (`submit-{formId}`), so the site's landing-page form MUST send its action id. An id that names no anonymous create action on the target MUST be refused with 403, also when it names a signed-in action, and two or more anonymous actions without an id MUST be refused with 400 `action_required`. Nothing is written in either case.

#### Scenario: A second form's answers are filed under the second form

- GIVEN two active landing-page forms
- WHEN a visitor submits the second one
- THEN the submission is written with the second form's whitelist and `formId`
- @e2e exclude the THEN is the stored submission's whitelist and `formId`, which no portal page shows; PHPUnit `ContributionControllerTest::testAnonymousCreateWritesThroughTheFormItNames`

#### Scenario: An unknown or unnamed form is refused

- GIVEN two active landing-page forms
- WHEN an anonymous create names neither, or names none
- THEN the answer is 403, or 400 `action_required`, and nothing is written
- @e2e exclude covered by PHPUnit `ContributionControllerTest::testAnonymousCreateNamingNoFormOrAnUnknownOneIsRefused` and `::testAnonymousCreateNamingASignedInActionIsRefused`

### Requirement: A figure card's unit may name its singular and plural

A `kpi` card's `unit`, and the `label` of each of its `details`, MUST be either a non-empty string or `{one, other}` with both forms non-empty strings, already in the reader's language. The normaliser MUST drop anything else, including half a pair. The portal MUST show `one` beside a figure of exactly 1 and `other` beside every other figure, also when the row holds none. A string MUST read as it is.

#### Scenario: One day reads singular
- GIVEN a card with `unit: {one: "dag", other: "dagen"}` and a row whose figure is 1
- WHEN the guardian opens the child's record page
- THEN the card says "1 dag"

#### Scenario: Any other figure reads plural
- GIVEN the same card and a figure of 0, 5 or none
- WHEN the card renders
- THEN it says "dagen"

#### Scenario: Half a pair is dropped

- GIVEN a card with `unit: {one: "dag"}`
- WHEN the contribution is normalised
- THEN the card keeps no unit

### Requirement: A collection MUST be able to declare an item list read from its app (REQ-MYD-001)

A collection MAY declare `itemList: { label?, provider, removeAction? }`. The
portal SHALL call `provider` with the object id only after the resident's own
scoped read of that object succeeded, and SHALL answer 404 without calling it
otherwise. It SHALL pass on per item only `id`, `title`, `url`, `note`,
`public` and `addedAt`, and SHALL drop a `url` that is not https or an
instance-local path. Implements hydra `woo-citizen-journey` "A resident's
dossier MUST be owned by the resident and readable by nobody else unless
shared".

#### Scenario: A resident opens their own dossier
- **GIVEN** a signed-in resident who owns a dossier with two items, each with a note
- **WHEN** they open it on the portal
- **THEN** they see both items with their titles, links and notes
- test: PHPUnit `tests/Unit/Controller/PortalItemListControllerTest.php` ("own object, items returned")

#### Scenario: A resident guesses another resident's dossier id
- **GIVEN** a dossier owned by someone else
- **WHEN** a resident asks for its items
- **THEN** the answer is 404 and the provider method is not called
- test: PHPUnit `tests/Unit/Controller/PortalItemListControllerTest.php` ("foreign object, provider not called")
- @e2e exclude covered by tests/Unit/Controller/PortalItemListControllerTest.php ("foreign object, provider not called") (phpunit, named by this scenario)

#### Scenario: An unsafe link in an item
- **GIVEN** an item whose `url` is `javascript:alert(1)`
- **WHEN** the items are read
- **THEN** that item has no `url`
- test: PHPUnit `tests/Unit/Service/PortalItemReaderTest.php` ("unsafe url dropped")
- @e2e exclude covered by tests/Unit/Service/PortalItemReaderTest.php ("unsafe url dropped") (phpunit, named by this scenario)

### Requirement: An item that is no longer public MUST say so (REQ-MYD-002)

An item with `public: false` SHALL stay in the owner's list, marked "Niet meer
openbaar". Implements hydra `woo-citizen-journey` "A shared dossier MUST show
only what is public at the moment it is read" (the owner's view).

#### Scenario: A depublished item in the owner's view
- **GIVEN** a dossier item whose publication was depublished yesterday
- **WHEN** the owner opens the dossier
- **THEN** the item shows with "Niet meer openbaar"
- test: `tests/my-dossiers.spec.mjs` ("not public marker")

### Requirement: A resident MUST be able to remove one item (REQ-MYD-003)

When `itemList.removeAction` names an endpoint row action of the same
contribution with the field `itemId`, each item SHALL offer "Verwijderen", which
forwards `{ itemId }` with the proven dossier id. A `removeAction` without
`itemId` in its fields SHALL be dropped.

#### Scenario: A resident removes an item
- **GIVEN** a dossier with two items and a `removeAction` `removeCollectionItem`
- **WHEN** the resident removes the first item
- **THEN** `removeCollectionItem` is forwarded with `{ itemId: <first item id> }` and the dossier id
- test: `tests/my-dossiers.spec.mjs` ("remove body")

#### Scenario: A remove action that cannot say which item
- **GIVEN** a `removeAction` whose fields lack `itemId`
- **WHEN** the manifest is normalised
- **THEN** `removeAction` is dropped and the list still renders
- test: PHPUnit `tests/Unit/Contribution/ItemListConfigNormaliserTest.php` ("remove action without itemId")
- @e2e exclude covered by ItemListConfigNormaliserTest::testRemoveActionWithoutItemId (phpunit)

### Requirement: A link in an action's answer MUST be shown to the resident (REQ-MYD-004)

When an endpoint row action succeeds and its answer carries `link` that is
https or instance-local, the confirm step SHALL show that link in a read-only
field with a copy button. Instance-local is a path on this instance, or an
absolute link on the page's own origin (also when that origin is plain http,
as on a dev or intranet instance). A `javascript:` link or an http link on
another origin SHALL NOT be shown.

#### Scenario: A resident shares a dossier
- **GIVEN** a dossier and a share action that answers `{ link: "https://gemeente.nl/…/shared/abc" }`
- **WHEN** the resident runs it
- **THEN** the link shows in a read-only field with "Kopieer link"
- test: `tests/my-dossiers.spec.mjs` ("answer link")

#### Scenario: A share link on the site's own origin
- **GIVEN** the site on `http://localhost:8080` and a share action that answers `{ link: "http://localhost:8080/index.php/apps/portaliq/site?route=/gedeeld-dossier/tok-1" }`
- **WHEN** the resident runs it
- **THEN** the link shows in the read-only field, and a link on another origin such as `http://evil.example/x` does not
- test: `tests/my-dossiers.spec.mjs` ("answer link on the site's own origin")

### Requirement: A page may show a count in its menu entry

A contributed page MAY declare `badge` with a `collection` and an optional `label`. The server MUST keep it only when `collection` names one of the same contribution's collections, and MUST keep `label` only as text of at most 80 characters. A `badge` that is not an object, names no collection or names a collection of another contribution MUST be dropped. The site counts the rows of that collection the subject may read and shows the count beside the page's menu entry.

#### Scenario: A count of parent evenings to book
- GIVEN a page "Oudergesprekken" with `badge: {collection: "parentConferenceTasks", label: "{count} om te doen"}` and that collection in the same contribution
- WHEN the contribution is normalised
- THEN the page keeps `badge` with that collection and label

#### Scenario: A badge on another app's rows
- GIVEN a page whose `badge.collection` is not a collection of its contribution
- WHEN the contribution is normalised
- THEN the page carries no badge
- @e2e exclude covered by tests/Unit/Contribution/PageMenuKeysTest.php::testABadgeNamesACollectionOfTheContribution (phpunit)

### Requirement: A contributed page may name the menu group it belongs to

A contribution page MAY declare `group`: a short label in the reader's language, sent the same way as the page `label`. The normaliser MUST keep it trimmed when it is a string of 1 to 80 characters, and MUST drop it otherwise, keeping the rest of the page. A group is presentation only and MUST NOT change which pages or blocks a subject may reach.

#### Scenario: A page keeps its group
- GIVEN pipelinq's page `vragen` declares `group: "Vragen en contact"`
- WHEN the manifest is normalised
- THEN the page carries `group: "Vragen en contact"`

#### Scenario: A malformed group is dropped
- GIVEN a page declaring `group` as an empty string, a number, a list or a string over 80 characters
- WHEN the manifest is normalised
- THEN the page has no `group` and keeps its id, label and blocks

### Requirement: A collection may say how the values of any of its fields read

A collection MAY declare `fieldConfigs`: per field, a `label` and a `valueLabels` map of the same shape a column carries. The normaliser MUST keep a string label of at most 200 characters, and MUST keep a blank label as the empty string: that field reads without a label, and the schema's title MUST NOT be filled in for it and a `valueLabels` map under the column rules, only for a field the collection projects (any field, when it projects none), and MUST drop the key when nothing usable is left. The site MUST use them for a detail field that is no column, and for a column that declares no value labels of its own. A column's own `label` and `valueLabels` MUST win. An entry MAY also carry a `format` (`nl-licence-plate`, `eur` or `address`) and a `template` holding `{value}`; the normaliser MUST keep them only when they hold. The site MUST write a field with a `format` that way (a plate with its dashes, an amount in euros, an address object on one postal line: "Dijkweg 14, 2999 DA Zuiddrecht", the country only when it is not the Netherlands) on the theme page, in a detail card and in a table column that declares no `render` of its own. A detail card MUST write a field with a `template` inside its words, `{value}` standing for the formatted value, and MUST leave a field without a value out as before.

#### Scenario: A complaint's category reads in words on the detail card
- GIVEN pipelinq's complaint collection declares `fieldConfigs.complaintCategory: {label: "Soort klacht", valueLabels: {"service": "Dienstverlening"}}`
- AND `complaintCategory` is a detail field and no column
- WHEN the resident opens a complaint with `complaintCategory: service`
- THEN the detail card reads "Soort klacht" and "Dienstverlening"

#### Scenario: An address reads as one postal line
- GIVEN shillinq's `myContact` declares `fieldConfigs.address: {label: "Adres", format: "address"}`
- WHEN Wilma reads her details with `address: {street: "Dijkweg", houseNumber: "14", postcode: "2999DA", city: "Zuiddrecht", country: "NL"}`
- THEN the detail card reads "Adres" and "Dijkweg 14, 2999 DA Zuiddrecht"

#### Scenario: A payment term reads in its own words on the detail card
- GIVEN shillinq's `myBilling` declares `fieldConfigs.paymentTermDays: {label: "Betaaltermijn", template: "{value} dagen · iDEAL of overmaken"}`
- WHEN Wilma reads her details with `paymentTermDays: 14`
- THEN the detail card reads "Betaaltermijn" and "14 dagen · iDEAL of overmaken"

#### Scenario: Malformed field configs are dropped
- GIVEN `fieldConfigs` that is no map, an entry for a field the collection does not project, or an entry with a label that is no string and a malformed map
- WHEN the manifest is normalised
- THEN those entries are dropped, and the key goes when nothing is left

#### Scenario: An empty label leaves the field without one
- GIVEN dossiq's permit collection declares `fieldConfigs.adres: {label: ""}` and `metaFields` names `adres`
- AND the permit schema titles `adres` "Address"
- WHEN the resident opens the Parkeren theme page
- THEN the permit's meta line reads "Lindelaan 14", not "Address Lindelaan 14"
- @e2e exclude pinned by `CollectionFieldConfigNormaliserTest::testABlankLabelIsKeptAsNoLabel`, `CollectionSchemaLabelsTest::testAnEmptyLabelFromTheAppStaysEmpty` and `tests/life-domain-themes.spec.mjs` ("a meta field the app gives an empty label stands without one")

#### Scenario: A permit's plate reads with its dashes on its own page
- GIVEN dossiq's permit collection declares `fieldConfigs.kenteken: {format: "nl-licence-plate"}` and stores `GZ482K`
- WHEN the resident opens the Parkeren theme page, or the permit's own page
- THEN both read "GZ-482-K"
- @e2e exclude covered by tests/life-domain-themes.spec.mjs 'a plate reads with its dashes and a template writes the value in its own words' (node)

### Requirement: A collection may close its table with sums

A collection MAY declare `sums`: at most four entries, each a `label`, a `field` holding an amount and optionally a `where` of a `field` and a list of string `values`. The normaliser MUST keep a sum only with a non-empty label of at most 200 characters and fields the collection projects (any field, when it projects none), MUST drop a sum whose `where` holds no field or no value, and MUST drop the key when none is left. Under its table the site MUST show each sum as its label and the total of the field, in euros, over the rows the table shows whose `where.field` holds one of `where.values` (every row without a `where`); it MUST show no sums without rows.

#### Scenario: Mijn Zuidwaard's invoice list says what is paid and what is still to pay
- GIVEN shillinq's salesInvoices declares sums "Paid so far" over `grossAmount` where `lifecycleState` is `paid`, and "Still to pay" where it is issued, overdue or disputed
- WHEN Wilma Brands opens Facturen with her paid down payment of € 6.560 and her open thermostat invoice of € 185
- THEN under the list she reads "Betaald tot nu toe € 6.560,00" and "Nog te betalen € 185,00", as board zuidwaard/PtInvoices closes "Al je facturen"

### Requirement: A collection table in a narrow box reads one row as a block

The site SHALL draw a collection's table as a table while its own box is at least 30rem wide. In a
narrower box (a phone, a side column the portal places it in) it SHALL draw each row as a block: the
row's first value (its name, the button that picks it) on top, then one line per further column
with the column's label before the value, then the row's actions; the column heads SHALL stay for a
screen reader, and the table, its rows, heads and cells SHALL keep their table roles. The width is
the box's own, not the screen's, so the same list draws as a table in the main column and as blocks
in the side column of one page.

#### Scenario: Mijn Zuidwaard's invoices in the side column
- **GIVEN** portal `mijn-zuidwaard` places shillinq's `salesInvoices` list aside under "Al je facturen"
- **WHEN** Wilma Brands opens Facturen on a wide screen
- **THEN** the side column lists VF-2026-0318 over "Datum 1-12-2026", "Vervaldatum 15-12-2026", "Bedrag € 185,00", "Status Open" and its "Nu betalen", then VF-2026-0288, then "Betaald tot nu toe" and "Nog te betalen", as board zuidwaard/PtInvoices' Al je facturen
- **AND** on a phone the same list reads that way under the invoice

### Requirement: A collection may lead its table with a sentence

A collection MAY declare `lead`: an object with a `one` text, a `many` text, or both, and optionally a `where` of a `field` and a list of string `values`. The normaliser MUST keep `one` only when it is a note's text (at most 1000 characters, every `{field}` or `{field:render}` place naming a field the collection projects in a known render), MUST keep `many` only when it is at most 1000 characters and `{count}` is its only place, MUST drop the key when neither is left or when its `where` holds no field or no value. Above its table the site MUST show `one` with its places filled from the row, when exactly one row of the block matches the `where` (counted before the table's tabs, search and paging, so the sentence stays the same in every tab) (every row without a `where`), and `many` with `{count}` as the number of matching rows when more than one does; it MUST show nothing when no row matches, when the text for that number is not declared, or when a place of `one` has no value.

A lead MAY also declare `none`, a text of at most 1000 characters without places, which the site MUST show when the block has rows and none matches. A lead's `where` MAY be a list of at most three conditions that MUST all hold, and a condition's `field` MAY name `field.key`, a key of a projected object field; the normaliser MUST drop the lead when any condition does not hold.

A collection MAY instead declare `lead` as a list of such objects. The normaliser MUST keep the well-formed entries in order, at most four, and MUST drop the key when none is left. The site MUST show the sentence of each entry that has something to say, in order and separated by a space, and nothing when none has.

#### Scenario: Mijn Zuidwaard's invoice list says what is open
- GIVEN shillinq's salesInvoices declares a lead over the invoices whose `lifecycleState` is issued, overdue or disputed, "One invoice is open: {grossAmount:currency}, invoice {invoiceNumber}, to pay before {dueDate:date}."
- WHEN Wilma Brands opens Facturen with her paid down payment and her one open thermostat invoice of € 185
- THEN above the list she reads "Eén factuur staat open: € 185,00, factuur VF-2026-0318, te betalen voor <its due date>.", as board zuidwaard/PtInvoices opens the page

#### Scenario: Mijn Conduction's ticket list counts what is open and what waits
- GIVEN pipelinq's clientRequests declares a list of two leads: "{count} open." over the open statuses and "1 wacht op je antwoord." / "{count} wachten op je antwoord." over `waiting_customer`
- WHEN a contact of Gemeente Zuiddrecht opens Tickets with three open tickets, one of which waits on them
- THEN above the list they read "3 open. 1 wacht op je antwoord.", as board conduction/PtTickets opens the page
- @e2e exclude covered by tests/collection-lead.spec.mjs 'a list of leads says each sentence with something to say, in order (board conduction/PtTickets)' (node)

#### Scenario: Every open ticket is within its agreed time
- GIVEN pipelinq's clientRequests adds a lead whose `where` holds the open statuses and `agreement.state` breached, with `none` "Alles binnen de afgesproken tijd."
- WHEN no open ticket of the organisation has breached its agreed term
- THEN the sentence ends with "Alles binnen de afgesproken tijd."
- @e2e exclude covered by tests/collection-lead.spec.mjs 'a none sentence speaks when rows exist and none match all conditions (board conduction/PtTickets)' (node)

### Requirement: A collection may close a record's card with notes

A collection MAY declare `detailNotes`: at most four entries, each a `textTemplate` of at most 1000 characters, an optional `label` (heading) of at most 200 characters and optionally a `where` of a `field` and a list of string `values`. A place in the text is `{field}` or `{field:render}`, with render one of `text`, `currency`, `date` or `iban`. The normaliser MUST keep a note only when every place names a field the collection projects (any field, when it projects none) in a known render, MUST drop a note whose `where` holds no field or no value, and MUST drop the key when none is left. Under the record's card the site MUST show each note whose `where.field` holds one of `where.values` (every note without a `where`) as its heading and its text with the places filled from the record (an amount in euros, a date in the reader's notation, an account number in groups of four), and MUST leave a note out when one of its places has no value.

#### Scenario: an open invoice in Mijn Zuidwaard says how to transfer it
- GIVEN shillinq's salesInvoices declares the note "Rather transfer it yourself?" with "Transfer {grossAmount:currency} to {paymentAccountId:iban} in the name of {paymentAccountName}, quoting {invoiceNumber}. ..." where `lifecycleState` is issued or overdue
- WHEN Wilma Brands opens her open thermostat invoice of € 185 in Facturen
- THEN under its card she reads "Liever zelf overmaken?" and "Maak € 185,00 over naar NL12 BANK 0123 4567 89 op naam van Zuidwaard Installatietechniek B.V., onder vermelding van ...", as board zuidwaard/PtInvoices draws it; her paid down payment shows no such note

### Requirement: A collection may offer a row action as a card under a record's card

A collection MAY declare `detailAction`: an `action` (the id of one of its row actions), a `buttonTemplate` that holds as a note's text does (places `{field}` or `{field:render}` on projected fields in a known render), an optional `label` (heading) and an optional `textTemplate` (a line beside the heading), each of at most 200 characters and without places. The normaliser MUST drop the key when the action id or the button text does not hold, and MUST drop a heading or line that does not. On a detail block the site MUST draw the card under the record's facts and lines only when the named action is one of the collection's resolved endpoint row actions and is offered on that record (its `rowWhen`), with the button's places filled from the record, and MUST leave it out when a place has no value or when the record is read under a mandate. The button MUST run the row action the way a table row's button does, and its dialog MUST open under the block it was pressed in only. A portal MAY add the card's closing line as a `blockNotes` entry with `place: action` for the collection (and its app); such a note MUST NOT also stand under the block. The card offers no bank list: since iDEAL 2.0 the payer chooses the bank on the iDEAL page (Ruben, 5 Dec 2026).

#### Scenario: an open invoice in Mijn Zuidwaard offers to pay it through iDEAL
- GIVEN shillinq's salesInvoices declares `detailAction: {action: pay, label: Pay, textTemplate: 'safely through iDEAL, ...', buttonTemplate: 'Pay {grossAmount:currency} with iDEAL'}` and Mijn Zuidwaard a note "Zuidwaard rekent geen kosten voor iDEAL." with `place: action`
- WHEN Wilma Brands opens her open invoice of € 185 in Facturen
- THEN under its lines she reads "Betalen", "veilig via iDEAL, je ziet de betaling meteen terug in dit portaal", a button "Betaal € 185,00 met iDEAL" and "Zuidwaard rekent geen kosten voor iDEAL.", as board zuidwaard/PtInvoices draws the card
- AND the button opens the same "Nu betalen" confirmation as the table row's, once
- AND her paid down payment shows no such card

### Requirement: A detail field may read as a table of lines with totals

A collection's `fieldConfigs.<field>` MAY declare `format: lines` with `columns`, a list of `{field, label?, render?}` naming the parts of each line, and `totals`, a list of `{field, label?, render?, emphasis?}` naming fields of the record itself. `render` is one of `text`, `number`, `currency`, `date` or `chip`; a `chip` column MAY carry `valueLabels` (the words per value) and `tones` (per value one of `neutral`, `success`, `warning`, `error` or `info`), a boolean value keyed as `true` or `false`, and the site MUST draw its cell as a status badge in that tone (neutral when none is declared) carrying the declared word, else the value. A column MAY carry `emptyText`, a word of at most 200 characters the site MUST draw in a cell whose line holds no value for it (absent, null or empty); a total carries none. A portal's `texts` word a line column's `label`, `valueLabels` and `emptyText` the same way as a collection column's. The normaliser MUST keep at most eight columns and eight totals, each with a field name, a string label of at most 200 characters and a known render, and `emphasis` only on a total; it MUST drop a malformed entry, and MUST drop the `lines` format when no column is left. On the detail card the site MUST draw such a field as a table, one row per line in the declared columns, with the totals that have a value under it (an emphasised total drawn as the closing total), and MUST NOT list the field among the facts.

#### Scenario: An invoice's lines read as a table with subtotal, VAT and total
- GIVEN shillinq's salesInvoices declares `fieldConfigs.invoiceLines: {format: lines, columns: [itemName, quantity, netPrice, netAmount], totals: [netAmount, vatAmount, grossAmount (emphasis)]}`
- WHEN Wilma Brands opens her open invoice for the thermostat in Mijn Zuidwaard
- THEN the card shows Omschrijving, Aantal, Prijs and Bedrag over the thermostat line, then Subtotaal € 152,89, BTW € 32,11 and Totaal € 185,00, as on board zuidwaard/PtInvoices
- AND the lines no longer read as one run of their raw parts among the facts

#### Scenario: The environment's apps read with a status chip
- GIVEN a collection declares `fieldConfigs.apps: {format: lines, columns: [name, version, {field: enabled, render: chip, valueLabels: {true: Actief, false: Uit}, tones: {true: success, false: neutral}}]}`
- WHEN a client opens the environment card in Mijn Conduction
- THEN each app reads with its version and a green 'Actief' badge, or a neutral 'Uit' badge, as on board conduction/PtHome 'Je omgeving'

#### Scenario: An app with no newer release reads 'geen' under Beschikbaar
- GIVEN stackiq's clientEnvironments declares the apps column `{field: updateVersion, label: Beschikbaar, emptyText: geen}` and the portal marks each app against the app store
- AND Filinq 1.8.2 has 1.9.0 in the store while Integriq 1.2.3 is the newest release
- WHEN a client opens the environment in Mijn Conduction
- THEN Filinq reads 1.9.0 under Beschikbaar and Integriq reads 'geen', as on board conduction/PtEnvironment 'Apps'
- AND in English, with the portal's texts, the column reads Available and the empty cell 'none'

### Requirement: A detail field may hold a list of facts, each read as a fact of its own

A collection's `fieldConfigs.<field>` MAY declare `format: facts`. The field then holds a list of `{label, labels?, value, render?}`: `label` the fact's label, `labels` the label per language code, `value` a plain value (text, number or yes/no) and `render` one of `text`, `number`, `currency` or `date`. On the detail card the site MUST draw each fact as a fact of its own, in the field's place among the other facts, under `labels[<page language>]` or else `label`, its value formatted by its render in the page language. It MUST leave out a fact without a label, without a value or whose value is no plain value, and MUST draw at most twenty facts of one field. The normaliser MUST keep `facts` as a known format.

#### Scenario: A Woo request's own facts read on its case page
- GIVEN dossiq's `mijnZaken` declares `fieldConfigs.portalFacts: {format: facts}` and Esther van Dam's case MVZ-2026-1187 holds `portalFacts` Onderwerp, Periode van (2025-01-01, date) and Periode tot (2026-11-01, date)
- WHEN Esther opens the case on MijnOverheid (voorbeeld)
- THEN 'Uw verzoek' reads Onderwerp 'Adviezen en nota's over het wetsvoorstel digitale toegang (Wdto)', Periode van 1 januari 2025 and Periode tot 1 november 2026, then Behandeld door, as on board rijkshuisstijl/PtCase
- AND in English the labels read Subject, Period from and Period to

### Requirement: A portal may order a detail block's facts and read some as one

A `detail` entry of a portal's `blockLayout` MAY carry `fieldOrder` and `joinFacts`. `fieldOrder` is a list of at most twenty names, each a field or `<field>:<label>` naming one fact of a field of facts (`format: facts`) by the label it is stored under; the detail card MUST draw the entries it names first, in that order (a fact by its own name, else by its field), and the others after them in their own order. `joinFacts` is a list of at most five `{field, facts, label, labels?, template, templates?}`: two to four facts of a field of facts by stored label, the joined fact's label (per language in `labels`) and a template holding `{1}` (per language in `templates`) where `{1}`, `{2}` ... are the facts' texts as the card formats them. The card MUST draw the joined fact in the place of the first of them and leave the others out; a join one of whose facts is missing MUST join nothing. The layout normaliser and the site MUST drop names, joins and templates that do not hold this shape, and both keys on any other block type. Without them the card keeps the app's order with each fact on its own, as before.

#### Scenario: The ministry's Woo request reads as the board draws it
- GIVEN MijnOverheid (voorbeeld)'s 'Uw verzoek' detail entry carries `fieldOrder` [portalFacts, assignedGroupPublicName, portalFacts:Contact] and joins Periode van and Periode tot as Periode, '{1} tot {2}' (en Period, '{1} to {2}')
- AND Esther van Dam's MVZ-2026-1187 holds the facts Onderwerp, Periode van, Periode tot, Soort documenten, Ontvangen via and Contact, and Behandeld door
- WHEN Esther opens the case
- THEN 'Uw verzoek' reads Onderwerp, Periode '1 januari 2025 tot 1 november 2026', Soort documenten, Ontvangen via, Behandeld door, Contact, as board rijkshuisstijl/PtCase draws it
- AND in English Period reads '1 January 2025 to 1 November 2026'

### Requirement: A contributed page MAY place itself in the menu, per record, or as home (REQ-SMO-020)

The page resolver MUST keep these page keys and drop malformed ones: `group` (a string of 1 to 80 characters), `menu` (only the value `false`), `perRecord` (a collection id of the contribution), `records` (`{ collection, titleFields?, subtitleFields? }`, or a bare collection id read as `{ collection }`) and `home` (only `true`). `perRecord` MUST be dropped unless the page is a record page on the same collection. A page with `menu: false` MUST keep its route and MUST NOT appear in the menu. A page with `perRecord` MUST appear in the menu once per row of that collection the resident may read, under a group titled by the row.

#### Scenario: Old routes stay, the menu shrinks
- GIVEN learniq's fifteen guardian collection pages declare `menu: false`
- WHEN the guardian opens `/mijn/learniq/parentGrades` from a bookmark
- THEN the page renders
- AND the menu does not list it

#### Scenario: A page per child
- GIVEN a page "Afwezigheid" with `record: { collection: parentChildren }` and `perRecord: parentChildren`
- AND the guardian may read Vera and Sami
- WHEN the menu renders
- THEN "Afwezigheid" appears under "Vera" and under "Sami", each linking to that child's record

#### Scenario: A perRecord on another collection is dropped

- GIVEN a page with `record: { collection: parentChildren }` and `perRecord: parentGrades`
- WHEN the contribution is normalised
- THEN the page has no `perRecord`

### Requirement: A contributed page MAY use the tasks, inbox, cases, steps, documents and timeline blocks (REQ-SMO-021)

The block resolver MUST accept the block types `tasks`, `inbox`, `cases`, `steps`, `documents` and `timeline`. `tasks` and `cases` MUST name a collection of the contribution; `inbox` MAY name a `kind: inbox` collection. `steps`, `documents` and `timeline` MUST be dropped unless the page is a record page whose collection declares that provider. A `collection` block MAY declare `limit` (an integer 1 to 50) and `sort` (`{ field, direction }` with `asc` or `desc`, on a projected field). A `calendar` block MAY declare `range` (`day`, `week` or `month`). An out-of-range or unknown value MUST be dropped, leaving the block as it was without it.

#### Scenario: The three newest grades
- GIVEN a `collection` block on `parentGrades` with `limit: 3` and `sort: { field: gradedAt, direction: desc }`
- AND the guardian's child has eight grades
- WHEN the block renders
- THEN it shows the three newest and a link to all grades

#### Scenario: This week only
- GIVEN a `calendar` block with `range: week`
- WHEN the guardian opens the overview on Friday 2 October 2026
- THEN the block lists only items from Monday 28 September to Sunday 4 October

#### Scenario: Today only
- GIVEN a pupil's `calendar` block with `range: day`
- WHEN the pupil opens the overview on Friday 2 October 2026
- THEN the block lists only that day's lessons

#### Scenario: A placeholder name is not a block
@e2e exclude covered by tests/Unit/Contribution/PortalBlockResolverTest.php::testAPlaceholderNameIsDropped (phpunit)
- GIVEN a page declares a block of type `caseCards`
- WHEN the contribution is normalised
- THEN the block is dropped
- @e2e exclude covered by PortalBlockResolverTest::testAPlaceholderNameIsDropped (phpunit)

### Requirement: A cases collection MAY supply steps, an answer date and whose turn it is (REQ-SMO-022)

A `cases` collection MAY declare `steps: { label?, provider }`, naming a provider method that answers a list of `{ label, description?, state, date? }` for one case, with `state` one of `done`, `current`, `todo`. It MAY declare `dueField` and `turnField`, each kept only when it names a projected field. Portaliq MUST drop a steps entry that does not fit the shape and MUST call the provider only for cases on screen.

#### Scenario: Dossiq's folded steps
- GIVEN `mijnZaken` declares `steps: { label: "Waar staat uw aanvraag?", provider: caseSteps }`
- WHEN the case page renders the steps block for case 2026-0003
- THEN it shows the provider's steps under "Waar staat uw aanvraag?"

#### Scenario: A turn field that is not projected
- GIVEN `turnField: waitingOn` and `waitingOn` is not in the collection's `fields`
- WHEN the manifest is normalised
- THEN the collection has no `turnField`
- @e2e exclude covered by CollectionConfigNormaliserTest::testATurnFieldMustBeProjected (phpunit)

### Requirement: A via join MAY grant only through live join rows (REQ-SMO-023)

A `via` declaration MAY carry `when: { field, in: [scalars] }` and `validUntilField`. A join row MUST grant access only when its `when` field holds one of the listed values, and only when its `validUntilField` date is empty or not in the past. A malformed `when` or `validUntilField` MUST fail the whole join closed, to zero rows. The check MUST run where every reader's join is verified, so cases, inbox, collections, timelines, row actions and change notices all honour it.

#### Scenario: A withdrawn enrolment shows no timetable
- GIVEN a pupil's collection joins `enrolment` with `when: { field: status, in: [active] }`
- AND the pupil's only enrolment in group 3B has status `withdrawn`
- WHEN the pupil opens the timetable
- THEN no session of group 3B is listed
- @e2e exclude covered by PortalObjectReaderTest::testAJoinRowOutsideWhenGrantsNothing (phpunit)

#### Scenario: An expired share grants nothing
- GIVEN an assessor's collection joins `portfolio-share` with `validUntilField: expiresAt`
- AND the share expired on 1 October 2026
- WHEN the assessor opens the entries on 2 October 2026
- THEN no entry of that share is listed
- @e2e exclude covered by PortalObjectReaderTest::testAnExpiredJoinRowGrantsNothing (phpunit)

#### Scenario: A malformed filter fails closed
- GIVEN a `via` with `when: { field: status }` and no `in`
- WHEN the collection is read
- THEN it returns zero rows
- @e2e exclude covered by PortalObjectReaderTest::testAViaWhenWithoutInFailsClosed (phpunit)

### Requirement: A cta block MAY open a page or a site route, for the open record, with the record in its label (REQ-SMO-024)

A `cta` block MUST name exactly one of: an `action` of the contribution (as today), a `page` id of the contribution, or a `route` inside the portal. A `route` MUST start with a single `/`, MUST NOT carry a scheme, a host or `//`, and is dropped otherwise. On a record page a cta MAY declare `withRecord: true`: a page or route then opens with the open record chosen, and an action opens with the field named by its `recordField` preset to the record. The `label` MAY hold `{title}`, filled with the open record's title as plain text. A cta that names none or more than one target MUST be dropped.

#### Scenario: Report Vera sick from the overview
- GIVEN the guardian overview with `records: parentChildren` and Vera chosen
- AND a cta with `action: createExcuseRequest`, `withRecord: true` and label "{title} ziek of afwezig melden"
- WHEN the guardian presses "Vera ziek of afwezig melden"
- THEN the absence form opens with Vera chosen

#### Scenario: A tile to a page
- GIVEN a cta with `page: parentGrades` and `withRecord: true` on Sami's overview
- WHEN the guardian presses it
- THEN the grades page opens with Sami chosen

#### Scenario: An outside address is refused
- GIVEN a cta with `route: "//example.org/x"`
- WHEN the contribution is normalised
- THEN the block is dropped
- @e2e exclude covered by CtaBlockNormaliserTest::testAMalformedBlockIsDropped, data set 'protocol-relative' (phpunit)

### Requirement: Tasks and inbox blocks MAY narrow to the open record and leave rows out by a lookup (REQ-SMO-025)

A `tasks` block MUST accept the record scope (`recordField`, `recordKey`) and `lookups` that a `collection` block accepts today (`RecordScopeNormaliser`). It MAY declare `excludeWhen: { lookup, in: [scalars] }`: a row whose value under that lookup's `as` is in the list MUST be left out. An `excludeWhen` naming no declared lookup MUST be dropped. An `inbox` block MUST accept `recordField`, keeping only messages whose field holds the open record's id.

#### Scenario: Handed-in work is not a task
- GIVEN a pupil's `tasks` block on assignments with a lookup `as: submission` and `excludeWhen: { lookup: submission, in: [submitted, graded] }`
- AND one of two assignments has a submission in state `submitted`
- WHEN the block renders
- THEN it lists only the other assignment

#### Scenario: The open question of this case only
- GIVEN dossiq's case page with a `tasks` block on `vragenAanU` and `recordField: case`
- AND the resident has open questions on two cases
- WHEN case 2026-0003 is open
- THEN the block lists only the question on 2026-0003

#### Scenario: Messages about the chosen child
- GIVEN the guardian overview with Vera chosen and an `inbox` block with `recordField: learnerRef`
- WHEN the block renders
- THEN it lists no message about Sami

### Requirement: The record switcher MAY take its subtitle from a related record (REQ-SMO-026)

`records` MAY declare `subtitleLookup` with the one-hop lookup shape (`collection`, `matchField`, `valueField`). The switcher MUST show the looked-up value under the title when one is found, and nothing when not. A lookup over two hops is not offered.

#### Scenario: Vera, Groep 6
- GIVEN `records: { collection: parentChildren, subtitleLookup: { collection: parentGroupMemberships, matchField: learnerRef, valueField: cohortName } }`
- WHEN the switcher renders
- THEN Vera's option reads "Vera" with "Groep 6" under it

### Requirement: A text block on a record page MAY be filled from the record (REQ-SMO-027)

A `richText` block on a record page MAY declare `template` instead of `markdown`, with `{field}` placeholders naming projected fields of the record's collection. Values MUST be inserted as plain text, never as markdown or HTML. A sentence whose placeholder has no value MUST be left out, unless the block declares `whenEmpty: { field: text }`, whose text is then used for that sentence. A placeholder naming an unprojected field MUST make the block drop that placeholder's sentence.

#### Scenario: Access without an end date
- GIVEN the assessor's share page with `template: "U heeft toegang tot {expiresAt}."` and `whenEmpty: { expiresAt: "U heeft toegang zonder einddatum." }`
- AND the share has no `expiresAt`
- WHEN the block renders
- THEN it reads "U heeft toegang zonder einddatum."

#### Scenario: A value is not markup
- GIVEN a record whose title is `**Jan**`
- WHEN a template places `{title}`
- THEN the page shows the asterisks as text

### Requirement: A text block may write a field as a mark

A number placed by a `template` MUST be written in the page's language ("5,2" in Dutch, "5.2" in English), with at most two decimals. A template block MAY declare `marks`, a list of field names: a number placed for one of those fields MUST be written with exactly one decimal ("6,0"), as a report writes a mark. A `marks` entry that is not a field name MUST be dropped; a `marks` that is not a list MUST be dropped whole.

#### Scenario: What the next test does
- GIVEN learniq's subject page (board vaartveld/Detail) with `template: "Je gemiddelde is {value}. Met een {markNeeded} voor de volgende toets sta je weer voldoende."` and `marks: [value, markNeeded]`
- AND the open subject has `value: 5.2` and `markNeeded: 6`
- WHEN the block renders in Dutch
- THEN it reads "Je gemiddelde is 5,2." and "Met een 6,0 voor de volgende toets sta je weer voldoende."
- AND in English the first sentence reads "Your average is 5.2."

#### Scenario: A plain number keeps its own decimals
- GIVEN a template placing `{weightTotal}` not named in `marks`
- AND the record has `weightTotal: 5`
- WHEN the block renders in Dutch
- THEN it reads "5", not "5,0"

### Requirement: A collection block MAY show its rows as cards with a progress figure (REQ-SMO-028)

A `collection` block MAY declare `display: cards` and `progress: { valueField, totalField, label }`, both fields projected. Each card MUST show the row's title, the figure as text ("120 van 400 uur") and a decorative bar. A row with no total MUST show no figure. A `progress` naming an unprojected field MUST be dropped.

The block MAY declare `titleFields`, the projected fields that name each card, read in the order given and joined by a space. An unprojected name MUST be dropped. Where the block names none, the collection's own `titleFields` apply, and failing those the first of `name`, `title` and `givenName` the row carries. A card nothing can name MUST show no empty heading.

#### Scenario: The trainer's students
- GIVEN the trainer's students collection with `progress: { valueField: hoursDone, totalField: hoursRequired, label: "uur" }`
- AND a student with 120 of 400 hours
- WHEN the block renders
- THEN the student's card reads "120 van 400 uur"

#### Scenario: A card over a schema with no name, title or givenName
- GIVEN a cards block over `bpv-placement`, which carries none of `name`, `title` or `givenName`
- AND the block declares `titleFields: [trainingCompanyName]`
- WHEN the block renders
- THEN each card names its company
- AND without that declaration the card would show a bar and a number and nothing identifying
- @e2e tests/e2e/site-mijn-omgeving-live.spec.ts

### Requirement: A table reads in its collection's default order

A `collection` block that renders as a table or as cards MUST show its rows in the block's `sort` when it declares one, else in its collection's `defaultSort`, else in the order the rows arrived. A table that renders one group per `groupByField` value MUST apply the same order inside each group. Rows without a value for the sort field come last, as they do for a block's `sort`.

#### Scenario: The newest absence first
- GIVEN learniq's `parentExcuseRequests` collection declares `defaultSort: { field: dateFrom, direction: desc }`
- AND the guardian's child has absences from 1 October, 5 October, 2 October and 25 September
- WHEN the guardian opens `/mijn/learniq/parentExcuseRequests`
- THEN the rows read 5 October, 2 October, 1 October, 25 September

#### Scenario: A block's own sort wins
- GIVEN the same collection
- AND a `collection` block on it with `sort: { field: dateFrom, direction: asc }`
- WHEN the page renders
- THEN the rows read oldest first

#### Scenario: A table per child
- GIVEN the same collection with `groupByField: learnerRef`
- AND two children with absences
- WHEN the page renders one table per child
- THEN each table reads newest first

### Requirement: A detail card under its own table waits quietly for a row

A `detail` block that shares its collection with a `collection` block rendered as a table on the same page MUST show nothing until a row is chosen. A `detail` block without that table on the page MUST still say "Select an item.". A `detail` block that shares its collection with a `citizenCase` block MUST still say it too, because that case screen stays quiet in its favour.

#### Scenario: Nothing under the list of absences
- GIVEN learniq's `parentExcuseRequests` page has an `action`, a `collection` and a `detail` block on `parentExcuseRequests`
- WHEN the guardian opens the page without choosing a row
- THEN the page does not show "Kies een item."
- AND choosing a row shows its detail card

#### Scenario: Mijn zaken still asks once
- GIVEN dossiq's `mijnZaken` page has a `collection`, a `detail` and a `citizenCase` block on `mijnZaken`
- WHEN the resident opens the page without choosing a case
- THEN the page shows "Kies een item." once

### Requirement: A via read MUST query the subject's own rows and honour the declared filter

In the reverse mode (`match: 'scopeField'`) the outer read MUST ask OpenRegister for rows whose collection `scopeField` equals a verified target, one query per target, so the result does not depend on how many other rows the schema holds. A row returned by two queries MUST be returned once. A collection's declared `filter` MUST narrow the outer read in both modes, and the collection's `scopeField` MUST override any filter entry with the same key. The per-row membership and tenant checks MUST still run on every outer row. A read by id MUST return nothing for a row that does not match the declared `filter`, on the via and the direct path.

#### Scenario: A child's rows behind a full page of other rows are returned

- GIVEN a schema with 250 rows of other learners before one row of the guardian's child
- WHEN the guardian reads the reverse via collection with the default limit of 200
- THEN the child's row is returned
- @e2e exclude backend query shape, covered by PHPUnit `PortalObjectReaderViaQueryTest` against a fake that filters and pages like OpenRegister

#### Scenario: A report card under review is not shown to a parent

- GIVEN a collection with `filter: {lifecycle: published-to-parents}` and a `via` join
- AND the guardian's child has one `draft` and one `published-to-parents` report card
- WHEN the guardian reads the collection
- THEN only the published report card is returned
- @e2e exclude covered by PHPUnit `PortalObjectReaderViaQueryTest::testReverseViaAppliesTheDeclaredFilter`; exercised live by learniq's po-parent-flows e2e spec

#### Scenario: A filter cannot widen a via read

- GIVEN a declared filter that names the collection's scope field with another learner's reference
- WHEN the guardian reads the collection
- THEN only the guardian's own child's rows are returned
- @e2e exclude covered by PortalObjectReaderViaQueryTest::testADeclaredFilterOnTheScopeFieldCannotWidenTheVia (phpunit)

#### Scenario: A report card under review is not readable by id

- GIVEN the same collection and a `draft` report card of the guardian's own child
- WHEN the guardian reads that report card by id
- THEN the answer is 404
- @e2e exclude covered by PortalObjectReaderViaQueryTest::testTheDeclaredFilterAlsoHoldsForAReadById (phpunit)

### Requirement: A declared filter value may be a list of the values a row may hold

A collection's declared `filter` MAY give a field a list of values: a row MUST then hold one of them, on the list read (OpenRegister reads a list filter as one of its values) and on the read by id alike. A scalar value MUST keep matching exactly.

#### Scenario: A draft quote never reaches the client
- GIVEN pipelinq's `myQuotes` declares `filter: {status: [sent, accepted, rejected, expired, ordered]}`
- AND Ahmed Benali has a sent quote and a draft quote
- WHEN he opens Offertes, or asks for the draft by its id
- THEN he sees the sent quote only, and the draft reads as not found
- @e2e exclude covered by PortalObjectReaderTest::testReadObjectReturnsNullForAnOwnRowOutsideTheDeclaredFilter (phpunit)

### Requirement: An endpoint action MUST be able to attach to another app's collection (REQ-WJE-004)

An endpoint action that declares `attachTo: { app, schema }` and a valid
`rowField` SHALL be listed in `attachedActions` on every collection of `app`
whose `schema` equals `attachTo.schema`. The portal SHALL show it on that
collection's detail and ask its declared fields. The forward SHALL prove the
row through the TARGET collection's scope, SHALL require the action to be
still offered in its own app's contribution, and SHALL send it to its own app
with `rowField` set to the row id. A malformed `attachTo` SHALL attach nothing
and SHALL leave the action as it was. Implements hydra `woo-citizen-journey`
"A question about a dossier MUST carry a snapshot of the dossier, not access
to it" and "A Woo request MUST be created by one dossiq path, from the portal
and from pipelinq alike" (the portal half of each).

#### Scenario: A resident asks a question about their dossier
- **GIVEN** pipelinq offers `askAboutDossier` with `attachTo: { app: "opencatalogi", schema: "collection" }`, `rowField: "collectionId"` and field `question`
- **WHEN** a resident opens their dossier and sends "Wanneer wordt dit besloten?" through "Stel een vraag over dit dossier"
- **THEN** pipelinq's endpoint receives `{ question: "Wanneer wordt dit besloten?", collectionId: <dossier id> }` with the resident's subject assertion
- test: PHPUnit `tests/Unit/Controller/PortalRowActionControllerTest.php` ("attached action forwards with the proven row")

#### Scenario: A resident tries another resident's dossier
- **GIVEN** a dossier owned by someone else
- **WHEN** a resident forwards `askAboutDossier` on its id
- **THEN** the answer is 404 and nothing is forwarded
- test: PHPUnit `tests/Unit/Controller/PortalRowActionControllerTest.php` ("attached action on a foreign row")
- @e2e exclude covered by tests/Unit/Controller/PortalRowActionControllerTest.php ("attached action on a foreign row") (phpunit, named by this scenario)

#### Scenario: An app that is gone
- **GIVEN** dossiq is disabled
- **WHEN** a resident opens their dossier
- **THEN** "Start een Woo-verzoek" does not show
- test: PHPUnit `tests/Unit/Contribution/AttachedActionResolverTest.php` ("no declaring app, no attachment")
- @e2e exclude covered by tests/Unit/Contribution/AttachedActionResolverTest.php ("no declaring app, no attachment") (phpunit, named by this scenario)

### Requirement: A news block on an account page shows rows, not bodies

A contributed page's `news` block MUST show each item as a row: who it is for (when the item names
an audience), its date in the page language, and its title, which opens the news screen. It MUST
NOT show the item's body.

#### Scenario: The guardian overview
- GIVEN an item "De Kinderboekenweek is begonnen" for "hele school" of 2 October 2026 whose body holds markdown
- WHEN the overview renders its news block
- THEN the row reads "hele school", "2 oktober 2026" and the title, and no part of the body shows

### Requirement: A collection block keeps its own heading

A collection block MAY declare `label`. Portaliq MUST keep it when it is a non-blank string of at
most 120 characters, and the site MUST head the block's rows with it, before the collection's own
label. A heading equal to the page's title MUST still be left out.

#### Scenario: The grades on the pupil's overview
- GIVEN the overview's grades block with `label` "Laatste cijfers" over the collection "Mijn cijfers"
- WHEN the page renders
- THEN the table is headed "Laatste cijfers"

#### Scenario: No label of its own
- GIVEN a collection block without `label`
- WHEN the page renders
- THEN the table is headed with the collection's label, as before

#### Scenario: The children's cards on the guardian overview
- GIVEN a `cards` block with `label` "Mijn kinderen"
- WHEN the page renders, on a phone too
- THEN the cards are headed "Mijn kinderen"

### Requirement: A signed-in portal session must be rate limited per subject

A collection read with a portal session MUST count against a limit per subject, with room for
the blocks of several pages a minute, and never against a limit shared by everyone behind the
same IP address. A read without a session MUST count against a tight limit per IP address. Over
either limit the portal MUST answer 429.

#### Scenario: A guardian opens four pages in a minute
- GIVEN a guardian signed in to the portal
- WHEN she opens four pages of twenty blocks within one minute
- THEN every collection read is answered, none with 429
- @e2e exclude covered by PortalRateLimitTest::testFourPagesPassAndAFullBucketAnswers429 (phpunit)

#### Scenario: Calls without a session
- GIVEN calls without a portal session from one IP address
- WHEN more than 60 arrive within a minute
- THEN the portal answers 429
- @e2e exclude covered by PortalRateLimitTest::testACallWithoutASessionCountsPerIp and PortalAuthMiddlewareTest::testAnUnauthenticatedCollectionReadOverTheLimitAnswers429 (phpunit)

### Requirement: A collection that could not be read must say so

A table or figure block whose collection read failed MUST say "De inhoud kon niet worden
geladen." with a button "Opnieuw proberen" that reads it again, and MUST NOT draw an empty list.

#### Scenario: A read answered 429
@e2e exclude Node: tests/portal-subject-rate-limit.spec.mjs
- GIVEN the homework collection read failed
- WHEN the page renders
- THEN the block shows the sentence and the retry button, and no empty table

### Requirement: An action field may start from the signed-in resident's name or e-mail address

An action field config MAY declare `prefill` with the value `name` or `email`. Portaliq MUST drop any other value. For a signed-in resident the site MUST start an empty field that declares `prefill` from the resident's own details: `name` from the display name, `email` from the e-mail address. A value from a saved draft, a preset or the resident's own typing MUST NOT be replaced. Without a session or without the detail the field MUST stay empty. `prefill` MUST NOT add a field to the action's whitelist.

#### Scenario: A Woo request knows who is asking
- GIVEN Henk Bakker is signed in and his details hold his name and e-mail address
- AND the request form's name field declares `prefill: name` and its e-mail field `prefill: email`
- WHEN he reaches the step "Uw gegevens"
- THEN both fields show his name and e-mail address and he can change them

#### Scenario: A saved draft wins
- GIVEN a saved draft holds another e-mail address
- WHEN the resident opens the form again
- THEN the e-mail field shows the draft's address

#### Scenario: Another source is refused
- GIVEN a field declares `prefill: bsn`
- WHEN portaliq normalises the action
- THEN the field config carries no `prefill`
- @e2e exclude covered by ActionConfigNormaliserTest::testAPrefillSourceIsKeptOnlyWhenKnown (phpunit)

### Requirement: A collection MAY carry an intro shown above its list

A contribution collection MAY declare `intro`, a plain text shown above the collection's list. The normaliser MUST keep it, trimmed, only when it is a non-empty string, and MUST drop it otherwise. The portal MUST show a kept intro above the collection's table, and "My cases" MUST show the intros of the `kind: cases` collections under its heading, each text once. The portal MUST render the intro as text, never as HTML.

#### Scenario: A cases collection's intro shows above its list
- GIVEN dossiq's `mijnZaken` declares `intro: 'Hier ziet u al uw lopende zaken.'`
- WHEN a resident opens "My cases", or a page that shows the collection
- THEN the sentence shows above the list

#### Scenario: Markup in an intro shows as typed
- GIVEN a collection declares `intro: '<b>Let op</b>'`
- WHEN the portal shows the collection
- THEN the resident reads `<b>Let op</b>` as text
- @e2e tests/e2e/my-cases-collection-intros.spec.ts ('a blank intro is dropped and markup reads as typed')

#### Scenario: An empty or non-text intro is dropped

- GIVEN a collection declares `intro: '  '` or `intro: 42`
- WHEN the manifest is normalised
- THEN `intro` is dropped

### Requirement: A create action may say where each answer lands

A `type: create` action MAY declare `fieldMap`, an object from answer name to a field path made of dot-separated names. When creating, portaliq SHALL apply the whitelist, `requiredFields` and the cross-reference guard to the answers under their own names. It SHALL then move every mapped answer to its path, creating intermediate objects, and leave unmapped answers where they are. A path that is not made of plain names SHALL be ignored. A draft SHALL be saved mapped, and read back with each mapped answer taken from its path. An action without `fieldMap` SHALL behave as before.

#### Scenario: The Woo request
@e2e exclude PHPUnit FieldMapTest and PortalDraftControllerTest
- GIVEN the action maps `onderwerp` to `title` and `periodeVan` to `wooRequest.periodeVan`
- WHEN a resident sends `onderwerp: "Verlichting fietspad"` and `periodeVan: "2025-01-01"`
- THEN the object is written with `title: "Verlichting fietspad"` and `wooRequest: {periodeVan: "2025-01-01"}`, and a draft of it reads back as `onderwerp` and `periodeVan`

### Requirement: An administrator can see which apps contribute to the portal (REQ-CAC-001)

`occ portaliq:contributions` SHALL list every enabled app on the instance with: whether `PortalProviderLocator::locate()` finds a provider for it, the audiences the provider serves, and per audience the number of collections, pages and actions its contribution declares for a synthetic subject of that audience. An app without a provider SHALL be listed as contributing nothing. An app known to integrate without a provider (opencatalogi, through its public search and publication endpoints) SHALL be listed with that pattern, not as contributing nothing. A provider that throws SHALL be listed with the error class and SHALL NOT stop the listing. With `--output=json` the command SHALL print the same rows as JSON. The command SHALL read nothing of any real resident.

#### Scenario: A case app contributes, an office app does not
- **GIVEN** an instance with dossiq, which ships a provider for audience `client`, and keepiq, which ships none
- **WHEN** an administrator runs `occ portaliq:contributions`
- **THEN** dossiq is listed with audience `client` and its collection, page and action counts
- **AND** keepiq is listed as contributing nothing
- @e2e exclude CLI; pinned by ContributionsCommandTest

#### Scenario: A broken provider does not hide the others
- **GIVEN** an app whose provider throws on `getContribution()`
- **WHEN** the command runs
- **THEN** that app is listed with the error class and every other app is still listed
- @e2e exclude CLI; pinned by ContributionsCommandTest

### Requirement: A field may declare a count stepper

An action field config MAY declare `widget: count`. The server MUST keep `min` and `max` only as whole numbers from 0 to 999 with `max` not below `min`, `unit` only with both `one` and `other` as text of at most 60 characters, and `priceLabel` only as text of at most 60 characters. It MUST drop the widget and its companions on a field with an options provider, a date input or a file.

#### Scenario: The employer's booking form keeps its stepper
- **GIVEN** a field declaring `widget: count`, `min: 1`, `max: 12`, `unit: {one: deelnemer, other: deelnemers}`, `priceLabel: [PRIJS]`
- **WHEN** the manifest is normalised
- **THEN** all five keys are kept
- @e2e exclude server normaliser, covered by PHPUnit `ActionConfigNormaliserTest::testACountStepperKeepsWhatFits`

### Requirement: An anonymous collection shows what the public may read

A collection a contribution declares `anonymous: true` MUST be read without the subject scope, with OpenRegister's own read rules applied to the caller as it is, so the read never shows more than OpenRegister shows that caller. Its declared `filter` MUST narrow the read, a row naming another tenant than the session's MUST be dropped, and its `fields` whitelist MUST shape every row. Every other collection MUST stay scoped to the subject.

#### Scenario: The council calendar
- GIVEN decidiq contributes `publicCalendar` over `publication-payload` with `anonymous: true` and `filter: {oriType: "Vergadering"}`
- AND three council meetings are published
- WHEN a signed-in resident opens "Vergaderkalender"
- THEN the meetings are listed
- AND a payload whose publication date lies ahead is not
- @e2e exclude pinned by `PortalObjectReaderTest::testAPublicReadLetsOpenRegisterDecideAndNarrowsAndProjects` and `ContributionControllerTest::testAnAnonymousCollectionIsReadAsThePublicMayReadIt`; the live check on the rehearsal follows the merge

#### Scenario: A resident's own records stay theirs
- GIVEN a collection without `anonymous`
- WHEN a resident reads it
- THEN only the rows their scope field names are listed, as before

### Requirement: A collection block may leave out its first rows

A collection block MAY declare `skip`, a whole number from 1 to 50. The site MUST leave out that
many rows after the block's order and before its limit, also when the resident opens the whole
list. Any other value MUST be dropped.

#### Scenario: "Daarna" under the next course day
@e2e exclude Unit tests in node: tests/site-look/collection-skip.spec.mjs; PHPUnit CollectionSkipTest
- GIVEN course days on 8, 15, 22 and 29 October, a highlight showing 8 October, and "Daarna" with `skip: 1` and `limit: 2`
- WHEN the overview renders
- THEN "Daarna" lists 15 and 22 October and offers the rest

### Requirement: A documents block may show the documents of every record it can read

A `documents` block MAY declare `eachRecord: true`. Such a block MUST stay on any page of its contribution, not only on its collection's record page, and MUST keep `titleFields` and `subtitleFields` only as lists of fields the collection projects. Any other value of `eachRecord` MUST leave the record-page rule as it is. A documents block MAY declare `subtitle` and `emptyLabel`, kept trimmed when they are text of at most 400 characters. Listing and opening a document of one row MUST go through the per-object route, which proves the row is the subject's before the provider is asked.

#### Scenario: Fatima's two children on one page
- GIVEN learniq's page `parentDocuments` with a block `{type: documents, collection: parentChildren, eachRecord: true, titleFields: [givenName], subtitleFields: [groupLabel]}` and no record collection
- WHEN the manifest is normalised
- THEN the block stays, with `eachRecord: true` and both field lists
- AND a block with `eachRecord: "yes"` on the same page is dropped
- @e2e exclude normaliser output, covered by PHPUnit `PortalBlockResolverTest::testADocumentsBlockForEachRecordStaysOnAnyPage` and `BoardKeysTest::testADocumentsBlockKeepsItsSubtitleAndEmptyWords`

### Requirement: A documents block may follow the row a detail block shows

A `documents` block MUST also stay on a page that holds a `detail` block of the same collection, when that page is not the collection's record page. It MUST list the documents of the row the detail block shows, through the per-object route, and MUST show nothing while no row is open. On a record page the block MUST keep reading the open record. A documents block beside a detail block of another collection MUST still be dropped.

#### Scenario: Wilma opens her paid down payment
- GIVEN shillinq's page salesInvoices with the blocks collection, detail and documents on salesInvoices, and no record collection
- WHEN the manifest is normalised
- THEN the documents block stays
- AND a documents block on another collection on the same page is dropped
- @e2e exclude normaliser output, covered by PHPUnit `ListBlockNormaliserTest::testADocumentsBlockFollowsADetailOfItsCollection`

### Requirement: An each-record documents block may gather the papers of some records in one card

A `documents` block with `eachRecord: true` MAY declare `together: true`; any other value MUST be left out. Such a block MUST draw one card that lists the papers of every row it reads, in the rows' order, and MUST open each paper through the per-object route of its own row. The block MAY declare `rowWhen` as `{field, in}`; it MUST be kept only when `field` is a field the collection projects and `in` holds at least one scalar value (other values dropped), and the block then reads only the rows whose field holds one of those values. A block without `eachRecord: true` MUST keep neither key. When no row matches, the card MUST be left out; when any row's read fails, the card MUST say the documents could not be loaded and offer to try again.

#### Scenario: Wilma's proofs of payment beside her invoices
- GIVEN shillinq's page salesInvoices with a block `{type: documents, collection: salesInvoices, eachRecord: true, together: true, rowWhen: {field: lifecycleState, in: [paid]}, label: Betaalbewijzen}`
- AND Wilma has the open invoice 2026-0944 and the paid down payment 2026-0917
- WHEN she opens Facturen
- THEN one card "Betaalbewijzen" lists "Betaalbewijs aanbetaling" and the invoice pdf of 2026-0917, and nothing of 2026-0944
- AND opening the proof streams it through 2026-0917's own documents route
- @e2e exclude covered by tests/site-documents-together.spec.mjs 'the card renders its heading and the papers of every record' (node)

#### Scenario: A malformed condition
- GIVEN the same block with `rowWhen: {field: secret, in: [paid]}` where the collection does not project `secret`
- WHEN the manifest is normalised
- THEN the block keeps `eachRecord` without `rowWhen`
- @e2e exclude normaliser output, covered by PHPUnit `ListBlockNormaliserTest::testDocumentsOfSomeRecordsInOneCard`

### Requirement: A documents entry may carry its own line, a new mark, a status and its group

The entry reader MUST keep an entry's `meta`, `status`, `statusTone` and `group` when each is a non-empty text of at most 200 characters, and `isNew` when it is a boolean. Any other key or value MUST be left out. The `file` reference MUST still never reach the browser. A documents block that declares `groupBy: 'group'` heads its rows with that `group`.

#### Scenario: A new report
- GIVEN learniq answers a report with `isNew: true` and `meta: "Groep 6"`
- WHEN the guardian's page lists it
- THEN the row shows "Nieuw" and "Groep 6"

### Requirement: A lookup may be keyed on a field of the row

A block lookup MAY declare `rowField`. The site MUST then match the row's value of that field
against the lookup collection's `matchField`, where `id` names the looked-up row's id, and put the
`valueField` of the matching row under the lookup's `as` name. Without `rowField` the lookup MUST
key on the row's id. A lookup's `as` name MUST count as a field of the block's rows where the block
names fields. A lookup MUST read only a collection of the same contribution.

#### Scenario: An absence report names the child
- GIVEN a report with `learnerRef` `sami` and the guardian's child Sami
- WHEN the reports block with the `childName` lookup renders
- THEN the report reads "Sami"

### Requirement: A task may be titled by a sentence with fields

A tasks block MAY declare `titleTemplate`, at most 200 characters, whose `{name}` places each name
a field of the rows or a lookup. The site MUST title a task with the filled sentence, and with the
joined title fields when a place stays empty. A sentence without places MUST be kept and titles every task of the block.

#### Scenario: The parent-teacher conversation
- GIVEN a conference task for Sami and the template "Kies een tijd voor het oudergesprek van {childName}"
- WHEN the overview renders the task
- THEN the card reads "Kies een tijd voor het oudergesprek van Sami"

#### Scenario: A sentence without fields
- GIVEN the template "Je uren van vandaag zijn nog niet geschreven"
- WHEN the overview renders the task
- THEN the card reads "Je uren van vandaag zijn nog niet geschreven"

### Requirement: A dated row may say when its status was set

A collection block with `display: rows` MAY declare `statusNoteAtField`, a date-time field. The line under the status MUST then read the `statusNoteField` value, a comma, and the moment: "vandaag" and the time when it is today, else the day and month and the time ("1 oktober 8:20 uur"). Without a moment the line MUST be the name alone; without a name, the moment alone. The normaliser MUST keep `statusNoteAtField` like the other rows keys.

#### Scenario: Goedgekeurd by the teacher, with the time
- GIVEN Vera's absence report with status "Goedgekeurd", `decidedBy` "Meester Daan" and `decidedAt` 1 October 2026 08:20
- AND the rows block declares `statusNoteField: decidedBy` and `statusNoteAtField: decidedAt`
- WHEN the guardian opens Afwezigheid on 5 October
- THEN the row reads "Goedgekeurd" with "Meester Daan, 1 oktober 8:20 uur" under it, and a report decided that morning reads "Juf Esra, vandaag 8:12 uur"

### Requirement: A dated row may show an amount

A collection block with `display: rows` MAY declare `amountField`, a numeric field of the collection. Each row MUST then show that value as an amount in euros above its status ("€ 185,00" on a Dutch page, "€185.00" on an English one); a row without a number there MUST show no amount. The normaliser MUST keep `amountField` like the other rows keys, and only when the collection projects that field.

#### Scenario: Wilma's open invoice on Mijn Zuidwaard
- GIVEN the invoicing app's rows block over the customer's invoices declares `amountField: grossAmount` and `statusField: lifecycleState`
- WHEN Wilma Brands opens her overview
- THEN the thermostat invoice reads "VF-2026-0318", "€ 185,00" and "Open", as board zuidwaard/PtOverview draws the Facturen card

### Requirement: A dated row may be titled by its day and offer its row actions

A collection block with `display: rows` MAY declare `titleDateField`, a date or date-time field of the collection. Each row's title MUST then lead with that day in words in the page language ("Dinsdag 6 oktober", "Tuesday 6 October"; with the year when it is not this year), followed by its other title after a comma; a row without a date there MUST show no day. The normaliser MUST keep `titleDateField` like the other rows keys, and only when the collection projects that field.

A rows block MUST draw the collection's row actions (endpoint row actions and updates) as buttons on each row that offers them (`rowWhen`, `availableWhen`), with the `unavailableReasonField` text where one is not offered, and a click MUST run the same step as the table's button. An endpoint row action MAY declare `rowLabel` (at most 500 characters), its button's words on one row: each `{field}` is filled from the row, `{field:day}` as the day in words in the middle of a sentence ("dinsdag 6 oktober"); when a place it names is empty on the row, the button MUST read the action's `label`. The normaliser MUST drop a `rowLabel` that is not non-blank text, and from any other kind of action. A click on such a button MUST open the same step below the block as a table row action does; that step MUST NOT ask for the action's `rowField` or `subjectField`, which the row and the signed-in resident fill in.

On a record page, a rows block over the page's own record collection MUST let the resident open a row's record from its title, as a table row does ("Wiskunde A" in Mijn vakken opens that subject).

#### Scenario: Fenna picks the date of her support lesson
- GIVEN learniq's support-lesson rows block on Fenna's Wiskunde A page declares `titleDateField: startsAt`, and its sign-up action `rowLabel: "Sign up for {startsAt:day}"` (Dutch "Inschrijven voor {startsAt:day}")
- WHEN Fenna opens the page
- THEN the lesson of 6 October reads "Dinsdag 6 oktober" with "Inschrijven voor dinsdag 6 oktober" under it, and the full Thursday reads "Donderdag 8 oktober" with no button, as board vaartveld/Detail draws them
- AND "Inschrijven voor dinsdag 6 oktober" opens the confirm step with no field to fill in, and "Verder" signs her up for that date

### Requirement: A dated row may write its sub line as a sentence with fields

A collection block with `display: rows` MAY declare `subtitleTemplate`, a sentence of at most 200 characters naming row fields in braces, and `subtitleTemplates`, a map from a stored `statusField` value to such a sentence (at most 20). Portaliq MUST keep each by the rule a row's `titleTemplate` follows (every name a field the collection projects) and MUST drop them from any other display. The site MUST write a row's sub line from the `subtitleTemplates` entry for the row's status, else from `subtitleTemplate`: each part between " · " filled from the row, a part naming a field the row leaves empty left out, and a date written as a day in words ("28 november", with the year when it is not this year's). Without a sentence, or when no part fills, the sub line MUST stay `subtitleField`.

#### Scenario: Wilma's invoices on Mijn Zuidwaard
- GIVEN the invoicing app's rows block declares `subtitleTemplate` "factuur {invoiceNumber} · {invoiceDate} · betalen voor {dueDate}" and for `paid` "factuur {invoiceNumber} · {invoiceDate}"
- WHEN Wilma Brands opens her overview on 3 December 2026
- THEN her open invoice reads "factuur 2026-0944 · 28 november · betalen voor 12 december" and her paid one "factuur 2026-0917 · 7 november", as board zuidwaard/PtOverview draws the Facturen card

### Requirement: A dated row's sentence may name a path into a field

A place in a `display: rows` block's `titleTemplate`, `subtitleTemplate` or `subtitleTemplates` sentence MAY name a path into a field: the field name followed by at most three `.key` or `.index` steps ("{invoiceLines.0.itemName}"). Portaliq MUST keep such a sentence when the first step of every place is a field the collection projects, and MUST drop it otherwise. The site MUST read the string or number the path ends on (a number in the page's language, a date in words in a sub line); a path that leads nowhere or ends on a structure MUST leave the place empty, so a title falls back to its title fields and a sub-line part is left out. Task title templates are unchanged.

#### Scenario: Wilma's invoice titled by what it is for
- GIVEN the invoicing app's rows block declares `titleFields` invoiceNumber and `titleTemplate` "{invoiceLines.0.itemName}"
- WHEN Wilma Brands opens her overview
- THEN her open invoice is titled "Thermostaat extra zone slaapkamer, meerwerk bij de warmtepomp Dijkweg 14", and an invoice without lines is titled by its number

### Requirement: A contributed page may add its blocks to the overview

A contributed page MAY declare `homeSection: true`. Its blocks MUST then be drawn on /mijn after the home pages (or after the default overview when no contribution has a home page), in contribution order, without the app's name as a heading above them, so one overview can hold parts of several apps while the one home page keeps its greeting as the screen's heading. A `homeSection` page MUST NOT count as a home page. The normaliser MUST keep the key only when it is `true`, and MUST drop it from a page that also declares `home: true`.

#### Scenario: Facturen under Mijn project
- GIVEN the planning app's client overview is the one page with `home: true` and opens with a greeting
- AND the invoicing app declares a page with `homeSection: true` and `menu: false` holding a Facturen rows block
- WHEN Wilma Brands opens /mijn
- THEN she reads "Goedemorgen, Wilma" as the heading, the project and appointments, and under them the Facturen card, with no "Bestellingen en facturen" heading above it

### Requirement: A cta label may name any field of the open record

On a record page a cta label MAY hold `{field}` for any field of the open record besides `{title}`, filled as plain text. A cta MAY declare `labelWhenEmpty` (at most 120 characters); when a field its label names is empty on the open record, that label MUST be shown instead. Without it the empty placeholder is left out.

#### Scenario: Bericht aan meester Daan
- GIVEN Vera's page with a cta `route: /mijn/messages`, label "Bericht aan {teacherName}" and `labelWhenEmpty` "Bericht sturen"
- WHEN the guardian opens Vera, whose `teacherName` is "Meester Daan"
- THEN the button reads "Bericht aan Meester Daan"
- AND on the page of a child without a teacher it reads "Bericht sturen"
- @e2e exclude covered by tests/mijn-wave6.spec.mjs 'a cta label names any field of the open record, or falls back when it is empty (wilgenboom/Detail)' (node)

### Requirement: A message button opens the form with its teacher chosen

A cta block MAY declare `messageTo`, the name of a field of the open record that holds a staff member's reference. Opening such a cta on a record page MUST keep the open record and that staff member for the browser tab, and the messages page MUST, once, open its form with the matching contact chosen in "Aan" and the form in view. When no contact matches both, it MUST choose the record's contact if there is exactly one, and no one when the record offers several. When the record offers no contact at all, it MUST choose that staff member's contact on another of the resident's records (the first, when several offer them), and no one when none does. A `messageTo` that is not a plain field name MUST be dropped.

#### Scenario: Bericht aan meester Daan opens the form with the teacher chosen
- GIVEN Vera's page with a cta `route: /mijn/messages`, label "Bericht aan {teacherName}" and `messageTo: teacherRef`, and Vera's record with `teacherRef` meester Daan
- WHEN her father presses "Bericht aan Meester Daan"
- THEN the messages page opens with "Meester Daan, over Vera" chosen in "Aan"
- AND opening the messages page again later chooses no one
- @e2e exclude covered by tests/site-messages-per-record.spec.mjs '"Bericht aan meester Daan" opens the form with meester Daan chosen' (node)

#### Scenario: Stuur meneer Bos een bericht on a subject page
- GIVEN Fenna's subject page Wiskunde A, a final grade with `teacherRef` Sander Bos, and Fenna's contacts naming Sander Bos on her class 3HV-B
- WHEN she presses "Stuur Sander Bos een bericht"
- THEN the messages page opens with "Sander Bos, over Fenna (3HV-B)" chosen in "Aan"
- AND a teacher none of her records offers chooses no one
- @e2e exclude covered by tests/site-messages-per-record.spec.mjs '"Stuur meneer Bos een bericht" on a subject page chooses that teacher on her class' (node)

#### Scenario: Before the first message
- GIVEN Fatima has no conversation yet and learniq's `parentChildren` collection declares `contacts`
- WHEN she presses "Bericht aan Meester Daan" on Vera's page
- THEN the messages page opens (it is in her navigation because a collection names whom she may write to), not the overview

### Requirement: A column may render its value as a QR code

A collection column MAY declare `render: qr`. The normaliser MUST keep `qr` as a render kind. A `link` or `qr` column MAY declare `linkLabel`; the normaliser MUST keep it trimmed when it is a string of 1 to 60 characters and MUST drop it otherwise, and MUST drop it on a column of any other render kind. The rest of the column MUST be kept either way.

#### Scenario: learniq's wallet column keeps its render and its words
- GIVEN learniq's `participantCertificates` collection declares a column `{field: "walletOfferUri", label: "Wallet", render: "qr", linkLabel: "Add to wallet"}`
- WHEN the manifest is normalised
- THEN the column carries `render: qr` and `linkLabel: "Add to wallet"`
- @e2e exclude server normaliser, covered by PHPUnit `CollectionConfigNormaliserTest::testAQrColumnKeepsItsLinkLabel`

#### Scenario: A malformed or misplaced link label is dropped
- GIVEN a `qr` column with `linkLabel` as an empty string, a number or 61 characters, and a `badge` column with `linkLabel: "Open"`
- WHEN the manifest is normalised
- THEN neither column has `linkLabel` and both keep their field, label and render
- @e2e exclude server normaliser, covered by PHPUnit `CollectionConfigNormaliserTest::testAMalformedLinkLabelIsDropped`

### Requirement: The site only draws a QR code for an allowed address

The site MUST draw a code and a link for a `qr` value only when it is an `http` or `https` address, a site-relative path, an `openid-credential-offer://` address or an `openid4vp://` address. A site-relative path MUST be encoded as the full address on the site's own origin. Any other value MUST render as plain text, with no code and no link. An empty value MUST render nothing.

#### Scenario: A wallet offer is drawn
- GIVEN a certificate row whose `walletOfferUri` is `openid-credential-offer://?credential_offer_uri=https%3A%2F%2Fexample.org%2Foffers%2F42`
- WHEN the participant opens it on the detail card
- THEN the card shows a QR code that encodes exactly that address, and a link "Add to wallet" to it

#### Scenario: A script address is never drawn
- GIVEN a `qr` value `javascript:alert(1)`
- WHEN the row is rendered
- THEN the cell shows the text and contains no code and no link

#### Scenario: A path becomes a full address
- GIVEN a site at `https://portaal.example.nl/` and a `qr` value `/zaken/123`
- WHEN the detail card is rendered
- THEN the code encodes `https://portaal.example.nl/zaken/123`

#### Scenario: No offer, no code
- GIVEN a certificate whose `walletOfferUri` is empty
- WHEN the participant opens "My certificates"
- THEN that row's wallet cell is empty and has no button

### Requirement: The record page shows the code, the table opens it on request

On the detail card a `qr` field MUST show the code, the link and, under them, the address as selectable plain text and the caption "Scan this code with your phone". In a table a `qr` cell MUST show the link and a button "Show QR code" with `aria-expanded`, which opens the code, the address and the caption in the cell and then reads "Hide QR code". The link's words MUST be `linkLabel` when declared, else the address.

#### Scenario: The participant opens the code from the table
- GIVEN "My certificates" as a table with two certificates that have an open offer
- WHEN the participant presses "Show QR code" on the first row
- THEN that row shows its code, its address and the caption, the button reads "Hide QR code" with `aria-expanded="true"`, and the second row shows no code

### Requirement: The code is readable by a camera and by a screen reader

The code MUST be drawn in the browser as an inline SVG, without sending the value to any other server. It MUST use error correction level M, a quiet zone of four modules, black modules on a white field that includes the quiet zone, in every theme and in dark mode, and at least 160 CSS pixels wide on the detail card and 128 in a table. The SVG MUST have `role="img"` and the accessible name "QR code for: " followed by the column's `linkLabel`, else its `label`, else the field name in words. The caption and the link MUST meet WCAG 2.2 AA contrast through theme variables. A value too long to encode at level M MUST render as the link and the address only.

#### Scenario: Dark mode does not invert the code
- GIVEN the site in dark mode with an NL Design System theme
- WHEN a detail card with a `qr` field is rendered
- THEN the code's field is `#fff` and its modules are `#000`

#### Scenario: A screen reader hears what the code opens
- GIVEN the wallet column with `linkLabel: "Add to wallet"`
- WHEN a screen reader reaches the code
- THEN it announces an image named "QR code for: Add to wallet"

#### Scenario: Nothing leaves the page
- GIVEN a detail card with a `qr` field
- WHEN it is rendered
- THEN no network request carries the value

### Requirement: A listed document's download conditions are read and accepted through the app's hooks

A collection's `documents` declaration MAY name a `terms` hook and an `accept` hook, each a plain method name on the contributing app's provider. Portaliq MUST call them only for a document the app lists on an object proven to be the subject's own, with the session's subject (never one taken from the request). `terms` answers whether the document may be opened now and the conditions in force with their version; portaliq MUST pass on only `mayDownload`, `message` and `agreement`. `accept` records the subject's acceptance of the version shown; anything but exactly true MUST be treated as not recorded. The `opened` hook still decides every download.

#### Scenario: A released decision with download conditions
- **GIVEN** filinq lists a released decision whose download agreement version v2 the resident has not accepted
- **WHEN** the resident presses Downloaden
- **THEN** the conditions of version v2 are shown with "Akkoord en downloaden", and the file downloads only after the acceptance is recorded
- @e2e exclude covered by tests/mijn-documents.spec.mjs 'a document with download conditions shows them first and downloads after Accept (document-download-terms)' (node)

#### Scenario: The conditions changed meanwhile
- **GIVEN** the resident was shown version v1 and filinq's agreement moved on to v2
- **WHEN** the resident accepts
- **THEN** the acceptance is refused with a sentence and nothing downloads
- @e2e exclude asserted in PHPUnit `PortalCollectionDocumentsControllerTest::testAcceptingAnswersWhetherItWasRecorded` and the node test

### Requirement: A calendar block may draw a day as a timetable

A `calendar` block MAY declare `display: timetable` and an optional `firstLabel` of at most 60 characters. A calendar source MAY name a `noteField`, a `statusField` and a `cancelledWhen` rule (`{field, in}` with at least one non-empty string). The server MUST drop a key that does not fit and keep the block; `firstLabel` MUST be kept only on a timetable.

The site MUST then draw one day: each item with its start and end time, its number in the day, its title, its meta line and its note, in time order. A gap of five minutes or more between two items MUST show as a break with its length in minutes. An item whose `statusField` value has a word in the collection's value labels MUST show that word as a pill; a value without a word MUST show no pill. An item that matches `cancelledWhen` MUST be struck through and MUST carry the pill "Vervalt" ("Cancelled"), so the change never rests on colour or line style alone. The first item that is not cancelled MUST carry `firstLabel` when one is declared. One line MUST say how many items the day has, how many are changed or cancelled, and when the last item that still takes place ends. With `range: week` the site MUST offer Monday to Friday of the current week as day tiles (a weekend day only when an item falls on it), each a button that says its full date and how many items it holds, and MUST open on today when today is one of the tiles.

#### Scenario: Monday's timetable with two changes
- GIVEN a source with seven items on Monday 5 October, one whose `statusField` reads "Ander lokaal" and one that matches `cancelledWhen`
- WHEN the timetable renders on that day
- THEN it shows seven numbered rows with three breaks, the "Ander lokaal" pill on the changed row, the cancelled row struck through with "Vervalt", and the line "7 lesuren · 2 wijzigingen · uit om 14.20 uur"

#### Scenario: A code without a word draws no pill
- GIVEN an item whose `statusField` holds `teacher-absence` and the collection gives that value no word
- WHEN the timetable renders
- THEN the item shows no pill unless it is cancelled

#### Scenario: The week as day tiles
- GIVEN a timetable with `range: week` on Monday 5 October
- WHEN it renders
- THEN it shows five day tiles, Monday pressed, and choosing Tuesday shows Tuesday's items

#### Scenario: A key that does not fit
- GIVEN a calendar block with `display: agenda`, a `firstLabel` and a source whose `cancelledWhen` lists no value
- WHEN the manifest is normalised
- THEN the block keeps its sources and has no `display`, no `firstLabel` and no `cancelledWhen`
- @e2e exclude covered by TimetableKeysTest::testWhatDoesNotFitIsDropped (phpunit)

### Requirement: A create or endpoint action MAY run in steps with a review, a draft and a confirmation (REQ-SMF-020)

The contribution contract MUST accept on a create action and on an endpoint action with `fields`: `steps` (`[{ id, title, description?, fields[], review? }]`), `draft` (`{ retentionDays }`, an integer 1 to 90) and `confirmation` (`{ title, body?, next? }`). A step MUST be kept only when every field it names is one of the action's fields. The site MUST render such an action with the step flow of REQ-SMF-010 and REQ-SMF-011.

#### Scenario: The Woo request in four steps
- GIVEN dossiq's `startWooVerzoekAlgemeen` declares steps "Uw vraag", "Periode en documenten", "Uw gegevens" and a review step "Controleren en versturen"
- WHEN the resident opens the action on a site page
- THEN the form shows "Stap 1 van 4: uw vraag" and a progress list of four steps

#### Scenario: A step naming a field the action lacks is dropped
- GIVEN a step whose `fields` include `iban` and the action has no field `iban`
- WHEN the contribution is normalised
- THEN that step is dropped and its other fields go to the last step

#### Scenario: A review step carries no fields
- GIVEN an action whose last step "Controleren en versturen" declares `review: true`
- WHEN the contribution is normalised and the action renders
- THEN that step carries no fields
- AND it is rendered as the review of REQ-SMF-011

#### Scenario: Fields in no step go in a last step of their own
- GIVEN an action whose `fields` hold `toelichting` and whose steps do not name it
- WHEN the contribution is normalised
- THEN `toelichting` is placed in a last step of its own

#### Scenario: The Woo endpoint action runs in steps
- GIVEN dossiq's `startWooVerzoek` is an endpoint action posting to `/api/portal/woo-verzoek` and declares the four steps
- WHEN the contribution is normalised
- THEN the action keeps its `steps`, `draft` and `confirmation`
- @e2e exclude covered by FormStepsApplyTest::testTheWooEndpointActionKeepsItsStepsDraftAndConfirmation (phpunit)

### Requirement: An action may name its required fields (REQ-SMF-023)

Ruben decided on 3 October 2026: "Let an action name its required fields". A create action, and an endpoint action with `fields`, MAY declare `requiredFields`, a list of field names. The contract MUST keep only names in the action's own `fields` that are not a file field and that the server does not fill itself, and drop a malformed list whole. It MUST write as `fieldConfigs.<field>.required: true` the names kept and, on a create action, the fields its schema requires.

#### Scenario: learniq books a conference time
- GIVEN learniq's create action `bookConferenceSlot` on `conference-signup`, whose schema requires nothing, with `fields` `learnerRef`, `slotId` and `notes` and `requiredFields: [learnerRef, slotId]`
- WHEN the contribution is normalised
- THEN `learnerRef` and `slotId` carry `required: true`
- AND `notes` reads "(niet verplicht)"
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testBookConferenceSlotRequiresTheChildAndTheTime`

#### Scenario: learniq signs up for a conference round
- GIVEN learniq's create action `createConferenceSignup` with `requiredFields: [conferenceRoundId, learnerRef]`
- WHEN the contribution is normalised
- THEN `conferenceRoundId` and `learnerRef` carry `required: true`
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testCreateConferenceSignupRequiresTheRoundAndTheChild`

#### Scenario: dossiq's Woo request names five fields
- GIVEN dossiq's endpoint action `startWooVerzoekAlgemeen`, which names no schema, declares `requiredFields` `onderwerp`, `omschrijving`, `periodeVan`, `documentSoorten`, `verzoekerNaam` and `verzoekerEmail`
- WHEN the contribution is normalised
- THEN those six fields carry `required: true`
- AND `periodeTot`, `toelichting` and `verzoekerType` read "(niet verplicht)"
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testTheWooRequestNamesItsFiveFields`

#### Scenario: An action cannot require a field it does not ask for
- GIVEN an action whose `requiredFields` names `bsn`, which is not in its `fields`, and a file field
- WHEN the contribution is normalised
- THEN neither is kept in `requiredFields` and neither carries `required`
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testOnlyTheActionsOwnAskedFieldsCanBeRequired`

#### Scenario: A field the server fills cannot be required
- GIVEN an action whose `requiredFields` names `status`, a key of its `defaults`, and its `subjectField`
- WHEN the contribution is normalised
- THEN neither is kept in `requiredFields` and neither carries `required`

#### Scenario: A malformed list is dropped whole
- GIVEN an action whose `requiredFields` is the text `"onderwerp"` instead of a list
- WHEN the contribution is normalised
- THEN the action keeps no `requiredFields` and no field carries `required` from it

#### Scenario: A schema-required field cannot be made optional
- GIVEN a create action whose schema requires `dateFrom` and whose `fieldConfigs.dateFrom` says `required: false`
- WHEN the contribution is normalised
- THEN `dateFrom` carries `required: true`
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testASchemaRequiredFieldCanNeverBeOptional`

#### Scenario: Config alone still requires nothing
- GIVEN an endpoint action without a schema whose `fieldConfigs.periodeTot.required` is `true` and whose `requiredFields` leaves `periodeTot` out
- WHEN the contribution is normalised
- THEN `periodeTot` carries no `required`
- @e2e exclude normalisation, covered by PHPUnit `RequiredFieldsNormaliserTest::testTheWooRequestNamesItsFiveFields`

#### Scenario: The site marks a required field
- GIVEN an action that names `slotId` in `requiredFields` and declares `requiredMessage: "Kies een tijd"` on it
- WHEN the form renders and is sent with `slotId` empty
- THEN `slotId` carries no "(niet verplicht)" and has `aria-required` (REQ-SMF-001)
- AND the error summary links "Kies een tijd" (REQ-SMF-006)

### Requirement: The server MUST refuse a submit that leaves a required field empty (REQ-SMF-024)

A required field is never only a marker in the form. Portaliq MUST check every required field of the action on the server before it writes or forwards anything, for every kind of action. A field that is absent, null, blank text or an empty list MUST refuse the submit with status 400, `error: required_missing` and `errors` holding one entry per empty field. Nothing MUST be written, audited or forwarded on a refusal.

#### Scenario: A booking without a time is refused before the write
- GIVEN learniq's `bookConferenceSlot` requires `slotId` and declares `requiredMessage: "Kies een tijd"` on it
- WHEN a guardian's create arrives with `slotId` blank
- THEN portaliq answers 400 with `errors: {slotId: "Kies een tijd"}`
- AND no object is written
- @e2e exclude server guard, covered by PHPUnit `ContributionControllerRequiredFieldsTest::testACreateWithAnEmptyRequiredFieldIsRefusedBeforeTheWrite`

#### Scenario: A Woo request without a subject is refused before the forward
- GIVEN dossiq's Woo endpoint action requires `onderwerp`
- WHEN a resident sends it without `onderwerp`
- THEN portaliq answers 400 naming `onderwerp`
- AND nothing is audited or forwarded to dossiq
- @e2e exclude server guard, covered by PHPUnit `ContributionControllerRequiredFieldsTest::testAnEndpointActionIsRefusedBeforeTheForward` and `PortalRowActionControllerTest::testAnEmptyRequiredFieldIsRefusedBeforeTheForward`

#### Scenario: Every kind of action is checked
- GIVEN a required field left empty
- WHEN it arrives on a signed-in create, an anonymous create, an endpoint action, a row or attached action, or a guest action
- THEN each answers 400 with `error: required_missing` before anything is written or forwarded
- @e2e exclude covered by ContributionControllerRequiredFieldsTest::testACreateWithAnEmptyRequiredFieldIsRefusedBeforeTheWrite, ContributionControllerRequiredFieldsTest::testAnAnonymousCreateIsRefusedToo, ContributionControllerRequiredFieldsTest::testAnEndpointActionIsRefusedBeforeTheForward, PortalRowActionControllerTest::testAnEmptyRequiredFieldIsRefusedBeforeTheForward and GuestActionControllerTest::testAnEmptyRequiredFieldIsRefusedBeforeTheForward (phpunit)

#### Scenario: Without its own message the entry is empty
- GIVEN a required `onderwerp` without a `requiredMessage`
- WHEN the submit is refused
- THEN `errors.onderwerp` is empty text, for the site to word
- AND the site shows the message in its error summary (REQ-SMF-002) and under the field

#### Scenario: The refusal shows in the summary
- GIVEN a page that still holds an older manifest, so the form let `slotId` through empty
- WHEN the server refuses with `errors: {slotId: ""}`
- THEN the error summary links "Tijd is verplicht." and takes focus
- @e2e exclude the GIVEN is a page still holding an older manifest while the server already refuses the field; a browser run against one current server cannot produce that skew (client mapping in `tests/site-form-widgets.spec.mjs`)

### Requirement: A draft of a create action MUST be the record itself, in status draft, and only its resident's (REQ-SMF-021)

For a create action with `draft`, the site MUST offer "Opslaan en later verdergaan" to a signed-in resident. The draft MUST be the object the action creates, saved in its destination with OpenRegister status `draft` (decision 180, amended by submit-creates-the-case-directly), owned by `portal:<subjectRef>` so only that resident reads, saves, sends or discards it (decision 195). Portaliq MUST keep no draft store of its own.

#### Scenario: Sanne continues her Woo request
- GIVEN Sanne saved a Woo request draft on 2 October 2026 and the action keeps drafts 30 days
- WHEN she opens the action on 5 October 2026
- THEN the first step with a missing answer opens with her answers; in Mijn zaken the draft reads "nog niet ingediend" with "Formulier afmaken" (board MyCases)
- AND dossiq holds the case in status `draft`, without a case number, hidden from staff work lists unless they filter for drafts

#### Scenario: A draft may miss answers but not hold a wrong kind
- GIVEN Sanne's draft without a start date and with the text "morgen" in the date field `periodeTot`
- WHEN she saves the draft
- THEN the missing start date is accepted
- AND `periodeTot` is refused on its field

#### Scenario: A saved draft reads "Voorlopig" and its files go with it
- GIVEN Sanne picked one file and saved the draft
- WHEN the draft shows on the site
- THEN it reads "Voorlopig" (decision 200), without a case number or received moment (decision 201)
- AND the file is uploaded into the draft

#### Scenario: No draft for a signed-out visitor or an endpoint action
- GIVEN a signed-out visitor on a create action with `draft`, or a resident on an endpoint action
- WHEN the form renders
- THEN it offers no "Opslaan en later verdergaan" (anonymous drafts wait on Q-openregister-F2; an endpoint action has no destination object)

#### Scenario: Another resident cannot read the draft
- GIVEN Sanne's draft exists
- WHEN another signed-in resident asks for drafts of the same action
- THEN they receive none

#### Scenario: A draft expires
- GIVEN a draft last changed 31 days ago on an action with `retentionDays: 30`
- WHEN Sanne opens the action
- THEN no draft is offered and the draft is discarded
- @e2e exclude covered by ActionDraftTest::testADraftThirtyOneDaysOldIsGoneWithOrWithoutItsOwnRetention (phpunit)

#### Scenario: Without its own retention a draft keeps 30 days
- GIVEN an action with `draft` that names no `retentionDays`, and a draft last changed 31 days ago
- WHEN Sanne opens the action
- THEN the draft reads as gone (decision 201)
- @e2e exclude covered by ActionDraftTest::testADraftThirtyOneDaysOldIsGoneWithOrWithoutItsOwnRetention (phpunit)

#### Scenario: Sending makes it definitive
- GIVEN Sanne's draft now holds every required answer
- WHEN she sends the action
- THEN the same object leaves `draft` and gets its case number, and no second object is created

### Requirement: A create or endpoint action MAY word its own confirmation (REQ-SMF-022)

A create or endpoint action MAY declare `confirmation` with `title`, `body` and `next`. The site MUST fill `{identifier}` and `{deadline}` from the action's answer. It MUST leave out a sentence whose placeholder has no value. Without `confirmation` the site MUST show `successMessage` as before.

#### Scenario: No deadline yet
- GIVEN the confirmation body "Uw zaaknummer is {identifier}. U krijgt uiterlijk {deadline} antwoord."
- AND the answer carries `identifier: 2026-0003` and no `deadline`
- WHEN the confirmation renders
- THEN it reads "Uw zaaknummer is 2026-0003." and nothing about a deadline

### Requirement: A collection field must read under its schema title when the app gave no label

When a contribution's collection names a schema, the portal MUST give every projected field that
has no label in `fieldConfigs` the schema property's `title` as its label, when that title is a
non-blank string of at most 200 characters. A label the app declared MUST NOT be replaced. A table
header MUST read the column's own label, else the field's label, else the field key written as
words; it MUST NOT show the raw key.

#### Scenario: A table without declared columns
- GIVEN a grades collection on schema `grade-entry` whose property `courseName` has the title "Vak", projecting `courseName` and `value`, with no `columns`
- WHEN the pupil opens the grades table
- THEN the first header reads "Vak", not "courseName" or "Course name"

#### Scenario: The app labelled the field
- GIVEN the same collection with `fieldConfigs.courseName.label` "Onderwerp"
- WHEN the manifest is normalised
- THEN the label stays "Onderwerp"

#### Scenario: No schema to read
- GIVEN a collection whose schema cannot be read
- WHEN the manifest is normalised
- THEN its `fieldConfigs` are unchanged
- @e2e exclude covered by tests/Unit/Contribution/CollectionSchemaLabelsTest.php::testNoReaderChangesNothing (phpunit)

### Requirement: A field without a declared column must read its value labels

When a collection declares no `columns`, the portal derives its columns from the fields the rows
carry. A derived column MUST carry the field's `fieldConfigs.<field>.valueLabels` when the app
declared them, so a stored value reads as the app's word for it, exactly as it does in a declared
column and on the detail card. A field without value labels MUST read as before.

#### Scenario: An absence list without columns
- GIVEN an absences collection with no `columns`, whose `fieldConfigs.status.valueLabels` maps `approved` to "Goedgekeurd"
- WHEN the pupil opens the absences table
- THEN the status cell reads "Goedgekeurd", not "approved"

### Requirement: An action may sum up the answers in one sentence

A create action, or an endpoint action with `fields`, MAY declare `answerSummary` with a `template` of at most 300 characters, an optional `label` and optional `phrases` (`{field: {answer: words}}`). Every `{field}` in the template MUST be one of the action's own fields; otherwise the summary MUST be dropped whole. A template that names no field MUST be dropped. The form MUST show the sentence, with its label, above the send button on a one-page form and on the review step of a stepped form, once every answer the template names is given, in a polite live region. Each placeholder MUST read as the phrase for that answer, else the label of the chosen option, else, for a date answer (`yyyy-mm-dd`), "vandaag", "morgen" or "gisteren" or the weekday, day and month in the page language (with the year only when it is not this year), else the answer as given, and the sentence MUST be rendered as text. After sending, the confirmation MUST show the sentence as it stood when sent. The key `summary` is the start tile's plain sentence (decision 127, site-nlds-widget-palette REQ-SNW-020); an object an app still declares under `summary` MUST be read as `answerSummary`, and a stored contribution that holds it MUST have it moved to `answerSummary` on upgrade.

#### Scenario: Reporting a child absent
- GIVEN an absence action with `answerSummary: {label: "U meldt", template: "{learner} is {when} {reason}.", phrases: {when: {today: "vandaag de hele dag"}, reason: {sick: "ziek"}}}`
- WHEN a parent picks Sami, today and sick
- THEN the form shows "U MELDT" and "Sami is vandaag de hele dag ziek." above the send button
- AND the confirmation shows the same sentence

#### Scenario: An answer is still missing
- GIVEN the same action and only Sami and today picked
- WHEN the form renders
- THEN no sentence shows

#### Scenario: A placeholder for a field the action does not send
- GIVEN a summary whose template names `{bsn}`, which is not one of the action's fields
- WHEN the contribution is normalised
- THEN the action carries no summary
- @e2e exclude covered by FormStepsApplyTest::testASummaryNamingAFieldTheActionDoesNotSendIsDropped (phpunit)

#### Scenario: A date answer
- GIVEN a summary with `{when}` and no phrase for it, on Monday 5 October 2026
- WHEN the parent picks Monday 12 October in the date choices
- THEN `{when}` reads "maandag 12 oktober", and picking today reads "vandaag"

#### Scenario: The old object shape under summary
@e2e exclude covered by tests/Unit/Contribution/ActionConfigNormaliserTest.php::testTheOldObjectSummaryMovesToAnswerSummary (phpunit)
- GIVEN an app that still declares the sentence object under `summary`
- WHEN the contribution is normalised, or a stored contribution is upgraded
- THEN the action carries the sentence under `answerSummary` and no object under `summary`
- @e2e exclude covered by FormStepsApplyTest::testCreateActionKeepsSoundDeclarations and MoveActionSummarySentenceTest::testTheOldSentenceObjectMovesAndTheRecordFitsTheSchema (phpunit)

### Requirement: A card may say where its record stands today

A `cards` collection block MAY declare `status`: a collection of the same contribution,
`matchField`, `fromField` and `toField` fields that collection projects, a `label` and `tone`, and
optionally `otherLabel`, `otherTone`, an `only` filter and `schoolDaysOnly`. Portaliq MUST keep the
declaration only when it is whole and well formed, and drop it otherwise. The site MUST show
`label` on a card when a row of that collection whose `matchField` is the card's id, passing
`only`, covers today; else `otherLabel` when declared. A row without a `toField` value covers every day from its `fromField` day on, until it gets an end. It MUST show nothing on a Saturday or Sunday
when `schoolDaysOnly` is set, and nothing while the rows load or after their read failed.

#### Scenario: Reported sick today
- GIVEN Sam's card and a submitted absence report for Sam from 6 to 6 October
- WHEN the guardian opens the overview on Tuesday 6 October
- THEN Sam's card shows "Ziek gemeld" as a warning chip

#### Scenario: A report without an end day stays open
- GIVEN a submitted absence report for Sam from Monday 5 October without an end day
- WHEN the guardian opens the overview on Tuesday 6 October
- THEN Sam's card shows "Ziek gemeld"

#### Scenario: Another school day
- GIVEN no report for Sam covers today, or only a rejected one
- WHEN the overview opens on a weekday
- THEN Sam's card shows "Op school"

#### Scenario: Weekend
- GIVEN `schoolDaysOnly`
- WHEN the overview opens on Saturday
- THEN no card shows a chip

#### Scenario: A half declaration
- GIVEN a `status` whose `fromField` the collection does not project
- WHEN the manifest is normalised
- THEN the block has no `status`

### Requirement: A repeated submission carries the same key (REQ-AFS-001)

A stepped form that sends through an endpoint action or an endpoint row action SHALL make one submission key when it opens and SHALL send it, as the `Idempotency-Key` header, with every send of the same answers, until a send succeeds; after a successful send it SHALL make a new key. Portaliq SHALL relay the key to the domain endpoint only when it is 16 to 128 characters of `A-Z`, `a-z`, `0-9`, `_` and `-`, and SHALL leave any other value out of the forward. Portaliq SHALL NOT read or store the key itself: answering a repeated key with the first send's result is the domain app's.

#### Scenario: A resident sends again after a slow answer

- **GIVEN** a resident who opened the Woo request form on a dossier
- **WHEN** they send it, the answer is late, and they send it again
- **THEN** both sends carry the same `Idempotency-Key`, and dossiq answers the second with the case the first made

#### Scenario: A malformed key is not forwarded
<!-- @e2e exclude A header a browser form never makes; pinned by PortalActionForwarderTest::testTheSubmissionKeyIsRelayedAndAMalformedOneIsDropped. -->

- **GIVEN** a request whose `Idempotency-Key` is `not a key; drop table`
- **WHEN** portaliq forwards the action
- **THEN** the forward carries no `Idempotency-Key`

### Requirement: A forward that times out says the request may still be processing (REQ-AFS-002)

The server-to-server action forward SHALL wait up to 30 seconds. When the domain app does not answer in time, the action, row-action and guest-action forwards SHALL answer 504 `{error: forward_timeout}`; any other transport failure SHALL stay 502 `{error: forward_failed}`. A form that gets 504, or `{error: submission_processing}` from the domain app, SHALL NOT say the save failed: it SHALL say the request may still be processing, and link to Mijn zaken in the page's portal and addressing.

#### Scenario: The answer is late
<!-- @e2e exclude Needs a domain app slower than 30 s; pinned by ContributionControllerTest::testActionThatTimesOutIs504ForwardTimeout, PortalActionForwarderTest::testATimeoutIsToldApartFromAFailure and tests/schema-form.spec.mjs. -->

- **GIVEN** a domain app that answers after the forward timed out
- **WHEN** the resident sends the form
- **THEN** the form reads "Uw verzoek wordt misschien nog verwerkt. Kijk over een paar minuten in Mijn zaken voordat u het opnieuw verstuurt." with the link "Naar Mijn zaken"
- **AND** not "Opslaan is niet gelukt"

#### Scenario: A refused connection is still a failure
<!-- @e2e exclude Transport fault; pinned by ContributionControllerTest::testActionTransportFailureIs502ForwardFailed. -->

- **GIVEN** a domain endpoint that refuses the connection
- **WHEN** the action is forwarded
- **THEN** the answer is 502 `forward_failed`

### Requirement: An endpoint row action may carry the files the resident adds (REQ-RAF-001)

An endpoint row action MAY declare `files: {field, max?, maxBytes?}`. The portal SHALL keep the declaration only on an endpoint row action whose `field` is a plain field name that is neither one of the action's `fields` nor its `rowField`, with `max` a positive integer of at most 10 (default 5) and `maxBytes` a positive integer of at most 26214400 (default 10485760); any other declaration SHALL be dropped. The confirmation dialog SHALL then offer a file input and SHALL refuse, before sending, more than `max` files or a file over `maxBytes`. The row-scoped forward SHALL read the uploads under `field` only for an action that keeps the declaration, SHALL answer 422 with `too_many_files` or `file_too_large` before the audit and the forward, and SHALL forward the action's whitelisted fields and the files as one multipart request, each file as a part named `<field>[]` with its own name and type, through the same assertion-signed, instance-local forward. Without files the forward SHALL stay the JSON body it was.

#### Scenario: A requester answers a question with a scan
<!-- @e2e exclude The upload goes through dossiq's live portal route; pinned by PortalRowActionControllerTest::testDeclaredFilesAreForwardedWithTheBody and PortalActionForwarderTest::testFilesGoMultipartBesideTheFields, and the dialog by tests/case-actions-row-inputs.spec.mjs. Live check: task 3.1. -->

- **GIVEN** the row action `beantwoordVraag` with `files: {field: attachments, max: 5}`
- **WHEN** a requester writes an answer, adds `scan.pdf` under "Bestanden toevoegen" and continues
- **THEN** dossiq receives the answer field and `scan.pdf` as the part `attachments[]` in one request

#### Scenario: Too many files are refused before anything is forwarded
<!-- @e2e exclude An API-level refusal the dialog already prevents; pinned by PortalRowActionControllerTest::testTooManyFilesIs422AndNotForwarded and the dialog test. -->

- **GIVEN** an action with `files: {field: attachments, max: 1}`
- **WHEN** two files are posted to the row-scoped forward
- **THEN** the answer is 422 `too_many_files`, nothing is audited and nothing is forwarded

#### Scenario: An action without files stays as it was
<!-- @e2e exclude Unchanged behaviour; pinned by PortalActionForwarderTest::testWithoutFilesTheForwardStaysJson and RowActionFilesTest::testAnActionWithoutFilesReadsNoUploads. -->

- **GIVEN** an endpoint row action without `files`
- **WHEN** a request with an upload is posted to it
- **THEN** the upload is not read and the forward is the JSON body of its fields

### Requirement: A create action may name the field that holds when it was made

A create action MAY declare `createdAtField`, a plain property name. When it does, the portal SHALL write the moment of the create into that field, as ISO 8601, over any value the client sent. A value that is not a plain property name SHALL stamp nothing.

#### Scenario: A question asked on the contact page is dated
- **GIVEN** pipelinq's `askQuestion` declares `createdAtField: occurredAt`
- **WHEN** a resident sends a question at 07:41 UTC on 16 October 2026
- **THEN** the ticket's `occurredAt` is "2026-10-16T07:41:00+00:00"
- @e2e exclude covered by CreateBodyTest::testTheNamedFieldIsStampedWithTheMoment (phpunit)

#### Scenario: The client cannot choose the moment
- **GIVEN** the same action
- **WHEN** the client sends its own `occurredAt`
- **THEN** the stored value is the moment of the create
- @e2e exclude covered by CreateBodyTest::testTheNamedFieldIsStampedWithTheMoment (phpunit)

### Requirement: A dated row may say a different note per status

A collection block with `display: rows` MAY declare `statusNotes`, a map from a stored status value to `{field, atField, template}`. A row whose `statusField` value has an entry MUST read the line under its status from that entry: the `field` value as `{name}`, the `atField` moment as `{date}` (the day in words) and `{time}` (the time of day, "8.12" in Dutch, "8:12" in English), filled into `template`, which the contributing app translates. When the entry's `field` is empty the line MUST be empty. A row whose status has no entry MUST keep the `statusNoteField`/`statusNoteAtField` line. The normaliser MUST keep `statusNotes` on rows only, keep an entry only when its `field` is a field the collection projects, keep `atField` only when projected and `template` only when it is at most 80 characters, and keep at most 20 entries.

#### Scenario: A submitted report says who saw it
- GIVEN Vera's absence report with status "submitted", `seenBy` "Juf Esra" and `seenAt` 5 October 2026 08:12
- AND the rows block declares `statusNotes: {submitted: {field: seenBy, atField: seenAt, template: "Gezien door {name} om {time} uur"}}` beside `statusNoteField: decidedBy`
- WHEN the guardian opens Afwezigheid
- THEN the row reads "Ingediend" with "Gezien door Juf Esra om 8.12 uur" under it
- AND an approved report still reads "Meester Daan, 1 oktober 8:20 uur"

#### Scenario: Nobody has seen the report yet
- GIVEN a submitted report with an empty `seenBy`
- WHEN the guardian opens Afwezigheid
- THEN no line stands under "Ingediend"

### Requirement: An update row action MUST be shown only on the rows its rowWhen names (REQ-URC-001)

A `type: update` row action MAY declare `rowWhen`: `{field, in}` with `field` a
field name and `in` a non-empty list of scalar values. The site SHALL show the
action's button only on a row whose `field` holds one of the listed values. An
update action without `rowWhen` SHALL be shown on every row.

The condition is presentation only. It SHALL NOT be treated as authorisation:
the update itself remains subject to the subject's scope, the action's
`fields` and `set`, and the leaf app's own lifecycle checks, which refuse a
transition the row does not allow whatever `rowWhen` says.

#### Scenario: A guardian sees the cancel only on a time that can still be cancelled
- **GIVEN** learniq's `cancelConferenceTime` with `rowWhen: {field: lifecycle, in: [booked, acknowledged]}`
- **WHEN** the guardian's conference times hold a booked, an acknowledged, a completed, a cancelled and a declined time
- **THEN** only the booked and the acknowledged row show "Cancel this time"

#### Scenario: The server is not asked for permission by the screen
- **GIVEN** the same action and a cancelled time
- **WHEN** a request to cancel that time is sent past the screen
- **THEN** learniq refuses it as it did before; portaliq adds no check of its own
- @e2e exclude The refusal is learniq's (ConferenceSlotBookingSync and its tests); portaliq only stops offering the button.

### Requirement: A malformed row condition MUST be dropped with a warning (REQ-URC-002)

Portaliq SHALL check every action's `rowWhen` before the manifest reaches a
renderer. A key other than `field` and `in` SHALL be dropped and logged as a
warning that names the app and the action. A `rowWhen` on a `type: update`
action that is not an object, has no valid field name, or has an `in` that is
not a non-empty list of scalars SHALL be dropped whole and logged, so the
action is shown on every row as without a condition. On an endpoint row action
a malformed `rowWhen` SHALL be left for the row-action resolver, which keeps the
action from resolving as a row action.

#### Scenario: An unknown operator is dropped and the rest stays
- **GIVEN** `rowWhen: {field: lifecycle, in: [booked], before: bookingClosesAt}` on an update action
- **WHEN** the contribution is normalised
- **THEN** the action keeps `rowWhen: {field: lifecycle, in: [booked]}` and a warning names `before`
- test: PHPUnit `tests/Unit/Contribution/RowWhenNormaliserTest.php` ("drops an unknown operator and keeps the rest")
- @e2e exclude covered by RowWhenNormaliserTest::testDropsAnUnknownOperatorAndKeepsTheRest (phpunit)

#### Scenario: A malformed condition on an update action is dropped
- **GIVEN** `rowWhen: {field: lifecycle, in: []}` on an update action
- **WHEN** the aggregate is built
- **THEN** the action has no `rowWhen` and a warning is logged with the app
- test: PHPUnit `tests/Unit/Contribution/RowWhenNormaliserTest.php` ("drops a malformed condition on an update action") and `tests/Unit/Contribution/PortalContributionRegistryTest.php` ("a malformed row condition is dropped from the aggregate")
- @e2e exclude covered by RowWhenNormaliserTest::testDropsAMalformedConditionOnAnUpdateAction (phpunit)

### Requirement: A grouped collection MAY order its groups by its rows

A contribution collection that keeps `groupByField` MAY declare `groupOrder`. With `groupOrder: 'rows'` the portal MUST show each group where its first row stands in the table's sorted rows (the block's `sort`, else the collection's `defaultSort`, else the order the rows arrived). Without it, or with `groupOrder: 'heading'`, the portal MUST order the groups by their heading, as before. In both orders rows keep their order inside a group and rows without a value come last. The normaliser MUST keep `groupOrder` only when it is `'rows'` or `'heading'` and the collection keeps `groupByField`, and MUST drop it otherwise.

#### Scenario: The certificate that expires first stands on top
- GIVEN learniq's `employerCertificates` declares `defaultSort: { field: expiresAt, direction: asc }`, `groupByField: courseName` and `groupOrder: rows`
- AND the employer's people hold F-gassen until 2027 and BRL 6000-21 until 2028
- WHEN the employer opens "Certificaten"
- THEN the F-gassen group stands above the BRL 6000-21 group

#### Scenario: Without a group order the headings decide
- GIVEN the same collection without `groupOrder`
- WHEN the employer opens "Certificaten"
- THEN the groups read in the order of their headings

#### Scenario: A group order without a group field is dropped
- GIVEN a collection that declares `groupOrder: 'rows'` and no `groupByField`
- WHEN the manifest is normalised
- THEN `groupOrder` is dropped
- @e2e exclude covered by CollectionGroupOrderKeyTest::testAnUnknownOrderOrOneWithoutAGroupFieldIsDropped (phpunit)

### Requirement: An endpoint action MAY keep its draft on a declared schema

An action that is not a `create`, names an `endpoint` and keeps a `draft` MAY declare `draftSchema` with a `register` and a `schema`. The normaliser MUST keep `draftSchema` only on such an action and only when both are slugs, and MUST drop it otherwise. portaliq MUST keep the resident's unfinished answers of that action on that schema through OpenRegister's drafts, under the same owner, retention and lookup as a create action's draft (REQ-SMF-021), stamped with the action's `subjectField`, else its `scopeField`, else `subjectRef`. The endpoint MUST receive only the final body. Once the endpoint answers 2xx, portaliq MUST discard the resident's draft of that action; a refused body MUST keep it; a discard that fails MUST NOT change the answer.

#### Scenario: The trainer saves an assessment halfway
- GIVEN learniq's `createWerkprocesAssessment` is endpoint-forward with `draft: {retentionDays: 30}` and `draftSchema: {register: learniq, schema: werkproces-assessment-draft}`
- WHEN the trainer fills in the first step and chooses "Opslaan als concept"
- THEN the answers are kept as a draft on `werkproces-assessment-draft`, stamped with her `practicalTrainerId`
- AND learniq's endpoint receives nothing
- @e2e exclude covered by PortalDraftControllerTest::testAnEndpointForwardActionSavesItsDraftOnTheDraftSchemaStampedWithTheTrainer (phpunit)

#### Scenario: Sending the finished assessment ends the draft
- GIVEN the trainer resumed her draft and sends the assessment
- WHEN learniq's endpoint answers 201
- THEN her draft on `werkproces-assessment-draft` is discarded
- @e2e exclude covered by ContributionControllerForwardDraftTest::testAnAcceptedBodyDiscardsTheDraft (phpunit)

#### Scenario: A refused assessment keeps the draft
- GIVEN the trainer sends the assessment
- WHEN learniq's endpoint answers 422
- THEN her draft is kept
- @e2e exclude covered by ContributionControllerForwardDraftTest::testARefusedBodyOrAnActionWithoutADraftSchemaKeepsIt (phpunit)

#### Scenario: A draft schema on a create action is dropped
- GIVEN a create action that declares `draftSchema`
- WHEN the manifest is normalised
- THEN `draftSchema` is dropped and the draft stays on the action's own schema
- @e2e exclude covered by ActionDraftTest::testACreateActionKeepsItsDraftOnItsOwnSchemaWhateverItDeclares and EndpointDraftSchemaTest::testTheDraftSchemaIsDroppedWhereItCannotHold (phpunit)

### Requirement: A tasks block without a label continues the block above it

A `tasks` block MAY leave out `label`. The site MUST then show its rows without a heading of their own, so they read under the heading of the block above it, and MUST show nothing at all when the block has no rows: no heading, no empty state. While its rows load, and when they could not be read, it MUST still say so.

#### Scenario: The conversations and the permission slips under one heading
- GIVEN a guardian overview with a tasks block "Wat u nog moet doen" over the conversations and, after it, a tasks block without a label over the permission slips
- WHEN the page renders with one open conversation and one open permission slip
- THEN "Wat u nog moet doen" stands once, with both tasks under it

#### Scenario: No permission slip to answer
- GIVEN the same overview with no open permission slip
- WHEN the page renders
- THEN the second block shows nothing, and no second "U hoeft nu niets te doen" stands under the first

### Requirement: The phone menu's count badge stays readable on every theme

The count badge on the phone's menu toggle MUST read the theme's count-badge colours, the same ones the menu's own badges read, and fall back to the accent only when the theme names none.

#### Scenario: De Wilgenboom on a phone
@e2e exclude CSS check in node: tests/site-look/toggle-badge-contrast.spec.mjs; axe on the phone in learniq tests/e2e/portal-design/wilgenboom.spec.ts
- GIVEN De Wilgenboom's theme with a yellow accent and Fatima with two new items
- WHEN she opens Mijn Wilgenboom on a phone
- THEN the toggle reads "2 nieuw" with no serious contrast finding

### Requirement: A dated row may be titled by a sentence with fields

A collection block with `display: rows` MAY declare `titleTemplate`, a sentence naming row fields in braces. Portaliq MUST keep it by the rule a task's `titleTemplate` follows (at most 200 characters, every name a field the collection projects) and MUST drop it from any other display. The site MUST title each row with the sentence filled from the row, and MUST fall back to the row's title fields joined by a dot when a name in it has no value.

#### Scenario: The student's supervisors
- GIVEN a `rows` block with `titleFields` givenName and familyName and `titleTemplate` "{givenName} {familyName}"
- WHEN a row holds Petra and Bakker
- THEN the row is titled "Petra Bakker", not "Petra · Bakker"
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'a dated row with a titleTemplate reads as one sentence, else its title fields joined' (node)

### Requirement: An update must send a stored text property back as text

When the portal saves an update, every top-level property that the target schema types as text only (`string`, or `string` with `null`), that holds a structure in the row read back from the store, and that the write does not set itself, MUST be sent as the JSON text of that structure. A property the write sets MUST be sent exactly as written. When the schema cannot be read, the row MUST be sent as read.

#### Scenario: A withdrawal on a case that keeps its status history as text
@e2e exclude PHPUnit tests/Unit/Service/PortalObjectWriterTest.php and tests/Unit/Service/TextPropertiesAsTextTest.php; live check in openspec/changes/archive/2026-11-29-case-write-keeps-text-properties-as-text/tasks.md
- GIVEN a dossiq case whose schema types `statusHistory` as a string and whose stored `statusHistory` reads back as a list
- WHEN the resident withdraws the case from the portal
- THEN the save sends `statusHistory` as the JSON text of that list, the store keeps the withdrawal, and the case reads the withdrawn status

#### Scenario: A field the write sets
- GIVEN a text-only property the write sets to a list
- WHEN the update is saved
- THEN the list is sent as written, so the store refuses it as before
- @e2e exclude covered by TextPropertiesAsTextTest::testAFieldTheWriteSetsIsSentAsWritten (phpunit)

### Requirement: A contribution MAY declare public records read through provider methods (REQ-SCR-001)

A contribution MAY declare `publicRecords`, each entry with an `id`, a `label`, an optional `group`, a `listProvider` and a `recordProvider`. The normaliser MUST keep an entry only when both providers are plain identifiers that name public methods on the provider and are not contract methods, and MUST drop it otherwise. Portaliq MUST call the providers without a subject, MUST keep only the keys the contract names with plain string or number values, and MUST fetch a record only for an id the list answer holds. The aggregate MUST never carry the provider names.

#### Scenario: decidiq's record list reaches the anonymous aggregate
- GIVEN decidiq declares `publicRecords` with `memberVotingRecords`, `listProvider: publicMembers`, `recordProvider: publicVotingRecord`
- WHEN an anonymous visitor's site loads the aggregate
- THEN it lists `memberVotingRecords` with its label and app, and no provider name
- @e2e exclude covered by PublicRecordsNormaliserTest::testAValidEntrySurvivesAndTheViewHasNoProviderName (phpunit)

#### Scenario: A provider name that is a contract method is dropped
- GIVEN an entry with `recordProvider: getContribution`
- WHEN the manifest is normalised
- THEN the entry is dropped
- @e2e exclude covered by PublicRecordsNormaliserTest::testAContractMethodIsNeverAProvider (phpunit)

#### Scenario: An id outside the list
- GIVEN the list answer does not hold person id X
- WHEN a visitor requests the record for X
- THEN the answer is 404 and the record provider is not called
- @e2e exclude covered by PublicRecordReaderTest::testARecordIsFetchedOnlyForAListedId and PublicRecordControllerTest::testAnUnlistedRecordIsNotFound (phpunit)

### Requirement: A documents provider MUST work on any listable collection, scoped and at the collection's trust (REQ-SCR-002)

The `documents` key MUST be honoured on every listable collection, not only on case collections. A document MUST open only after the subject's scoped read of the object succeeded, only when the collection is in the subject's aggregate (so its `minTrust` is met), and only for an id the provider lists for that object at that moment. A collection the subject cannot reach and an unlisted document MUST both answer 404.

#### Scenario: The named reader opens a confidential paper
- GIVEN decidiq's `confidentialAgendaItems` at `minTrust: substantial`, and Pieter Bos signed in with DigiD at substantial and named on "Grondaankoop Lindelaan"
- WHEN he chooses Downloaden on "Taxatierapport Lindelaan"
- THEN he receives the file
- e2e: `tests/e2e/confidential-papers.spec.ts`

#### Scenario: The same reader with a password login
- GIVEN Pieter Bos signed in with a password at trust low
- WHEN he requests the paper's download address directly
- THEN the answer is 404 and nothing is streamed
- @e2e exclude covered by PortalCollectionDocumentsControllerTest::testACollectionBelowTheSessionTrustIsNotFound (phpunit)

#### Scenario: Another resident with DigiD
- GIVEN a resident signed in with DigiD who is not named on the item
- WHEN she requests the paper's download address
- THEN the answer is 404
- @e2e exclude covered by PortalCollectionDocumentsControllerTest::testAnObjectOutsideTheScopeIsNotFound (phpunit)

### Requirement: A documents provider MAY require a successful opened hook before streaming (REQ-SCR-003)

The `documents` key MAY name an `opened` provider method, normalised like `provider`. Portaliq MUST call it before streaming, with the object id, the document id and the subject's reference, trust, identity type and audience taken from the session. When it returns anything but `true`, or throws, portaliq MUST stream nothing and answer 503 with "The paper cannot be opened right now".

#### Scenario: The app records the opening first
- GIVEN decidiq declares `opened: confidentialPaperOpened`
- WHEN Pieter Bos opens a paper
- THEN the hook is called once with his trust `substantial` before the first byte is sent

#### Scenario: The app cannot record the opening
- GIVEN the hook returns false
- WHEN Pieter Bos opens a paper
- THEN he gets 503 with "The paper cannot be opened right now" and no file
- @e2e exclude covered by PortalCollectionDocumentsControllerTest::testAFailedHookIs503WithTheSentenceAndAnUnlistedPaperIs404 (phpunit)

### Requirement: A page whose collection needs a higher login MUST say so and offer it (REQ-SCR-004)

The aggregate MUST name, under `stepUp`, the collections dropped for trust alone, with their label and `minTrust` and nothing else. A signed-in resident who opens such a page MUST see which login reaches it and the sign-in choices that do, and MUST come back to the same page after signing in. When no configured sign-in route reaches the trust, the page MUST say that this login is not available here yet.

#### Scenario: A password account opens the confidential papers page
- GIVEN Pieter Bos signed in with a password
- WHEN he opens "Vertrouwelijke stukken"
- THEN he reads "Voor deze stukken moet u inloggen met DigiD of eHerkenning." with the DigiD and eHerkenning choices, and no item or count
- e2e: `tests/e2e/confidential-papers.spec.ts`

### Requirement: A collection or action MAY be scoped by the session's company

A collection or an endpoint action MAY declare `scopeClaim: "session.kvk"`. Its scope value MUST be the KVK number of the verified portal session making the request (the signed `kvk` claim of an eHerkenning session), and MUST never be read from the subject's `portalAccount`, from a stored claim or from client input. When the session carries no KVK number, or no verified session made the request, the value MUST resolve to nothing: a read contributes zero rows and an action does not forward. Any other `session.<name>` address MUST resolve to nothing. A forward of an action declaring `session.kvk` MUST carry the extra assertion claim `kvk` holding that number.

#### Scenario: An employer reads the invoices of the company it signs in for
- GIVEN an eHerkenning session for KVK `12345678`
- AND a collection declaring `scopeClaim: "session.kvk"` with `scopeField: "kvk"`
- WHEN the subject reads that collection
- THEN only rows whose `kvk` equals `12345678` are returned
- @e2e exclude backend scoping contract; PHPUnit `PortalObjectReaderSessionClaimTest`

#### Scenario: A session without a company reads nothing
- GIVEN a DigiD session, which carries no KVK number
- WHEN the subject reads a collection declaring `scopeClaim: "session.kvk"`
- THEN the response holds zero objects and no unscoped query is issued
- @e2e exclude fail-closed contract; PHPUnit `PortalObjectReaderSessionClaimTest`

#### Scenario: A stored claim named like the session claim is not read
- GIVEN a subject whose `portalAccount.claims` holds `{"session": {"kvk": "87654321"}}`
- AND a session that carries no KVK number
- WHEN the subject reads a collection declaring `scopeClaim: "session.kvk"`
- THEN zero rows are returned
- @e2e exclude backend scoping contract; PHPUnit `PortalObjectReaderSessionClaimTest`

#### Scenario: The forward names the company
- GIVEN an action declaring `scopeClaim: "session.kvk"` and an eHerkenning session for KVK `12345678`
- WHEN the assertion for its forward is decoded
- THEN the claim keys are the nine frozen keys plus `kvk` holding `12345678`
- @e2e exclude wire-format pin; PHPUnit `PortalJwtServiceTest`

### Requirement: A task may hold only on its own weekdays until it is done for the day

A tasks block MAY declare `today: {weekdays, doneDates}`, each the name of a field its collection projects; the normaliser MUST drop the key when either does not fit. The site MUST then show a row as a task only when the visitor's current ISO weekday (1 is Monday, 7 is Sunday) is listed in the row's `weekdays` field and the visitor's current date (`YYYY-MM-DD`) is not listed in the row's `doneDates` field, where a listed date-time counts by its date. A row whose `weekdays` field is empty or absent MUST NOT be a task. The key MAY also name `from` and `until`, date fields of the row (each kept only when it fits); the row is then a task only on and between those dates, and an empty bound is open.

#### Scenario: Hours not yet written on a workday
- GIVEN Milan's placement with `workdays` [1, 2, 3] and `hourDayDates` ["2026-10-05"]
- AND the overview's tasks block declares `today: {weekdays: workdays, doneDates: hourDayDates}`
- WHEN he opens his overview on Tuesday 6 October 2026
- THEN the task shows; on Monday 5 October and on Thursday 8 October it does not
- @e2e exclude covered by tests/task-on-its-own-weekdays.spec.mjs 'a workday without hours is a task, titled by the plain sentence' (node), tests/task-on-its-own-weekdays.spec.mjs 'a workday with hours written is not a task' (node) and tests/task-on-its-own-weekdays.spec.mjs 'a day off is not a task' (node)

#### Scenario: A placement that has ended
@e2e exclude pure function, covered by `node --test tests/task-on-its-own-weekdays.spec.mjs` and PHPUnit `TaskTodayKeysTest`
- GIVEN the same block with `from: periodFrom` and `until: periodTo`, and a placement that ended on 5 October 2026
- WHEN he opens his overview on Tuesday 6 October 2026
- THEN the task does not show

### Requirement: An endpoint form may carry the files the resident adds

An `endpoint-forward` action that is no row action MAY declare `files: {field, max?, maxBytes?, label?}`, kept by the rules of REQ-RAF-001; `label`, at most 200 characters, MAY name the file input on a form or a row action and is dropped when blank or longer. A one-page form of such an action MUST offer a file input under its fields, labelled by `label` or "Bestanden toevoegen", MUST refuse before sending more than `max` files or a file over `maxBytes`, and MUST send the picked files multipart beside its fields, each as a part `<field>[]`. The forward MUST read the uploads only for an action that keeps the declaration, MUST answer 422 `too_many_files` or `file_too_large` before the audit and the forward, and MUST forward the whitelisted fields and the files as one multipart request. Without files the form and the forward MUST stay JSON.

#### Scenario: Milan adds a photo to his Monday
@e2e exclude component and controller behaviour, covered by `node --test tests/endpoint-form-carries-files.spec.mjs` and PHPUnit `ContributionControllerTest::testAnEndpointFormForwardsItsFileMultipart`; live check is task T3
- GIVEN learniq's `writeHourDay` with `files: {field: photo, max: 1, label: "Foto toevoegen"}`
- WHEN Milan writes Monday 5 October, adds `bord.jpg` under "Foto toevoegen" and saves the day
- THEN learniq receives the day's fields and `bord.jpg` as the part `photo[]` in one request

#### Scenario: Two photos where one is allowed
@e2e exclude covered by PHPUnit `ContributionControllerTest::testAnEndpointFormRefusesTooManyFilesBeforeTheForward` and the node test
- GIVEN the same form
- WHEN two files are posted to the forward
- THEN the answer is 422 `too_many_files`, and nothing is audited or forwarded

#### Scenario: A day without a photo
@e2e exclude covered by the node test
- GIVEN the same form
- WHEN Milan saves a day without a photo
- THEN the forward is the JSON body of its fields, as before

### Requirement: An action MAY offer itself as a start tile with a summary and its audiences (REQ-SNW-020)

A create or endpoint action MAY declare `summary` (a string of 1 to 200 characters) and `audiences` (a non-empty subset of the provider's audiences). Other values MUST be dropped. The site MUST offer a start tiles widget that lists, for the serving portal, every action with a `summary` that a page of its contribution offers, drawn as the Home board's "Direct regelen" list: one link per action, by its label, to that page (`/mijn/<app>/<page>`). The summary travels in the endpoint answer; the Home board draws no sentence under a tile, so the widget shows none. The list MUST come from an endpoint that returns only label, summary, audiences and route, and MUST be readable without signing in. Choosing a tile while signed out MUST lead to sign-in first.

#### Scenario: "Wat wilt u regelen?" on the signed-out home
- GIVEN dossiq's `startWooVerzoekAlgemeen` and `createKlacht` declare a summary and a page of dossiq's contribution offers them
- AND dossiq's `createBezwaar` declares a summary but is offered on the case page only (`onCase`, no page), because an objection is always about one decided case
- WHEN a signed-out visitor opens a home with a start tiles widget (board `Home.dc.html`, "Direct regelen")
- THEN "Klacht indienen" shows as a tile, and the endpoint answer carries its summary "Vertel ons wat er misging."
- AND no "Bezwaar maken" tile shows
- AND the endpoint answer carries no field names or app endpoints

#### Scenario: An unknown audience is dropped
@e2e exclude covered by tests/Unit/Contribution/ActionConfigNormaliserTest.php::testUnknownAudiencesAreDropped (phpunit)
- GIVEN an action declares `audiences: ["citizen", "alien"]` and the provider knows `citizen` only
- WHEN the contribution is normalised
- THEN the action's `audiences` is `["citizen"]`
- @e2e exclude covered by ActionConfigNormaliserTest::testUnknownAudiencesAreDropped (phpunit)

### Requirement: A collection may name who a resident may write to about each row

A collection MAY declare `contacts: {provider, recordLabelFields?, composeLabel?, composeHint?, recordLink?}`. `provider` MUST pass the rule of a timeline provider (a lower-camel method name that is not a contract method), or the whole key MUST be dropped. `recordLabelFields` MUST keep only fields the collection projects, at most three. `composeLabel` and `composeHint` are authored words of at most 200 characters. `recordLink` is a path of this Nextcloud instance that starts with `/apps/`, holds `{id}` once and is at most 200 characters, or it MUST be dropped; it names the page where a staff member opens one row of the collection. A provider's answer for one row MUST be held to `{staffRef, name, role}`: an entry without a person or a name MUST be dropped, a person named twice counts once, at most 30 per row. When a thread starts with a `recordRef` and the declaring collection has a `recordLink`, the thread MUST store `recordUrl`, the link with `{id}` replaced by the record's id (messageThread 0.3.0).

#### Scenario: A school names the teacher of each child's group
- GIVEN a parent collection over enrolments with `contacts: {provider: messageContactsFor, recordLabelFields: [learnerName, cohortName]}`
- WHEN the manifest is normalised
- THEN the key keeps its provider and the two label fields
- @e2e exclude covered by tests/Unit/Contribution/MessageContactsKeysTest.php::testTheKeyKeepsItsProviderProjectedLabelFieldsAndWords (phpunit)

#### Scenario: A contract method is never a provider
- GIVEN `contacts: {provider: getContribution}`
- WHEN the manifest is normalised
- THEN the collection has no `contacts`
- @e2e exclude covered by PublicRecordsNormaliserTest::testAContractMethodIsNeverAProvider (phpunit)

#### Scenario: A school links the staff view of an enrolment
- GIVEN `contacts: {provider: messageContactsFor, recordLink: "/apps/learniq/#/enrolments/{id}"}`
- WHEN Fatima starts a thread about enrolment `e-412`
- THEN the thread stores `recordUrl` "/apps/learniq/#/enrolments/e-412"
- @e2e exclude covered by tests/Unit/Service/Messaging/InAppMessagingLeafTest.php::testAContactThreadStoresTheRecordUrl (phpunit)

#### Scenario: A link outside this instance is dropped
- GIVEN `contacts: {provider: messageContactsFor, recordLink: "https://example.org/{id}"}`
- WHEN the manifest is normalised
- THEN the key keeps its provider and has no `recordLink`
- @e2e exclude covered by MessageContactsKeysTest::testARecordLinkIsKeptOnlyAsAPathOfThisInstanceWithItsId (phpunit)

### Requirement: A resident may start a conversation only with a contact of their own record

`GET /api/messages/contacts` MUST answer, for the signed-in resident, every contact the declaring collections name for each row the resident owns (read through the same scoped reader as the collection, and only when the session meets the collection's `minTrust`), each with `recordRef` and `recordLabel`. `POST /api/messages/threads` with a `recordRef` MUST read that record again through the scoped reader and ask the provider again; it MUST refuse with 403 when the record is not the resident's or the provider does not name that `staffRef` for it, and the provider MUST NOT be asked about a record the resident does not own. An empty message or one over 5000 characters, or a subject over 120, MUST be refused with 400 before anything is asked. On success the thread MUST carry the record, its words, the subject (the start of the message when none is given) and the contact's name and role, and MUST start with the resident's message, read by the resident.

#### Scenario: Fatima writes to Meester Daan about Vera
- GIVEN Vera's enrolment is Fatima's and the school names Meester Daan for it
- WHEN Fatima posts a message to Meester Daan about that enrolment
- THEN a thread "over Vera" with Meester Daan exists and holds her message

#### Scenario: A teacher of another child is refused
- GIVEN the school names Juf Esra for Sami's enrolment only
- WHEN Fatima posts to Juf Esra about Vera's enrolment
- THEN the answer is 403 and nothing is stored
- @e2e exclude covered by MessageContactReaderTest::testATeacherOfAnotherChildIsRefused (phpunit)

### Requirement: The messages page groups conversations per record and lets a resident write and reply

The site's messages page MUST show a tab "Alle berichten" and one tab "Over {name}" per record that has a conversation or a contact, when there are at least two; a tab shows that record's conversations, newest first. Each conversation MUST be a card with the staff member's name (else "School"), when, "over {name}", the subject, the start of the newest message and a "Nieuw" badge while the reader has unread messages in it; its button MUST open the messages and a labelled reply form, and opening MUST mark it read. When the resident has contacts, the page MUST show a "Nieuw bericht" button that moves to the form, and the form with a labelled "Aan" field ("Meester Daan, over Vera (Groep 7)"), an optional subject and the message, under the declared `composeLabel` and `composeHint`. A sent or refused message MUST say so in words; a refused one stays in the form. With no contacts there is no form.

#### Scenario: Two children, two tabs
- GIVEN Fatima has a conversation about Vera and one about Sami
- WHEN she opens Berichten
- THEN she sees "Alle berichten", "Over Vera" and "Over Sami", and the conversation about Sami first with "Nieuw"

#### Scenario: A reply in an open conversation
- GIVEN Fatima opened the conversation with Juf Esra
- WHEN she writes "Dank u wel!" and sends it
- THEN the reply is posted to that conversation and the form is empty again

### Requirement: An app may declare a public detail page for an item of its public index

A contribution MAY declare `publicDetail` for an item kind of its public index: a route, the facts to show, text sections, a dates list and documents. Portaliq MUST serve it anonymously at the route with the item's slug, MUST render only fields the app's public index returns for that item, and MUST answer the shared 404 for an unknown slug or an item the index does not return.

#### Scenario: The F-gassen course page
- **GIVEN** learniq declares a course detail with facts, programme, bring list and three course days with their places
- **WHEN** a visitor opens `/cursusaanbod/f-gassen-herhaling-en-examen`
- **THEN** she reads the facts, the programme, "Meenemen" and three date cards, one reading "Op deze dag zijn 7 plekken vrij"
- @e2e exclude covered by tests/site-public-detail.spec.mjs 'the page shows the facts, the sections and the date cards with their places' (node)

#### Scenario: An item that is not public
- **GIVEN** a course without a run to come
- **WHEN** its address is opened
- **THEN** the answer is the shared 404
- @e2e exclude covered by PublicDetailTest::testAnItemIsFoundOnlyThroughTheIndex (phpunit)

### Requirement: A public page may hold an action that asks for sign-in first

A public detail page MAY place an app action with `requiresSignIn`. For a visitor who is not signed in, the site MUST show the action's card with its fields and a sign-in button instead of submit, and after sign-in MUST return to the same page with the chosen values kept. A signed-in person whose audience may not perform the action MUST read why, and the action MUST NOT be submitted.

#### Scenario: Linda books three places
- **GIVEN** Linda chose 22 October and 3 participants while signed out
- **WHEN** she signs in with eHerkenning and returns
- **THEN** the page shows 22 October and 3 still chosen, and "3 deelnemers inschrijven" submits learniq's booking action

#### Scenario: A resident opens a course only employers may book
- **GIVEN** the action names the audience `employer` with the words "een werkgever"
- **WHEN** a resident who is signed in opens the page
- **THEN** she reads "Dit kan alleen een werkgever. Je bent op een andere manier ingelogd, dus je kunt je hier niet inschrijven."
- **AND** the page shows no count field and no button that performs the action
- @e2e exclude covered by tests/site-public-detail.spec.mjs 'signed in with an audience the action does not name, the page says why and offers no action' (node)

### Requirement: An app joins the portal by convention alone (REQ-RSP-003)

Portaliq SHALL find a contributing app by a provider class at a conventional name in that app, and SHALL read its contribution without either app depending on the other's code. An installed app without such a class SHALL simply contribute nothing.

#### Scenario: A newly installed app appears in the portal
- **GIVEN** an app that ships a portal contribution provider at the conventional class name
- **WHEN** it is installed and enabled next to portaliq
- **THEN** its collections and actions appear for the audiences it names, with no change in portaliq or in that app
@e2e tests/e2e/portal-cross-app-contributions.spec.ts

#### Scenario: An app without a provider
- **WHEN** an app without a contribution provider is installed
- **THEN** the portal shows nothing from it and nothing fails
@e2e exclude needs an installed app without a provider on the test instance; Unit: tests/Unit/Contribution/PortalContributionRegistryFailuresTest.php

### Requirement: A contributed page is built from typed blocks (REQ-RSP-004)

A contribution SHALL be able to declare pages made of typed blocks: a data list, an action form, a detail card, rich text and a call to action. The portal SHALL render the blocks in the order given. A contribution without pages SHALL get one default page per listable collection.

#### Scenario: A page with a list, a text and an action
- **GIVEN** a contribution page with a rich text block, a collection block and an action block
- **WHEN** a resident opens that page
- **THEN** the text, the list and the form show in that order

### Requirement: A contribution says how its data reads (REQ-RSP-005)

A contribution SHALL be able to say, without portaliq code, which columns a collection shows, which field reads as a badge, which value reads as an amount of money, the label of each field and where a dropdown in an action takes its options from. A setting for a field the collection does not expose SHALL be dropped.

#### Scenario: Columns, a badge and an amount
- **GIVEN** a collection declaring the columns reference, status and amount, status as a badge and amount as euros
- **WHEN** a resident opens the list
- **THEN** the list shows those three columns, the status as a badge and the amount as "€ 12,50"
@e2e exclude rendering of a declared config; Unit: tests/Unit/Contribution/CollectionConfigNormaliserTest.php

#### Scenario: A dropdown takes its options from a source
- **GIVEN** an action whose field "type" names an options source
- **WHEN** the resident opens the action form
- **THEN** the dropdown lists the options that source answers

### Requirement: An anonymous visitor reads public contributed content (REQ-RSP-006)

Portaliq SHALL show a visitor who is not signed in the read-only content that contributing apps declare for anonymous visitors, and nothing that needs a higher trust level.

#### Scenario: Public opening hours from a contributing app
- **GIVEN** an app that declares a read-only collection for anonymous visitors
- **WHEN** a visitor who is not signed in opens the page that shows it
- **THEN** they see that collection, and no collection meant for signed-in residents
@e2e tests/e2e/site-content.spec.ts S19 and S21 (unit: tests/Unit/Contribution/PortalContributionRegistryTest.php)

### Requirement: A create action may name another resident by their citizen service number (REQ-RSP-017)

A create action MAY declare `namedResident: {bsnField, subjectField, nameField?, emailField?}` so the resident can name another resident who shares what they file (a co-applicant on a joint case, row `dem-tnd-joint-case-partner`). On a signed-in create Portaliq SHALL take the number out of the body before anything is written, SHALL check it with the elfproef, SHALL provision the named person's account for that number in the session's own organisation and audience (or find the account they already hold there, REQ-PIS-001), and SHALL write that account's pseudonymous `subjectRef` into `subjectField`. The contributing app SHALL never receive the number. Portaliq SHALL drop any value the client sent under `subjectField`. A provisioned account stays `pending` and unusable until the named person signs in with their own DigiD for that number (REQ-PIS-002), so the named person reaches what was filed only by proving who they are. A number that fails the elfproef SHALL be refused on its field with `422 invalid`, naming oneself SHALL be refused the same way, a provisioning that fails SHALL answer `502 write_failed` and write nothing, and an anonymous form that declares `namedResident` SHALL be refused, because there is no session to provision in.

#### Scenario: The applicant names her partner on a joint case
- **GIVEN** a create action declaring `namedResident` with `bsnField: coApplicantBsn` and `subjectField: coApplicantSubject`
- **WHEN** a signed-in resident files it with her partner's citizen service number and name
- **THEN** the partner has a `pending` DigiD account in her organisation and audience, the written object carries that account's `subjectRef` in `coApplicantSubject`, and nothing written carries the number
@e2e exclude cross-app provisioning on a create; Unit: tests/Unit/Service/NamedResidentTest.php::testTheNumberBecomesTheNamedPersonsSubject; the two-DigiD-session walk is the live check of T05

#### Scenario: A body cannot seat a subject of its own choosing
- **WHEN** a client sends a value under `coApplicantSubject`
- **THEN** that value is dropped, and only the subject Portaliq resolved from a checked number is written
@e2e exclude server-side body rule; Unit: tests/Unit/Service/NamedResidentTest.php::testAClientSentSubjectNeverReachesTheWrite

#### Scenario: A wrong number or one's own is refused on its field
- **WHEN** the number fails the elfproef, or resolves to the applicant's own account
- **THEN** the answer is `422` with `invalid: {coApplicantBsn: invalid|self}`, and nothing is written
@e2e exclude server-side refusal; Unit: tests/Unit/Service/NamedResidentTest.php::testANumberThatFailsTheElfproefIsRefusedOnItsField, ::testNamingOneselfIsRefused

### Requirement: A dated row writes a number in the page's language

A collection block with `display: rows` MUST write a number in a row's status and sub line the way the page's language writes numbers: a decimal comma on a Dutch page, a decimal point on an English one. A value label declared for the field MUST still win over the number, text MUST stay as it is, and without a page language the number MUST stay as stored.

#### Scenario: A grade on a Dutch page
@e2e exclude Node: tests/site-school-displays.spec.mjs (a dated row writes a number in the page language: a grade reads 6,9 on a Dutch page)
- **GIVEN** a rows block with `statusField: value` over grades
- **AND** a grade row with value 6.9
- **WHEN** the page renders in Dutch
- **THEN** the row's status reads "6,9"

#### Scenario: The same grade on an English page
@e2e exclude Node: tests/site-school-displays.spec.mjs (a dated row writes a number in the page language, 6.9 on an English page)
- **GIVEN** the same row
- **WHEN** the page renders in English
- **THEN** the row's status reads "6.9"

### Requirement: A dated row may carry a line above its title

A collection block with `display: rows` MAY declare `overlineDateField` and `overlineFields`. The site MUST then draw a muted line above the row's title: the date as a day in words, followed by the text of each named field, joined by " · ". An empty part MUST be left out, and an empty line MUST not be drawn. The server MUST keep only fields the collection projects, a lookup's name counting as projected.

#### Scenario: Homework due today
- **GIVEN** a rows block with `overlineDateField: dueAt` and `overlineFields: [courseName]`
- **AND** a row due today for Nederlands
- **WHEN** the page renders in Dutch
- **THEN** the line above its title reads "Vandaag · Nederlands", the day reading "Vandaag" because it is today

#### Scenario: Homework due on another day
- **GIVEN** the same block and a row due on Friday 2 October of this year for Economie
- **WHEN** the page renders in Dutch, then in English
- **THEN** the line reads "Vrijdag 2 okt · Economie", then "Friday 2 Oct · Economie", with the year added only when it is not this year's
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'a row carries a line above its title: its day, "Vandaag" today, then its fields (vaartveld/MyOverview)' (node)

### Requirement: A rows block may name the words of its status

A collection block with `display: rows` or `cards` MAY declare `statusLabels`, a map from a stored status value to its words. The pill MUST read the block's words for the row's value when there are any, else the collection's value label, else the value as stored. `statusTones` MUST stay keyed on the stored value. The server MUST keep at most 20 entries, each a non-empty text of at most 80 characters.

#### Scenario: A looked-up hand-in status
- **GIVEN** a rows block whose `statusField` is a lookup's name, with `statusLabels` `{submitted: "Ingeleverd"}` and `statusTones` `{submitted: "success"}`
- **WHEN** a row's looked-up value is `submitted`
- **THEN** its pill reads "Ingeleverd" in the success tone
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'a rows block may name the words of its status; the tone stays on the stored value' (node)

### Requirement: A contribution may declare the board displays
A contribution MAY declare, and the server MUST keep only when well formed: on a `cases` block
`display: compact` (the number left, a tag right, the title as a link, a bar and one line under
it), `showAll: true` (the link to every case beside the heading whenever the collection has a
page) and `yourTurn` (the values of the collection's `turnField` at which the tag reads the turn's
words in the warning tone instead of the status); on a `tasks` block with `display: highlight`
a `tone` of `warning` or `info`, `dueInLine: true` (the due day joins the sub line) and a
`buttonLabelField` the collection projects (a row's own non-blank value names its button, a fee
reads "Betalen"; `buttonLabel` stays the words for a row without one); on an
`inbox` block `display: list` (a title and the day in words, no badge); on a `documents` block
`upload: true` (an outlined button beside the heading that adds a document through the case
screen's route); on a `detail` block a `label` (a heading over the facts) and `timeline: false`
(the card draws no history of its own); on a `citizenCase` block `display: actions` (the closed
window sentence as a notice in the ok tone, no status block, no documents section; the fields,
save and withdraw stay); on a page `record` `heading: record` (the record's name is the page's
h1, the page label and the record's reference its eyebrow) and `under: cases` (the breadcrumb
passes through Mijn zaken). A block or page that declares none of these MUST render as before.

#### Scenario: The keys survive normalisation and nothing else does
@e2e exclude A normalisation rule on the contribution payload with no page of its own: tests/Unit/Contribution/BoardKeysTest.php
- GIVEN a contribution whose blocks declare the keys above, some well formed and some not
- WHEN the contribution is normalised
- THEN each well formed key MUST be on its block or page
- AND a malformed one (an unknown display, a tone outside the two, a non-boolean flag, a non-string turn value) MUST be dropped

#### Scenario: A compact case card reads the resident's turn
- GIVEN a `cases` block with `display: compact` and `yourTurn: ['applicant']` on a collection with `turnField: portalTurn` and the value labelled "Wacht op u"
- WHEN a row with `portalTurn: applicant` is rendered
- THEN the tag MUST read "Wacht op u" in the warning tone
- AND a row at another turn MUST carry its status in the info tone

#### Scenario: Every moved control keeps a route
@e2e exclude Static: tests/zuiddrecht-resident-boards.spec.mjs
- GIVEN the Zuiddrecht pages as dossiq declares them with the keys above
- WHEN the overview and the case page render
- THEN Bezwaar maken, Klacht indienen, Mijn wijziging opslaan and Aanvraag intrekken MUST be on the case page
- AND the documents block MUST offer Document toevoegen

### Requirement: A run of tiles may stand under a heading and a line

A `cta` block that opens a page or a route MAY declare `groupHeading` (at most 120 characters) and
`groupLead` (at most 240, kept only with a heading). Such a tile MUST start a new run of tiles, and the
run MUST render as a section named by that heading, with the line under it, above its tiles. A run
whose first tile declares no heading MUST render as the bare tile list it was.

#### Scenario: "Wat kan ik regelen" on Mijn overzicht
@e2e exclude Rendered in node: tests/tiles-heading.spec.mjs; normalised in PHPUnit CtaBlockNormaliserTest
- GIVEN a resident overview whose first start tile declares `groupHeading: "Wat kan ik regelen"` and `groupLead: "Dit kunt u meteen online regelen."`
- WHEN Sanne opens Mijn overzicht
- THEN "Wat kan ik regelen" is a heading with "Dit kunt u meteen online regelen." under it, and the start tiles stand under it

### Requirement: A tile under a heading may draw an icon before its label

A `cta` block that opens a page or a route MAY declare `icon`, a named icon of the site's task-tile
family, or `iconPath`, its own SVG path data on a 24 by 24 grid of at most 400 characters. In a run
under a heading the tile MUST draw that icon before its label, in a round ground of the light
primary colour, and the chevron after the label. `iconPath` MUST win over `icon` and MUST be drawn
filled; a named icon MUST be drawn as a line. A name outside the family, or a path that is not path
data, MUST draw no icon and leave the tile as it is.

#### Scenario: "Melding doen" with its pin
@e2e exclude Rendered in node: tests/tiles-heading.spec.mjs; normalised in PHPUnit CtaBlockNormaliserTest::testATileKeepsAWellFormedIcon
- GIVEN a start tile under "Wat kan ik regelen" declaring the pin as `iconPath`
- WHEN Sanne opens Mijn overzicht
- THEN the tile reads the pin in a light round ground, "Melding doen" as a link, and a chevron at its end, as board MyOverview draws it

#### Scenario: A path that is not path data
@e2e exclude normalised in PHPUnit CtaBlockNormaliserTest::testATileKeepsAWellFormedIcon
- GIVEN a tile whose `iconPath` holds markup
- WHEN the contribution is normalised
- THEN the path is dropped and the tile draws no icon

### Requirement: An inbox block may list recent changes to the resident's records

An `inbox` block with `display: "recent"` MUST list only the messages that carry a `recordLink` (the
change messages portaliq writes when a record changes, and app messages that name their record), newest
first, each as a mark, the message's subject as a link with the first line of its text under it, and
the day ("vandaag", "gisteren", or the date) at the end. While any listed change is unread, a button
"Alles gezien" beside the heading MUST mark each listed unread change read, as the inbox marks a message.
With no change to list the block MUST say "Er is de laatste tijd niets veranderd aan uw zaken.".

#### Scenario: "Recent" on Mijn overzicht
@e2e exclude Rendered in node: tests/zuiddrecht-resident-boards.spec.mjs; normalised in PHPUnit BoardKeysTest
- GIVEN Sanne's change messages "Nieuw document bij zaak 2026-0082" (unread) and "Status gewijzigd bij zaak 2026-0061", and an ordinary message without a record
- WHEN the overview renders an inbox block with `display: recent` and label "Recent"
- THEN the two changes are listed with their first lines and days, the ordinary message is not, and "Alles gezien" marks the unread one read

### Requirement: Every other portal renders unchanged
The blocks, pages and menu of a portal that declares none of the board keys MUST render the
markup they rendered before the keys existed: the Den Haag folder card, action rows with badges,
the site's own menu groups with icons, folder cards on Mijn zaken, the page label as h1.

#### Scenario: The school blocks keep their markup
@e2e exclude Static: tests/zuiddrecht-resident-boards.spec.mjs renders each block without the keys
- GIVEN a `cases`, `tasks`, `inbox`, `documents`, `detail` and `citizenCase` block without the keys
- WHEN each is rendered
- THEN none MUST carry a compact, row, list, tone or actions class
- AND the case card MUST still be a Den Haag case card with its step line above the bar

### Requirement: A collection block may draw its rows as dated rows, bars, chips or richer cards

A `collection` block MAY declare `display` as `rows`, `bars` or `chips`, and a `cards` block MAY declare more parts. Every field a display names MUST be one its collection projects; a field that is not MUST be dropped and the display MUST draw without it. An unknown display MUST add nothing. A value MUST read as the collection's word for it (`fieldConfigs.<field>.valueLabels`) when it has one.

- `rows`: `dateField` (a date tile), `titleFields` (joined with " · "), `subtitleField`, `quoteField` (in quotes), `statusField` (a pill) with `statusTones` (value to `neutral`, `success`, `warning` or `error`) and `statusNoteField` (the line under the pill).
- `bars`: `labelField`, `valueField` against `max` (default 10), the figure as text and the bar decorative; `captionField` and `noteField` with `noteLabel` read from the first row.
- `chips`: `labelField`, `valuesField` (a list of marks), `averageField`, and `lowBelow`; a mark or average below it MUST be marked in words for assistive technology as well as in tint.
- `availability`: rows of one day each (`date`, `uptimePercent`, `downMinutes`, `incidents`) drawn as the figure over the last `days` days (default 30, today included), one mark per day whose label names the day and its figure, and each incident in the period written out with its date and duration, so the tint of a mark is never the only signal.
- `cards`: besides `titleFields` and `progress`, `subtitleFields`, `statusField` with `statusTones`, `noteField`, `soonField` with `soonLabel`, and `avatar`.

#### Scenario: An absence list as dated rows
- GIVEN a collection of excuse requests and a block with `display: rows`, `dateField: date`, `titleFields: [child, reason]` and `statusField: status`
- WHEN the page renders
- THEN each row shows a date tile, "Sami · Ziek" and the status in words

#### Scenario: A field the collection does not project
- GIVEN a `rows` block whose `subtitleField` the collection does not project
- WHEN the manifest is normalised
- THEN `subtitleField` is dropped and the rows draw without a sub line
- @e2e exclude covered by CardStatusKeysEdgesTest::testAFieldTheCollectionDoesNotProjectDropsTheStatus (phpunit)

#### Scenario: An environment's availability over 30 days
- GIVEN a block with `display: availability` and `days: 30` over day rows of one environment, one of them 50 minutes down
- WHEN the page renders
- THEN it shows the figure over the 30 days, 30 marks and the line "50 min. storing op" with that day
- @e2e exclude covered by DisplayKeysTest::testAnAvailabilityBlockKeepsItsPeriod (phpunit) and tests/site-school-displays.spec.mjs (node) — the marks are AvailabilityMarks, already covered by the nlOwnAvailability widget

#### Scenario: A mark below the pass mark
- GIVEN a `chips` block with `lowBelow: 5.5` and a mark of 4,7
- WHEN it renders
- THEN that chip has the warning tint and its text includes "onvoldoende" for a screen reader

### Requirement: The overview blocks may take the school displays

A `tasks` block MAY declare `display: highlight` with `eyebrow`, `subtitleFields` and `buttonLabel`: each row MUST then be a card on the accent-light ground with the small uppercase label and one button that opens the row, never a coloured edge alone. A `kpi` block MAY declare `display: segmented` with up to five `segments` (`field`, `label`, `tone`: `positive`, `waiting` or `warning`), `totalField` or `target`, and `unit`; it MAY then stand without cards. The figure MUST say each part in words with its number; the bar is decorative. A `calendar` block MAY declare `display: tiles` and a source MAY name a `metaField`; the items from today MUST then be drawn as date tiles with their title and meta line.

#### Scenario: Hours as one segmented bar
- GIVEN a row with 96 approved, 16 waiting and 8 returned hours and `target: 480`
- WHEN the kpi block renders
- THEN it reads "96 van 480 uur" and lists each part with its number

#### Scenario: The task to do first
- GIVEN a tasks block with `display: highlight`, `eyebrow: "Eerst dit"` and `buttonLabel: "Tijd kiezen"`
- WHEN the overview renders
- THEN the task is a card with the label "EERST DIT" and a "Tijd kiezen" button that opens it

### Requirement: A greeting block opens the overview

A contributed page MAY hold a `greeting` block. It MUST show today's date (unless `showDate` is false) and "Goedemorgen", "Goedemiddag" or "Goedenavond" by the hour, followed by the first name from the session when the session holds a real name. With a `label` and exactly one of `page`, `route` or `action` that resolves, it MUST show that one call to action; a target that does not resolve MUST be dropped and the greeting MUST stay. On `/mijn`, when exactly one home page holds a greeting, the greeting MUST be the screen's heading, carrying the heading's id, and the shell's own greeting MUST NOT also show.

#### Scenario: Monday morning on /mijn
- GIVEN Fatima signed in at 8.30 on Monday 5 October 2026 and a home page that opens with a greeting naming the absence action
- WHEN `/mijn` opens
- THEN it reads "Maandag 5 oktober 2026", "Goedemorgen, Fatima" and offers "Afwezig melden", with one heading at the top

### Requirement: A collection may keep a row back until its moment has passed

A collection MAY declare `visibleFromField`, naming the field that holds a date or date-time. A row whose moment lies ahead MUST NOT be served: not in the collection's list, not in the inbox, and its read by id MUST answer the same 404 as a row that is not the subject's. The moment MUST be compared with the server's clock. A row whose field is empty or not a date MUST be served. The field MUST be projected, so the server adds it to the collection's `fields` when it is missing rather than ignoring the declaration.

#### Scenario: A grade notice for Monday
- GIVEN an inbox collection with `visibleFromField: visibleFrom` and a notice with `visibleFrom` Monday 08.00
- WHEN the pupil opens the inbox on Sunday
- THEN the notice is not there, and its own address answers 404
- AND on Monday after 08.00 it is there
- @e2e exclude covered by ContributionControllerTest::testANoticeBeforeItsVisibleFromMomentIsA404ByItsOwnAddress, PortalInboxReaderTest::testAMessageWaitsForItsVisibleFromMoment and VisibleFromGateTest::testARowWaitsUntilItsMomentHasPassed (phpunit)

### Requirement: A collection block may leave the page while it is empty

A collection block MAY declare `hideWhenEmpty: true`. Portaliq MUST keep the key only when it is
`true`. Once the block's rows have loaded and it would show none, the site MUST leave the whole
block out, heading and empty text included; while its rows load, and without the key, the block
MUST show as before.

#### Scenario: Nothing waits for the school
- GIVEN the guardian overview with "Wacht op de school" declaring `hideWhenEmpty` and no open request
- WHEN the overview has loaded
- THEN the page has no "Wacht op de school" heading and no "Hier staat nog niets."

### Requirement: A per-record page draws no switcher of its own

A page that declares `records` MUST show its "for whom" switcher above its content, unless it also
declares `perRecord`: the resident menu then lists the page once per record, and that list is its
switcher. The page MUST still open on the record its route names.

#### Scenario: A child's page under "Mijn kinderen"
- GIVEN learniq's child page with `perRecord` and `records` over the guardian's children
- WHEN the guardian opens Fenna from the menu
- THEN the page shows Fenna's name and no "Kies voor wie" list of the children

### Requirement: A portal may place buttons beside the greeting (REQ-GA-001)

A portal MAY name `greetingActions`, at most two entries of a `label`, an in-site `route` (one
leading slash) and optionally `labels` keyed by language. When the greeting block has no action of
its own, it SHALL draw these buttons beside the greeting: the first as the primary action, a second
as the secondary one, each with the label of the page language when `labels` has one. An entry
without a label or with another route SHALL NOT be drawn.

#### Scenario: The ministry overview
- **GIVEN** portal `mijnoverheid-voorbeeld` with "Iets aanvragen of melden" → `/woo-verzoek-indienen` and "Uw gegevens bekijken" → `/mijn/details`
- **WHEN** Esther van Dam opens /mijn
- **THEN** beside the greeting stand "Iets aanvragen of melden" as the primary button and "Uw gegevens bekijken" as the secondary one

#### Scenario: In English
- **GIVEN** the first entry carries `labels.en` "Request or report something"
- **WHEN** the page is in English
- **THEN** the primary button reads "Request or report something"

#### Scenario: The block's own action wins
- **GIVEN** a greeting block with a `label` and a page of its own
- **THEN** that action is drawn and the portal's buttons are not

#### Scenario: A portal without buttons
- **GIVEN** a portal without `greetingActions`
- **THEN** the greeting is drawn as before

### Requirement: A portal may show the signed-in company's facts on the overview (REQ-EXS-KVK-002)

A portal MAY declare `organisationCard`: a heading (`title`, `titles` per language), rows that each
name a label (`label`, `labels` per language) and an account claim (`fact`, such as
`organisationName` or `kvkNumber`), and a note under them (`note`, `notes` per language). The
content API SHALL serve the card well formed only (at most twelve rows; a row without a label or
with a claim name that is not a plain identifier is left out; a card without heading or rows is
none). The overview of the own area SHALL draw the card after its other content with the values
of the signed-in person's own account claims (`organisationName`, `organisationFacts`), in the page
language. A row whose claim has no value SHALL be left out, and a card without any value SHALL
NOT be drawn. The portal never holds a value.

#### Scenario: Fenna's overview shows her company
- **GIVEN** the portal `mijn-kvk` declares the card "Je organisatie" with Naam, KVK-nummer and Rechtsvorm
- **AND** Fenna's account claims `organisationName` "Bakkerij De Gouden Korst" and `kvkNumber` "90012345", and no legal form
- **WHEN** her overview opens
- **THEN** it shows "Je organisatie" with Naam "Bakkerij De Gouden Korst" and KVK-nummer "90012345", and no Rechtsvorm row

#### Scenario: A resident who signs in for no company
- **GIVEN** the same portal
- **WHEN** a person whose account names no company opens the overview
- **THEN** no card "Je organisatie" is drawn

#### Scenario: The English page reads the organisation card
- **WHEN** Fenna reads the overview in English
- **THEN** the card reads "Your organisation" with "Name" and "KVK number"
- @e2e exclude covered by tests/organisation-card.spec.mjs 'the card speaks the page language, en-GB through en' (node)

### Requirement: A portal may word a line under the greeting (REQ-GL-002)

A portal MAY name `greetingLine`, a sentence with `{placeholders}`. The greeting block on /mijn
SHALL show it under the greeting with every placeholder filled from the session's
`organisationFacts` (and `organisationName`), and SHALL NOT show it when it is empty or a
placeholder has no value.

#### Scenario: The business overview
- **GIVEN** portal `mijn-kvk` with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}."
- **AND** Fenna's session names Bakkerij De Gouden Korst with `kvkNumber` 90012345
- **WHEN** she opens /mijn
- **THEN** under the greeting reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90012345."

#### Scenario: A value missing
- **GIVEN** the same line and a session without `kvkNumber`
- **THEN** no line is shown

#### Scenario: A portal without a line
- **GIVEN** a portal without `greetingLine`
- **THEN** the greeting is drawn as before

### Requirement: The greeting line and the menu card follow the page language (REQ-GL-003)

A portal MAY declare `greetingLines` and `residentMenu.cardLabels`: the line under the greeting and
the resident menu's card label per language code (`en`, `en-GB`), the line with the same braces as
`greetingLine`. The site SHALL show the entry of the page language, else the entry of its base
language (`en` for `en-GB`), else `greetingLine` / `cardLabel`. An entry that is not text or whose
key is not a language code SHALL be left out.

#### Scenario: The English page
- **GIVEN** portal `mijn-kvk` with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}." and `greetingLines.en` "You are logged in for {organisationName}, KVK number {kvkNumber}."
- **AND** `residentMenu.cardLabel` "Je bent ingelogd voor" and `cardLabels.en` "You are logged in for"
- **WHEN** Fenna, signed in for Bakkerij De Gouden Korst, reads the overview in English
- **THEN** the line reads "You are logged in for Bakkerij De Gouden Korst, KVK number 90412736."
- **AND** the menu card reads "You are logged in for" above the company's name

#### Scenario: A language without its own line
- **GIVEN** the same portal
- **WHEN** Fenna reads the overview in Dutch, or in French
- **THEN** the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736."

### Requirement: A portal may place a note under a contributed block

A portal MAY name `blockNotes`, at most 24 entries. An entry names its block by `collection`
(the collection id of a collection block an app contributes) and optionally by `app` (the
contributing app); it carries an optional `title`, a `text` and optionally a `link` of a `label`
and an in-site `route` (one leading slash), and MAY carry `translations` keyed by language with
`title`, `text` and `label`. Under every collection block or detail card (`type: detail`) that
matches, the own area SHALL draw the note in the page language: its heading, its text and its link, each word of the page language when
`translations` has it. The note SHALL show only where its block shows (a block hidden when empty
hides its note). An entry without a collection or a text SHALL NOT be drawn; a link without a label
or with another route SHALL be left out. The words are the portal's own, so the contributing app's
page stays generic.

#### Scenario: The maintenance contract under the installations
- **GIVEN** portal `mijn-zuidwaard` with a note for planninq's `clientInstallations`: "Onderhoudscontract", "Na de oplevering kun je kiezen voor Basis (jaarlijkse beurt, € 165) of Zeker (...)" and "Vergelijk Basis en Zeker" → `/onderhoudscontract`
- **WHEN** Wilma Brands opens /mijn
- **THEN** under "Je installaties" stand "Onderhoudscontract", that text and the link "Vergelijk Basis en Zeker", which opens /onderhoudscontract in the site

#### Scenario: In English the block note reads its English text
- **GIVEN** the note carries `translations.en`
- **WHEN** the page is in English
- **THEN** it reads "Maintenance contract" with the English text and "Compare Basis and Zeker"
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard places the maintenance contract under the installations, nl and en' (node)

#### Scenario: A portal with thirteen notes
- **GIVEN** mijn-conduction names thirteen block notes, the last one "Laatste wijzigingen" beside the environment
- **WHEN** the portal object is validated against the portal schema and its notes are read
- **THEN** it is valid and all thirteen notes are kept, "Laatste wijzigingen" included
- @e2e exclude covered by tests/Unit/Service/Cms/PortalBlockNotesTest.php testNoneOrTooMany (PHPUnit, at most 24 notes are kept)

#### Scenario: A widget note with a heading and no text
- **GIVEN** the "Laatste wijzigingen" note has a title and the `nlOwnChanges` widget and no text
- **WHEN** a client opens the environment page in Dutch or English
- **THEN** the side column draws the heading and the list of changes, with no line of text
- @e2e exclude covered by tests/environment-notes.spec.mjs 'mijn-conduction draws the back-up runs and the latest changes beside the environment (board conduction/PtEnvironment)' (node)

#### Scenario: Another app's block of the same name
- **GIVEN** the note names `app` planninq
- **WHEN** another app contributes a collection `clientInstallations`
- **THEN** no note is drawn under that block
- @e2e exclude covered by tests/block-notes.spec.mjs 'another app or another block gets no note' (node --test, run by check:block-notes; mutation-checked)

#### Scenario: A portal without notes
- **GIVEN** a portal without `blockNotes`
- **THEN** every block is drawn as before

#### Scenario: The direct debit under the payment card
- **GIVEN** portal `mijn-zuidwaard` with a note for shillinq's `myBilling`, `type: detail`, without a title: "Een automatische incasso hoort bij een onderhoudscontract. Kies je na de oplevering voor Basis of Zeker, dan regel je hem daar."
- **WHEN** Wilma Brands opens Mijn gegevens
- **THEN** that line stands under "Betalen en facturen", as board zuidwaard/PtAccount

#### Scenario: How to change the e-mail address, under the Contact card
- **GIVEN** portal `mijn-zuidwaard` with a note for shillinq's `myContact`, `type: detail`, without a title: "Ander e-mailadres? Bel of mail ons, dan passen wij het aan."
- **WHEN** Wilma Brands opens Mijn gegevens
- **THEN** that line stands under "Contact", as board zuidwaard/PtAccount, and reads "Different e-mail address? Call or e-mail us and we change it for you." in English

#### Scenario: What withdrawing does, under the consents
- **GIVEN** portal `mijn-zuidwaard` with a note for shillinq's `myConsents` (its rows block), without a title: "Een machtiging die je intrekt, stopt vanaf dat moment. Wat al is aangevraagd, loopt door."
- **WHEN** Wilma Brands opens Mijn gegevens
- **THEN** that line stands under "Machtigingen en toestemmingen", as board zuidwaard/PtAccount, and reads "An authorisation you withdraw stops from that moment. What has already been applied for continues." in English
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard notes what withdrawing does under the consents' (node)

#### Scenario: A line links inside its sentence
- **GIVEN** a note line holds `[words](/route)` with an in-site route, or `[words](action:name)`
- **WHEN** the note is drawn
- **THEN** the words are a link that opens that route in the site, or a link-styled button that opens that call to action of the page: a head button's action, or what the case screen offers (`withdraw`, while the case may be withdrawn, also when its `citizenCase` block says `withdraw: false`)
- **AND** a link to anything else, or an action the page cannot open now, reads as its words alone

#### Scenario: Uw rechten links as board rijkshuisstijl/PtCase
- **GIVEN** portal `mijnoverheid-voorbeeld`'s "Uw rechten" reads "Dan kunt u de organisatie [in gebreke stellen](/veelgestelde-vragen)." and "U kunt uw verzoek op elk moment [intrekken](action:withdraw)."
- **WHEN** Esther van Dam opens MVZ-2026-1187
- **THEN** "in gebreke stellen" opens the frequently asked questions, which answer "Wat kan ik doen als een besluit te laat is?", and "intrekken" opens the withdraw confirmation, though no "Aanvraag intrekken" button stands on the page
- **AND** in English the same links read "notice of default" and "withdraw"

### Requirement: A portal may lay out the blocks an app contributes

A portal MAY name `blockLayout`, at most twenty-four entries. An entry names its block by `type` and
`collection`, and optionally by `app` (the contributing app) and `page` (the id of the page the
block stands on, for a block type that stands on several pages). It MAY carry a `display` the block
type knows (steps: `list`, `bars` or `highlight`), a `label` and `labels` (the heading per language
code), and a `place`: `top` (across the width), `main` or `aside` (a side column). The site SHALL
draw every block an entry names with that display and that heading in the page language, and
SHALL leave a block no entry names as the app wrote it. An unknown display or place SHALL be
dropped; an entry that names no block or changes nothing SHALL be left out.

An entry MAY name a block without a collection (a greeting, a start tile) by an empty `collection`,
and MAY name `blockDisplay`, the display the app gave the block, so two blocks of one type on one
collection (the messages as a list and as recent changes) are told apart, and MAY name
`blockTogether` (a boolean): the entry then names only the `documents` block that gathers several
rows' papers in one card (`together`) when true, or only one that does not when false, so the papers
of the shown row and those of the paid ones are told apart; an entry without it names either. An
entry on a `detail` block MAY give `opensRow` (`field` and a list `in`): until the resident picks a
row, the detail, and every block that follows the row it shows, SHALL show the first row of the
collection whose field holds one of those values, and the list SHALL mark that row as picked; a
page without one waits for a pick, as before. A `cases` block MAY take
the display `folder`, `compact` or `row` (one line per case). An entry MAY say `hidden: true`: the
site SHALL then leave that block out of the page. An entry MAY give an `order` from 0 to 99: the
blocks whose entry gives one SHALL stand in that order among themselves, in the places those blocks
held, and every other block SHALL keep its place.

An entry MAY give `line`, and `lines` per language code: one line under each item of the block,
filled from the item's record, where `{field}` names a field. The line is parts between ` · `; a
part SHALL be filled whole or, when a field it names is empty, left out whole. A `cases` block in
the `row` display with a line SHALL draw each case as the title over that line, beside the tag over
the step line (step position and the day it is due by), rows parted by a hairline; without a line
it SHALL draw the number over the title, the tag and the due day, as before. An `inbox` block in
the plain list with a line SHALL draw each message as a small square while unread (and "New" for a
screen reader) beside the title over that line, where `{day}` is the day the message came in as the
plain list says it ("vandaag", "gisteren", "4 november"); without a line it SHALL draw as before.

A page on which a block or a note is placed `aside` SHALL draw the blocks placed `top` across the
width, then the `main` blocks beside a side column with the `aside` blocks, on a wide screen, and
one column with the side column after the main one on a narrow screen. A page that places nothing
SHALL draw as before. A `blockNotes` entry MAY name the block's `type` (the note then stands only
with that block of its collection) and `place: aside`: the note then stands in the side column as a
section under its title instead of under its block, and only while its block is on the page; a
text of several lines there reads as a short list. The steps as bars SHALL read the colours
`--nldesign-component-step-bar-done-color`, `-current-color` and `-todo-color` when the portal's
`tokens` set them, and their former colours otherwise.

#### Scenario: The ministrys case page as board rijkshuisstijl/PtCase lays out the steps
- **GIVEN** portal `mijnoverheid-voorbeeld` lays out dossiq's case page `mijnZaken`: the steps as bars across the top under "Stappen", the facts under "Uw verzoek", "Documenten", "Verloop", the case's tasks aside, and a note "Uw rechten" aside
- **WHEN** Esther van Dam opens MVZ-2026-1187
- **THEN** the steps stand as bars across the width, done green, current blue, to do grey
- **AND** "Uw verzoek", "Documenten" and "Verloop" stand in the main column, "Uw taken bij deze zaak" and "Uw rechten" with its three rights as a list in the side column

#### Scenario: In English the contributed block headings
- **WHEN** the page is in English
- **THEN** the headings read "Steps", "Your request", "Documents", "History" and "Your rights"

#### Scenario: The ministry's overview as board rijkshuisstijl/PtOverview
- **GIVEN** portal `mijnoverheid-voorbeeld` lays out dossiq's overview `overzicht`: the greeting and the tasks at the top, the start tiles and the recent changes hidden, the messages first under "Berichtenbox", then the cases as rows under "Lopende zaken", and three notes aside beside the cases block: "Uw gegevens", "Machtigingen" and "Instellingen"
- **WHEN** Esther van Dam opens the overview on a wide screen
- **THEN** the greeting and "Wat u nog moet doen" run across the width
- **AND** "Berichtenbox" and "Lopende zaken", one line per case, stand in the main column, the three notes in the side column, each with its link
- **AND** no start tiles and no "Recent" list are drawn

#### Scenario: Mijn Zuidwaard's invoices in two columns as board zuidwaard/PtInvoices
- **GIVEN** portal `mijn-zuidwaard` lays out shillinq's page `salesInvoices`: the documents block with `blockTogether: true` aside under "Betaalbewijzen", and a note "Vragen over een factuur?" aside
- **WHEN** Wilma Brands opens Facturen on a wide screen and chooses VF-2026-0318
- **THEN** the invoice list, the open invoice with its pay card and its own papers ("Documenten") stand in the main column
- **AND** "Betaalbewijzen" and "Vragen over een factuur?" stand in the side column
- **AND** in English they read "Proofs of payment" and "Questions about an invoice?"

#### Scenario: Mijn Zuidwaard's invoices open on the open invoice
- **GIVEN** portal `mijn-zuidwaard` gives shillinq's detail block on `salesInvoices` `opensRow` with `lifecycleState` in `overdue`, `issued` and `disputed`
- **WHEN** Wilma Brands opens Facturen
- **THEN** without a click the page shows VF-2026-0318 with "Betaal € 185,00 met iDEAL" and its own papers, the row marked in the list, as board zuidwaard/PtInvoices
- **AND** when she picks VF-2026-0288 the page shows the paid invoice, without a pay card

#### Scenario: A case row carries its number and the day it came in
- **GIVEN** portal `mijnoverheid-voorbeeld` gives the cases rows the line "{identifier} · ingediend {startDate}" ("{identifier} · submitted {startDate}" in English)
- **WHEN** Esther van Dam opens the overview
- **THEN** her Woo request reads "Woo-verzoek …" over "MVZ-2026-1187 · ingediend 4 november 2026", with "In behandeling" over "Stap 2 van 4 · klaar uiterlijk 30 december" on the right
- **AND** a case without a start date reads its number alone under its title

#### Scenario: A message carries its sender and its day
- **GIVEN** portal `mijnoverheid-voorbeeld` gives the Berichtenbox the line "{senderRole} · {day}"
- **WHEN** Esther van Dam opens the overview on the day the extension letter came in
- **THEN** it reads "De beslistermijn van uw Woo-verzoek is verlengd" over "Ministerie van Voorbeeldzaken · vandaag", with a square because she has not read it

### Requirement: A portal note in the side column may be filled from the open record

A `blockNotes` entry placed `aside` MAY say `fromRecord: true`. On a record page the site SHALL then
fill every `{field}` in its text, its `figure` and its `figureNote` with the open record's value (a
date in words, in the page language) and `{viewer}` with the signed-in person's name, all as text.
A line of the text whose value is empty SHALL be left out; a note with no line and no figure left
SHALL not be drawn, and without an open record no such note SHALL be drawn. A note MAY count a
`term`: from the first filled date of `from` (at most four fields, tried in order) to the date in
`until`, giving `{termDays}` (the days from the start to `until`, so six weeks read 42), `{termDay}`
(day 1 is the day the term starts, held between 1 and `{termDays}`) and `{termUntil}` (the last day in words); a missing date, a term that ends before it
starts, or a record whose `endedField` is filled or true SHALL give no term values. The `figure`
SHALL be drawn large with its `figureNote` beside it. With `display: rows` each line SHALL be a row
whose words before ` | ` are its head and the words after it the line under it. `translations` MAY
carry `figure` and `figureNote` per language. A note without `fromRecord` SHALL draw as before,
apart from `{viewer}` and its display below.

A note's `display` SHALL hold with or without a record: `rows` draws each line as a head and the
words after ` | ` under it; `terms` draws each line with ` | ` as a small term over its value (Naam,
then the name) and the lines without one as a sentence after them. A note that is not filled from
the record SHALL still fill `{viewer}` with the signed-in person's name, and a line whose
`{viewer}` is empty SHALL be left out, so a note on a page without a record (the overview's "Uw
gegevens") names the person.

#### Scenario: Uw gegevens on the overview
- **GIVEN** an aside note with `display: terms` and the text `Naam | {viewer}` and a sentence under it
- **WHEN** Esther van Dam reads the overview, where no record is open
- **THEN** the note reads the term "Naam" over "Esther van Dam", then the sentence, then its link

#### Scenario: The term and who sees the case, as board rijkshuisstijl/PtCase
- **GIVEN** portal `mijnoverheid-voorbeeld` places two notes filled from the record beside dossiq's case page: "Termijn" with figure `Dag {termDay} van {termDays}`, figure note `uiterlijk {termUntil}` and a term from `termStartsAt` (else `startDate`) to `deadline`, ended by `isFinalStatus`; and "Wie ziet deze zaak" as rows `{viewer} | verzoeker (u)` and `{assignedGroupPublicName} | behandelaar`
- **WHEN** Esther van Dam opens a running case whose term started 5 November and ends 17 December, on 2 December
- **THEN** the side column shows "Termijn" with "Dag 28 van 42" and "uiterlijk 17 december"
- **AND** "Wie ziet deze zaak" with "Esther van Dam", "verzoeker (u)" and the case's team, "behandelaar"
- **AND** a case without a public team name shows Esther's row only

#### Scenario: A case that has ended
- **WHEN** Esther opens a case whose status is final
- **THEN** "Termijn" shows no day count

#### Scenario: In English the side-column notes
- **WHEN** the page is in English
- **THEN** the notes read "Term", "Day 28 of 42", "by 17 December", "Who sees this case" and "requester (you)"
- @e2e exclude covered by tests/block-notes.spec.mjs 'the term card in Dutch and English' and 'the ministry portal draws Termijn and Wie ziet deze zaak beside the case, nl and en' (node)

### Requirement: A side-column note may name whom the person acts for

A `blockNotes` entry that is not filled from the record SHALL fill `{mandates}` with the labels of
the mandates the signed-in person holds (`portalMandate`, the ones the site learns for its acting-for
choice), each label once, as one list in the page language ("J. van Dam en Bakkerij Lindelaan B.V.",
"J. van Dam and Bakkerij Lindelaan B.V."). A line whose `{mandates}` is empty SHALL be left out, like
a line with an empty `{viewer}`. Such a note MAY also fill `{address}` with the person's registered
address on one line, which the site asks from the registered details only when a note names it; a
line whose `{address}` is empty SHALL be left out the same way. When every line of the text is left out, the note SHALL read its
`emptyText` (translated in `translations` like the text) and keep its link; without an `emptyText` it
SHALL not be drawn. A note MAY list in `emphasis` the placeholders (`viewer`, `mandates`) whose
values read in bold in a one-sentence note; any other name SHALL be ignored. No mandate label is
written by the portal: it is the mandate's own `label`.

#### Scenario: Machtigingen on the overview, as board rijkshuisstijl/PtOverview
- **GIVEN** portal `mijnoverheid-voorbeeld` places the aside note "Machtigingen" with the text `U handelt ook namens {mandates}. Kies boven in het menu voor wie u kijkt.`, `emphasis: ["mandates"]`, an `emptyText` and the link "Machtigingen beheren"
- **AND** Esther van Dam holds one active mandate, labelled "J. van Dam"
- **WHEN** she reads the overview in Dutch
- **THEN** the note reads "U handelt ook namens **J. van Dam**. Kies boven in het menu voor wie u kijkt." with "J. van Dam" in bold, then the link

#### Scenario: Nobody to act for
- **GIVEN** the same note
- **WHEN** a person who holds no mandate reads the overview
- **THEN** the note reads its `emptyText` ("Bepaal wie uw zaken mag inzien of namens u mag regelen.") and its link

#### Scenario: Uw gegevens names the registered address, as board rijkshuisstijl/PtOverview
- **GIVEN** portal `mijnoverheid-voorbeeld` places the aside note "Uw gegevens" with `display: terms` and the lines `Naam | {viewer}` and `Adres | {address}`
- **AND** the registered-details answer for Esther van Dam holds her BRP address
- **WHEN** she reads the overview in Dutch
- **THEN** the note shows the terms Naam (her name) and Adres (street and number, postcode and city on one line)
- **AND** the site asks for the registered details only because a note names `{address}`, and never receives the BSN (registered-details)
- **AND** when the registration answers nothing (`available: false`), the Adres line is left out and Naam stays

### Requirement: A portal may word the head of an open record

A portal MAY name `recordHeads`, at most twelve entries. An entry names a record page by its record
`collection`, and optionally by `app` (the contributing app). It MAY carry a `badgeField` (a field
of the record shown as a status badge), a `meta` line and an `intro`, and `translations` with `meta`
and `intro` per language code. On a page whose record is its heading, with a record open, the site
SHALL draw the badge and the meta line over the record's title in place of the eyebrow, and the
intro under the title, each filled from the record as text: a part of the meta line (parts are
separated by ` · `) or a sentence of the intro whose `{field}` is empty SHALL be left out, a date
SHALL read in words in the page language. A head with nothing left to show, an entry without a
collection, and a page no entry names SHALL draw the eyebrow as before.

#### Scenario: The ministry's case head as board rijkshuisstijl/PtCase
- **GIVEN** portal `mijnoverheid-voorbeeld` words dossiq's `mijnZaken` head: badge `statusPublicLabel`, meta "{organisationPublicName} · zaaknummer {identifier} · {caseTypeName}", intro "Ingediend op {startDate}. U krijgt uiterlijk {deadline} een besluit."
- **WHEN** Esther van Dam opens MVZ-2026-1187, a Woo-verzoek of Ministerie van Voorbeeldzaken
- **THEN** "In behandeling" stands as a badge beside "Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187 · Woo-verzoek" over the case's title
- **AND** under the title: "Ingediend op 4 november 2026. U krijgt uiterlijk 30 december 2026 een besluit."

#### Scenario: A case without a case type name
- **GIVEN** the same head, and a case whose `caseTypeName` is empty
- **WHEN** Esther opens MVZ-2026-1187
- **THEN** the meta line reads "Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187", without the case type part

#### Scenario: In English the record head
- **WHEN** the page is in English, on a case whose `caseTypeName` is empty
- **THEN** the meta line reads "Ministerie van Voorbeeldzaken · case number MVZ-2026-1187" and the intro "Submitted on 4 November 2026. You will get a decision by 30 December 2026."
- @e2e exclude covered by tests/record-head.spec.mjs 'the ministry portal words its case head, nl and en, and the page draws it' (node)

#### Scenario: The overview does not draw the case page's notes
- **GIVEN** the tasks entry and the "Uw rechten" note name the case page `mijnZaken`, and the notes "Uw gegevens", "Machtigingen" and "Instellingen" stand aside beside a cases block
- **WHEN** Esther opens the overview, whose tasks list is a block of the same type and collection
- **THEN** the overview's side column holds "Uw gegevens", "Machtigingen" and "Instellingen", without "Uw rechten", "Termijn" or "Wie ziet deze zaak"

#### Scenario: A portal without a layout
- **GIVEN** a portal without `blockLayout` and without notes placed aside
- **THEN** every page draws as before

### Requirement: A portal may drop a button it words elsewhere on a record page

A record head MAY say `back: false`: the open record then draws no way back of the page's own
("Terug naar Mijn zaken"), because its `trail` is the way back. A `citizenCase` block in
`blockLayout` MAY say `withdraw: false`: the case screen then draws no withdraw button, while its
questions, fields and a withdrawn or closed state stay. Only a boolean `false` changes either; a
portal that says neither draws both buttons as before.
A record head MAY say `hint: false`: the page's list then draws no "Open een naam om alles daarover
te zien." hint, where the board draws none (board conduction/PtTicket). Only a boolean `false` drops it.

#### Scenario: The ministrys case page as board rijkshuisstijl/PtCase names the trail
- **GIVEN** portal `mijnoverheid-voorbeeld` names the trail Overzicht > Lopende zaken with `trailCurrent` "{identifier}", `back: false`, and its `citizenCase` block `withdraw: false`
- **WHEN** Esther van Dam opens MVZ-2026-1187
- **THEN** the crumbs read "Overzicht > Lopende zaken > MVZ-2026-1187" and no "Terug naar Mijn zaken" or "Aanvraag intrekken" button stands on the page
- **AND** "Uw rechten" still says she can withdraw her request

#### Scenario: Mijn Conduction's ticket list draws no hint
- **GIVEN** portal `mijn-conduction` names a head for `clientRequests` with `hint: false`
- **WHEN** a client contact opens Tickets with more than one ticket
- **THEN** no "Open een naam om alles daarover te zien." stands over the list
- **AND** a portal whose head says nothing about `hint` keeps the hint

### Requirement: A record head may show several chips over the title

A record head MAY name `badgeFields`, up to four record fields besides `badgeField`; each field with a
value draws one chip over the title, `badgeField` first, repeats left out. `badgeLabels` MAY give the
portal's word per value of a badge field, `{field: {value: label}}`, where a label is a text or a text
per language tag (the page language, else the first given). A value without a word shows as it is; a
field without a value draws no chip. A head that names neither keeps its one `badgeField` chip.

#### Scenario: An open ticket on Mijn Conduction as board conduction/PtTicket
- **GIVEN** portal `mijn-conduction` names `badgeFields` status, priority and category for `clientRequests`, with words for status and priority
- **WHEN** a client contact opens ticket T-2026-0412 with status `in_progress`, priority `high` and category `Pipelinq`
- **THEN** the chips "In behandeling", "P2" and "Pipelinq" stand over the ticket's title
- **AND** in English the first chip reads "In progress"

### Requirement: A portal may list a record's conversation oldest first

An entry of `blockLayout` for a `messages` block MAY say `oldestFirst: true`: the messages about the
open record then read oldest first, so the conversation runs from top to bottom with the reply form
under it (board conduction/PtTicket). Undated messages stay last. Only a boolean `true` changes it; a
messages block without it keeps the newest message on top.

#### Scenario: Ticket T-2026-0871 on Mijn Conduction reads from top to bottom
- **GIVEN** portal `mijn-conduction` lays out the `clientRequests` messages block with `oldestFirst: true`
- **WHEN** a client contact opens ticket T-2026-0871 with her description of 9 December and two answers after it
- **THEN** her description stands first and the latest answer last, just over "Je antwoord"
- **AND** a portal that says nothing about `oldestFirst` lists the latest answer first

### Requirement: A portal may draw a record's timeline as a lifecycle

An entry of `blockLayout` for a `timeline` block MAY say `oldestFirst: true`, MAY name the steps
still to come (`upcoming`, at most twelve `{label, labels?}`) and MAY word what stands where their
moment would (`notYet`, per language in `notYets`). What happened then reads oldest first, each
step marked done and the newest marked as the current one (`aria-current="step"`), followed by every
upcoming step whose words are not already among the entries, marked as still to come with the
not-yet word (board conduction/PtTicket 'Tijdlijn'). The marks take the tokens
`--nldesign-website-timeline-done-color`, `-current-color`, `-upcoming-color` and
`-upcoming-text-color`. A timeline block without these keys draws newest first as before.

#### Scenario: Ticket T-2026-0871 on Mijn Conduction shows where it stands
- **GIVEN** portal `mijn-conduction` lays out the `clientRequests` timeline block with `oldestFirst: true`, upcoming steps "Oplossing" and "Gesloten" and `notYet` "nog niet"
- **WHEN** a client contact opens ticket T-2026-0871, received on 9 December and now waiting for her answer
- **THEN** "Ontvangen" stands first and "Wacht op jou" last of what happened, marked as the current step
- **AND** "Oplossing" and "Gesloten" follow with "nog niet" in place of a moment
- **AND** a portal that says nothing about these keys lists the newest status first

### Requirement: A messages block may read as a conversation

An entry of `blockLayout` for a `messages` block MAY say `display: "conversation"`: each message
then stands as its own card, with a mark of the sender's initials beside it, the sender's name in
bold, the sender's organisation after it when the app gives one (`senderOrganisation`), and the
moment on the right as a conversation reads it ("9 dec, 11:20"; today and yesterday as that day's
word with the time, "Gisteren, 16:12"; the year only when it is not this year). The resident's own
message names the resident when the app gives a `senderName`, else "U"; another message without
one names "De organisatie". The mark is round unless the portal gives its shape as the token
`--nldesign-website-messages-mark-shape`; the resident's own mark is muted. Below 480px the marks
are left out. A messages block without the display keeps the "U schreef" lines.

#### Scenario: Ticket T-2026-0871 on Mijn Conduction as board conduction/PtTicket
- **GIVEN** portal `mijn-conduction` lays out the `clientRequests` messages block with `display: "conversation"`
- **AND** pipelinq answers the opening message with `senderName` "Fatima el Idrissi" and an answer with `senderName` "Jules Bakker"
- **WHEN** Fatima opens ticket T-2026-0871
- **THEN** the first card reads "Fatima el Idrissi" with the mark "FI" and "9 dec, 11:20"
- **AND** the answer reads "Jules Bakker" with the mark "JB"
- **AND** a portal without the display still reads "U schreef" and "De organisatie schreef"

### Requirement: A conversation shows the app's system lines between the messages

A messages provider MAY return an entry with `kind: "system"`: something that happened on the
record, not a message ("Toegewezen aan Jules Bakker, prioriteit P2"). The server keeps it with
`system: true`, never as the resident's, counted as read, and with `tone: "attention"` when the app
says so (any other tone reads as none). A messages block with `display: "conversation"` draws it in
moment order as a line without a card or a sender: a small mark in the portal's link colour (token
`--nldesign-website-messages-system-color`), the text, and the moment. A line with the attention
tone draws its mark in `--nldesign-website-messages-system-attention-color` and its text in bold.
Another messages block draws only the text and the date. An app that sends no system entries
changes nothing.

#### Scenario: Ticket T-2026-0871 on Mijn Conduction as board conduction/PtTicket
- **GIVEN** portal `mijn-conduction` lays out the `clientRequests` messages block with `display: "conversation"`
- **AND** pipelinq answers a system entry "Toegewezen aan Jules Bakker, prioriteit P2" and an attention entry "Wacht op jou. De afspraakklok staat stil."
- **WHEN** Fatima opens ticket T-2026-0871
- **THEN** both read as lines between the cards in moment order, without a sender
- **AND** the waiting line has the attention mark

### Requirement: A portal may lay out a block without its heading and a highlight with the secondary button

An entry of `blockLayout` MAY say `heading: false`: the block then draws without its heading, where
the portal places it under another one. A tasks block without a heading shows only while it has
rows, so nothing to do draws nothing. A `tasks` entry MAY say `button: "secondary"`: the button on
each highlight card is then the secondary button instead of the primary one. Only a boolean `false`
and the word `secondary` change them; a portal that says neither draws the block as before. The
server keeps `heading` on any entry and `button` on a tasks entry only.

#### Scenario: The ministry's to-do card as board rijkshuisstijl/PtOverview
- **GIVEN** portal `mijnoverheid-voorbeeld` places dossiq's `vragenAanU` tasks block on the overview with `heading: false` and `button: "secondary"`
- **WHEN** Esther van Dam opens Overzicht with a document to send
- **THEN** the to-do card stands under the greeting without "Wat u nog moet doen" above it
- **AND** its "Document toevoegen" is the secondary button, white with the action colour's edge

#### Scenario: A portal that says neither
- **GIVEN** a tasks entry without `heading` and `button`
- **THEN** the block keeps the app's heading and its highlight's primary button

### Requirement: A portal may count the link to all messages or all cases

An `inbox` or `cases` entry of `blockLayout` MAY say `allCount: true`: the block's link to all of
them ("Alle berichten", "Alle zaken") then reads how many there are after it, in brackets. An inbox
block counts every message of its inbox collection (every message for a block without one), not only
the rows on screen; a cases block counts every case of its collection the resident has, open or
closed, not only the cards on screen. While the block is still reading, or could not read, the link
reads without a count. Only a boolean `true` on an inbox or cases entry changes it; the server keeps
`allCount` on those two entry types only.

#### Scenario: The ministry's overview counts its messages and its cases as board rijkshuisstijl/PtOverview
- **GIVEN** portal `mijnoverheid-voorbeeld` places dossiq's `berichten` inbox block and `mijnZaken` cases block on the overview with `allCount: true`
- **AND** Esther van Dam has 14 messages and 5 cases, of which the blocks show 3 and 2
- **WHEN** she opens Overzicht
- **THEN** the link beside "Berichtenbox" reads "Alle berichten (14)" and the link beside "Lopende zaken" reads "Alle zaken (5)"

#### Scenario: A portal that does not ask for the count
- **GIVEN** an inbox or cases entry without `allCount`
- **THEN** its link reads "Alle berichten" or "Alle zaken" alone, as before

### Requirement: A portal may greet by salutation and name the previous sign-in

A portal MAY set `greetingSalutation` true: the greeting that opens the own area then reads
"Welkom, {salutation}" with the salutation the session serves in the page language ("Welkom,
mevrouw Van Dam", "Welcome, Ms Van Dam"); a person whose account has no salutation keeps the
greeting by the hour. A portal MAY set `greetingDateLine` to `lastLogin`: the line over the greeting
then names the previous sign-in the session serves ("Laatst ingelogd op 28 november 2026 om 19:12",
"Last signed in on 28 November 2026 at 19:12"), also over an app's greeting block that leaves today's
date out (`showDate` false); without one the line is today's date, or none for such a block. Unset, both keep
today's greeting and date. The salutation is left untranslated by the browser, like a first name.

#### Scenario: The ministry's overview welcomes Esther as board rijkshuisstijl/PtOverview
- **GIVEN** portal `mijnoverheid-voorbeeld` with `greetingSalutation` true and `greetingDateLine` `lastLogin`
- **AND** Esther van Dam's account has salutation "mevrouw Van Dam" (en "Ms Van Dam") and she last signed in before this time on 28 November 2026 at 19:12
- **WHEN** she opens Overzicht
- **THEN** the heading reads "Welkom, mevrouw Van Dam"
- **AND** the line over it reads "Laatst ingelogd op 28 november 2026 om 19:12"
- **AND** in English they read "Welcome, Ms Van Dam" and "Last signed in on 28 November 2026 at 19:12"

#### Scenario: No salutation and no earlier sign-in
- **GIVEN** a portal with both keys set
- **AND** a resident whose account has no salutation and who signs in for the first time
- **THEN** the heading greets by the hour and first name and the line over it is today's date

#### Scenario: A portal without the greeting keys is unchanged
- **GIVEN** a portal without `greetingSalutation` and `greetingDateLine`
- **THEN** the overview reads "Goedemorgen, <first name>" under today's date, as before

### Requirement: A fact may say a value in words

A fact of the `nlOwnFacts` widget MAY name `valueLabels`, the words for a value
its field holds, and per language `valueLabelsByLanguage.<lang>`, which win
over the default words for that language. A value with words SHALL read as those
words; a value without words, a non-text entry or an empty value SHALL stay as it
is (board commonground/PtInvoices "Je contract": `billingInterval` `monthly`
reads "per maand, opzegbaar per maand", `hostingLocation` `NL` reads "Nederland").

#### Scenario: The contract's term in words
@e2e exclude covered by tests/fact-value-labels.spec.mjs (node --test): monthly reads as the Dutch words, the English words on an English page.

- **GIVEN** a fact on `billingInterval` with `valueLabels` `monthly: "per maand, opzegbaar per maand"`
- **WHEN** the contract's `billingInterval` is `monthly`
- **THEN** the fact reads "per maand, opzegbaar per maand"

#### Scenario: A value without words
@e2e exclude covered by tests/fact-value-labels.spec.mjs (node --test): quarterly stays quarterly.

- **GIVEN** the same fact
- **WHEN** the contract's `billingInterval` is `quarterly`
- **THEN** the fact reads "quarterly"

#### Scenario: The chip of a second-source fact takes the same words
@e2e exclude covered by tests/fact-from-second-source.spec.mjs (node --test): the chip reads "Paid" on an English page, "Te laat" without words of the fact.

- **GIVEN** a fact with a `chip` and `valueLabelsByLanguage.en` `paid: "Paid"`
- **WHEN** the newest row of its second collection holds `paid` and the page is English
- **THEN** the chip reads "Paid", and a value the fact has no words for keeps the collection's own words

### Requirement: A record form may send to an endpoint action

A call to action with `withRecord` on a record page SHALL open the form of an
endpoint action that names a `rowField` among its `fields` the same way it opens
a create action that names its `recordField`: the open record is preset in that
field, and the form sends to the action's endpoint through the portal, with the
files the action's `files` slot carries (board commonground/PtTickets: the answer
on the open ticket with "Bestand toevoegen"). A create action keeps sending
through the portal's own create.

#### Scenario: The answer with a file on the open ticket
@e2e exclude covered by tests/record-form-endpoint-action.spec.mjs (node --test): recordFieldOf answers an endpoint action's rowField.

- **GIVEN** a record page of a ticket and an endpoint action `answerRequest` with `rowField` `request` and a `files` slot
- **WHEN** its reply form opens under the conversation
- **THEN** the form carries the ticket in `request`
- **AND** it sends the answer and the files to the action's endpoint

#### Scenario: An action without a record field
@e2e exclude covered by tests/record-form-endpoint-action.spec.mjs (node --test): an update action, or an action without a string field, carries no record.

- **GIVEN** an action that names neither a `recordField` (create) nor a `rowField` (endpoint)
- **WHEN** a call to action with `withRecord` names it
- **THEN** the form is not a record form and presets no record

### Requirement: A record head may carry buttons that open a call to action of the page

An entry of `recordHeads` MAY carry `buttons`, at most three, each with an `action`, a `label`, an
optional `preset` (field name to text, at most five) and `translations` with `label` and `preset` per
language code. On a page whose record is its heading, with a record open, the site SHALL draw the
buttons beside the title, the first as the primary button, the others as secondary buttons, each
only when a `cta` block of the page runs its `action`. Pressing one SHALL open that call to action's
form in its place on the page, under the button's label, with the preset fields filled in and not
asked, the open record still in the action's record field; the call to action SHALL then draw no
button of its own. Closing the form SHALL give the focus back to the head button. A page that offers
no such call to action (a record read under a mandate) SHALL draw no head buttons.

#### Scenario: Board rijkshuisstijl/PtCase's head buttons
- **GIVEN** portal `mijnoverheid-voorbeeld`'s `mijnZaken` head carries "Vraag stellen" and "Verzoek aanvullen", both on dossiq's `replyToMessage`, with subjects "Vraag over mijn zaak" and "Aanvulling op mijn verzoek"
- **WHEN** Esther van Dam opens MVZ-2026-1187
- **THEN** "Vraag stellen" (primary) and "Verzoek aanvullen" (secondary) stand beside the case's title, and the page draws no separate "Bericht sturen" button
- **WHEN** she presses "Verzoek aanvullen"
- **THEN** the message form opens under the heading "Verzoek aanvullen", asks for her message and attachments, and sends it about MVZ-2026-1187 with the subject "Aanvulling op mijn verzoek"

#### Scenario: In English the record head buttons
- **WHEN** the page is in English
- **THEN** the buttons read "Ask a question" and "Add to your request"
- @e2e exclude covered by tests/case-messages.spec.mjs 'the ask button is a cta that carries the open case, worded per language' (node)

#### Scenario: Under a mandate
- **GIVEN** a case read under a mandate, whose page offers no write
- **THEN** the head draws no buttons

#### Scenario: An action attached to the open record runs from the head
- **GIVEN** portal `mijn-conduction`'s `clientRequests` head carries "Zet op opgelost" on `resolveRequest`, an action pipelinq attaches to its own `clientRequests` collection (`attachTo`) with `rowWhen` status in progress or waiting for the client
- **WHEN** Fatima el Idrissi opens T-2026-0871, which waits for her
- **THEN** "Zet op opgelost" stands beside the ticket's title as a secondary button, and the ticket's details draw no second "Zet op opgelost" under them
- **WHEN** she presses it and confirms
- **THEN** the site forwards it through the row-action route with `actionApp` pipelinq, so the server proves the ticket is her organisation's before pipelinq hears of it
- **GIVEN** a resolved ticket
- **THEN** the head draws no "Zet op opgelost"
- @e2e exclude covered by tests/record-head.spec.mjs 'an action attached to the open record runs from the head and leaves the detail card' and tests/row-action.spec.mjs 'an action attached to the collection forwards with the app that answers it' (node)

### Requirement: A collection block may show only the rows whose field holds one of its values

A collection block MAY declare `rowsWhen: {field, in}`. It SHALL be kept only when `field` is a
field the collection projects and `in` lists one to twenty strings or numbers; any other value
SHALL be dropped whole, and the block then shows every row as before. The site SHALL show only the
rows whose field holds one of the values, before the block's `skip` and `limit` and also when the
resident opens the whole list; a block hidden when empty SHALL count the rows it keeps. The
condition narrows what the block draws, never what the subject may read.

#### Scenario: The next visit, not the visits already made
- **GIVEN** planninq's `clientVisits` block over Wilma Brands' appointments with `rowsWhen: {field: status, in: [open, in_progress]}`, sorted by start date and `limit: 1`
- **WHEN** her project page renders, with the survey and both mounting days done and the commissioning today open
- **THEN** the block shows the commissioning only
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'the next visit block shows the open commissioning only, not the visits already made' (node --test, run by check:site-school-displays; mutation-checked)

### Requirement: A dated row's sentence writes a list as words

A place in a dated row's `titleTemplate` that names a field holding a list SHALL be filled with its
texts joined in the page language: "Niek en Youssef", "Niek, Sam en Youssef", in English "Niek and
Youssef". A list without a text leaves the place empty, so the title falls back to its title fields.

#### Scenario: Who comes along
- **GIVEN** a block with `titleTemplate: "{assignedTo} komt, met {sharedWith}"` over a visit of Kees Rozendaal with Niek van Doorn and Youssef Haddaoui
- **WHEN** the page is in Dutch
- **THEN** the row reads "Kees Rozendaal komt, met Niek van Doorn en Youssef Haddaoui"
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'a list in a row sentence reads as words in the page language' (node)

### Requirement: A dated row may show a person's initials instead of a date

A `display: rows` block MAY declare `avatarField`, a field the collection projects. A row without a
date SHALL show the initials of the name in that field where the date tile would stand: the first
letter of its first and of its last word ("KR" for Kees Rozendaal), of the first name when the field
holds a list. A row with a date keeps its date tile. The initials are decorative; the name stays in
the row's text.

#### Scenario: The technician who comes
- **GIVEN** the `clientVisits` block with `avatarField: assignedTo`, whose `render: user` column answers "Kees Rozendaal"
- **WHEN** Wilma Brands opens her project page
- **THEN** the row shows "KR" beside "Kees Rozendaal komt, met Niek van Doorn en Youssef Haddaoui"
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'a dated row without a date shows the initials of its person' and 'a list in a row sentence reads as words in the page language' (node)

### Requirement: A dated row may list the entries of a field under its text

A `display: rows` block MAY declare `listField`, a field the collection projects that holds a list.
A row SHALL show the entries of that list under its text, one per line, each with a decorative
check: an entry that is a text, or an object with a `text`, in the list's order; empty entries
SHALL be left out and at most twenty shown. A row whose field holds no list, or an empty one, SHALL
be drawn as before. A field the collection does not project SHALL be dropped from the block.

#### Scenario: What the client can prepare for the visit
- **GIVEN** planninq's "What you can prepare" block over Wilma Brands' `clientVisits` with `listField: clientPreparation`, `rowsWhen: {field: status, in: [open, in_progress]}` and `limit: 1`
- **WHEN** her project page renders on the day of the commissioning
- **THEN** the commissioning row lists "De meterkast is bereikbaar …", "Iemand is thuis …" and the other entries under its title
- @e2e exclude covered by tests/site-school-displays.spec.mjs 'the next visit block shows the open commissioning only, not the visits already made' and 'a dated row lists the entries of its list field' (node)

### Requirement: A dated row may hand a callout to the foot of its block

A `display: rows` block MAY declare `calloutField`, a field the collection projects. A row whose
field holds a text SHALL hand that text, in the page language, to the foot of the block, where it
stands as a callout with a decorative info mark (role `note`), after the rows and in their order.
The row itself SHALL NOT repeat it. A row without such a text adds no callout. A field the
collection does not project SHALL be dropped from the block.

#### Scenario: When the subsidy is paid out
- **GIVEN** planninq's "Geld en subsidie" rows block with `calloutField: callout`, and Wilma Brands' subsidy line whose `callout` reads "De subsidie wordt op jouw rekening gestort, meestal binnen acht weken na de aanvraag. ..."
- **WHEN** she opens Mijn project
- **THEN** that text stands as a callout under the money lines, not under the subsidy line

### Requirement: A create action may run a row action on the record it wrote

A `type: create` action MAY declare `followUp: {action, collection, skipLabel, note?}`. `action` and
`collection` SHALL be plain identifiers naming a row action and a collection of the same contribution,
and `action` MUST NOT be the create action itself; `skipLabel` and `note` SHALL be non-empty texts of
at most 300 characters. A declaration that breaks any of these SHALL be dropped whole and the action
kept. The follow-up SHALL run as the ordinary row-action forward, so the server reads the new record
under the collection's scope and checks the action's `rowWhen` on it; the key widens nothing.

#### Scenario: A hand-in declares its follow-up
- **WHEN** learniq's `createSubmission` declares `followUp: {action: handIn, collection: studentSubmissions, skipLabel: "Bewaren als concept"}`
- **THEN** the normalised action carries that follow-up unchanged

#### Scenario: A follow-up on an update
- **WHEN** an update action declares a `followUp`
- **THEN** the key is dropped and the action is offered without it
- @e2e exclude covered by CreateFollowUpKeysTest::testMalformedFollowUpIsDropped (phpunit)

### Requirement: A collection block may link to another page beside its heading

A collection block with `display: rows` MAY declare `headLink` with `label`, `page` (a page id) and, when the page belongs to another app than the block's, `app`. The portal MUST draw the label as a link beside the block's heading, to that page, when the resident is offered it; a click MUST open it inside the site. Without a label, or when the resident is not offered the page, the portal MUST draw the heading alone.

#### Scenario: A project's money links to the invoices
- **GIVEN** planninq's "Geld en subsidie" rows block with `headLink {label: Facturen, app: shillinq, page: salesInvoices}`
- **AND** a client who is offered shillinq's salesInvoices page
- **WHEN** the client opens Mijn project
- **THEN** "Facturen" stands beside the heading "Geld en subsidie"
- **AND** a click on it opens the client's invoices page

#### Scenario: A page the resident is not offered
- **GIVEN** the same block
- **AND** a resident who is not offered shillinq's salesInvoices page
- **WHEN** the page renders
- **THEN** the heading stands alone, without a link

@e2e exclude covered by tests/open-record.spec.mjs::headLinkEntry draws no link without words, or to a page the resident is not offered (node)

### Requirement: A create action may name the field that holds the session's party

A create action MAY declare `partyField`, a plain property name. When it does, the portal SHALL write the party the session files for into that field, over any value the client sent: `kvk:<8 digits>` for an eHerkenning session that carries its company's KVK number, else `subject:<subjectRef>`. A create without a session SHALL NOT write the field, and a value that is not a plain property name SHALL stamp nothing.

#### Scenario: A company files as its company
- **GIVEN** dossiq's case create declares `partyField: portalParty`
- **WHEN** an employee of KVK 12345678 signed in with eHerkenning files a case
- **THEN** the case's `portalParty` is "kvk:12345678"
- @e2e exclude covered by SessionPartyFieldTest::testACompanySessionFilesAsItsCompany (phpunit)

#### Scenario: A resident files as themselves
- **GIVEN** the same action
- **WHEN** a resident signed in with DigiD files a case
- **THEN** the case's `portalParty` is "subject:" followed by their subject reference
- @e2e exclude covered by SessionPartyFieldTest::testAPersonFilesAsThemselves (phpunit)

#### Scenario: The client cannot choose the party
- **GIVEN** the same action
- **WHEN** the client sends its own `portalParty` "kvk:99999999"
- **THEN** the stored value is the session's party
- @e2e exclude covered by SessionPartyFieldTest::testTheClientCannotChooseTheParty (phpunit)

### Requirement: A create action may write no receipt

A `type: create` action MAY declare `receipt: false`. A successful create of such an action SHALL
write no receipt message in the subject's inbox and no `portalSubmission` proof-log record; the
audit entry and every other follow-on SHALL stay. Any value other than the boolean `false`, and an
absent key, SHALL keep the receipt (wmebv-submission-receipts). The key is for a create that is no
submission to a government body, such as a pupil booking a mentor-talk time or handing in work: its
own record is the proof, and a formal "Bevestiging van ontvangst" would sit in the pupil's messages
where the board draws none.

#### Scenario: Fenna books her mentor-talk time
- **GIVEN** learniq's `bookConferenceSlotAsPupil` declares `receipt: false`
- **WHEN** Fenna books Dinsdag 8 december 15:30 uur from the mentor message
- **THEN** the booking is written and her Berichten shows no "Bevestiging van ontvangst"
- @e2e exclude server follow-on, covered by PHPUnit ContributionControllerTest::testCreateThatDeclaresNoReceiptWritesNone

#### Scenario: A declaration that is not the boolean false
- **WHEN** a create action declares `receipt: "false"`
- **THEN** the receipt and its proof-log record are written as for any create
- @e2e exclude covered by ContributionControllerTest::testReceiptStaysUnlessTheDeclarationIsFalse (phpunit)

### Requirement: A create sent under a mandate files for the mandate's party

A create that names a mandate on an action that declares `partyField` SHALL write the mandate's party, typed, into that field instead of the session's own party. The portal SHALL refuse it with 403 before any write unless the session holds the mandate, it is active, it reaches the entity filed for and it covers the action's case type.

#### Scenario: Yourself files as before
- **GIVEN** a resident holds a mandate
- **WHEN** they file a case with `mandate=self`, or with no mandate
- **THEN** the case's `portalParty` is their own party
- @e2e exclude covered by ContributionControllerMandateTest::testYourselfFilesAsThePerson (phpunit)

#### Scenario: An action without a party field ignores the mandate
- **GIVEN** a create action that declares no `partyField`
- **WHEN** a resident files under a mandate
- **THEN** the create is written as the resident's own
- @e2e exclude covered by MandatedFilingTest::testAnActionWithoutAPartyFieldIgnoresTheMandate (phpunit)

#### Scenario: An intermediary files a case for the company it represents
- **GIVEN** a resident holds an active mandate on behalf of KVK 12345678 without case-type limits
- **WHEN** they file a case under that mandate on an action with `partyField: portalParty`
- **THEN** the case's `portalParty` is "kvk:12345678"
- @e2e exclude covered by ContributionControllerMandateTest::testACaseFiledUnderAHeldMandateIsTheCompanys (phpunit)

#### Scenario: A mandate for objections does not file a complaint
- **GIVEN** the mandate covers case type "bezwaar" only
- **WHEN** they file a case whose action's case type is "klacht" under it
- **THEN** the create is refused with 403 and nothing is written
- @e2e exclude covered by MandatedFilingTest::testAMandateForObjectionsDoesNotFileAComplaint (phpunit)

#### Scenario: A mandate the session does not hold is refused
- **GIVEN** a mandate id the session does not hold
- **WHEN** a create names it
- **THEN** the create is refused with 403
- @e2e exclude covered by MandatedFilingTest::testAMandateTheSessionDoesNotHoldIsRefused (phpunit)

### Requirement: A record reads in the reader's language

A contributing app MAY hand, on a row, the words of its own fields in other languages in the field `portalTranslations` (`{"<language>": {"<field>": "<text>"}}`), declared among the collection's `fields` like any other field. When the portal projects a row, every field the projection keeps SHALL take its non-empty text from the translations for the reader's language (the language the contribution call speaks: the site's chosen language among the portal's locales, else the portal's first; `en_GB` also accepts `en`). A translation SHALL NOT bring back a field the projection left out, nor change `id`, `uuid` or `@self`, and `portalTranslations` itself SHALL NOT reach the page. Without a reader language, without an entry for it, or with malformed translations, the row SHALL keep its own words.

#### Scenario: An English reader reads the status in English
- **GIVEN** dossiq hands MVZ-2026-1187 with `statusPublicLabel` "In behandeling" and `portalTranslations.en.statusPublicLabel` "In progress"
- **WHEN** a resident opens the case on MijnOverheid (voorbeeld) in English
- **THEN** the record head's badge reads "In progress"
- **AND** in Dutch it reads "In behandeling", and neither page receives `portalTranslations`
- @e2e exclude covered by PortalFieldProjectorReaderLanguageTest::testAnEnglishReaderReadsTheEnglishWords (phpunit)

### Requirement: A collection may record when its owner first opened a record

A collection MAY declare `openedAtField`, the name of a date-time field the collection projects; the normaliser MUST drop the key when it names a field the collection does not project. When the subject opens one of the collection's records (the single-object read), portaliq MUST write the server's current moment into that field when the stored record holds none, through the scoped writer that re-proves the record the subject's own, and MUST NOT change a moment already stored. The value MUST NOT come from the request. A collection read through `via` MUST NOT be written. A failed write MUST NOT fail the read.

#### Scenario: The sales team sees that Ahmed opened his quote
- GIVEN pipelinq's myQuotes declares `openedAtField: openedAt` and quote OFF-2026-0141 has no `openedAt`
- WHEN Ahmed Benali opens the quote in Mijn Zuidwaard
- THEN the quote's `openedAt` holds that moment, and the lead page in Pipelinq reads "door de klant geopend op ...", as boards zuidwaard/PqLead and PtQuoteAccept
- AND a second open leaves the first moment
- @e2e exclude covered by FirstOpenMarkTest::testFirstOpenWritesTheMomentThroughTheScopedWriter and FirstOpenMarkTest::testAStoredMomentIsNeverMoved (phpunit); the lead page wording in Pipelinq is pipelinq's own

### Requirement: A contributed page may add its blocks to the details page

A contributed page MAY declare `detailsSection: true`. The page resolver MUST keep it only when it is `true` and the page is not `home`. The site MUST draw the blocks of every such page on the resident's details page ("Mijn gegevens"), after the registered details, in contribution order and without an app heading, and the page itself MUST stay reachable by its route; a page that also declares `menu: false` MUST NOT appear in the menu.

#### Scenario: Wilma's installations on Mijn gegevens
- GIVEN planninq's `clientAddress` page declares `detailsSection: true` and `menu: false` with her installations as rows and a link to "Mijn project"
- WHEN Wilma Brands opens Mijn gegevens in Mijn Zuidwaard
- THEN she reads "Je installaties" with her heat pump (In aanbouw, garantie 5 jaar) and her solar panels (In gebruik), as board zuidwaard/PtAccount's "Je adres en installaties"
- AND the menu has no item for that page

### Requirement: A details section may lead the details page

A page with `detailsSection: true` MAY declare `detailsLead: true`. The page resolver MUST keep it only when it is `true` and the page is a details section. The site MUST draw the blocks of such a page right above the details page's heading, as a small muted line (the board's eyebrow), in contribution order; the other details sections stay after the registered details.

#### Scenario: Wilma's customer line opens Mijn gegevens
- GIVEN shillinq's `customerLineOnDetails` page declares `detailsSection: true` and `detailsLead: true` with a text block "Customer since {customerSince} · customer number {customerNumber}"
- WHEN Wilma Brands opens Mijn gegevens in Mijn Zuidwaard
- THEN she reads "Klant sinds juni 2024 · klantnummer K-2024-0388" as a muted line right above the heading, as board zuidwaard/PtAccount

### Requirement: A text block may write a date as its month and year

A text block filled from the record MAY declare `months`, a list of field names. The normaliser MUST keep only names. The site MUST write a date in such a field as its month and year in the page's language ("juni 2024", "June 2024"); other dates keep their day.

#### Scenario: Customer since June 2024
- GIVEN a template "Klant sinds {customerSince}" with `months: ["customerSince"]` and a record whose `customerSince` is 2024-06-12
- WHEN the page is read in Dutch
- THEN it reads "Klant sinds juni 2024"

### Requirement: A rows block may draw a two-state status as a switch

A `display: rows` block with a `statusField` MAY declare `switchValues`: `{on, off}`, two different non-empty stored values of that field (at most 80 characters each). A row whose status holds one of them SHALL draw a switch (`role="switch"`, `aria-checked` true for `on`, named by the row's title) with the status in words beside it, instead of the status pill and the row action buttons. Activating the switch SHALL run the one row action the row offers (its `rowWhen`), so the write and its refusal stay the server's and the leaf app's; a row that offers none draws the switch disabled. A row holding any other value keeps its pill and its buttons. A malformed `switchValues`, or one on another display or without a status field, SHALL be dropped.

#### Scenario: Wilma turns on the photo of her installation with a switch
- **GIVEN** shillinq's `consentsOnDetails` rows block with `statusField: state` and `switchValues: {on: on, off: off}`, and the update row actions `consentOn` (`rowWhen` off) and `consentOff` (`rowWhen` on)
- **WHEN** Wilma opens Mijn gegevens with a signed ISDE mandate, looking along switched on and the photo switched off
- **THEN** the mandate reads its pill "Ondertekend", looking along a checked switch with "Aan", the photo an unchecked switch with "Uit", as board zuidwaard/PtAccount
- **AND** activating the photo's switch runs `consentOn`, after which it reads checked with "Aan"
- test: PHPUnit `tests/Unit/Contribution/DisplayKeysTest.php` ("switch values keep two different values"), node `tests/site-school-displays.spec.mjs` ("a consent row draws its status as a switch"); live-checked on Nextcloud 34 + PostgreSQL 16 as Wilma

### Requirement: A text block on a record page may say where the record stands today and what comes next

A text block filled from the open record MAY declare `status`, the same lookup a cards block declares
(card-status-today), and `next`: a collection of the same contribution with `startField`, `titleField`
and a `recordField` or `recordGroupsField` that narrows it to the record. The normaliser MUST keep each
only whole and well formed, and only on a template block. The site MUST write the status of today as
`{today}` and the first item of `next` that starts later today as `{nextTime}` (hours and minutes in
the page's language) and `{nextTitle}`; a sentence whose value is missing (a weekend, rows still
loading, nothing left today) MUST be left out, never guessed. The block MUST wear the status's tone.
Nothing is stored.

#### Scenario: board wilgenboom/Detail
- GIVEN Vera's page with the template "{givenName} {today}. Om {nextTime} uur heeft {givenName} {nextTitle}."
- AND no absence report covers today, and groep 7 has gym at 13:15 today
- WHEN Fatima opens Vera's page at 10:00 on a school day
- THEN it reads "Vera is vandaag op school. Om 13:15 uur heeft Vera gym." in the success tone

#### Scenario: Reported sick
- GIVEN an absence report for Vera that covers today
- WHEN Fatima opens Vera's page
- THEN the first sentence reads the status's label in its tone

#### Scenario: Half a declaration
- GIVEN a `next` on a field its collection does not project, or with no way to the record
- WHEN the contribution is normalised
- THEN `next` is dropped and the sentence that names it is left out

### Requirement: A portal may word a sentence under My details

A portal MAY declare `detailsIntro`, a sentence of at most 300 characters, and `detailsIntros`, that
sentence per language code. My details MUST show it under its heading in the page's language,
falling back to `detailsIntro`; without one it MUST show no line.

#### Scenario: board zuidwaard/PtAccount
- **GIVEN** Mijn Zuidwaard declares "Zo kennen wij je. Klopt er iets niet? Pas het hier aan, dan gebruiken we het meteen voor je afspraken, facturen en berichten."
- **WHEN** Wilma opens Mijn gegevens in Dutch
- **THEN** that sentence stands under the heading "Mijn gegevens"

### Requirement: A portal may word its own cards at the end of My details

A portal MAY declare `detailsCards`, at most 3 cards. A card has a `title`, at most 6 `rows` of a
`title`, a muted `meta` line and an optional in-site `route`, a closing `text` and one `link`
(`label`, in-site `route`) that stands inline where the text says `{link}`, after the text without
the placeholder. `translations` gives the heading, the rows by position, the text and the link's
`label` per language code; a translated row keeps the route of the row at its position. The shell
MUST leave out a card without a heading, a row without a title and a route that is not an in-site
path. My details MUST draw the cards after every other section, in the page's language falling back
to the card's own words; a row with a route MUST open that page, a row without one opens nothing.

#### Scenario: board zuidwaard/PtAccount, Je gegevens en privacy
- **GIVEN** Mijn Zuidwaard declares the card "Je gegevens en privacy" with the rows "Vraag om verwijdering" (to `/contact`) and "Wie wat ziet" (to `/privacy`) and the text "Wat we bewaren en hoelang staat in de {link}. Vragen? Mail privacy@zuidwaard.example." with the link "privacyverklaring" to `/privacy`
- **WHEN** Wilma opens Mijn gegevens in Dutch
- **THEN** the page ends with that card, its two rows each opening their page, and the closing line with "privacyverklaring" as a link
- **AND** in English she reads "Your data and privacy", "Who sees what" and "privacy statement"

### Requirement: A portal may sum up the resident's notice choices on My details

A portal MAY declare `detailsNotices`, a list of notice kinds out of `case.updated`, `message.created`
and `news`; the shell MUST keep only those kinds, each once, in the portal's order. When the list is
not empty, My details MUST read the resident's notice choices and draw one card "Messages and
notifications" with a link "Messages" to the messages page, where the choices are changed, and one
line that says per kind whether it is on: e-mail for `case.updated` and `message.created` (on while
the resident made no choice), any channel for `news` (off until the resident opts in, REQ-NAP-014),
closed by "You change this under Messages.". `news` MUST be said only when an app on the portal sends
news. A channel that sends nothing (such as SMS, Ruben's answer of 5 December 2026) is never said.
Without the list, or without the resident's choices, the page MUST show no card.

#### Scenario: board zuidwaard/PtAccount, Berichten en meldingen
- **GIVEN** Mijn Zuidwaard declares `detailsNotices: [message.created, news]` and words "News is off." as "Nieuws van Zuidwaard staat uit." and "You change this under Messages." as "Je past dit aan bij je berichten."
- **AND** Wilma has e-mail for new messages on
- **WHEN** Wilma opens Mijn gegevens in Dutch
- **THEN** she reads the card "Berichten en meldingen" with the link "Berichten" to her messages and the line "E-mail bij een nieuw bericht staat aan. Je past dit aan bij je berichten."
- **AND** once an app on Mijn Zuidwaard sends news and she has not opted in, the line also says "Nieuws van Zuidwaard staat uit."
- **AND** the board's SMS sentence is not drawn, since no SMS transport exists
- @e2e exclude covered by tests/details-notice-summary.spec.mjs 'My details draws the card with the link to the messages page, only when the portal names kinds' and 'the four catalogues word the card; Dutch as the board' and 'the sentences follow the portal order; news only when sent; nothing without choices' (node)

### Requirement: A portal may draw a collection table as a list

A `blockLayout` entry for a `collection` block MAY give `display: list` with `rows`: a `titleTemplate`
and a `subtitleTemplate` with `{field}` places, `subtitleTemplates` per stored status, an
`amountField`, a `statusField` and `statusTones` per stored status (neutral, success, warning, error),
and per language code under `translations` the three sentences. The shell MUST keep only well-formed
field names, sentences of at most 200 characters, at most 20 statuses and known tones; `rows` on any
other block type is left out. The site MUST then draw the block's rows as a list: per row the title
(else the first column's text), the line under it, and on the right the amount as currency over a
pill with the status in the collection's words and its tone. A row MUST open its record as the
table's does and the open row MUST be marked; the collection's lead and sums stay; row actions stay on
the record's card. Without `display: list` the block stays a table, which MAY still draw a line under
its first cell from the same `rows` (next requirement).

#### Scenario: board zuidwaard/PtInvoices, Al je facturen
- **GIVEN** Mijn Zuidwaard lays out shillinq's `salesInvoices` collection block as `display: list`, `place: aside`, labelled "Al je facturen", with `titleTemplate` `{invoiceLines.0.itemName}`, `subtitleTemplate` "factuur {invoiceNumber} · {invoiceDate} · betalen voor {dueDate}" and for a paid invoice "factuur {invoiceNumber} · {invoiceDate}", `amountField` `grossAmount` and `statusField` `lifecycleState`
- **WHEN** Wilma opens Facturen
- **THEN** the side column lists each invoice by what it is for with its number and dates under it, and its amount over its status pill ("Open", "Betaald")
- **AND** "Betaald tot nu toe" still closes the list, and picking an invoice opens it in the main column

### Requirement: A collection table may draw a line under its first cell

A `blockLayout` entry for a `collection` block drawn as a table (no `display: list` or `tiles`) MAY
give `rows` with a `subtitleTemplate`, `subtitleTemplates` per stored status and their
`translations`, kept by the shell as for a list. The site MUST then draw, under the text of each row's
first cell, that row's line in the page language, filled as a list's line is: a `{field}` reads in the
collection's words or as a date, and a ` · ` part whose field has no value is left out. The other
cells, the columns and the row's button MUST stay as they are; without a sentence no line is drawn.

#### Scenario: board conduction/PtTickets, reference and app under the title
- **GIVEN** Mijn Conduction lays out pipelinq's `clientRequests` table on the tickets page with `rows.subtitleTemplate` "{reference} · {category}"
- **WHEN** Fatima opens Tickets
- **THEN** under "Woo-publicatie blijft hangen op indexeren" stands "T-2026-0871 · OpenCatalogi", in the first cell only
- **AND** a ticket without a reference shows only its app there
- @e2e exclude covered by tests/collection-list.spec.mjs 'a table takes only its line from the rows; a list or tiles draw their own' (node)

### Requirement: A collection table may offer choice filters

A `blockLayout` entry for a `collection` block MAY give `filters`: at most five `{field, label,
labels?}`, `labels` per language code. The shell MUST keep only well-formed field names with a label,
each field once, and leave `filters` out on any other block type. The site MUST draw, over the table
and beside its search field, one select per filter: its first choice reads the filter's label in the
page language and keeps every row; the other choices are the values the block's rows hold in that
field, each once, in the collection's words, in text order. Choosing a value MUST narrow the table to
the rows holding it, together with the chosen tab, the search and the other filters; the tabs keep
counting every row. A filter names no values itself, so a portal never offers a value the app does
not hold.

#### Scenario: board conduction/PtTickets, Alle apps and Prioriteit
- **GIVEN** Mijn Conduction lays out pipelinq's `clientRequests` table with `filters` `category` "Alle apps" and `priority` "Prioriteit"
- **WHEN** Fatima opens Tickets and chooses "OpenCatalogi" under "Alle apps"
- **THEN** the table shows only her OpenCatalogi tickets, and "Prioriteit" still offers every priority her tickets hold
- **AND** choosing "Alle apps" again shows every ticket of the chosen tab
- @e2e exclude covered by tests/table-filters.spec.mjs 'a chosen value narrows the rows; every filter counts, an empty choice keeps all' (node)

### Requirement: A collection table may offer an export of its rows

A `blockLayout` entry for a `collection` block MAY give `export: {label, labels?}`, `labels` per language
code. The shell MUST keep it only with a label, and leave it out on any other block type. The site MUST
draw a button with the label in the page language over the table, beside its search field and filters.
Pressing it MUST download a CSV file named after the table, holding every row the chosen tab, the search
and the filters keep (not only the first rows the table shows), in the table's order, with a header line
of the table's column labels and each cell in the words the table writes it. The file starts with a byte
order mark so a spreadsheet reads accents as written. The export reads only the rows the page already
holds, so it never shows a field the collection does not project. A page head MAY name the action
`export` among its `actions` (pageHeads): its button MUST download the page's first exporting table
the same way, and that table MUST then draw no export button of its own, so the page offers it once.

#### Scenario: board conduction/PtTickets, Exporteren beside the title
- **GIVEN** Mijn Conduction's pageHeads for `pipelinq:organisationRequests` carry `{action: export, label: Exporteren}` before "Nieuw ticket"
- **WHEN** Fatima opens Tickets
- **THEN** "Exporteren" stands beside "Nieuw ticket" over the title and not over the table
- **AND** pressing it downloads "Je tickets.csv" as the table's own button would

#### Scenario: board conduction/PtTickets, Exporteren
- **GIVEN** Mijn Conduction lays out pipelinq's `clientRequests` table with `export` "Exporteren"
- **AND** Fatima chose the tab "Open" and "OpenCatalogi" under "Alle apps"
- **WHEN** she presses "Exporteren"
- **THEN** she downloads "Je tickets.csv" with a line per open OpenCatalogi ticket under the labels of the table's columns
- **AND** a priority reads in the words the table shows, not its stored value
- @e2e exclude covered by tests/block-layout.spec.mjs 'a table exports as CSV with its labels, its words and quoted fields' (node)

### Requirement: A page head button may carry an icon

A button of `pageHeads` `actions` MAY name an `icon`, a Material Design Icons name (a capital, then
letters and digits, at most 64). The shell MUST keep only such a name and drop any other value. The
site MUST draw the icon the portal knows by that name before the button's words, decorative (hidden
from assistive technology, the words carry the meaning), in the button's own ink, and draw nothing
for a name it does not know.

#### Scenario: board conduction/PtTickets, the arrow and the plus
- **GIVEN** Mijn Conduction's Tickets head carries Exporteren with `icon: Upload` and Nieuw ticket with `icon: Plus`
- **WHEN** Fatima opens Tickets
- **THEN** Exporteren shows the arrow and Nieuw ticket the plus before their words
- **AND** a screen reader announces only "Exporteren" and "Nieuw ticket"

### Requirement: A detail field may read as an account number and name other fields of its record

A `fieldConfigs` entry MAY carry `format: iban`; the normaliser MUST keep it, and the site MUST write
the value in groups of four characters, upper case, as a bank writes an account number. A `template`
MAY name other fields of the same record as `{field}` beside `{value}`; the detail card MUST fill
each from the record, and when one of them has no value it MUST show the formatted value alone,
without the template's words.

#### Scenario: board zuidwaard/PtAccount, the refund account
- **GIVEN** shillinq's `myBilling` declares `fieldConfigs.iban: {label: "Rekening voor terugbetalingen", format: "iban", template: "{value} · {ibanHolder}"}`
- **AND** Wilma's debtor holds `iban: NL98BANK0000123456` and `ibanHolder: W. Brands`
- **WHEN** Wilma opens Mijn gegevens
- **THEN** she reads "Rekening voor terugbetalingen: NL98 BANK 0000 1234 56 · W. Brands"

#### Scenario: no name on the account
- **GIVEN** the same declaration and a debtor without `ibanHolder`
- **WHEN** the card is drawn
- **THEN** it reads "NL98 BANK 0000 1234 56"

### Requirement: A resident downloads everything the portal shows them as one zip, by a link in their e-mail

The portal SHALL offer a signed-in resident one export of every collection in their own aggregate,
except collections the app declares `anonymous`, each read through the same passes as the screen
that lists it, so the file holds nothing the screens do not. The export MUST be a zip with one JSON
file per collection and an `index.json` naming each file's app, collection, title and row count. It
MUST be stored under a random token for at most 7 days and mailed as a link to the site carrying
`#download=<token>` to the account's e-mail address; the request answers without the token. A
second request by the same resident within an hour MUST be refused with 429. The download MUST
answer the zip once, and only to a session of the resident who asked; an unknown, expired, used or
foreign token MUST be one 404.

A `detailsCards` row MAY carry `action: "exportAll"`; such a row asks for the export and then says
the link is on its way, and while one is shown My details SHALL offer "Alles downloaden" beside its
heading that does the same. The site MUST keep `#download=<token>` through a sign-in, open My
details and save the zip.

#### Scenario: board zuidwaard/PtAccount, Download alles wat we over je hebben
- **GIVEN** Mijn Zuidwaard declares the row "Download alles wat we over je hebben" with `action: "exportAll"`
- **WHEN** Wilma presses it, or "Alles downloaden"
- **THEN** the row says the link is on its way and she gets a mail with a link to Mijn Zuidwaard
- **AND** opening that link signed in saves one zip with a JSON file for each of her collections and `index.json`

#### Scenario: the link works once and only for her
- **GIVEN** Wilma's export link
- **WHEN** she opens it a second time, or another resident opens it
- **THEN** nothing is downloaded and the page says the link no longer works

### Requirement: A tile may say what it does under its label
A `cta` block MAY carry `text`. A tile under a heading with `text` MUST show its label over that line; a tile without it MUST look as before.

#### Scenario: A tile with a line
- GIVEN a `cta` block with label "Uittreksel bestellen" and text "Een digitaal gewaarmerkt uittreksel van je eigen onderneming."
- WHEN the overview renders the tiles under "Wat wil je regelen"
- THEN the tile shows the label and under it the line

#### Scenario: A tile without a line
- GIVEN a `cta` block without `text`
- THEN the tile shows only its label, as before

### Requirement: A portal may close the overview with a facts check and a side column
The portal SHALL accept `factsCheck` (a heading, an intro, a link and rows of a label, an account
claim and an optional change link), `organisationCard.placement: aside`, and `overviewAside` (at most
four blocks of a heading, a text, an optional in-site link and an optional `tint` tone). The overview
SHALL draw the facts check as the main card and the aside company card and the blocks in a side
column beside it. A link whose route does not start with a single slash SHALL be dropped. A portal
that sets none of these keys SHALL render its overview as before.

#### Scenario: Mijn KVK asks Fenna to check her registration
- GIVEN mijn-kvk with `factsCheck` "Klopt je inschrijving nog?" and the claim `address` filled
- WHEN Fenna opens `/mijn` signed in
- THEN the card lists "Vestiging" with her address and a link "Wijzigen" to `/verhuizing-doorgeven`
- AND a row whose claim has no value is not shown

#### Scenario: the company card stands in the side column
- GIVEN mijn-kvk's `organisationCard` with `placement: aside` and link "Bekijken"
- WHEN Fenna opens `/mijn`
- THEN "Je organisatie" stands right of the facts check, facts stacked label over value
- AND under it "Zo herken je KVK" on the tinted surface and "Hulp nodig?" as a plain card with its link

#### Scenario: A portal without the overview close keys is unchanged
- GIVEN a portal with an `organisationCard` without `placement` and no `factsCheck` or `overviewAside`
- WHEN a resident opens `/mijn`
- THEN the company card shows under the overview as a list, as before

### Requirement: A side-column note may carry an icon before its title
A block in a portal's `overviewAside` MAY declare `icon`, a Material Design Icons name. When the site knows the name it draws the icon before the block's title, decorative and in the title's colour; otherwise the title stands alone. A block without `icon` is unchanged.

#### Scenario: Fenna's safety note
- GIVEN mijn-kvk's block "Zo herken je KVK" with `icon` "ShieldCheck" and the link "Hoe je oplichting herkent"
- WHEN Fenna opens /mijn
- THEN a 22px shield sits 10px before the title "Zo herken je KVK"
- AND the link "Hoe je oplichting herkent" follows the text

#### Scenario: A name that is not an icon name
- GIVEN a block whose `icon` is markup or a list
- WHEN the portal is projected
- THEN the block keeps no `icon` and its title draws without one

### Requirement: A cases block may draw its cases as tiles
A cases block MAY declare `display: "tile"`. Each case then draws as a square card: the tag and the case number on top, the title as the card's one link, the case type, the step position with the status beside it unless the tag reads it, one segment per step and a note. Tiles stand in columns of at least 300px that keep their width when there are fewer cases than columns.

#### Scenario: Fenna's branch office case
- GIVEN mijn-kvk's block "Waar staan je zaken" with `display` "tile"
- AND Fenna's case HR-2026-0431 at step 2 of 4, waiting for her
- WHEN Fenna opens /mijn
- THEN a card shows "Wacht op jou" left and "HR-2026-0431" right above "Nevenvestiging Marktplein 4, Amersfoort"
- AND under "Stap 2 van 4" four segments: one done, one in the turn colour, two to do

#### Scenario: A closed case
- GIVEN a closed case with five steps
- WHEN it draws as a tile
- THEN all five segments are done and the note says how it ended

#### Scenario: An unknown display
- GIVEN a cases block with `display` "cards"
- WHEN the portal is projected
- THEN the block keeps no display and draws the folder card

### Requirement: The organisation button's label may take the set's colour
The greeting's organisation button MUST read `--nldesign-website-account-greeting-organisation-color` for its label, falling back to the inherited colour.

#### Scenario: The kvk set
- GIVEN the kvk set with the colour #343434
- WHEN Fenna opens /mijn
- THEN "Organisatie: Bakkerij De Gouden Korst, eigenaar" is #343434

#### Scenario: A set without the token
- GIVEN the zuiddrecht set
- WHEN a resident opens their own area
- THEN the button's label keeps the inherited colour

### Requirement: A portal may word the greeting without a comma and the date in lower case
A portal MAY set `greetingComma` false and `greetingDateCapitalised` false. Unset, the greeting reads "Goedemorgen, Fenna" under "Donderdag 3 december 2026", as before.

#### Scenario: Mijn KVK greets without a comma
- GIVEN portal mijn-kvk with `greetingComma` false and `greetingDateCapitalised` false
- WHEN Fenna opens /mijn on Thursday 3 December 2026 at 09:00
- THEN the heading reads "Goedemorgen Fenna"
- AND the date over it reads "donderdag 3 december 2026"

#### Scenario: A portal without the greeting wording keys is unchanged
- GIVEN a portal without either key
- WHEN its resident opens /mijn in the morning
- THEN the heading reads "Goedemorgen, <first name>" and the date starts with a capital

### Requirement: A portal may set values in the greeting line in bold
A portal MAY list placeholder names in `greetingLineStrong`. The greeting line then sets the values of those placeholders in bold. Without the key the line is plain, as before.

#### Scenario: Mijn KVK sets the company name in bold
- GIVEN portal mijn-kvk with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}." and `greetingLineStrong` ["organisationName"]
- WHEN Fenna of Bakkerij De Gouden Korst opens /mijn
- THEN the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736."
- AND only "Bakkerij De Gouden Korst" is bold

#### Scenario: A portal without the key keeps a plain line
- GIVEN a portal with a greeting line and no `greetingLineStrong`
- WHEN its resident opens /mijn
- THEN the line has no bold part

### Requirement: A portal may name the organisation under the greeting
A portal MAY set `greetingOrganisation` with a label, optional labels per language and an in-site route. The overview then shows a button under the greeting line with that label, filled from the session like the line, which opens the route. A label with a missing value, or a route outside the site, shows no button.

#### Scenario: Mijn KVK names Fenna's company
- GIVEN portal mijn-kvk with `greetingOrganisation` label "Organisatie: {organisationName}, eigenaar" and route "/mijn/details"
- WHEN Fenna opens /mijn
- THEN a button "Organisatie: Bakkerij De Gouden Korst, eigenaar" stands under the line
- AND choosing it opens /mijn/details

#### Scenario: Without the key nothing is added
- GIVEN a portal without `greetingOrganisation`
- WHEN its resident opens /mijn
- THEN the greeting shows no organisation button

### Requirement: A portal may add a counted sentence to the greeting line
A portal MAY set `greetingCounts`: at most one clause per count, each `{count, one, other, labels}`. `count` is `closedToday` (the overview's cases closed today, by their end date), `yourTurn` (the open cases whose turn value is one of the overview's cases block `yourTurn`) or `unread` (the signed-in person's unread messages, the count the inbox menu item shows). `one` is the wording for one, `other` for more, with `{count}` for the number; `labels` gives both per language code. The site counts over the rows of the page's first cases block, leaves out a clause whose count is zero, joins the rest as the page language joins a list, starts with a capital and ends with a full stop, and sets the sentence after the greeting line in the same paragraph. Without the key, or with every count zero, the line stays as it was.

#### Scenario: Mijn KVK counts Fenna's cases
- GIVEN portal mijn-kvk with `greetingCounts` closedToday "je inschrijving is vandaag afgerond" and yourTurn "één zaak wacht op jou"
- AND Fenna's registration case closed today and her branch case waits on her
- WHEN Fenna opens /mijn
- THEN the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736. Je inschrijving is vandaag afgerond en één zaak wacht op jou."

#### Scenario: Nothing to count adds nothing
- GIVEN portal mijn-kvk with `greetingCounts`
- AND no case of the resident closed today or waits on them
- WHEN the resident opens /mijn
- THEN the line ends after the KVK number

#### Scenario: MijnOverheid (voorbeeld) counts Esther's new messages and the case that waits on her
- GIVEN portal mijnoverheid-voorbeeld with `greetingCounts` unread "u heeft {count} nieuwe berichten" and yourTurn "{count} zaak die op u wacht"
- AND Esther has 2 unread messages and her subsidy case waits on her
- WHEN Esther opens /mijn
- THEN the greeting reads "U heeft 2 nieuwe berichten en 1 zaak die op u wacht." (board rijkshuisstijl/PtOverview), in English "You have 2 new messages and 1 case waiting for you."
- AND with no unread message that clause is left out

### Requirement: The greeting buttons stay beside a capped greeting text
When a theme caps the greeting's text column (`--nldesign-website-account-greeting-text-max-width`) and the cap plus the greeting buttons is wider than the overview, the text column MUST give way so the buttons stay beside it, bottom-aligned with the organisation button. From 20rem down the buttons wrap under the text, and on a narrow screen the buttons wrap among themselves rather than widen the page.

#### Scenario: Mijn KVK keeps its two buttons beside the counted line
- GIVEN portal mijn-kvk with the kvk token set (text column capped at 800) at 1440 wide
- AND the greeting line with its counted sentence, which wraps to two lines
- WHEN Fenna opens /mijn
- THEN the organisation button stands at y 352 and both greeting buttons beside the text at y 340, 48 high (board kvk/PtHome)

#### Scenario: A phone does not scroll sideways
- GIVEN the same overview 390 wide
- WHEN Fenna opens /mijn
- THEN the greeting buttons stand under the text, one under the other, and the page is no wider than the screen

### Requirement: A portal may draw a detail block as pairs with a heading link
A portal's `blockLayout` entry for a `detail` block MAY set `display: 'pairs'` and MAY carry `link` (`{label, labels,
route}`). With `pairs` the site SHALL draw the block's facts as label-over-value pairs in two columns, without a rule
over the list and with a light rule under each fact (board kvk/PtStatus: 16 under the heading, rows 12 apart, 10 above
each 1px rule, a 13 label over a 15 value of weight 500). The site SHALL draw the link at the end of the block's heading and open its in-site route. A link whose
route is not an in-site path SHALL be left out, and `link` on another block type SHALL be dropped. A detail block
without these keys SHALL draw as before.

#### Scenario: Fenna reads what KVK recorded as two columns
- GIVEN mijn-kvk's layout entry for dossiq `mijnZaken` detail with `display: 'pairs'` and link "Al je gegevens"
  (/mijn/details)
- WHEN Fenna opens HR-2026-0412
- THEN "Wat KVK heeft vastgelegd" shows its facts two to a row, each label over its value, with no rule under the
  heading and a light rule under each fact
- AND "Al je gegevens" stands at the right of the heading and opens /mijn/details

#### Scenario: A detail heading link out of the site is not drawn
- GIVEN a detail entry with link route "//example.com"
- WHEN the layout is normalised
- THEN the block has no link
- @e2e exclude covered by tests/Unit/Service/Cms/PortalBlockLayoutTest.php::testADetailEntryMayDrawPairsWithAHeadingLink (phpunit)

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose layout sets neither key
- WHEN a resident opens a case
- THEN the facts draw as ruled rows, as before

### Requirement: A task row's text field may name a key inside a list of rows
A tasks block with `display: rows` MAY list a dotted path in `textFields` (`missingItems.item`). The row's text then joins the named key of each row in that list. The projection keeps the path when the collection projects its first field. A plain field that holds rows yields no text.

#### Scenario: Fenna's lease request
- GIVEN mijn-kvk's tasks block with `textFields` ["missingItems.item"]
- AND a request whose `missingItems` is [{"item": "Voor je nevenvestiging hebben we een bewijs van het adres nodig.", "received": false}]
- WHEN Fenna opens /mijn
- THEN the row "Stuur het huurcontract van Marktplein 4 mee" shows "Voor je nevenvestiging hebben we een bewijs van het adres nodig." under its title

#### Scenario: A path into a field the collection does not project
- GIVEN `textFields` ["secret.item"] and a collection that does not project `secret`
- WHEN the portal is projected
- THEN the block keeps no such text field
- @e2e exclude covered by SchoolBlockKeysDirectTest::testTheRowsDisplayKeepsItsDatedRowKeys (phpunit)

### Requirement: Task rows and own-area buttons may take their measures from the theme
The task rows' panel, row, text, date and badge measures, and a task row button's height, MUST read the `--nldesign-website-account-task-*` tokens, each falling back to today's value. An own-area button MUST take a plain face (edge width, weight, no underline) only when the theme sets `--nldesign-website-account-button-plain: on`.

#### Scenario: The kvk set gives task rows and buttons the board measures
- GIVEN the kvk token set with the board's values
- WHEN Fenna opens /mijn
- THEN the badge "Wacht op jou" is 24px high, weight 500, #8a4b00 on #fff3e0
- AND "Document toevoegen" is 44px high with a 2px edge and no underline

#### Scenario: A theme without the tokens
- GIVEN the zuiddrecht set
- WHEN a resident opens their own area
- THEN the task rows and buttons render as before

### Requirement: A tasks block may show its tasks as dated rows
A `tasks` block MAY declare `display: rows`. Each task then reads as a row in one panel: a date tile with its due day, the title with an optional badge, the text of its `textFields`, a meta line of its `subtitleFields` (each optionally worded by `subtitleFormats`) and, with `dueInLine`, the due day; and its button. The first row's button is the primary one. Without `display: rows` the block is unchanged.

#### Scenario: Fenna's request for the lease
- GIVEN mijn-kvk's tasks block with `display: rows`, `badgeSoon` "Wacht op jou" and `subtitleFormats` `{caseIdentifier: "Zaak {value}"}`
- AND an open request "Stuur het huurcontract van Marktplein 4 mee" on HR-2026-0431 (Nevenvestiging), due 10 December, today 6 December
- WHEN Fenna opens /mijn
- THEN the row shows the tile "10" over "dec", the badge "Wacht op jou" and the meta line "Zaak HR-2026-0431 · Nevenvestiging · uiterlijk 10 december"
- AND its button "Document toevoegen" is the primary button

#### Scenario: A task without a due day
- GIVEN the same block with `badgeLater` "Geen haast"
- WHEN a task has no due day
- THEN its tile shows "–" over "Geen datum" with a dashed border and the badge reads "Geen haast"

#### Scenario: Keys that do not fit are dropped
- GIVEN a block with `soonDays` 400, a `subtitleFormats` entry without `{value}` and a `textFields` entry the collection does not project
- WHEN the block is normalised
- THEN none of those keys is kept and the block still draws as dated rows

### Requirement: The organisation card's note may name the company's facts

The overview's organisation card SHALL fill `{fact}` and `{fact|date}` placeholders in its note from the company's facts in the session. A note whose every placeholder has no value MUST be left out; a note without placeholders MUST read as written.

#### Scenario: Fenna's registration date
- **WHEN** Fenna's account carries the fact registeredOn 2026-12-03 and the kvk site's note reads "Ingeschreven op {registeredOn|date}"
- **THEN** the card closes with "Ingeschreven op 3 december 2026"

#### Scenario: No such fact
- **WHEN** the account carries no registeredOn
- **THEN** the card shows no note

### Requirement: A dated rows block may show some tasks without a date
A `tasks` block with `display: rows` MAY declare `undatedWhen` with a projected `field` and a list `in` of values. A task whose `field` value is in that list SHALL show as a task without a due day, even when the row has one. A block without `undatedWhen` is unchanged.

#### Scenario: Fenna's post preference has no date
- GIVEN mijn-kvk's tasks block with `undatedWhen` `{field: "kind", in: ["verduidelijking"]}` and `badgeLater` "Geen haast"
- AND an open request "Kies hoe je post van KVK wilt ontvangen" of kind "verduidelijking" with a term 30 days out
- WHEN Fenna opens /mijn
- THEN its tile shows "–" over "Geen datum", the badge reads "Geen haast" and the meta line names no due day
- AND the request of kind "aanvulling" keeps its date

#### Scenario: An unusable undatedWhen is dropped
- GIVEN `undatedWhen` naming a field the collection does not project, or an empty `in`
- WHEN the block is normalised
- THEN the key is not kept and every task keeps its date
- @e2e exclude covered by SchoolBlockKeysDirectTest::testUndatedWhenNeedsAProjectedFieldAndValues (phpunit)

### Requirement: A set may draw a record page's head and blocks as cards
A set that defines `--nldesign-website-record-cards: on` SHALL see, on a record page whose record is its heading,
the record head and every non-empty block of the page's parts as cards drawn with the account panel tokens, with
the head's titles above its buttons. A set without the token SHALL see its record pages unchanged.

#### Scenario: Fenna's case page is cards
- GIVEN the kvk set with `--nldesign-website-record-cards: on` and mijn-kvk's blockLayout and blockNotes
- WHEN Fenna opens her case from Mijn zaken
- THEN the head (badge, "Zaaknummer ...", title, intro, "Vraag stellen") is one white card
- AND "Zo is het gegaan", "Dit kun je nu doen", "Wat KVK heeft vastgelegd" and "Documenten" are cards in the main
  column, "Termijn" and "Behandeld door" cards in the aside

#### Scenario: Zuiddrecht's case page is unchanged
- GIVEN the zuiddrecht set, which does not define the token, and zuiddrecht.json without blockLayout
- WHEN a resident opens a case
- THEN the case page draws exactly as before

### Requirement: Mijn KVK words its case page with je
mijn-kvk's `texts` SHALL word the case page's "u" strings with "je" ("Je zaak", "Waar staat je aanvraag?",
"We hebben nog stukken van je nodig."), and its blockLayout SHALL hide the empty outcome panel, the history and the
case screen on the case page. Other portals SHALL keep the "u" wording.

#### Scenario: The je form reaches the case page
- GIVEN mijn-kvk's texts
- WHEN Fenna opens a case that waits for documents
- THEN no heading or notice on the page reads "uw" or "u"

### Requirement: A head button may be outlined and a documents block may leave out its add button
A recordHeads button with `secondary: true` SHALL draw outlined even when it is the first; the first button without
it SHALL be the primary one. A blockLayout entry for a `documents` block with `upload: false` SHALL leave out the
block's add button. Without these keys every head and documents block SHALL be unchanged.

#### Scenario: Mijn KVK's case head and documents
- GIVEN mijn-kvk's "Vraag stellen" with `secondary: true` and its documents entry with `upload: false`
- WHEN Fenna opens her case
- THEN "Vraag stellen" is outlined and "Documenten" lists the documents without "Document toevoegen"

### Requirement: A record head may carry a trail and links under the record
A portal's record head MAY declare `trail` (in-site links) with `trailCurrent` (a template filled from the open
record) and `foot` (in-site links). The site SHALL draw the trail as a breadcrumb above the head, ending in the
record's own crumb, and the foot's links outlined under the record's blocks. A link whose route is not an in-site
path SHALL be left out. A head without these keys SHALL draw as before.

#### Scenario: Fenna's case has a trail and a way back
- GIVEN mijn-kvk's head for dossiq `mijnZaken` with trail "Mijn KVK" (/mijn), "Mijn zaken" (/mijn/cases),
  `trailCurrent` "{identifier}" and foot "Terug naar het overzicht" (/mijn)
- WHEN Fenna opens HR-2026-0412
- THEN the page starts "Mijn KVK > Mijn zaken > HR-2026-0412", the last crumb not a link
- AND it ends with "Terug naar het overzicht", which opens /mijn
- AND the head shows no "Terug naar Mijn zaken" of its own: the foot is the way back

#### Scenario: A link out of the site is not drawn
- GIVEN a trail link with route "https://example.com" or "//example.com"
- WHEN the head is normalised
- THEN that link is left out

### Requirement: A portal may draw only the steps a case reached, with a count
A portal's `blockLayout` entry for a `steps` block MAY set `reached: true` and MAY carry `count` (with `counts` per
language). With `reached` the site SHALL draw only the steps whose state is done or current. With `count` the site
SHALL draw the template at the end of the block's heading row, with `{done}` replaced by the number of steps done and
`{total}` by the number of steps drawn, at 14px and weight 300 in the muted text colour. On another block type both keys SHALL be dropped. A steps block without these
keys SHALL draw every step, as before.

#### Scenario: Fenna sees only the steps her registration went through
- GIVEN mijn-kvk's layout entry for dossiq `mijnZaken` steps with `reached: true` and count
  "{done} van {total} stappen klaar"
- AND HR-2026-0412 has three steps done, one current and five not reached
- WHEN Fenna opens HR-2026-0412
- THEN "Zo is het gegaan" lists the four reached steps only
- AND "3 van 4 stappen klaar" stands at the right of the heading, 14px light and muted

#### Scenario: Another portal draws every step
- GIVEN zuiddrecht's portal, whose layout sets neither key
- WHEN a resident opens a case
- THEN every step of the case type is drawn, without a count line

@e2e exclude covered by tests/other-portal-layout-defaults.spec.mjs 'Mijn Zuidwaard draws every step, without a count line' (node)

### Requirement: A record card's head takes the set's head type
On a record page drawn as cards (`--nldesign-website-record-cards: on`), the head's status badge, title line height,
intro type and titles width SHALL follow the `--nldesign-website-record-head-*` tokens, whose defaults are 13px/500
on 16px with 4px 10px padding, 1.2, 17px/300 at 1.5 and 720px. A set without record cards SHALL see its record head
unchanged.

#### Scenario: Fenna's case head
- GIVEN the kvk set with `--nldesign-website-record-cards: on`
- WHEN Fenna opens her case
- THEN the badge row is 24px tall, the title starts 63px below the card's top and the intro reads 17px light

#### Scenario: Zuiddrecht's record head is unchanged
- GIVEN the zuiddrecht set, which does not define `--nldesign-website-record-cards`
- WHEN a resident opens a case
- THEN the badge, title and intro draw exactly as before

### Requirement: The steps in a record card take the set's step type
On a record page drawn as cards (`--nldesign-website-record-cards: on`), a step's title SHALL follow
`--nldesign-website-record-step-heading-font-size` and `-font-weight` (16px, 500) in every state, the title and its
date SHALL start `--nldesign-website-record-step-gap` (16px) right of the marker, and the line between markers SHALL
be `--nldesign-website-record-step-line-width` (2px) wide in the set's denhaag connector colours. The date SHALL
stand 32px below the marker's top, 15px at `--nldesign-website-record-step-date-font-weight` (300) and
`-date-line-height` (1.5), in the text colour. A set without record cards SHALL see its steps unchanged.

#### Scenario: Fenna's case steps
- GIVEN the kvk set with `--nldesign-website-record-cards: on`
- WHEN Fenna opens her case
- THEN every step title reads 16px at weight 500, its date starts on the title's left edge 32px under the marker's top at 15px light in the text colour, and the line under a done step is 2px green

#### Scenario: Zuiddrecht's steps are unchanged
- GIVEN the zuiddrecht set, which does not define `--nldesign-website-record-cards`
- WHEN a resident opens a case
- THEN the steps draw exactly as before

### Requirement: A record card's head buttons take the set's head button height
On a record page drawn as cards, a button in the head SHALL be at least `--nldesign-website-record-head-button-min-height`
(44px) tall instead of the account button height. A set without record cards SHALL see its head buttons unchanged.

#### Scenario: Fenna's case head button
- GIVEN the kvk set with record cards and a 48px account button height
- WHEN Fenna opens her case
- THEN 'Vraag stellen' in the head is 44px tall, and the buttons on her overview stay 48px

### Requirement: A record page's columns keep the card gap
On a record page drawn as cards with an aside, the main and aside columns SHALL stand
`--nldesign-website-record-card-gap` (20px) apart, also under a designed header.

#### Scenario: Fenna's case columns
- GIVEN the kvk set with record cards at 1440
- WHEN Fenna opens her case
- THEN the main column is 762.7px and the aside 381.3px wide, 20px apart

### Requirement: The Mijn KVK case lead says what the status means
The mijn-kvk portal's head over an open case SHALL end its intro with the case's public status description when
the case carries one, and SHALL read as before when it carries none.

#### Scenario: A registration under assessment
- **GIVEN** case HR-2026-0412 in status Beoordeling, whose public description is "Je opgave is gecontroleerd. We nemen nu een besluit."
- **WHEN** Fenna opens the case in Mijn KVK
- **THEN** the lead reads "Ontvangen op ... Je hoort uiterlijk ... van ons. Je opgave is gecontroleerd. We nemen nu een besluit."

#### Scenario: A status without a public description
- **GIVEN** a case whose status has no public description
- **WHEN** the applicant opens it
- **THEN** the lead reads "Ontvangen op ... Je hoort uiterlijk ... van ons." as before

### Requirement: A record trail's offset moves the page
When a set opts in to record-cards and sets a record trail offset, the portal SHALL move the record page by that
offset, so the head card stands one row gap under the trail's foot whatever the page's layout (with or without an
aside).

#### Scenario: The Mijn KVK case page
- **GIVEN** the kvk set (record-cards on, trail offset -24px)
- **WHEN** Fenna opens HR-2026-0412
- **THEN** the trail stands 24px under the header and is 20px tall
- **AND** the head card stands 24px under the trail

#### Scenario: A set without record-cards
- **GIVEN** a set that does not opt in to record-cards
- **WHEN** a record page opens
- **THEN** its trail and head stand where they stood before

### Requirement: A portal may draw a tasks block as a checklist
A portal's `blockLayout` entry for a `tasks` block MAY set `display: 'checklist'` and MAY carry `doneWhen` with a
`field` and a list `in` of 1 to 20 values. With the checklist display the site SHALL draw each task with a square box
before it, its line under its title and its link at the end of that line. A row whose `doneWhen.field` holds one of
`doneWhen.in` SHALL be drawn ticked, struck through and announced as done. On another block type both keys SHALL be
dropped. A tasks block without these keys SHALL draw its action rows, as before.

#### Scenario: Fenna sees what she can do now as a checklist
- GIVEN mijn-kvk's layout entry for dossiq `vragenAanU` tasks with `display: 'checklist'`
- WHEN Fenna opens HR-2026-0412 and it has open requests
- THEN "Dit kun je nu doen" lists each request with an empty square box before it

#### Scenario: A done row is ticked
- GIVEN a checklist block with `doneWhen: {field: 'state', in: ['answered']}`
- AND a row whose state is answered
- THEN that row's box is ticked and its title is struck through

#### Scenario: Another portal draws its task action rows
- GIVEN zuiddrecht's portal, whose layout sets neither key
- WHEN a resident opens a case
- THEN the tasks block draws its action rows, as before

### Requirement: A side-column note may show a person
A portal's `blockNotes` entry MAY set `display: 'person'`. Filled from the open record, its first line with ` | `
SHALL draw as a person: a square tile with the initials of the words before ` | ` (the first letter of the first and
of the last word), that name, and the words after ` | ` under it, left out when their value is empty. The other lines
SHALL draw as the note's sentence. A person note whose name is empty SHALL NOT be drawn. A note MAY carry an `action`;
without an in-site route its label SHALL draw as an outlined button that opens the call to action of the page with
that action, as the record head button for that action does, and SHALL draw no button when no head button on the page
opens that action. A note without these keys SHALL draw as before. In the side column the sentence beside
a person or a term bar SHALL draw as a muted note (`--nldesign-website-note-sentence-*`, board kvk/PtStatus 14/300).

#### Scenario: Fenna sees who handles her registration
- GIVEN mijn-kvk's "Behandeld door" note with `display: 'person'` and `action: 'replyToMessage'`
- AND HR-2026-0412 carries `assigneePublicName` "Sanne Verhoeven"
- WHEN Fenna opens the case
- THEN the side column shows a tile "SV", "Sanne Verhoeven", the sentence and a "Vraag stellen" button
- AND the button opens the question form the head's "Vraag stellen" opens

#### Scenario: A case whose team does not publish the handler
- GIVEN a case without `assigneePublicName`
- THEN the person note is not drawn

#### Scenario: Another portal draws its notes without a person
- GIVEN zuiddrecht's portal, whose notes set neither key
- WHEN a resident opens a case
- THEN its notes draw as before

### Requirement: A note figure may draw as a line with a bar of the term
A portal's `blockNotes` entry filled from the record MAY set `figureDisplay: 'bar'`. The site SHALL then draw the
figure as a line with the figure note at its end and, when the note counts a running term, a bar under it filled to
the term's day over its number of days. The bar SHALL be decorative; the line says the same in words. A note without
`figureDisplay`, or with `large`, SHALL draw its figure as before. On a note not filled from the record the key SHALL
be dropped.

#### Scenario: Fenna sees how far her term has run
- GIVEN mijn-kvk's Termijn note with `figureDisplay: 'bar'`
- AND HR-2026-0412 started on 1 December with its deadline on 15 December
- WHEN Fenna opens it on 9 December
- THEN Termijn reads "Dag 9 van 14" with "uiterlijk 15 december" at the end of the line
- AND the bar under it is filled for 9 of 14 parts

#### Scenario: Another portal draws large figures
- GIVEN zuiddrecht's portal, whose notes set no `figureDisplay`
- THEN its figures draw large, as before
- @e2e exclude covered by tests/note-figure-bar.spec.mjs 'a note without figureDisplay draws its figure as before' (node)

### Requirement: A portal may leave fields out of a detail block
A portal's `blockLayout` entry for a `detail` block MAY carry `omit`, a list of at most 20 field names. The site SHALL
NOT draw those fields in that block. Names that are not field names, and repeats, SHALL be dropped; on another block
type `omit` SHALL be dropped. A detail block without `omit` SHALL show every field, as before.

#### Scenario: The team reads once on Fenna's case page
- GIVEN mijn-kvk's case page detail entry with `omit: ['assignedGroupPublicName']`
- AND the case's team has a public name
- WHEN Fenna opens HR-2026-0412
- THEN "Wat KVK heeft vastgelegd" has no "Behandeld door" pair
- AND the side note "Behandeld door" names the team under the handler

#### Scenario: Another portal shows every detail field
- GIVEN zuiddrecht's portal, whose layout sets no `omit`
- WHEN a resident opens a case
- THEN the detail block shows every field, as before

@e2e exclude covered by tests/other-portal-layout-defaults.spec.mjs 'Mijn Zuidwaard shows every detail field' (node)

### Requirement: A note's button in a record card keeps the note's height
On a record page drawn as cards (`--nldesign-website-record-cards: on`), a note's action button SHALL take
`--nldesign-website-note-action-min-height` (default 40px) as its height, above the account button height. Outside
record cards a note's button SHALL draw as before.

#### Scenario: Fenna's "Behandeld door" card
- GIVEN the kvk set (record cards on, account buttons 48px)
- WHEN Fenna opens HR-2026-0412
- THEN the "Behandeld door" card's 'Vraag stellen' button is 40px tall
- AND the head's 'Vraag stellen' stays 44px

#### Scenario: Another portal keeps the note button height
- GIVEN the zuiddrecht set, which does not opt in to record cards
- THEN its buttons keep their height

### Requirement: A collection may declare the appointments of one record

A collection MAY declare `appointments: {label, provider}`, where `provider` is a plain method name on
the contributing app's provider. A malformed declaration MUST be dropped, leaving the collection without
the key.

#### Scenario: a sound declaration

- WHEN a collection declares `appointments: {label: "Afspraak", provider: "caseAppointments"}`
- THEN the normalised collection carries exactly that label and provider
- @e2e exclude covered by CrossRefConfigNormaliserTest::testASoundDeclarationIsKept (phpunit)

#### Scenario: a declaration without a sound provider

- WHEN a collection declares `appointments` without a provider, or with a name that is not a plain method
- THEN the normalised collection has no `appointments` key
- @e2e exclude covered by AppointmentsProviderMethodTest::testAnUnsoundDeclarationIsDropped (phpunit)

### Requirement: One record's appointments are served to the person it is about

`GET /portal/api/collections/{register}/{schema}/{id}/appointments` MUST prove the session, the
collection, its minTrust, the declaration and the record's ownership before the provider is asked, and
MUST answer `{label, appointments}` with each appointment `{title, location, start, end}`. An entry
without a title or a start MUST be dropped; at most 10 MUST be served. A read that fails MUST answer 502,
not an empty list.

#### Scenario: a foreign record

- WHEN the subject asks for the appointments of a record that is not theirs
- THEN the answer is 404 and the provider is not asked
- @e2e exclude covered by PortalTimelineControllerTest::testTheAppointmentsOfAForeignRecordAreA404WithoutAskingTheProvider (phpunit)

### Requirement: An appointments block draws an appointment as a date tile, a title, a line and a badge

An `appointments` block MUST draw each appointment as a date tile (the short month over the day of the
month), its title, one line of when and where ("30 november, 11.00 uur · KVK-kantoor Utrecht, balie 2";
the place alone when there is no date, the day alone when there is no place) and a badge: "Geweest" once
its end (or, without one, its start) has passed, else "Gepland".

#### Scenario: an appointment that has been

- GIVEN an appointment on 30 November 11.00 at "KVK-kantoor Utrecht, balie 2", read in December
- THEN the card shows the tile "nov 30", the title, that line and the badge "Geweest"

### Requirement: A record without appointments draws no card

An `appointments` block whose record has no appointments MUST draw nothing: no heading and no empty
state. A read that failed MUST say so, with a retry.

#### Scenario: a case without appointments

- WHEN the record's appointments come back empty
- THEN the block renders nothing at all

### Requirement: A side column note may stand above the blocks

A note placed in the side column MAY declare `at: top`, which puts it above the blocks placed there. A
note without `at`, or with another value, MUST stand under them, as every side-column note did before.

#### Scenario: the term over the appointment

- GIVEN the side column holds an appointments block and a note with `at: top`
- THEN the note is drawn above the block

### Requirement: A side-column note may stand on the tint
A portal's `blockNotes` entry MAY set `tone: 'tint'`. On a record page drawn as cards, the site SHALL then draw that
side-column note as a card on the set's aside tint with its border in the same colour, its sentence and link as the
set's tint note type. A note without `tone`, or with `plain`, SHALL draw as before; any other value SHALL be dropped.

#### Scenario: Fenna reads what other organisations do now
- GIVEN mijn-kvk's note "Wat andere organisaties nu doen" with `tone: 'tint'` in the side column of Mijn zaken
- WHEN Fenna opens HR-2026-0412
- THEN the side column ends with that note on the light accent tint, its border the same colour
- AND it reads "KVK geeft je inschrijving door aan de Belastingdienst." with the link "Wat je verder regelt als starter"

#### Scenario: Another portal draws its notes off the tint
- GIVEN zuiddrecht's portal, whose notes set no `tone`
- THEN its notes draw as before
- @e2e exclude covered by tests/note-tint-tone.spec.mjs 'without tone, or with another value, a note is plain' (node)

### Requirement: A published page grid MUST take the place of blockLayout for its page (REQ-MPG-008)

For a contribution page with a published `portalPageGrid` (portal-mijn-page-grid REQ-MPG-002), the site SHALL lay the page out by the grid and SHALL NOT apply the places, order or `hidden` flags of `portal.blockLayout` to it; each block SHALL take its presentation from its grid widget's props. `blockLayout` entries SHALL keep applying to every other page of the portal. An entry that names a converted page SHALL be left in the portal object, unused, so "Standaardindeling herstellen" brings the old layout back as it was.

#### Scenario: blockLayout no longer moves a converted page's block
- **GIVEN** a `blockLayout` entry that places dossiq's steps block `aside`, and a published grid on that page that places it 8 columns wide at column 0
- **WHEN** a resident opens the page
- **THEN** the steps block stands 8 columns wide at column 0

#### Scenario: Other pages keep their blockLayout
- **GIVEN** the same portal, and a `blockLayout` entry that hides the messages block on an unconverted page
- **WHEN** a resident opens that page
- **THEN** the messages block is hidden, as before

#### Scenario: Restoring brings the entry back into force
- **GIVEN** a converted page whose `blockLayout` entry placed the documents `aside`
- **WHEN** an editor restores the standard layout
- **THEN** the documents stand in the side column again

### Requirement: A column may draw its value as a meter

A collection column MAY declare `render: meter`. Its value SHALL be read as a
number from 0 to 100, or as an object with `progress` (0 to 100) and optional
`paused` and `state`. The portal SHALL draw it as a bar with role `meter` and
its words: the whole percentage, followed by the word for paused while
`paused` is true. A value without a progress SHALL draw nothing. The same
render SHALL apply on the detail card of a row.

#### Scenario: A ticket waits on the customer

- **GIVEN** a `clientRequests` column `agreement` with render `meter`
- **WHEN** a row's agreement is `{progress: 55, paused: true}`
- **THEN** the cell draws a bar filled to 55% and reads "55%, gepauzeerd" in Dutch
- @e2e exclude covered by tests/meter-cell-scenarios.spec.mjs 'a paused agreement fills the cell bar to its progress and reads its words' (node)

#### Scenario: No agreement

- **GIVEN** the same column
- **WHEN** a row's agreement is `{}`
- **THEN** the cell is empty and the detail card leaves the field out
- @e2e exclude covered by tests/meter-cell-scenarios.spec.mjs 'an empty agreement leaves the cell empty and the card without the field' (node)

### Requirement: A meter may name its agreed term

A meter value MAY carry `kind` and `duration`. On a card the portal SHALL name
the term over the bar when the kind is `resolution`, `firstResponse` or
`acknowledgement` and the duration is an ISO 8601 duration of one unit (days,
hours or minutes), in the reader language. Under a paused meter on a card the
portal SHALL say that the clock stands still while it waits on the reader. A
compact meter in a table cell SHALL draw neither.

#### Scenario: A ticket that waits on the customer

- **GIVEN** an agreement `{kind: resolution, duration: P2D, progress: 55, paused: true}`
- **WHEN** the ticket card draws it in Dutch
- **THEN** it reads "oplossing binnen 2 dagen" over the bar, "55%, gepauzeerd" under it and "De klok staat stil zolang het op jou wacht."
- @e2e exclude covered by tests/meter-render.spec.mjs 'a meter names its agreed term and what a pause means, in the reader language (board conduction/PtTicket)' (node)

#### Scenario: A term the portal cannot word

- **GIVEN** an agreement with duration `P1DT2H`
- **WHEN** the card draws it
- **THEN** no term words are drawn and the bar reads as before
- @e2e exclude covered by tests/meter-render.spec.mjs 'a meter names its agreed term and what a pause means, in the reader language (board conduction/PtTicket)' (node)

### Requirement: A user column may show the person's initials beside the name

A collection column MAY declare `render: user`, a field that holds a person's
name. The table SHALL draw the initials of that name in a round mark before the
name: the first letter of its first and of its last word ("JB" for Jules
Bakker), of the first name when the field holds a list. The mark is decorative
and hidden from assistive technology; the name stays as the cell's text. A cell
without a name SHALL draw nothing.

#### Scenario: Who handles a ticket

- **GIVEN** a `clientRequests` column `handlerName` with render `user` (board conduction/PtTickets 'Behandelaar')
- **WHEN** a row's handler is "Jules Bakker"
- **THEN** the cell shows "JB" in a round mark beside "Jules Bakker"
- @e2e exclude covered by tests/user-render.spec.mjs 'a user cell draws the initials beside the name, hidden from assistive technology' (node)

#### Scenario: Nobody handles it yet

- **GIVEN** the same column
- **WHEN** a row has no handler
- **THEN** the cell is empty
- @e2e exclude covered by tests/user-render.spec.mjs 'a user cell without a handler is empty: no mark, no person' (node --test, run by check:specs)

### Requirement: A field config may read a moment as a date

A collection's `fieldConfigs.<field>.format` MAY be `date`. A field with that
format and no column of its own SHALL read as a date on the detail card, and
the contribution normaliser SHALL keep the format.

#### Scenario: The first answer reads as a date

- **GIVEN** `clientRequests` declares `fieldConfigs.firstResponseAt: {label: "Eerste antwoord", format: "date"}` and no column for it
- **WHEN** a ticket with `firstResponseAt` `2026-12-02T11:30:00+00:00` opens
- **THEN** its card reads "Eerste antwoord" over the date, not the ISO string
- @e2e exclude covered by tests/collection-cells-columns-and-values.spec.mjs 'a field config date format with no column of its own reads as a date under its label' (node --test, run by check:specs)

### Requirement: A detail field may read as link rows

A collection's field whose `fieldConfigs` format is `links` SHALL hold a list
of `{kind, title, detail}` and the detail card SHALL draw it as rows of the
title over the detail, at most five, leaving out a row without a title. A
detail block's `kindRoutes` SHALL map a kind to an in-site route; a row whose
kind has a route SHALL lead there, and any other row SHALL read as text. A
route out of the site SHALL NOT be kept.

#### Scenario: The ticket names its environment

- **GIVEN** a ticket whose `relations` hold `{kind: environment, title: "OpenCatalogi 2.4.0", detail: "zuiddrecht.conduction.cloud"}`
- **AND** the detail block routes `environment` to `/mijn/stackiq/clientEnvironments`
- **WHEN** the client opens the ticket
- **THEN** the card draws "OpenCatalogi 2.4.0" as a link to the environment page, with "zuiddrecht.conduction.cloud" under it
- @e2e exclude covered by tests/link-rows.spec.mjs 'a row takes its route from its kind, an unknown kind reads as text' (node)

#### Scenario: A route out of the site

- **GIVEN** a detail block whose `kindRoutes` route `environment` to `https://example.org`
- **WHEN** the layout is read
- **THEN** that route is left out and the row reads as text
- @e2e exclude covered by tests/link-rows.spec.mjs 'a route out of the site is never kept' (node)

### Requirement: A block may draw link rows as a section of their own

A detail block's `apartFields` SHALL name link-rows fields that the card draws
as a section of their own after the timeline, headed by the field's label,
instead of among the facts.

#### Scenario: Hoort bij under the timeline

- **GIVEN** a ticket card whose block names `relations` in `apartFields`
- **WHEN** the client opens the ticket
- **THEN** "Hoort bij" is a section of its own after the facts and the timeline, and not a fact in Details
- @e2e exclude covered by tests/link-rows.spec.mjs 'the section stands after the timeline too, never among the facts (board conduction/PtTicket)' (node)

### Requirement: A messages block on a list page follows the picked row

On a page that is not a record page, a `messages` block MUST read the messages
of the row picked in its collection's table, and its ask button MUST appear only
once a row is picked and MUST carry that row's id as the record of the ask
action. On a record page the block keeps reading the open record.

#### Scenario: a client opens a ticket from the ticket list

- **GIVEN** the client portal's ticket page lists the organisation's tickets with a detail block and a messages block with `askAction: replyToRequest`
- **WHEN** the client picks ticket T-2026-0871 in the table
- **THEN** the messages block shows that ticket's conversation
- **AND** the reply form writes T-2026-0871 into the action's `recordField`

#### Scenario: no ticket picked

- **GIVEN** the same page
- **WHEN** no row is picked
- **THEN** no reply button is drawn
- @e2e exclude covered by tests/case-messages.spec.mjs 'on a list page the ask button follows the picked row, and waits for one' (node)

### Requirement: A messages block may keep its reply form open under the conversation

A portal's `blockLayout` entry for a `messages` block MAY set `askOpen: true`
(only a boolean true counts) and MAY name the ask form's heading in `askLabel`,
per language in `askLabels`. With `askOpen` the ask form MUST stand under the
messages, open from the start, without a button before it, and cancelling or
sending MUST leave an empty form in its place. Without `askOpen` the ask stays a
button above the messages.

#### Scenario: a client answers on a ticket

- **GIVEN** mijn-conduction's ticket page with pipelinq's messages block (`askAction: replyToRequest`) and a blockLayout entry with `askOpen: true` and `askLabel: Je antwoord`
- **WHEN** the client picks ticket T-2026-0871
- **THEN** the conversation shows, with the form 'Je antwoord' open under it
- **AND** sending the reply writes it on T-2026-0871 and leaves an empty form

#### Scenario: a portal without the option

- **GIVEN** a messages block whose layout entry has no `askOpen`
- **THEN** the ask is a button above the messages, as before
- @e2e exclude covered by tests/case-messages.spec.mjs 'a messages block that keeps its ask open asks with an open cta' and 'the page puts an open reply form under the messages, a closed ask above them' (node)

### Requirement: A side-column note may show the mean of a number of its rows

A count in a side-column note's `counts` MAY carry `mean: {field}`. Its
placeholder SHALL then read the mean of that field's numbers over the rows the
count takes, with one decimal in the page language, and "–" when no row holds a
number. A malformed `mean` SHALL leave the count out.

#### Scenario: This month's satisfaction

- **GIVEN** mijn-conduction's "Deze maand" note with `satisfaction: {since: {field: occurredAt, period: month}, mean: {field: satisfaction}}`
- **AND** two tickets of this month rated 5 and 4.6 and one not rated
- **WHEN** a contact opens the ticket list in Dutch
- **THEN** the note reads "Tevredenheid" over "4,8"
- @e2e exclude covered by tests/aside-note-counts.spec.mjs "a mean count reads the mean of this month's numbers with one decimal, in the page language" (node)

#### Scenario: Nothing rated yet

- **GIVEN** the same note and no rated ticket this month
- **WHEN** the ticket list opens
- **THEN** the note reads "Tevredenheid" over "–"
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'a mean count reads the mean of this month's numbers with one decimal, in the page language' (node)

### Requirement: A side-column note may show the mean time between two moments of its rows

A count in a side-column note's `counts` MAY carry `average: {from, to}`. Its
placeholder SHALL then read the mean time from `from` to `to` over the rows the
count takes, leaving out rows without both moments or with `to` before `from`.
With no measured row it SHALL read "–". A malformed `average` SHALL leave the
count out.

#### Scenario: The reply time this month

- **GIVEN** mijn-conduction's "Deze maand" note with `replyTime: {since: {field: occurredAt, period: month}, average: {from: occurredAt, to: firstResponseAt}}`
- **AND** two tickets reported this month, answered after 60 and 140 minutes, and one not answered yet
- **WHEN** a contact opens the ticket list in Dutch
- **THEN** the note reads "Reactietijd" over "1u 40"
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'a note fills an average count as a duration' (node)

#### Scenario: Nothing answered yet

- **GIVEN** the same note and no ticket of this month with a first answer
- **WHEN** the ticket list opens
- **THEN** the note reads "Reactietijd" over "–", never "0"
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'a note fills an average count as a duration' (node)

#### Scenario: A longer wait reads in days

- **GIVEN** the same note and a mean of 50 hours
- **WHEN** the ticket list opens in Dutch
- **THEN** the note reads "2d 2u"
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'the average reads as the board writes it, in the page language' (node)

### Requirement: A collection may show when a record last changed

A collection's `fields` MAY name `@self.updated` or `@self.created`. The
projection SHALL then keep that one member of the record's envelope beside its
`id`/`uuid`, and nothing else of the envelope; any other `@self.<member>` SHALL
stay out. A column MAY name the same path as its `field`, and its cell SHALL
read that member. A column with `render: recent` SHALL read a moment of today
or yesterday as that day's word with the time ("Vandaag 09:40", "Gisteren
16:12") and an older moment as its day and month ("8 december"), in the page
language.

#### Scenario: The ticket list shows the last update

- **GIVEN** pipelinq's `clientRequests` collection declaring `@self.updated` in its fields and a column `{field: "@self.updated", label: "Laatste update", render: "recent"}`
- **AND** a ticket last saved today at 09:40
- **WHEN** a contact opens the ticket list on mijn-conduction in Dutch (board conduction/PtTickets)
- **THEN** the "Laatste update" cell reads "Vandaag 09:40"
- **AND** the row the page receives carries `@self` with `id`, `uuid` and `updated` only
- @e2e exclude covered by tests/last-update-column.spec.mjs 'a recent moment reads as today, yesterday or its day and month' (node)

#### Scenario: Another envelope member is not kept

- **GIVEN** a collection whose fields name `@self.owner`
- **WHEN** a row is projected
- **THEN** its `@self` carries only `id` and `uuid`
- @e2e exclude covered by PortalFieldProjectorEnvelopeMomentsTest::testAnotherEnvelopeMemberStaysOut (phpunit)

### Requirement: A rows note may carry a line under each row

In a side-column note with `display: rows`, a line MAY hold a second ` | `.
The words after it SHALL read as a short line under the row's head and the
words beside it; a line with one ` | ` reads as before. The note's `counts`
SHALL fill placeholders in that line as in the rest of the note.

#### Scenario: The first response line in Je afspraken

- **GIVEN** mijn-conduction's "Je afspraken" note with the line `Eerste reactie | < 4 uur | Gemiddeld {replyTime} deze maand` and `replyTime` averaging occurredAt to firstResponseAt this month
- **AND** two tickets this month answered after 60 and 140 minutes
- **WHEN** a contact opens the ticket list in Dutch (board conduction/PtTickets)
- **THEN** the row reads "Eerste reactie", "< 4 uur" and under them "Gemiddeld 1u 40 deze maand"
- @e2e exclude covered by tests/rows-note-line.spec.mjs 'mijn-conduction fills the first response line from this month\'s tickets' (node)

#### Scenario: A resolution time with nothing measured this month

- **GIVEN** mijn-conduction's "Je afspraken" line `Oplossing P2 | < 2 dagen | Gemiddeld {p2Time} deze maand | {p2OnTime}`
- **AND** no ticket of priority high was resolved this month
- **WHEN** a contact opens the ticket list in Dutch (board conduction/PtTickets)
- **THEN** the row reads "Oplossing P2" and "< 2 dagen", with no line under them and no bar
- @e2e exclude covered by tests/rows-note-line.spec.mjs 'a row leaves its line out when its count measured nothing, and draws no bar' (node)

### Requirement: a record head may name its own words per value

A `recordHeads` entry MAY carry `valueLabels`, a map from field name to a map from stored value to
word, and each of its `translations` MAY carry its own `valueLabels`, laid over the base words field
by field. The site MUST fill the head's meta line, intro and trail's last crumb with the word for a
labelled value in the page language; a value without a word MUST read as stored, and the record
itself MUST NOT change. The server MUST keep them in the shape a table block's `valueLabels` keeps.

#### Scenario: the environment head on mijn.commonground.nu reads the hosting location in words
@e2e exclude covered by tests/environment-notes.spec.mjs 'Mijn commonground.nu words the stored hosting location in the page language' (node) and PortalRecordHeadsTest::testValueLabelsAreHeldToTheirShape (phpunit)
- GIVEN mijn-commonground's `clientEnvironments` head words `hostingLocation` `NL` as Nederland, in English the Netherlands
- WHEN a client opens an environment hosted in `NL`
- THEN the meta line reads "Nextcloud 33.0.1 · Nederland · pakket Gemeente"
- AND in English "Nextcloud 33.0.1 · the Netherlands · Gemeente package"
- AND an environment hosted in `BE`, which the head does not word, reads "BE"

### Requirement: a detail block may word and render its own fields

A portal's `detail` blockLayout entry MAY carry `fieldWords`, a map from field name to that field's
`label`, `labels` per language tag and `render`. The detail card MUST read the label in the page
language (`labels[<language>]`, else `label`) and the render for that field, laid over the label and
render the app declares on its column and field config. A render MUST be one of `text`, `date`,
`datetime` or `moment`; `moment` writes the day and month in words, the year only when it is not the
current year, then the time ("9 december, 11:20"). A field MAY also carry `values`: per stored value the portal's word, a
text or a text per language tag; the detail card MUST read that word in the page language (else the
first one given) over the value labels the app declares, and keep the app's label for a value the
portal does not word. A field MAY carry `note`, a sentence the meter reads under a pause, with
`notes` per language tag; the meter MUST read it in the page language (else `note`), carry no
sentence while it runs, and keep the site's own sentence when the portal gives none; a blank note or
one over 120 characters is left out. The server MUST keep only plain field names
(letters, digits and underscores, not starting with a digit) with a non-blank label, labels whose
keys are language tags and whose values are text, and a known render, at most twenty fields, and
MUST leave out anything else.

#### Scenario: the ticket details on Mijn Conduction read the reported moment as the board words it
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testTheTicketDetailsReadTheReportedMomentAsTheBoardWordsIt (phpunit) and tests/detail-field-words.spec.mjs (node): the entry keeps the words, the laid-out block carries them in the page language and the card's field reads them.
- GIVEN mijn-conduction's ticket detail entry words `occurredAt` as "Gemeld" (en "Reported") with render `moment`
- AND pipelinq words that field "Ingediend" with render `date`
- WHEN a client opens a ticket reported on 9 December of this year at 11:20
- THEN the details read "Gemeld" with "9 december, 11:20"
- AND another portal's ticket details still read "Ingediend"

#### Scenario: bad field words are left out
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testBadFieldWordsAreLeftOut (phpunit): the server's sanitiser is not visible in a browser.
- GIVEN a detail entry whose `fieldWords` names a field with a space in its name, words that are a string, an unknown render, a blank label and a label per language that is no text
- WHEN the portal keeps the entry
- THEN none of those is kept

#### Scenario: a meter field reads the portal's own sentence under a pause
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testAMeterFieldKeepsItsPausedNote (phpunit) and tests/detail-field-words.spec.mjs (node): the entry keeps the note per language and the card hands it to the meter.
- GIVEN mijn-conduction's ticket detail entry gives `agreement` the note "De klok staat stil zolang het ticket op jou wacht." (en "The clock stands still while the ticket waits on you.")
- WHEN a client opens a ticket that waits on them, its agreement meter paused
- THEN the meter reads that sentence under it (board conduction/PtTicket Afspraak)
- AND a meter that runs carries no sentence
- AND a portal without a note keeps the site's own sentence

#### Scenario: the ticket status reads the portal's word for a value, per language
@e2e exclude covered by PortalBlockLayoutFieldWordsTest::testAFieldKeepsItsWordsPerValue (phpunit) and tests/detail-field-words.spec.mjs (node): the entry keeps the words per value, the laid-out block carries them in the page language and the card's field reads them over the app's value labels.
- GIVEN mijn-conduction's ticket detail entry words the `status` value `awaiting_customer` as "Wacht op jou" (en "Waiting for you")
- AND pipelinq words that value "Wacht op je reactie", in Dutch only
- WHEN a client opens a ticket that waits on them
- THEN the details read "Status" with "Wacht op jou" (board conduction/PtTicket), and "Waiting for you" on an English page
- AND a status value the portal does not word keeps pipelinq's label

### Requirement: a collection table block may name its own words per value

A portal's `collection` blockLayout entry MAY carry `valueLabels`, a map from field name to a map
from stored value to word. The portal MUST draw those words for those values in that table only,
laid over the words the app declares for the column and for the field config, so the cell, its
badge, the filter choices and the card read the same word. Values the block does not name keep the
app's words. The server MUST keep only plain field names (letters, digits and underscores, not
starting with a digit) with non-blank string words, at most twenty fields of fifty values each,
and MUST leave out anything else.

#### Scenario: the tickets table on Mijn Conduction reads priorities as P1 to P4
@e2e exclude covered by PortalBlockLayoutValueLabelsTest::testTheTicketsTableReadsPrioritiesAsP1ToP4 (phpunit) and tests/block-layout.spec.mjs 'a table block lays its own words per value over the app's' (node): the entry keeps the words and the table's column and field config read them.
- GIVEN mijn-conduction's tickets entry names `priority` words `urgent` P1, `high` P2, `normal` P3 and `low` P4
- AND pipelinq names those values Urgent, Hoog, Normaal and Laag
- WHEN a client opens Tickets
- THEN a ticket of priority `high` reads P2 in the table
- AND another portal's tickets table still reads Hoog

#### Scenario: bad words are left out
- GIVEN an entry whose `valueLabels` names a field with a space in its name, a field whose words are a string, and a blank word
- WHEN the portal keeps the entry
- THEN none of those is kept

### Requirement: a detail block may name its own words per value

A portal's `detail` blockLayout entry MAY carry `valueLabels` in the same shape and with the same
limits as a collection table's. The detail card MUST read those words for those values, laid over
the words the app declares for the field config and for the column of that field, so a record page
reads the same value as the portal chooses to word it there. Values the block does not name keep the
app's words, also when the app words the field only on its column.

#### Scenario: the ticket details on Mijn Conduction read the priority as the board words it
@e2e exclude covered by PortalBlockLayoutTest::testADetailEntryMayNameItsOwnWordsPerValue (phpunit) and tests/block-layout.spec.mjs 'a detail block carries its own words per value onto the card' (node): the entry keeps the words, the laid-out block carries them and the card's field words read them.
- GIVEN mijn-conduction's ticket detail entry names `priority` word `high` as "P2, verstoring zonder uitval"
- AND pipelinq names that value Hoog on its column
- WHEN a client opens a ticket of priority `high`
- THEN the details read "Prioriteit: P2, verstoring zonder uitval"
- AND a value the entry does not name still reads pipelinq's word

### Requirement: A table block column may open its row with one word

A collection table block's own column MAY have `render` `open` with a `word`
(per language in `words`, at most 40 characters). The portal SHALL draw that
word in every row as a button that opens the row, as the row's first cell
does, named for a screen reader with the word and the row's first cell. The
column's heading SHALL be for screen readers only. Without a word the column
SHALL read as text, a table that cannot open its rows SHALL draw no button,
and the CSV export SHALL leave the column out.

#### Scenario: An invoice opens from its papers cell

- **GIVEN** an invoices table block whose last column is `{field: id, label: Documenten, render: open, word: "pdf · UBL"}`
- **WHEN** the resident presses "pdf · UBL" on invoice F-2026-0412
- **THEN** the invoice opens with its papers, and a screen reader names the button "pdf · UBL, F-2026-0412"

#### Scenario: An open column without a word

- **GIVEN** a block column `{field: id, render: open}` without a word
- **WHEN** the portal lays out the table
- **THEN** the column reads as text and no button is drawn

### Requirement: a behind-button form whose action the page head carries draws no button of its own

When an action block keeps its form behind a button (`behindButton`) and a button of the page's
head names the same call to action, the portal MUST NOT draw the block's own button: the head
button opens the form, and cancelling the form closes it. A behind-button block whose action no
head button names keeps its own button.

#### Scenario: Nieuw ticket shows once on the Tickets page

- **GIVEN** Mijn Conduction's Tickets page head carries "Nieuw ticket" (action `createRequest`)
- **AND** the page's `createRequest` form is kept behind a button
- **WHEN** a client opens Tickets
- **THEN** "Nieuw ticket" shows beside the title only, not again under the tickets card
- **AND** pressing it opens the form
- @e2e exclude covered by tests/page-heads.spec.mjs 'the head opens a behind-button form whose action it carries' (node): the rule, the ActionBlock template condition and Mijn Conduction's head and layout entry

### Requirement: A side-column note may show the share of its rows done within a time

A note count MAY declare `within: {from, to, minutes}`. The portal SHALL
replace `{name}` with the whole percentage of the counted rows holding both
moments whose `to` came at most `minutes` after `from`, and with '–' when no
row holds both. A line of a `rows` note MAY carry a fourth part after ` | `;
when that part, filled, reads as a percentage from 0 to 100 the portal SHALL
draw it as a bar in the row, and SHALL draw no bar otherwise.

#### Scenario: First responses within four hours

- **GIVEN** a `rows` note on `clientRequests` with the line `Eerste reactie | < 4 uur | Gemiddeld {replyTime} deze maand | {onTime}`, counting `onTime` since `occurredAt` this month within 240 minutes from `occurredAt` to `firstResponseAt`
- **WHEN** the page has loaded four tickets this month answered after 1, 2, 3 and 6 hours
- **THEN** the row draws a bar three quarters full, labelled 75%

#### Scenario: Nothing measured

- **GIVEN** the same note
- **WHEN** no ticket this month has a first response
- **THEN** the row reads its head, target and line under it, without a bar
- @e2e exclude covered by tests/rows-note-line.spec.mjs, 'a row leaves its line out when its count measured nothing, and draws no bar' (node)

### Requirement: The apps block may draw as a grid of tiles

The apps widget MAY have `display: "grid"`. It SHALL then draw the block's
heading and link like the card, and each installed app as a tile with its mark
over its name, in as many columns as the set names (four when it names none),
with the lede line under the tiles. The card and the plain list SHALL stay as
they are.

#### Scenario: Mijn commonground.nu shows its apps as tiles

- **GIVEN** mijn-commonground's Apps widget with `display: "grid"` and the link "Beheren"
- **WHEN** Sanne opens the overview at `/mijn` signed in with eight apps on her environment
- **THEN** "Apps" shows eight tiles in two rows of four, each a mark over the app's name, and "Beheren" beside the heading

#### Scenario: Without grid the block is unchanged

- **GIVEN** an apps widget with `display: "card"` or no display
- **WHEN** a resident opens the overview
- **THEN** the apps show as the card's rows or the plain list, as before

### Requirement: An action field may show only when another answer holds

A contribution action's field config MAY declare `visibleWhen`, a local condition over the form's other answers in the shape intake forms use. The portal SHALL keep it when it can decide it locally and SHALL drop it otherwise, so the field then always shows. The site SHALL show the field only while the condition holds and SHALL NOT send the answer of a field it hides.

#### Scenario: A request type's field shows only for that type
@e2e exclude covered by ActionConfigNormaliserTest::testALocalVisibleWhenIsKeptAndAnUndecidableOneDropped (phpunit): a local condition is kept on the field config, a clock condition and a non-object are dropped

- **GIVEN** an action whose field `affectedApp` declares `visibleWhen` `{field: requestType, op: in, value: [bug, storing]}`
- **WHEN** the portal normalises the contribution
- **THEN** the field config of `affectedApp` keeps that `visibleWhen`

#### Scenario: A condition the portal cannot decide is dropped
@e2e exclude covered by ActionConfigNormaliserTest::testALocalVisibleWhenIsKeptAndAnUndecidableOneDropped (phpunit)

- **GIVEN** an action field whose `visibleWhen` compares with `@today`
- **WHEN** the portal normalises the contribution
- **THEN** the field config has no `visibleWhen` and the field always shows

### Requirement: A record head may stand on a band and carry an overflow menu
The record head SHALL stand, with its trail, on a band as wide as the screen when the portal sets `--nldesign-website-record-head-band-background`, closed by a rule in `--nldesign-website-record-head-band-rule-color`. A head's `menu` SHALL draw an overflow button beside its buttons that opens the in-site links it names.

#### Scenario: Head
- **GIVEN** board conduction/PtTicket
- **WHEN** the signed-in ticket page is opened at 1440 px
- **THEN** the head sits on its own white band, and "Zet op opgelost" has the overflow (⋮) button beside it

### Requirement: A timeline block may stand in a card
A timeline block with `card: true` SHALL draw in a card with the detail card's tokens.

#### Scenario: Aside
- **GIVEN** the ticket page
- **WHEN** its aside is compared with the board
- **THEN** Tijdlijn sits in a card

### Requirement: A detail block may leave actions out
A detail block's `omitActions` SHALL name attached actions its card does not offer, because the page offers them elsewhere.

#### Scenario: Aside
- **GIVEN** the ticket page, whose reply stands in its own card
- **WHEN** its Details card is drawn
- **THEN** Details has no extra "Reageren" button

### Requirement: A layout entry may draw one more copy of a block and keep only some fields
A layout entry with `again: true` SHALL draw one more copy of the block it matches, laid out by that entry alone. A detail block's `only` SHALL keep just the fields it names, and `quietWhenNoFacts: true` SHALL leave the whole card out when none of its fields has a value.

#### Scenario: Hoort bij card
- **GIVEN** a ticket that names an app, its version and an environment, and a contract with an SLA
- **WHEN** the signed-in ticket page is opened
- **THEN** the aside shows a "Hoort bij" card (en "Belongs to") with the app, the version, the environment and the SLA, and Details no longer repeats them

#### Scenario: A ticket without those fields
- **GIVEN** a ticket with no app, version, environment or agreement
- **WHEN** the page opens
- **THEN** the "Hoort bij" card is left out, not drawn empty

### Requirement: a record head may write a field as a moment

A record head MAY name `moments`, a list of up to four record fields. Where its meta line or intro
names one of those fields and its value is a date with a time, that placeholder MUST read as a
moment: the day and month in words in the page language, the year only when it is not the current
year, then the time to the minute ("9 december, 11:20"). A value without a time MUST read as its date
in words. Fields not named in `moments` keep reading as a date. The server MUST keep only plain field
names, without repeats, at most four, and MUST leave out a `moments` that is not a list.

#### Scenario: the ticket head on Mijn Conduction says when the ticket was reported
@e2e exclude covered by tests/record-head.spec.mjs (node) and PortalRecordHeadsTest::testMomentsAreKeptAsFieldNames (phpunit): the head's filled intro is a pure function of the head and the record.
- GIVEN mijn-conduction's `clientRequests` head reads "Gemeld door {reporterName} op {occurredAt}." and names `occurredAt` in `moments`
- WHEN a client opens a ticket reported by Fatima el Idrissi on 9 December of this year at 11:20
- THEN the intro reads "Gemeld door Fatima el Idrissi op 9 december, 11:20."
- AND a ticket reported on 9 December of last year reads the year after the month

#### Scenario: a head without moments keeps its dates
@e2e exclude covered by tests/record-head.spec.mjs (node): no visible difference to set up in a browser beyond the scenario above.
- GIVEN a record head whose intro names `{startDate}` and that names no `moments`
- WHEN a resident opens a case started on 4 November 2026 at 10:00
- THEN the intro reads "4 november 2026" without a time

### Requirement: A row's sub line may name when the record last changed, relative to today

A place in a row's sub line (`subtitleTemplate`, `subtitleTemplates`) MAY name
a member of the record's envelope as `{@self.<member>}`. A place MAY end in
`:relative`: when its value is a day that is today or yesterday, the portal
SHALL write the page language's word for it ("vandaag", "gisteren"), and any
other day as the sub line writes a day. A part of the sub line whose place has
no day SHALL be left out, as for any empty place.

#### Scenario: A ticket that waits since yesterday

- **GIVEN** an open-tickets list whose sub line for `awaiting_customer` reads "{reference} · wacht op jouw akkoord sinds {@self.updated:relative}"
- **AND** ticket T-2026-0418 that waits on the client and last changed yesterday
- **WHEN** the list shows it on a Dutch page
- **THEN** its sub line reads "T-2026-0418 · wacht op jouw akkoord sinds gisteren"

#### Scenario: An older change

- **GIVEN** the same ticket last changed on 10 December of this year
- **WHEN** the list shows it
- **THEN** its sub line reads "T-2026-0418 · wacht op jouw akkoord sinds 10 december"

### Requirement: A page head button may open a page of the site

A button of `pageHeads` `actions` MAY name a `route` instead of an `action`: a path of the site, one
slash first and no second, without a scheme, a colon or white space, at most 200 characters. The
shell MUST keep the route only on a button without an action and MUST leave out a button whose route
is not such a path. Pressing the button MUST open that page of the site, in the same tab, as the
site's own links do. A button that names both an action and a route opens its call to action.

#### Scenario: Board commonground/PtInvoices, Pakket wijzigen
- **GIVEN** Mijn commonground.nu's `shillinq:salesInvoices` head carries "Pakket wijzigen" with `route: /bestellen`, tone primary
- **WHEN** a client opens Facturen en contract
- **THEN** "Pakket wijzigen" stands beside the title as the primary button
- **WHEN** they press it
- **THEN** the order page "Bestellen of uitbreiden" opens
- @e2e exclude covered by tests/page-heads.spec.mjs 'mijn-commonground words Pakket wijzigen on its invoices head as a route to the order page' (node) and the signed-in render check recorded in the archived change's tasks.md

#### Scenario: A route off the site
- **GIVEN** a head button with `route: https://example.com` or `//example.com` and no action
- **THEN** the head draws no such button
- @e2e exclude covered by tests/Unit/Service/Cms/PortalPageHeadsTest.php::testButtonWithoutActionOpensARouteOfTheSite (phpunit) and tests/page-heads.spec.mjs 'a button without a call to action opens a page of the site by its route' (node)

### Requirement: A side-column note may count the rows of its collection

A side-column note MAY declare `counts`, a map from a placeholder name to a
count `{where?, since?}`. The portal SHALL replace `{name}` in the note's text
with the number of the note's collection rows loaded on the page that match:
`where.field` one of `where.in`, and `since.field` in the current calendar
month when `since.period` is `month`.

#### Scenario: Tickets reported and resolved this month

- **GIVEN** a note on `clientRequests` with text `Gemeld | {reported}` and `Opgelost | {resolved}`, counting `reported` since `occurredAt` this month and `resolved` where `status` is `resolved` or `closed` since `occurredAt` this month
- **WHEN** the page has loaded three tickets reported this month, two of them resolved or closed, and one resolved ticket from last month
- **THEN** the note reads Gemeld 3 and Opgelost 2
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'a count takes the rows of this month that match' (node)

### Requirement: A counting note is drawn only over rows the page knows

While the rows of a counting note's collection are unknown (not on screen,
loading or failed), the portal SHALL NOT draw the note. A count with a
malformed part SHALL be left out.

#### Scenario: The rows are not loaded

- **GIVEN** a note with `counts` on `clientRequests`
- **WHEN** the tickets are still loading or failed to load
- **THEN** the note is not drawn
- @e2e exclude covered by tests/aside-note-counts.spec.mjs 'while the rows are unknown the note is not drawn; a note without counts is unchanged' (node)

### Requirement: a record head chip may take its look from the portal's tokens

Each chip over the title of an open record MUST carry its field and its stored value beside its
words. Its mark colour and words colour MUST follow the portal's tokens for its value
(`--nldesign-website-record-badge-<value>-color`, falling back to the tickets table's
`--nldesign-website-table-badge-<value>-color`, and `-<value>-text-color`), and its pill, type and
mark MUST follow the portal's tokens for its field over the head-wide tokens. Field and value MUST
be reduced to lower-case letters, digits and dashes before they name a token. A portal that sets
none of these tokens MUST see its chips as before.

#### Scenario: the ticket head on Mijn Conduction draws its chips as the board does
@e2e exclude covered by tests/record-head-chips.spec.mjs (node) and the signed-in render in the PR: the look is the portal's tokens applied to a pure function of the head and the record.
- GIVEN mijn-conduction's `clientRequests` head shows status, priority and category as chips and the portal sets the record-badge tokens
- WHEN a client opens ticket T-2026-0871, waiting for the client, priority high, app OpenCatalogi
- THEN "Wacht op jou" reads with an orange hexagon and no pill
- AND "P2" reads in an outlined mono pill with an orange hexagon
- AND "OpenCatalogi" reads in the same pill without a mark

#### Scenario: a portal without record-badge tokens keeps its chips
@e2e exclude covered by tests/record-head-chips.spec.mjs (node): with no tokens set the custom properties fall back to the chip's earlier look.
- GIVEN a portal whose tokens name no `--nldesign-website-record-badge-*`
- WHEN a resident opens a case with a status chip
- THEN the chip reads as a filled tag without a mark, as before

### Requirement: The next maintenance may draw as a card with what it means and what to do

The `nlOwnMaintenance` widget MAY take `display: "card"`. It SHALL then draw
its heading as an eyebrow, the next planned window's subject (`Nextcloud
{version}` for a core update, else the window's title) with its moment written
out as the title, and what the window means: how long the environment is
unreachable (`downtimeMinutes`) and, once `testedOnTestEnvironmentAt` lies in
the past, that the test environment already had the update. It SHALL draw the
authored `actions` as buttons, the first as the main one, each only with its
words in the page language and a site path or an http(s) address. Without a
planned window it SHALL keep the calm line. Board commonground/PtStart
"Volgende update" places it in the overview aside.

#### Scenario: the municipality sees the next update and can move it

- GIVEN a planned window on Saturday 19 December at 02.00 updating Nextcloud to 33.0.2 with 10 minutes downtime, tested on the test environment the week before
- WHEN a contact of Gemeente Noorderwaard opens `/mijn` on mijn-commonground
- THEN the aside shows "Volgende update", "Nextcloud 33.0.2, zaterdag 19 december, 02.00 uur", "Je omgeving is 10 minuten niet bereikbaar. Je testomgeving kreeg de update al: kijk of je koppelingen nog werken." and the buttons "Wat verandert er" and "Verplaatsen"
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'the card display names the update and its moment, then what it means (board commonground/PtStart)' (node)

#### Scenario: an unsafe link is dropped

- GIVEN a card action whose `href` is `javascript:alert(1)`
- WHEN the widget draws the card
- THEN that button does not show
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'the card links keep their words in the page language and only a safe address' (node)

### Requirement: A portal may walk an action's form in its own steps and words

A `blockLayout` entry on an `action` block MAY carry `form` with steps and field
words. The site SHALL apply it only to fields and option values the action
declares, and SHALL NOT add a field or an option value.

#### Scenario: The new-ticket form walks the board's steps

- GIVEN mijn-conduction's entry for pipelinq `createRequest` carries a form with steps Wat wil je, Details, Bevestig
- WHEN a client opens 'Nieuw ticket'
- THEN the form asks the request kind as choice cards first, then the subject and description, then shows a review

#### Scenario: A form naming an undeclared field changes nothing for it

- GIVEN a form whose step names a field the action does not declare
- WHEN the site lays the form over the action
- THEN that field is left out of the step and no field config is added for it

### Requirement: A collection table block may draw a column of its own

A collection table block's `columns` MAY hold, next to field names that pick
the app's declared columns, an object `{field, label, labels?, render?,
itemField?}` for a field the rows carry. The portal SHALL draw it with the
heading in the page language (`labels[<lang>]`, else `label`), over the app's
column for that field when there is one and as a column of its own when there
is none. `render` SHALL be one of text, date, month, currency, badge or
number; `month` SHALL read a date as its month and year. With `itemField` a
list value SHALL read as that field of each item, joined with commas. Each
field SHALL be drawn once, at most twenty columns are kept, and an entry
without a plain field name SHALL be ignored. The CSV export SHALL read the
cells the same way.

#### Scenario: The invoices of a client by period

- **GIVEN** an invoices table block with columns `invoiceNumber`, `{field: invoiceDate, label: Periode, render: month}`, `{field: invoiceLines, label: Omschrijving, itemField: itemName}` and `{field: netAmount, label: Bedrag (zonder btw), render: currency}`
- **WHEN** an invoice of 8 December 2026 has the lines "420 licenties Gemeente" and "2 TB extra opslag" and a net amount of 1340
- **THEN** its row reads the number, "december 2026", "420 licenties Gemeente, 2 TB extra opslag" and "€ 1.340,00"
- @e2e exclude covered by tests/table-own-columns.spec.mjs, 'the invoice of 8 December reads its number, month, lines and net amount' (node)

#### Scenario: A column the block cannot keep

- **GIVEN** a block column with field `bad name` or with render `script`
- **WHEN** the portal lays out the table
- **THEN** the column with the bad field is left out and the other is drawn as text

### Requirement: Tabs may write a counted line over a table

A tab of a collection table MAY declare `sentence` (per language in
`sentences`) with `{count}` for the number of loaded rows it holds. The portal
SHALL write over the tabs one line made of the sentence of every tab that has
one and holds at least one row, in the tabs' order. A tab that holds no row
SHALL leave its sentence out; when none is left the portal SHALL write no line.

#### Scenario: Open and waiting tickets

- **GIVEN** a tickets table with tab Open (`{count} open.`) and tab Wacht op jou (`{count} wacht op je antwoord.`)
- **WHEN** the page has loaded three open tickets and one awaiting the client
- **THEN** the line over the tabs reads "3 open. 1 wacht op je antwoord."
- @e2e exclude covered by tests/tabs-counted-line.spec.mjs 'the line counts the tabs that carry a sentence, in their order' (node)

#### Scenario: Nothing waits for the client

- **GIVEN** the same tabs
- **WHEN** the page has loaded one open ticket and none awaiting the client
- **THEN** the line reads "1 open."

### Requirement: A portal may place notes in a row under the page

A portal's `blockNotes` entry MAY say `place: foot`. Such a note MUST stand
as a card in one row of cards under the page's blocks, across the full width,
in the portal's order, matched to the blocks on the page as a side-column
note is. On a narrow screen the cards MUST stand one under the other. A page
whose notes are all in that row MUST NOT draw a side column for them.

#### Scenario: three cards under the ticket box

- **GIVEN** mijn-commonground's notes 'Storingen en onderhoud', 'Reactietijden' and 'Zelf oplossen' on pipelinq's `clientRequests` with `place: foot`
- **WHEN** Sanne opens the tickets page
- **THEN** the ticket list runs across the full width and the three cards stand side by side under it
- @e2e exclude covered by tests/foot-notes.spec.mjs (node) and the signed-in render in the PR body

#### Scenario: the server keeps the place

- **GIVEN** a note with `place: foot`
- **THEN** the projected note keeps `place: foot`
- @e2e exclude covered by PortalBlockNotesTest::testANoteForTheRowUnderThePageKeepsItsPlace (phpunit)

#### Scenario: a foot note is not a side-column note

- **GIVEN** a note with `place: foot` for a block on the page
- **THEN** it is not among the side-column notes and not drawn under its block
- @e2e exclude covered by tests/foot-notes.spec.mjs (node)

### Requirement: A tab count may take the set's shape and a warning tone

A collection's tab count MUST read its shape and size from the set's tokens
(`--nldesign-website-tab-count-clip-path`, `-min-width`, `-padding-inline`,
`-border-radius`, `-line-height`), the open tab's count its colours from
`-active-background` and `-active-color`. A tab MAY say `tone: warning`; its
count then wears `-warning-background` and `-warning-color`. Any other tone
MUST be left out.

#### Scenario: diamond counts on the ticket tabs

- **GIVEN** mijn-commonground's diamond tokens and `tone: warning` on the tab 'Wacht op jou'
- **WHEN** Sanne opens the tickets page
- **THEN** the open tab's count is a navy diamond and the count of 'Wacht op jou' a yellow diamond
- @e2e exclude covered by tests/tab-count-tone.spec.mjs (node) and the signed-in render in the PR body

#### Scenario: an unknown tone

- **GIVEN** a tab with `tone: loud`
- **THEN** the projected tab has no tone
- @e2e exclude covered by PortalBlockLayoutTabsTest::testATabKeepsAWarningToneForItsCount (phpunit)

### Requirement: A note card may take its gap and text size from the set

A side-column or foot note's card MUST read the gap between its parts and its
text size from the set's tokens (`--nldesign-website-note-aside-gap`,
`-text-font-size`), beside the padding, radius and title size it already
reads; unset, it draws as before.

#### Scenario: the tighter cards under the ticket box

- **GIVEN** mijn-commonground's note-aside tokens (0.5rem gap, 14px text)
- **WHEN** Sanne opens the tickets page
- **THEN** the three cards under the ticket box draw closed up with 14px text, as the board does
- @e2e exclude covered by tests/tab-count-tone.spec.mjs (node) and the signed-in render in the PR body
- @e2e exclude covered by tests/tabs-counted-line.spec.mjs 'a tab that holds no row leaves its sentence out' (node)

### Requirement: A side-column note may show a chip from the visitor's own row

A block note MAY declare `chip` with `app`, `collection` and `field`, each a plain name. The site MUST read the visitor's own rows of that collection only through the contributions the server answered for the signed-in visitor, and MUST draw the first non-empty text or number of the field (at most 40 characters) as a chip beside the note's title. Without a word, signed out, or with a malformed chip, no chip MUST draw and the note MUST lay out as before.

#### Scenario: SLA Plus beside Je afspraken
- GIVEN mijn-conduction's note "Je afspraken" names `stackiq` / `clientEnvironments` / `supportTier`
- AND the signed-in client's environment has `supportTier` "SLA Plus"
- WHEN the tickets page shows the side column
- THEN "SLA Plus" stands as a chip beside "Je afspraken"

@e2e exclude covered by tests/note-chip.spec.mjs (node): the chip word is the first short text or number of the visitor's own row, and the note draws it beside its title.

#### Scenario: a malformed chip is dropped
- GIVEN a note whose chip names the field `a.b`
- WHEN the portal is projected
- THEN the note carries no chip

@e2e exclude covered by PortalBlockNotesTest::testAChipKeepsOnlyPlainNames (phpunit) and tests/note-chip.spec.mjs (node): the server's sanitiser is not visible in a browser.

### Requirement: A side-column note may draw a live widget

A portal's `blockNotes` entry MAY name a `widget`: a public site widget by its
`widgetKey` with plain `props`. In the side column the note MUST draw that
widget under its title, above its text, and MAY then leave out its text. A key
that is not a public widget MUST draw nothing.

#### Scenario: the environment's state beside the tickets

- **GIVEN** mijn-commonground's note 'Storingen en onderhoud' on pipelinq's `clientRequests` with widget `nlOwnHealth` (`summaryOnly: true`)
- **WHEN** Sanne opens the tickets page
- **THEN** the side column shows 'Storingen en onderhoud' with the one-line state of her own environment under it
- @e2e exclude covered by tests/block-notes.spec.mjs (node): the note keeps its public widget and the page draws it under the title

#### Scenario: an editor-only key

- **GIVEN** a note whose widget names `mijnCases`
- **THEN** the note draws no widget, and without a text it is not drawn
- @e2e exclude covered by PortalBlockNotesTest::testAnAsideNoteKeepsAPublicWidgetWithPlainProps (phpunit)

#### Scenario: props that are not plain values

- **GIVEN** a note widget whose props hold a list of text values
- **THEN** the server keeps the widget without that prop
- @e2e exclude covered by PortalBlockNotesTest::testAnAsideNoteKeepsAPublicWidgetWithPlainProps (phpunit)

#### Scenario: a list prop keeps its entries and their words

- **GIVEN** a note widget with a list prop whose entries are maps, one holding `role: {nl: 'Je consultant', en: 'Your consultant', de: 5}`
- **THEN** the server keeps at most twelve entries, each with its plain names only, drops an entry that is not a map, and keeps `role` with its words per language, a number such as `de: 5` as it is
- @e2e exclude covered by PortalNoteWidgetTest::testAListPropKeepsItsEntriesAndTheirWords (phpunit): the entry keeps its plain names and the words per language one level deeper, and a number stays a number

### Requirement: A side-column note may draw several live widgets

A portal's `blockNotes` entry MAY give `widget` as a list of at most three
public site widgets. The note MUST draw them in the given order under its
title. Entries that are not a public widget MUST be dropped; entries past the
third MUST be dropped.

#### Scenario: state and maintenance in one card

- **GIVEN** mijn-commonground's note 'Storingen en onderhoud' with widgets `nlOwnHealth` then `nlOwnMaintenance`
- **WHEN** Sanne opens the tickets page
- **THEN** the card shows the state of her environment and under it the next planned maintenance
- @e2e exclude covered by tests/block-notes.spec.mjs (node): the note keeps its widgets in the given order and the page draws each under the title

#### Scenario: an ill-formed entry in the list

- **GIVEN** a note whose widget list holds `mijnCases` between two public widgets
- **THEN** the note draws the two public widgets only
- @e2e exclude covered by PortalBlockNotesTest::testAnAsideNoteKeepsAListOfAtMostThreeWidgets (phpunit)

### Requirement: A side-column note may show the next planned maintenance

The public widget `nlOwnMaintenance` MUST show the earliest maintenance window
of the visitor's own environment whose status is planned and that is not yet
over, in one line: the moment, what changes (the Nextcloud update's version,
else the window's title) and the downtime. Without such a window it MUST say
that no maintenance is planned. It MUST read only the visitor's own rows
through the subject-scoped read; signed out it MUST read nothing.

#### Scenario: the next update

- **GIVEN** a planned window on Sunday 20 December at 02.00 updating Nextcloud to 33.0.2 with 10 minutes downtime
- **WHEN** the page is in Dutch
- **THEN** the line reads 'Gepland: zo 20 dec 02.00 uur, update naar 33.0.2, 10 minuten.'
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'the line reads as the board in Dutch and English' (node)

#### Scenario: nothing planned

- **GIVEN** only completed or cancelled windows
- **THEN** the line reads 'Geen onderhoud gepland.'
- @e2e exclude covered by tests/own-maintenance.spec.mjs 'no window says nothing is planned' (node)

### Requirement: A record head button may run a row action on the open record

A record head button SHALL also be drawn when its `action` names a row action
of the open record's collection that the record offers: an update or endpoint
action whose `rowWhen` the record meets. Pressing it SHALL run that action on
the open record as the record's row button would. A record read under a
mandate SHALL offer no row action to its head, and a record that does not
meet the action's `rowWhen` SHALL draw no such button.

#### Scenario: A ticket that is being handled

- **GIVEN** a ticket head with a button for `resolveRequest`, offered while the status is `in_progress` or `awaiting_customer`
- **WHEN** the open ticket waits on the customer
- **THEN** the head draws "Zet op opgelost" and pressing it opens the action's step under the head

#### Scenario: A resolved ticket

- **GIVEN** the same head
- **WHEN** the open ticket is resolved
- **THEN** the head draws no such button
- @e2e exclude covered by tests/record-head.spec.mjs 'head buttons: a row action the open record offers runs on the record (board conduction/PtTicket "Zet op opgelost")' (node)

### Requirement: A tinted side-column note is tinted on every page

A block note with `tone: tint` placed in the side column SHALL draw on the
set's tint (`--nldesign-website-note-tint-background`, else the record page's
aside tint, else the subtle ground) on a collection page as on a record page.

#### Scenario: The billing address beside the invoices

- **GIVEN** mijn-commonground's Factuuradres note with `tone: tint` and the token `#fef3d7`
- **WHEN** a signed-in client opens Facturen
- **THEN** the Factuuradres card beside the invoices is pale yellow and the e-mail address stays inside it

### Requirement: A fact may draw one row per item of a list

A fact of the own-facts widget MAY declare `itemLabel`, and with it
`itemCount` and `itemAmount`, naming fields of the items of a list value. The
portal SHALL then draw one description list row per item, labelled with the
item's `itemLabel` field, valued with its `itemAmount` as euros in the page
language preceded by its `itemCount` and " × " and followed by " = " and the
line's total when that count is not 1 (change `fact-item-line-total`), or the
count alone without an amount. It SHALL leave out an item without a label
or a value, and draw nothing for a value that is not a list.

#### Scenario: A contract's lines

- **GIVEN** a contract with lines Licenties pakket Gemeente (420 at 3) and 2 TB extra opslag (1 at 80)
- **WHEN** the "Je contract" card is drawn on a Dutch page
- **THEN** it shows "Licenties pakket Gemeente  420 × € 3,00 = € 1.260,00" and "2 TB extra opslag  € 80,00" under Pakket

#### Scenario: An item without a label

- **GIVEN** a list item whose label field is empty
- **WHEN** the facts are drawn
- **THEN** that item draws no row

### Requirement: A fact may follow its value with a suffix per language

A fact of the own-facts widget MAY declare `suffix`, per language in
`suffixes`. The portal SHALL write it after a non-empty value, separated by a
space ("€ 1.340,00 zonder btw"), and SHALL draw no row for an empty value.

#### Scenario: The amount per month without VAT

- **GIVEN** the "Per maand" fact with render currency and suffix "zonder btw" (en "excl. VAT")
- **WHEN** the card is drawn on a Dutch page and on an English page
- **THEN** it reads "€ 1.340,00 zonder btw" and "€1,340.00 excl. VAT"

### Requirement: A foot line may name the year of its rows

When a collection table's layout entry declares a `foot` with a well formed
`yearField`, the portal SHALL fill `{year}` in the foot's sentence and sum
label with the year of the newest value of that field among the rows the
table holds for its tab, search and filters. When no held row gives a year,
the sentence or sum label that asks for `{year}` SHALL be left out whole. A
foot without a `yearField` SHALL read as before.

#### Scenario: The invoices of a client
- **GIVEN** mijn-commonground lays its invoices table out with a foot "{count} van {all} facturen in {year}", sum label "Totaal {year}" and year field `invoiceDate`
- **AND** the client's newest invoice is dated in 2026
- **WHEN** a client opens the invoices page
- **THEN** under the table stands "7 van 10 facturen in 2026" and "Totaal 2026: € 12.920,00"

#### Scenario: Rows without a date
- **GIVEN** a foot whose sentence holds `{year}`
- **AND** no held row carries a date in its year field
- **WHEN** the table is drawn
- **THEN** the sentence is left out and the total stands without its label

### Requirement: A foot line with a total stands for the collection's own sums

When a collection table's layout entry declares a `foot` with a well formed
`sumField`, the portal SHALL draw that table without the collection's own
`sums`, so the table says its total once. A foot without a sum field SHALL
leave the collection's sums as they are. The collection's other keys (its
lead, columns and empty text) SHALL stay.

#### Scenario: The invoices of a client
- **GIVEN** shillinq's salesInvoices declares sums "Betaald tot nu toe" and "Nog te betalen"
- **AND** mijn-commonground lays its invoices table out with a foot summing `netAmount` as "Totaal"
- **WHEN** a client opens the invoices page
- **THEN** under the table stands only the foot line "9 van 9 facturen · Totaal: € 12.060,00"
- **AND** the lead "Eén factuur staat open" still stands over the table

#### Scenario: A foot that only counts
- **GIVEN** a table whose foot has a sentence and no sum field
- **WHEN** the table is drawn
- **THEN** the collection's own sums stand under its rows as before

### Requirement: An action MAY name its save-for-later button

An action that keeps a `draft` MAY declare `draftLabel`, a string. The normaliser
MUST keep `draftLabel` only when it is a string and MUST drop it otherwise; an
attached action MUST carry it to the record's form. The site form MUST show the
action's `draftLabel` on its "save for later" button when it is not blank, and
portaliq's own words otherwise.

#### Scenario: The trainer's form says "Bewaren voor later"

- **GIVEN** learniq's `createWerkprocesAssessment` declares `draft` and `draftLabel` "Keep for later", which learniq translates to "Bewaren voor later"
- **WHEN** the trainer opens the form on the esdoornveen portal
- **THEN** the button that keeps her answers reads "Bewaren voor later"

@e2e exclude covered by `node --test tests/site-form-drafts.spec.mjs`; the live walk is learniq's mbo-trainer-flows spec

#### Scenario: Without a draftLabel the button keeps portaliq's words

- **GIVEN** an action with `draft` and no `draftLabel`
- **WHEN** the form opens
- **THEN** the button reads "Opslaan en later verdergaan"

@e2e exclude covered by `node --test tests/site-form-drafts.spec.mjs`

### Requirement: A page that owns its heading draws the portal's page head while it lists

When a contributed page owns its heading (its record's name is the h1, `record.heading: record`),
the shell MUST hand it the portal's `pageHeads` entry for that page: its eyebrow, its lede and its
buttons. While no record is open, the page MUST draw that eyebrow above its title, the lede under it
and the buttons beside it, each button opening its call to action or its route as the shell's head
buttons do. Those buttons MUST count as the page head's, so the table draws no export button of its
own and a form kept behind a button draws no button of its own. Once a record is open, the record's
own head stands and the list head's buttons are not drawn.

#### Scenario: Board conduction/PtTickets
- **GIVEN** Mijn Conduction's `pipelinq:organisationRequests` head carries the eyebrow "Support · {organisationName}" and the buttons Exporteren (export) and Nieuw ticket (createRequest)
- **WHEN** a client of Gemeente Zuiddrecht opens Tickets
- **THEN** "SUPPORT · GEMEENTE ZUIDDRECHT" stands over the title and Exporteren and Nieuw ticket beside it
- **AND** the list card carries no Exporteren of its own and no Nieuw ticket button under it
- **WHEN** they press Nieuw ticket
- **THEN** the form "Een verzoek indienen namens je organisatie" opens

#### Scenario: A ticket is open
- **GIVEN** the client opens ticket T-2026-0866
- **THEN** the ticket's own head stands, without the list head's buttons

### Requirement: A list may number its rows

A collection block drawn as a list MAY declare `numbered: true` in its
`rows`. The portal SHALL then lead each row with its place in the list
(1, 2, 3, ...) in a badge coloured by the row's status tone, and SHALL hide the
badge from assistive technology, since the list itself already conveys the
order. Without `numbered`, or with any value other than `true`, the rows SHALL
have no badge.

#### Scenario: Open tickets on the start page

- **GIVEN** an Open tickets list with `numbered: true` and the status tone `warning` for `awaiting_customer`
- **WHEN** it shows a ticket waiting on the client and two in progress
- **THEN** the rows lead with 1 in the warning tone, then 2 and 3 in the neutral tone

#### Scenario: Not numbered

- **GIVEN** the same list without `numbered`
- **WHEN** it shows its rows
- **THEN** no row has a number badge

### Requirement: A list item with a count and an amount states its total

When a list fact of the own-facts widget draws an item whose `itemCount` is
not 1 and whose `itemAmount` is a number, the portal SHALL write its value as
the count, " × ", the amount in euros and " = " the count times the amount in
euros, rounded to whole cents, all in the page language. An item with a count
of 1 SHALL keep the amount alone, and an item without an amount the count
alone.

#### Scenario: The licences line of a contract

- **GIVEN** a contract line Licenties with 420 at € 3,00
- **WHEN** the "Je contract" card is drawn on a Dutch page and on an English page
- **THEN** it reads "420 × € 3,00 = € 1.260,00" and "420 × €3.00 = €1,260.00"

#### Scenario: A total in whole cents

- **GIVEN** a line with 3 at € 0,10
- **WHEN** the card is drawn on a Dutch page
- **THEN** it reads "3 × € 0,10 = € 0,30"

#### Scenario: A line of one

- **GIVEN** a line 2 TB extra opslag with 1 at € 80,00
- **WHEN** the card is drawn
- **THEN** it reads "€ 80,00", without a count or a total

### Requirement: A lead sentence may say the mean time between two moments

A lead entry MAY instead declare `average`, an object with a `from` and a `to` field, an optional `since` of a `field` and the period `month`, and a `text` of at most 1000 characters whose only place is `{average}`, with an optional `where` as any lead's. The normaliser MUST keep it only when `from`, `to` and the `since` field are fields the collection projects (any field, when it projects none), the period is `month` and the text holds `{average}` and no other place, and MUST drop it otherwise. The site MUST show the text with `{average}` as the mean time from `from` to `to` over the matching rows (with `since`, only the rows whose `since` field falls in the current month), written as a side-column note writes a duration ("1u 40" in Dutch, "1h 40" otherwise), and MUST show nothing for that entry when no such row holds both moments.

#### Scenario: Mijn Conduction says this month's reply time
- GIVEN a lead list ending with an average sentence from `occurredAt` to `firstResponseAt` since `occurredAt` this month, "Reactietijd deze maand: {average}."
- WHEN this month two tickets were first answered after one hour and after two hours and twenty minutes, and a ticket of last month took two days
- THEN the sentence reads "Reactietijd deze maand: 1u 40."

#### Scenario: No answered ticket this month
- GIVEN the same average sentence
- WHEN no ticket of this month has been answered yet
- THEN the sentence is left out and the other sentences of the lead stand

#### Scenario: A malformed average sentence is dropped
- GIVEN an average sentence whose text names another place, whose `to` is not projected, or whose `since` names a period other than `month`
- WHEN the contribution is normalised
- THEN that sentence is dropped

### Requirement: A list block may word its status chips per language

A `collection` block drawn as a list MAY declare `rows.statusLabels`, a word per stored status value, and the same map per language under `rows.translations.<lang>.statusLabels`. The portal MUST keep those words (a non-empty text of at most 60 characters under a well-formed status key) and MUST show the chip in the word of the page language, else the block's own word, else the collection's.

#### Scenario: The English start page
- GIVEN mijn-commonground's "Open tickets" block declares `rows.translations.en.statusLabels` with `awaiting_customer: "Waiting for your reply"`
- AND Gemeente Noorderwaard has a ticket waiting for its answer
- WHEN Sanne de Vries opens the start page in English
- THEN that ticket's chip reads "Waiting for your reply", and in Dutch it keeps "Wacht op je reactie"
- @e2e exclude covered by tests/Unit/Service/Cms/PortalBlockLayoutRowsTest.php testKeepsStatusLabelsPerLanguage (PHPUnit); the signed-in render follows in the progress comments of portaliq#5266

## Non-Functional Requirements

- **Performance:** trust filtering adds no OpenRegister queries; `scopeClaim`
  resolution adds at most one portalAccount lookup per collection read; `via`
  adds exactly one join query (row-capped) before the outer read in BOTH match
  directions (the reverse `match` is an in-memory per-row set membership, no
  extra query). Manifest aggregation stays a single pass over installed apps.
- **Accessibility:** no portaliq UI change in this slice; the SPA renders the
  (already filtered) manifest exactly as before.
- **Internationalization:** no new user-facing strings on the portaliq side
  (error payloads are machine-readable keys); any future UI strings MUST ship
  Dutch and English (ADR-007).
- **Security (ADR-005):** every new path fails closed — unknown trust → `low`,
  unresolvable claim → empty, invalid `via` → empty, unauthorised action →
  403, assertion-as-bearer → 401; subject identity is only ever derived
  server-side from the validated session.

## Acceptance Criteria

- [ ] A provider exposing `getAudiences()` is consulted for each listed audience; `getAudience()`-only providers behave exactly as v1
- [ ] Below-`minTrust` entries are absent from the manifest AND rejected 403 on direct read/create/action calls
- [ ] `scopeClaim` collections scope by the server-resolved claim; absent claim → 200 with zero rows; client-supplied `claims` never reaches a write
- [ ] `via` collections return only per-row-verified targets referenced by the subject's verified join rows; invalid/nested `via` → zero rows
- [ ] `via.match: 'scopeField'` (reverse) returns only outer rows whose own `scopeField` value (scalar or any array element, strict) is in the verified set; forward `match: 'id'`/absent is byte-for-byte unchanged; empty set / absent-null `scopeField` / malformed `match` → zero rows
- [ ] `POST /portal/api/actions/{appId}/{actionId}` authorises against the subject's own manifest, forwards with a ≈60s `X-Portal-Subject` assertion, relays the response
- [ ] An assertion presented as a session bearer is rejected 401
- [ ] Existing supplier-portal unit suite stays green (v1 manifests unchanged in behaviour)
- [ ] Rows of a `fields`-declaring collection contain only declared properties plus identifiers, on both direct and `via` read paths; absent `fields` → full rows; malformed `fields` → identifiers-only
- [ ] The assertion wire-format pin test asserts header alg and every claim explicitly

## Notes

- Canonical contract text: ADR-046 amendment 2026-07-06
  (`hydra/openspec/architecture/adr-046-portaliq-external-portal.md`, A2–A6).
  This spec is portaliq's enforcement view; per-app provider behaviour lands
  in each contributor's own `portal-contribution` change.
- OCP surfaces used: `OCP\App\IAppManager` + `Psr\Container\ContainerInterface`
  (provider discovery, unchanged), `OCP\Http\Client\IClientService` (A6
  forward), `OCP\Security\ISecureRandom` (assertion `jti`), `OCP\IConfig`
  (signing-secret sourcing, unchanged).
- Schema.org: no new entity is introduced — `claims` is a property on the
  existing `portalAccount` (which intentionally carries no `x-schema-org`
  marker: it is an auth-edge linking record, not a public entity; markers are
  schema-level only per the fleet convention).
- Receiving-app assertion verification (A6 consumer side) is out of scope
  here by design — tracked per app in the ADR-046 rollout waves.
- This spec was created by the `contract-v2` change (delta:
  `openspec/specs/portal-contribution-contract/spec.md`);
  keep both in sync until the change archives.
- The "Read-side field projection" and "Frozen assertion wire format"
  requirements were added by the `field-projection` change (delta:
  `openspec/specs/portal-contribution-contract/spec.md`);
  same sync discipline until that change archives.
- The reverse `via.match` direction was added to "One-hop via join scoping" by
  the `reverse-scope-join` change (delta:
  `openspec/specs/portal-contribution-contract/spec.md`,
  tracking Conduction/portaliq#14); same sync discipline until it archives.
- The "Manifest UI configuration is presentation-only", "Scoped option
  providers", "Page composition with resolvable, same-contribution blocks", and
  "v2 manifests are unchanged by normalisation" requirements were added by the
  `contribution-manifest-v3` change (delta:
  `openspec/changes/archive/2026-09-29-contribution-manifest-v3/specs/portal-contribution-contract/spec.md`);
  enforced by `PortalManifestNormaliser` and frozen in hydra ADR-063; same sync
  discipline until it archives.
- The "Scoped single-object read" and "Scoped verified update" requirements
  were added by the `portal-scoped-crud` change (delta:
  `openspec/specs/portal-contribution-contract/spec.md`,
  ADR-062 Phase 1, closing Conduction/portaliq#16); same sync discipline until
  it archives.

### Requirement: A collection may declare the service levels of one record

A collection MAY declare `serviceLevels: {label, provider}`: the provider method of its app that
answers how the operator did this month against the service levels of the agreement the record is
about (pipelinq's `clientOrganisation`, whose record is the client organisation itself). The
declaration MUST be held to exactly `label` and `provider`, and a declaration whose provider is not
a name portaliq may call MUST be dropped, as for `timeline` and `appointments`. A page MAY place a
`serviceLevels` block on such a collection; a block on a collection without the declaration MUST be
dropped. A `serviceLevels` block MAY declare `eachRecord: true`: it then reads every row of its own
collection, one block per row, and stays on a page whose record is another collection. A client reads
only its own organisation, so the tickets page shows that organisation's month without opening it.
Board: conduction/PtTickets ("De maand tegen de afspraken").

#### Scenario: The declaration is kept
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN pipelinq's `clientOrganisation` declares `serviceLevels` with label "De maand tegen de afspraken" and provider `clientServiceLevels`
- WHEN portaliq reads the contribution
- THEN the collection keeps exactly that label and provider

#### Scenario: A malformed declaration is dropped
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN a collection whose `serviceLevels` names the provider `__construct`, or is not an object
- WHEN portaliq reads the contribution
- THEN the collection has no `serviceLevels`, and no provider is ever called by that name

#### Scenario: A page shows the month against the targets
@e2e exclude covered by ListBlockNormaliserTest; the tickets page's e2e test lands with the block's frontend
- GIVEN a page block `{type: serviceLevels, collection: clientOrganisation}`
- WHEN the collection declares `serviceLevels`
- THEN the block is kept, and on a collection that does not declare it the block is dropped

#### Scenario: The tickets page shows the organisation's month
- GIVEN pipelinq's tickets page, whose record is `clientRequests`, with a block `{type: serviceLevels, collection: clientOrganisation, eachRecord: true}`
- WHEN Fatima opens the tickets page
- THEN the block is kept, the page loads `clientOrganisation`, and the block reads the service levels of her organisation's row

### Requirement: One record's service levels are served to its organisation

`GET /portal/api/collections/{register}/{schema}/{id}/service-levels` MUST prove, through the same
scoped read as a timeline, that the record is one the signed-in subject may read before the
contributing app is asked. It MUST answer `{label, serviceLevels}`, each row held to
`{kind, label, month, target, average, measured, margin}`: `month` as `YYYY-MM`, `target`, `average`
and `margin` as ISO 8601 durations (`PT4H`, `PT1H40M`, `PT72H`), a margin over the target with a
leading minus (`-PT2H`), `average` and `margin` null when nothing was measured this month, and
`measured` the number of tickets measured. A row without a kind, a month or a sound target MUST be
dropped, and at most 10 rows come through. Figures that could not be read MUST be a 502, never an
empty month.

#### Scenario: The month against the targets is served
@e2e exclude covered by PortalServiceLevelsControllerTest and ServiceLevelsProviderMethodTest
- GIVEN Gemeente Zuiddrecht has a first-response target of `PT4H` and an average of `PT1H40M` this month
- WHEN Fatima, signed in for Zuiddrecht, asks for the service levels of her organisation
- THEN she gets the row with target `PT4H`, average `PT1H40M` and margin `PT2H20M`, and no field the row does not name

#### Scenario: A month with nothing measured
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN no ticket of the organisation was measured this month
- WHEN the service levels are served
- THEN each row keeps its target, with `average` and `margin` null and `measured` 0

#### Scenario: A malformed row is dropped
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN the provider answers a row without a kind, a month `2026-13`, or a target `-PT4H`
- WHEN the service levels are served
- THEN that row is left out, and an average or margin that is not a duration is null

#### Scenario: Another organisation's figures are not served
@e2e exclude covered by PortalServiceLevelsControllerTest
- GIVEN Fatima is signed in for Gemeente Zuiddrecht
- WHEN she asks for the service levels of Gemeente Noorderwaard, or asks without a session
- THEN the answer is a 404 (or a 401 without a session), and pipelinq's provider is never asked

#### Scenario: Figures that could not be read
@e2e exclude covered by PortalServiceLevelsControllerTest
- GIVEN the provider cannot answer
- WHEN the service levels are asked for
- THEN the answer is a 502 `service_levels_unavailable`, not an empty month

### Requirement: A foot line may show the cost per month

A collection table's foot MAY declare `monthsLabel` (per language in `monthsLabels`), a heading in
which `{year}` names the year of the rows. The foot MUST keep it only beside a well formed `sumField`
and `yearField`. The table MUST then show, under its rows, the total of the sum field per month of
that year, from January up to the newest month with a row, a month without rows as € 0,00, as a bar
chart and as a table with the same months and amounts, so the chart is never the only way to read
them. Rows of another year and values that are not a number MUST NOT count. Without rows of the year
that have a number to add, nothing is shown. Board: commonground/PtInvoices ("Kosten per maand").

#### Scenario: The cost per month of the year
- GIVEN invoices of € 1.340,00 in January and € 2.680,00 in April 2026, and one of December 2025
- WHEN Sanne opens her invoices
- THEN she reads "Kosten per maand in 2026" with January € 1.340,00, February and March € 0,00 and April € 2.680,00, as bars and as a table

#### Scenario: A foot without a sum field shows no months
@e2e exclude covered by the node spec tests/foot-cost-per-month.spec.mjs and PortalBlockLayoutFootTest
- GIVEN a foot with `monthsLabel` and a year field but no sum field
- WHEN the layout is read
- THEN the foot keeps no `monthsLabel`, and no months are shown
