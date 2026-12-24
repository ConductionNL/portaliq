# Tasks: client-organisation-switch

- [x] 1.1 `ClientContactChoice`: one contact per client, ordered by client id; the chosen client's contact, else the first.
- [x] 1.2 `ClientContactLink` links a person at several clients through the chosen one (was: no link at all); reads up to 20 contacts.
- [x] 1.3 `ClientOrganisationSwitch`: list the person's organisations, choose one (refused for a client they are no contact of), restamp the claims.
- [x] 1.4 PHPUnit for 1.1 to 1.3.
- [x] 2.1 Signed-in endpoints `GET /portal/api/organisations` and `PUT /portal/api/organisations/active` (`ClientOrganisationController`). No session reissue is needed: the bearer carries no app claims, every read takes them from the account.
- [ ] 2.2 The `clientLink` description in the register (portalSettings) names the several-clients rule (register + schema version bump).
- [ ] 3.1 The header organisation menu, after the boards lane draws it.
