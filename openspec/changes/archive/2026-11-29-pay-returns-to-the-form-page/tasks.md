# Tasks: pay-returns-to-the-form-page

Kind: code. Size S. Dependency of buildiq `forms-fee-on-submit` T07.

- [x] **T01**: The pay route accepts `returnRoute`. `PortalIntakePayments::returnRouteOr()` takes it when it is a plain site path, else the binding's route, and `returnUrl` is built from it (REQ-IPS-006).
  Verify: PHPUnit `PortalIntakePaymentsTest::testThePaymentReturnsToThePageThePayerCameFrom`, `testOnlyAPlainSitePathIsAReturnRoute`.
- [x] **T02**: `payIntake()` sends the route, and `IntakeFormBlock::pay()` passes `routeOfLocation(window.location, runtimeConfig())` (REQ-IPS-006).
  Verify: `node --test tests/pay-returns-to-the-form-page.spec.mjs`.
- [x] **T04**: The reference page asks the case app the payment state live (coordinator decision 29 Nov 2026, option c: dossiq `feeStatus`, dossiq#7196). The case type's `portalFee` may name a `statusAction`; for the signed-in owner of the object, `PortalIntakePayments::statusWithPayment()` forwards `{reference}` to that action in the subject's own manifest and shows its `paymentState` (`outstanding` reads unpaid). Nobody signed in, someone else's object, no status action, a failed call or `stale` leave the state the object holds. Register 0.136.0 (portalCaseType 0.5.0) (REQ-IPS-007).
  Verify: PHPUnit `PortalIntakePaymentsTest::testTheReturnPageReadsThePaymentStateLiveFromTheCaseApp`, `testTheCaseAppIsAskedOnlyForTheSignedInOwner`, `testAnAnswerThatIsNoNewsLeavesTheStoredState`; `PortalFeeTest::testTheCaseTypeMayNameTheActionThatAnswersThePaymentState`, `testACaseAppsPaymentStateBecomesWhatTheResidentReads`.
- [x] **T03**: Live: buildiq `forms-fee-on-submit` T07 walk (with the case type's `portalFee.statusAction` set to `feeStatus`) returns to the form page showing "Paid".
  Walked live 29 Nov 2026 18:43Z (NC 34.0.6 on MariaDB behind https, OpenRegister main, #3030, dossiq#7308, shillinq#3431, buildiq and integriq development): buildiq `tests/e2e/forms-fee-on-submit.spec.ts` 3 passed with `BUILDIQ_E2E_PAY_WALK=1`. The payer comes back to the form page, which shows "Betaald" read live through `feeStatus`.
