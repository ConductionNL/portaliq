## ADDED Requirements

### Requirement: An operator may provision the account of a Nextcloud user (REQ-NCL-009)

`occ portaliq:account:provision --portal <slug> --uid <uid>` SHALL write the account through the
app provisioner: active, `subjectRef` the user id, the portal's organisation, audience `--audience`
(default `client`), provisioned by `occ`. The address (`--email`, else the user's own) SHALL be
stored as verified only with `--verified-email`. Every provisioner refusal SHALL write nothing and
exit non-zero naming it; an existing account SHALL be left as it is.

#### Scenario: A client gets a verified account before the first sign-in
@e2e exclude a command-line operation with no screen of its own; covered by tests/Unit/Command/AccountProvisionTest.php and tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php
- **GIVEN** the portal `mijn-conduction` offering `nextcloud`, and a Nextcloud user `fatima.elidrissi` with no portal account
- **WHEN** the operator runs `occ portaliq:account:provision --portal mijn-conduction --uid fatima.elidrissi --verified-email`
- **THEN** an active account with `subjectRef` `fatima.elidrissi`, audience `client`, the portal's organisation and her address marked verified is written
- **AND** her next sign-in through the Nextcloud way in gets a session instead of 403 `no_portal_account`

#### Scenario: Without the option the address stays unverified
@e2e exclude a command-line operation with no screen of its own; covered by tests/Unit/Command/AccountProvisionTest.php
- **GIVEN** a Nextcloud user without a portal account
- **WHEN** the operator runs the command without `--verified-email`
- **THEN** the account is written with `verifiedEmail` false

#### Scenario: Somebody else holds the address
@e2e exclude a command-line operation with no screen of its own; covered by tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php
- **GIVEN** an account in the portal's organisation that holds the address under another subjectRef
- **WHEN** the operator runs the command for a user with that address
- **THEN** nothing is written and the command exits non-zero naming `conflict`
