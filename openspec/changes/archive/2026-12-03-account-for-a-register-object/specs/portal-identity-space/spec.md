## ADDED Requirements

### Requirement: A clerk may create an account for a register object (REQ-PIS-OBJ-001)

Portaliq SHALL offer staff with the `portal.provision` right `POST /api/accounts/for-object`,
which, for a register object the clerk can read, a published portal offering the `nextcloud`
mode and an e-mail address, SHALL find or create the Nextcloud user whose id is that address
(lower-cased), provision an active `nextcloud`-mode portal account for it in the portal's
organisation, and write the claims `organisationName`, `objectRegister`, `objectSchema`,
`objectId` and every mapped `claimFields` value under `claims.portaliq`. It SHALL NOT be named
after, or limited to, any one register.

#### Scenario: A new business account
- **GIVEN** a clerk with `portal.provision`, an organisation object `{tradeName: "Bakkerij De Gouden Korst", kvkNumber: "90012345"}` and a portal `mijn-kvk` offering `nextcloud`
- **WHEN** the clerk posts the object, the portal, `fenna@example.org` and `claimFields: {kvkNumber: kvkNumber}`
- **THEN** a Nextcloud user `fenna@example.org` exists with that address as its e-mail
- **AND** an active account with `subjectRef` `fenna@example.org` and audience `supplier` is written
- **AND** its `portaliq` claims hold `organisationName` "Bakkerij De Gouden Korst", the object's register, schema and id, and `kvkNumber` "90012345"
- **AND** the answer carries the login name and the initial password

#### Scenario: The user already exists
- **GIVEN** a Nextcloud user `fenna@example.org`
- **WHEN** the clerk creates an account for an object with that address
- **THEN** no password is set or returned and the user's name and address are unchanged

#### Scenario: An object the clerk cannot read
- **WHEN** the object cannot be read as the clerk
- **THEN** the answer is 404 `unknown_object` and no user or account is written

#### Scenario: The provisioner refuses
- **GIVEN** a portal that does not offer the `nextcloud` mode
- **WHEN** the clerk creates an account
- **THEN** the answer is 409 `mode_not_offered` and the user this call created is deleted

#### Scenario: Without the right
- **WHEN** a user without `portal.provision` posts
- **THEN** the answer is 403 `forbidden` and nothing is read or written

### Requirement: The clerk's button shows only where a portal is named (REQ-PIS-OBJ-002)

The deployment SHALL name the portal these accounts sign in to in the app setting
`object_account_portal` (default empty). `GET /api/accounts/for-object` SHALL answer
`{available: true, portal: <slug>}` only when that setting names a published portal and the
caller holds `portal.provision`, else `{available: false, portal: ""}`. A create request without
`portal` SHALL use the named portal. An app SHALL gate its button on this answer, so an instance
that names no portal shows nothing new.

#### Scenario: No portal named
- **GIVEN** `object_account_portal` is empty
- **WHEN** a clerk with `portal.provision` opens an organisation page
- **THEN** `available` is false and no "Create account" button is drawn

#### Scenario: The KVK deployment
- **GIVEN** `object_account_portal` is `mijn-kvk`, a published portal offering `nextcloud`
- **WHEN** the clerk posts an object and an address without `portal`
- **THEN** the account is made for `mijn-kvk`
