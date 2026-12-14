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
