## Tasks

- [x] `derivedClaims` in the client link config, malformed entries left out (REQ-CLD-001)
- [x] `ClientDerivedClaims` reads the one record carrying the client and clears the claim otherwise
- [x] `ClientContactLink::refresh` writes each derived namespace and puts it on the account
- [x] mijn-commonground and mijn-conduction derive `shillinq.customerMasterId`
- [x] `portal` schema describes `clientLink.derivedClaims`, register 0.278.0
- [x] Unit tests: `ClientDerivedClaimsTest`
- [ ] Render the invoices page signed in at 1440 and 390 px and compare with board PtInvoices (portaliq#5268)
