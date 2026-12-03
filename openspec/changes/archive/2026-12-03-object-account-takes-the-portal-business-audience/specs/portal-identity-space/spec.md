## ADDED Requirements

### Requirement: An account for a register object takes the portal's business audience (REQ-PIS-OBJ-003)

When the ask to `POST /api/accounts/for-object` names no `audience`, Portaliq SHALL give the
account the target portal's `authentication.registration.businessAudience`, and `supplier` when
the portal names none. An audience named in the ask SHALL win.

#### Scenario: The portal names a business audience
- **GIVEN** a portal `mijn-kvk` whose `authentication.registration.businessAudience` is `business`
- **WHEN** a clerk creates an account for an organisation object on it without naming an audience
- **THEN** the account's audience is `business`

#### Scenario: The portal names none
- **GIVEN** a portal without `authentication.registration.businessAudience`
- **WHEN** a clerk creates an account without naming an audience
- **THEN** the account's audience is `supplier`

#### Scenario: The ask names an audience
- **GIVEN** a portal whose business audience is `business`
- **WHEN** the ask names `audience: "supplier"`
- **THEN** the account's audience is `supplier`
