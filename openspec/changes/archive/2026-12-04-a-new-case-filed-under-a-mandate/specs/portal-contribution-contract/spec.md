# portal-contribution-contract Delta: a-new-case-filed-under-a-mandate

## ADDED Requirements

### Requirement: A create sent under a mandate files for the mandate's party

A create that names a mandate on an action that declares `partyField` SHALL write the mandate's party, typed, into that field instead of the session's own party. The portal SHALL refuse it with 403 before any write unless the session holds the mandate, it is active, it reaches the entity filed for and it covers the action's case type.

#### Scenario: Yourself files as before
@e2e exclude covered by ContributionControllerMandateTest
- **GIVEN** a resident holds a mandate
- **WHEN** they file a case with `mandate=self`, or with no mandate
- **THEN** the case's `portalParty` is their own party

#### Scenario: An action without a party field ignores the mandate
@e2e exclude covered by MandatedFilingTest
- **GIVEN** a create action that declares no `partyField`
- **WHEN** a resident files under a mandate
- **THEN** the create is written as the resident's own

#### Scenario: An intermediary files a case for the company it represents
@e2e exclude covered by MandatedFilingTest
- **GIVEN** a resident holds an active mandate on behalf of KVK 12345678 without case-type limits
- **WHEN** they file a case under that mandate on an action with `partyField: portalParty`
- **THEN** the case's `portalParty` is "kvk:12345678"

#### Scenario: A mandate for objections does not file a complaint
@e2e exclude covered by MandatedFilingTest
- **GIVEN** the mandate covers case type "bezwaar" only
- **WHEN** they file a case whose action's case type is "klacht" under it
- **THEN** the create is refused with 403 and nothing is written

#### Scenario: A mandate the session does not hold is refused
@e2e exclude covered by MandatedFilingTest
- **GIVEN** a mandate id the session does not hold
- **WHEN** a create names it
- **THEN** the create is refused with 403
