# portal-tenancy Specification

## Purpose
Every portal read and write runs as the organisation the portal belongs to, an organisation OpenRegister cannot resolve reads and writes nothing, and existing rows get their organisation through a reported dry run and an explicit apply.

## Requirements

### Requirement: A portal read or write runs as its organisation (REQ-PAO-001)

A read or write that portaliq makes for a portal subject SHALL run inside OpenRegister's act-for-an-organisation context for the subject's portal organisation, when OpenRegister offers that context. The portal organisation slug SHALL map to the organisation uuid through the portal organisation lookup. Reads and writes without an organisation, and anonymous reads and submissions, SHALL run as before.

#### Scenario: A resident reads their own rows
- **GIVEN** a resident of the portal of organisation `gemeente-a`
- **WHEN** portaliq reads a collection, a page or one row for them, including the account claim and via reads it needs
- **THEN** every OpenRegister call runs acting for the uuid of `gemeente-a`
- @e2e exclude covered by tests/Unit/Service/PortalReadsActForTheOrganisationTest.php::testACollectionIsReadActingForThePortalOrganisation, ::testTheClaimReadAndTheCollectionReadBothActForTheOrganisation, ::testAScopedPageIsReadActingForThePortalOrganisation, ::testOneRowIsReadActingForThePortalOrganisation and ::testTheWriteScopeClaimIsResolvedActingForTheOrganisation (phpunit: each read of a collection, a page, one row, the account claim and the write scope claim runs acting for the uuid of `gemeente-a`)

#### Scenario: A resident creates, changes or deletes a row
- **GIVEN** the same resident
- **WHEN** portaliq creates, updates or deletes a row for them
- **THEN** the ownership re-read and the write run acting for the uuid of `gemeente-a`
- @e2e exclude Context wiring; pinned by PortalWritesActForTheOrganisationTest

### Requirement: An organisation the portal cannot resolve reads and writes nothing (REQ-PAO-002)

When the subject's organisation slug names no organisation, portaliq SHALL make no OpenRegister call for that read or write, and SHALL answer as for an unavailable store.

#### Scenario: A slug that names no organisation
- **GIVEN** a subject whose organisation slug does not resolve
- **WHEN** portaliq reads or writes for them
- **THEN** nothing is read or written, and the read is empty
- @e2e exclude Fail-closed branch; pinned by PortalTenantContextTest and PortalReadsActForTheOrganisationTest

### Requirement: Claim-addressed recipients are found in the record's organisation (REQ-PAO-003)

For a change rule that names its recipients by an account claim, portaliq SHALL list the accounts acting for the changed record's organisation. A record without an organisation SHALL list as before.

#### Scenario: A school record names a guardian reference
- **GIVEN** a record of organisation `school-a` that holds a guardian reference
- **WHEN** a claim-addressed rule looks for the accounts holding that reference
- **THEN** the accounts are listed acting for `school-a`
- @e2e exclude covered by tests/Unit/Service/Identity/PortalAccountsByClaimOrganisationTest.php::testTheAccountsAreListedActingForTheRecordsOrganisation (phpunit)

### Requirement: Existing rows get their organisation from a reported dry run, then an explicit apply (REQ-PAO-004)

`occ portaliq:tenancy:restamp` SHALL list the rows of every organisation-scoped portaliq schema and report, per organisation, how many already carry it and how many would be restamped, plus every row whose organisation slug is missing or names no organisation. It SHALL write nothing unless `--apply` is given. With `--apply` it SHALL set `@self.organisation` to the uuid of the organisation the row's `organisation` names, only for rows whose slug resolves and that are stored in the default organisation or in none. A row stored in any other organisation SHALL be listed for a person and never moved. Each row SHALL be read again just before the write and left alone when its slug or stored organisation changed. It SHALL never derive an organisation any other way.

#### Scenario: The dry run reports and writes nothing
- **GIVEN** rows with a resolving slug and the default organisation, rows already restamped, and rows without a slug or with an unknown slug
- **WHEN** the command runs without `--apply`
- **THEN** it prints the counts per organisation and lists the unresolved rows, and no row is written
- @e2e exclude covered by PortalOrganisationRestampTest::testTheDryRunCountsPerOrganisationAndWritesNothing (phpunit)

#### Scenario: The apply restamps only what resolves
- **GIVEN** the same rows
- **WHEN** the command runs with `--apply`
- **THEN** only the rows with a resolving slug that sit in the default organisation or in none get the organisation uuid, rows in another organisation are listed and not moved, and a failed write makes the command exit 1
- @e2e exclude covered by PortalOrganisationRestampTest::testTheApplyRestampsOnlyTheRowsThatResolveAndDiffer (phpunit)

### Requirement: Every schema declares how it is kept apart (REQ-OPO-001)

Portaliq SHALL declare, for every schema in its register, whether it is
scoped by organisation, by portal, by subject, through a parent, or global
with a stated reason. A test SHALL fail for a schema without a declaration,
and for a schema declared by organisation or portal that lacks that field.

#### Scenario: A developer adds a schema without a decision
- **GIVEN** a new schema in `lib/Settings/portaliq_register.json` with no entry in the tenancy map
- **WHEN** the unit suite runs
- **THEN** `SchemaTenancyCensusTest` fails naming the schema
- @e2e exclude Build-time census; pinned by SchemaTenancyCensusTest

### Requirement: A missing tenant value refuses the row (REQ-OPO-002)

For a schema declared organisation-scoped, the portal reader SHALL drop a
row without an organisation and SHALL return nothing to a subject without
one. For a schema declared portal-scoped, the same SHALL hold for the
resolved portal.

#### Scenario: A row without an organisation stays hidden
- **GIVEN** a `portalMessage` row with the subject's `subjectRef` and no `organisation`
- **WHEN** the subject of `org-a` reads their inbox
- **THEN** the row is not returned
- @e2e exclude Reader branch; pinned by PortalObjectReaderTest::testRowWithoutOrganisationIsDropped

### Requirement: No route crosses from one organisation to another (REQ-OPO-003)

On one installation with two organisations and a portal each, no portal
route and no public site content route SHALL return a record seeded for the
other organisation, whether the caller is signed in or anonymous.

#### Scenario: A resident of one municipality sees only their own
- **GIVEN** portals for `org-a` and `org-b` on one installation, each with a resident who has messages, cases and a submission
- **WHEN** the `org-a` resident opens every page of their portal and every portal API route is called with their session
- **THEN** no response contains an id seeded for `org-b`
- e2e: `tests/e2e/operate-portals-per-organisation.spec.ts`

#### Scenario: An anonymous visitor sees only that portal's content
- **GIVEN** the same two portals, each with published pages and news
- **WHEN** an anonymous visitor browses the `org-a` site
- **THEN** no page, menu entry or news item of `org-b` appears
- e2e: `tests/e2e/operate-portals-per-organisation.spec.ts`

### Requirement: A hosting party can add an organisation's portal in one step (REQ-OPO-004)

`occ portaliq:portal:provision` and a "New portal" action on the Portals
admin page SHALL create a draft portal for an organisation with its host,
a menu and a home page, with authentication `public`, and SHALL return the
DNS record that verifies the host. They SHALL refuse a slug or host another
portal already holds, and SHALL NOT publish the portal.

#### Scenario: A hoster adds a new municipality
- **GIVEN** an installation that serves `org-a`
- **WHEN** an administrator runs `occ portaliq:portal:provision` for organisation `org-b`, slug `zeist`, title "Gemeente Zeist" and host `mijn.zeist.example`
- **THEN** a draft portal for `org-b` exists with a home page and a menu, and the command prints the DNS record to publish
- @e2e exclude CLI; pinned by PortalProvisioningServiceTest and a Newman call on the admin route

#### Scenario: A host already in use is refused
- **GIVEN** `mijn.zeist.example` bound to a portal of `org-b`
- **WHEN** an administrator provisions a portal for `org-c` with the same host
- **THEN** the request is refused with "This web address is already used by another portal." and nothing is written
- e2e: `tests/e2e/operate-portals-per-organisation.spec.ts`
- @e2e exclude covered by tests/portal-provisioning.spec.mjs 'a taken host, a taken slug, a refused caller and a failure each read their own sentence' (node)

### Requirement: Each organisation looks after its own portal on a shared installation (REQ-OPO-005)

A portal SHALL be able to name `adminGroups`, a list of Nextcloud group ids. A member of such a group who is not an instance administrator SHALL be able to change that portal's settings, domains, theme, sign-in settings, pages, menus and notices, and SHALL be refused, as if the portal did not exist, on any other portal. Only an instance administrator SHALL change a portal's `adminGroups` or provision a portal. The instance-wide editor groups SHALL keep working as before.

#### Scenario: A municipality changes its own theme
- **GIVEN** portal `zeist` names `adminGroups: ["zeist-beheer"]` and portal `utrecht` names `["utrecht-beheer"]`
- **WHEN** a member of `zeist-beheer` changes the theme of `zeist`
- **THEN** the theme is saved
- e2e: `tests/e2e/operate-portals-per-organisation.spec.ts`

#### Scenario: Another organisation's portal stays closed
- **GIVEN** the same two portals
- **WHEN** a member of `zeist-beheer` reads or changes the settings of `utrecht`
- **THEN** the answer is 404 and nothing of `utrecht` is returned or changed
- @e2e exclude Authorization guard; pinned by PortalAdminScopeTest

#### Scenario: Only the hoster hands out the keys
- **GIVEN** a member of `zeist-beheer` who is not an instance administrator
- **WHEN** they add a group to `adminGroups` of `zeist`
- **THEN** the change is refused with 403
- @e2e exclude Authorization guard; pinned by PortalAdminScopeTest
