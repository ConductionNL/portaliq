## ADDED Requirements

### Requirement: A collection or action MAY be scoped by the session's company

A collection or an endpoint action MAY declare `scopeClaim: "session.kvk"`. Its scope value MUST be the KVK number of the verified portal session making the request (the signed `kvk` claim of an eHerkenning session), and MUST never be read from the subject's `portalAccount`, from a stored claim or from client input. When the session carries no KVK number, or no verified session made the request, the value MUST resolve to nothing: a read contributes zero rows and an action does not forward. Any other `session.<name>` address MUST resolve to nothing. A forward of an action declaring `session.kvk` MUST carry the extra assertion claim `kvk` holding that number.

#### Scenario: An employer reads the invoices of the company it signs in for
- GIVEN an eHerkenning session for KVK `12345678`
- AND a collection declaring `scopeClaim: "session.kvk"` with `scopeField: "kvk"`
- WHEN the subject reads that collection
- THEN only rows whose `kvk` equals `12345678` are returned
- @e2e exclude backend scoping contract; PHPUnit `PortalObjectReaderSessionClaimTest`

#### Scenario: A session without a company reads nothing
- GIVEN a DigiD session, which carries no KVK number
- WHEN the subject reads a collection declaring `scopeClaim: "session.kvk"`
- THEN the response holds zero objects and no unscoped query is issued
- @e2e exclude fail-closed contract; PHPUnit `PortalObjectReaderSessionClaimTest`

#### Scenario: A stored claim named like the session claim is not read
- GIVEN a subject whose `portalAccount.claims` holds `{"session": {"kvk": "87654321"}}`
- AND a session that carries no KVK number
- WHEN the subject reads a collection declaring `scopeClaim: "session.kvk"`
- THEN zero rows are returned
- @e2e exclude backend scoping contract; PHPUnit `PortalObjectReaderSessionClaimTest`

#### Scenario: The forward names the company
- GIVEN an action declaring `scopeClaim: "session.kvk"` and an eHerkenning session for KVK `12345678`
- WHEN the assertion for its forward is decoded
- THEN the claim keys are the nine frozen keys plus `kvk` holding `12345678`
- @e2e exclude wire-format pin; PHPUnit `PortalJwtServiceTest`
