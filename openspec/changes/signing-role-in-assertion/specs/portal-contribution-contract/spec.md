## ADDED Requirements

### Requirement: The assertion carries the client role an action required (REQ-SRA-001)

When the forwarded action declares `clientRole`, the assertion SHALL carry one optional claim `clientRole`
holding that role, after the optional `branch` claim and before a scope claim. An assertion for an action
that declares no `clientRole` SHALL NOT carry it. No action SHALL declare `clientRole` as its `scopeClaim`.
This is the one exception to the frozen claim set of the wire-format requirement above.

#### Scenario: A role-gated action adds exactly the role claim
- **GIVEN** an action declaring `clientRole: administrator` and `scopeClaim: clientId`
- **WHEN** the assertion for that forward is decoded
- **THEN** the claim keys are the nine frozen keys, then `clientRole` holding `administrator`, then `clientId`
- @e2e exclude wire-format pin; PHPUnit `PortalJwtServiceTest::testAClientRoleAddsExactlyTheOptionalRoleClaim`

#### Scenario: An action without a role adds no role claim
- **GIVEN** an action that declares no `clientRole`
- **WHEN** the assertion is decoded
- **THEN** it carries no `clientRole` claim
- @e2e exclude wire-format pin; PHPUnit `PortalActionForwarderTest::testTheRequiredClientRoleIsMintedIntoTheAssertion`
