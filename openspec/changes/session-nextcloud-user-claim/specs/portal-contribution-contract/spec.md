## ADDED Requirements

### Requirement: An action MAY be scoped by the signed-in Nextcloud account

An endpoint action MAY declare `scopeClaim: "session.nextcloudUser"`. Its scope value MUST be the Nextcloud user id of the verified portal session making the request, and only when that session was signed in with the resident's own Nextcloud account (provider `nextcloud`). It MUST never be read from the subject's `portalAccount`, from a stored claim or from client input. For any other session the value MUST resolve to nothing and the action MUST NOT forward. A forward of an action declaring `session.nextcloudUser` MUST carry the extra assertion claim `nextcloudUser` holding that id.

#### Scenario: A member signed in with their Nextcloud account is named in the forward
- GIVEN a portal session signed in with the Nextcloud account `janneke`
- AND an action declaring `scopeClaim: "session.nextcloudUser"`
- WHEN the scope value for its forward is resolved
- THEN it is `janneke`
- @e2e exclude backend scoping contract; PHPUnit `VerifiedSessionClaimsTest`

#### Scenario: Another way in names no Nextcloud user
- GIVEN a DigiD session
- WHEN an action declaring `scopeClaim: "session.nextcloudUser"` resolves its scope value
- THEN the value is nothing and the action does not forward
- @e2e exclude fail-closed contract; PHPUnit `VerifiedSessionClaimsTest`
