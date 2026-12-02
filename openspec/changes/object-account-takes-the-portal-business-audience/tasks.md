# Tasks: object-account-takes-the-portal-business-audience

- [x] **T01**: `ObjectAccountService::provision()` takes the portal's `authentication.registration.businessAudience` when the ask names no audience (REQ-PIS-OBJ-003)
  - PHPUnit `ObjectAccountServiceTest::testThePortalsBusinessAudienceIsTheDefault`, `testTheAskedAudienceWins`
- [x] **T02**: Example site `mijn-kvk` names `registration.businessAudience: "business"`
- [ ] **T03**: Live: the account the clerk makes in dossiq signs in to Mijn KVK with audience `business` and lands on the company overview (NEEDS-LOCAL, lane KMC)
