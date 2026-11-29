# Tasks: pay-returns-to-the-form-page

Kind: code. Size S. Dependency of buildiq `forms-fee-on-submit` T07.

- [x] **T01**: The pay route accepts `returnRoute`. `PortalIntakePayments::returnRouteOr()` takes it when it is a plain site path, else the binding's route, and `returnUrl` is built from it (REQ-IPS-006).
  Verify: PHPUnit `PortalIntakePaymentsTest::testThePaymentReturnsToThePageThePayerCameFrom`, `testOnlyAPlainSitePathIsAReturnRoute`.
- [x] **T02**: `payIntake()` sends the route, and `IntakeFormBlock::pay()` passes `routeOfLocation(window.location, runtimeConfig())` (REQ-IPS-006).
  Verify: `node --test tests/pay-returns-to-the-form-page.spec.mjs`.
- [ ] **T03**: Live: buildiq `forms-fee-on-submit` T07 walk returns to the form page showing "Paid".
