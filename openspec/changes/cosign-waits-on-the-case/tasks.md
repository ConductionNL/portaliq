# Tasks: cosign-waits-on-the-case

- [x] **T01**: Submit writes the co-signer onto the case (`CaseCosign::prepare`, server value `intakeObligations`) and creates it at once; the portal hold stays for a destination without the field — PHPUnit `CaseCosignTest`, `PortalIntakeControllerTest::testACoSignedFormCreatesTheCaseThatWaitsOnTheCoSigner`, `::testADestinationWithoutTheFieldKeepsThePortalHold`
- [x] **T02**: The invitation links to the case's co-sign page (`#cosign=…&case=…&kind=…`); the submitter's acknowledgement carries the waiting line — PHPUnit `CaseCosignTest`, `PortalCosignFlowTest`
- [x] **T03**: The co-sign page opens, signs and refuses on the case through dossiq `obligations/open|settle` with the assertion and the code; the case app's refusals read as the portal's reasons — PHPUnit `CaseObligationGatewayTest`, `PortalCosignControllerTest`; node `tests/site-cosign.spec.mjs`
- [ ] **T04**: Live (with dossiq `obligations-placed-at-intake` Task 5): submit a co-signed form on a dossiq case type with `obligationKinds: cosign`, sign as a second DigiD, refuse, and a lapse
- [ ] **T05**: When no request waits in the portal queue on the demo hosts (`submit-creates-the-case-directly` 4.3): remove the portal hold (`PortalCosign` hold/sign/refuse/expire, `CosignDeadlineJob`, `HeldRequests`)
