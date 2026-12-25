## ADDED Requirements

### Requirement: An operator provisions a client's account before the first sign-in (REQ-NCL-009)

The system SHALL offer `occ portaliq:account:provision <portal> <uid>` (options `--audience`, default `client`, `--email`, `--verified-email`). It SHALL write the account through the Nextcloud account provisioner: active, `subjectRef` the user id, the portal's organisation, `provisionedBy` `occ`. A repeat SHALL change nothing and exit 0; a refusal SHALL exit 1 with a sentence that names it.

#### Scenario: An operator provisions a client with an address they checked
@e2e exclude occ command, no browser: PHPUnit tests/Unit/Command/AccountProvisionTest.php and tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php
- **GIVEN** the published portal `mijn-conduction` offers the `nextcloud` mode and Nextcloud user `fatima.elidrissi` has no portal account
- **WHEN** the operator runs `occ portaliq:account:provision mijn-conduction fatima.elidrissi --email f.elidrissi@zuiddrecht.example --verified-email`
- **THEN** an active `client` account exists with `subjectRef` `fatima.elidrissi`, the portal's organisation and that address verified
- **AND** her next sign-in through the Nextcloud way in gets a session

### Requirement: Only the operator's word makes an address verified (REQ-NCL-010)

The command SHALL store the address verified only with `--verified-email`, and SHALL refuse that flag without `--email`, so the user's own Nextcloud address is never taken as verified. An app's provision event SHALL keep storing the address unverified.

#### Scenario: The flag without an address is refused
@e2e exclude occ command, no browser: PHPUnit tests/Unit/Command/AccountProvisionTest.php
- **GIVEN** Nextcloud user `fatima.elidrissi`
- **WHEN** the operator runs the command with `--verified-email` and no `--email`
- **THEN** it exits 1, says the flag needs an address, and writes nothing

### Requirement: An admin provisions the same account from the Accounts page (REQ-NCL-011)

Portaliq SHALL offer the provisioning of REQ-NCL-009 as the route `POST /api/accounts/provision-user`, behind the staff action `portal.provision` and through the same provisioner as the command, so an admin needs no shell on the server. The Accounts page SHALL offer it as the header action "Give a Nextcloud user access". Each refusal SHALL keep the provisioner's word, and REQ-NCL-010 holds for it.

#### Scenario: An admin gives an existing user access from the Accounts page
@e2e exclude covered by PHPUnit tests/Unit/Controller/NextcloudAccountAdminControllerTest.php and node tests/provision-user.spec.mjs; the browser walk is on the laptop's list
- **GIVEN** the published portal `mijn-conduction` offers the `nextcloud` mode and Nextcloud user `fatima.elidrissi` has no portal account
- **WHEN** an admin with `portal.provision` picks her and the portal in "Give a Nextcloud user access" and gives access
- **THEN** an active `client` account exists with `subjectRef` `fatima.elidrissi`, the same as the command makes
- **AND** a clerk without `portal.provision` is refused with 403 and nothing is written

#### Scenario: A refusal reads as its own sentence
@e2e exclude covered by node tests/provision-user.spec.mjs
- **GIVEN** a portal that does not offer the `nextcloud` mode
- **WHEN** the admin gives a user access on it
- **THEN** the route answers `mode_not_offered` and the dialog says the portal does not offer sign-in with a Nextcloud account
