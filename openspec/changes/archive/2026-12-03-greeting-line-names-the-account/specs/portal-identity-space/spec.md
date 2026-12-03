## ADDED Requirements

### Requirement: The session serves the company's claims (REQ-PIS-GL-001)

The session answer SHALL carry `organisationFacts`: the text and number claims of the first claim
namespace of the signed-in account that holds a non-empty `organisationName`, trimmed, at most 200
characters each, empty values and keys outside `[A-Za-z][A-Za-z0-9_]*` left out. Without such a
namespace it SHALL be empty. Claims of other namespaces SHALL NOT be served.

#### Scenario: A business account
- **GIVEN** an account with `claims.portaliq = {organisationName: "Bakkerij De Gouden Korst", kvkNumber: "90012345"}` and `claims.other = {secret: "x"}`
- **WHEN** the session is read
- **THEN** `organisationFacts` is `{organisationName: "Bakkerij De Gouden Korst", kvkNumber: "90012345"}`

#### Scenario: No company
- **GIVEN** an account without an `organisationName` claim
- **THEN** `organisationFacts` is empty
