# Delta: portal-nextcloud-account-login

## ADDED Requirements

### Requirement: An operator SHALL be able to appoint a provisioned account as its client's administrator

`occ portaliq:account:provision` SHALL accept `--client-role` with the values
`administrator` and `member`, and SHALL write that role on the provisioned or
existing account through the same writer the client team page uses.

#### Scenario: The operator appoints the first client administrator

- **GIVEN** a Nextcloud user and a portal that offers sign-in with a Nextcloud account
- **WHEN** the operator runs `occ portaliq:account:provision <portal> <uid> --client-role=administrator`
- **THEN** the account exists, its `clientRole` is `administrator`, and the command says so
- **AND** when the role cannot be written the command says so and exits 1
- @e2e exclude occ command with no screen; covered by AccountProvisionTest

#### Scenario: A role that is not a client role is refused

- **GIVEN** the same command
- **WHEN** `--client-role` is anything other than `administrator` or `member`
- **THEN** the command refuses before provisioning anything and exits 1
- @e2e exclude occ command with no screen; covered by AccountProvisionTest

#### Scenario: Without the option the role is untouched

- **GIVEN** an existing account
- **WHEN** the operator provisions it again without `--client-role`
- **THEN** its `clientRole` is unchanged
- @e2e exclude occ command with no screen; covered by AccountProvisionTest
