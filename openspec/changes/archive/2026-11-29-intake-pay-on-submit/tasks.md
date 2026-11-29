# Tasks: intake-pay-on-submit

## Before any code

- [x] **T01**: On a live instance with integriq's `log` payment provider, create a payment and read the `payment_intent` object by id through OpenRegister with RBAC off, as `PortalObjectReader` does. Record the register and schema slugs. Verification: the call and result in the PR body.
  > Run 28 Nov 2026 (Nextcloud 34 on MariaDB, OpenRegister main, integriq development, a `type: payment` source with `configuration.provider: log`): `POST /apps/integriq/api/payments` answered `paymentIntentId`, `paymentStatus: open` and a sandbox `checkoutUrl`; `ObjectService::find()` with RBAC and multitenancy off read it at register **`integriq`**, schema **`payment_intent`**, field `paymentStatus` (`open`). Register `openconnector` does not exist, so `PortalPaymentIntents::REGISTER` now names `integriq`. Since decision 181 the pay route reads the case's `destination.paymentField` and stores no intent, so this reader is not wired today.

## Declarations

- [x] **T02**: `portalCaseType.portalFee` (`amount`, `currency`, `description`, `payAction`), `portalIntakeSubmission.paymentIntentId`, `portal.paymentHosts` in `lib/Settings/portaliq_register.json`, with a register version bump (REQ-IPS-001, REQ-IPS-004). Verification: the register import test.
- [x] **T03**: The render payload carries the declared fee; a fee-bearing binding requires `substantial` (REQ-IPS-001, REQ-IPS-002). Verification: `PortalFormBindingResolverTest::testFeeRequiresSession`.

## The pay route

- [x] **T04**: `PortalIntakeController::pay()` and route `POST /portal/api/intake/pay`: 401, 404, 409, 403, server-built body, forward, host check, store `paymentIntentId` (REQ-IPS-001, REQ-IPS-003, REQ-IPS-004). Verification: `PortalIntakeControllerTest::testPayForwardsTheDeclaredAmount`, `::testForeignReferenceIs404`, `::testPaidSubmissionIs409`, `::testUndeclaredCheckoutHostIsRefused`.
- [x] **T05**: `status()` adds `payment.state` from the `payment_intent` object (REQ-IPS-005). Verification: `PortalIntakeControllerTest::testStatusReadsPaymentFromTheIntent`, `::testQueryStringDoesNotSetPaymentState`.

- [x] **T09**: A form's served `fee` (buildiq `forms-fee-on-submit` T05) sets the amount, currency and description; the case type keeps `payAction` (decision 25 Nov 2026 13:50 CET). `PortalFee::forBinding()` takes the form, the resolver passes the form it renders, and the catalogue and the pay route look the form up only when the case type declares a fee (REQ-IPS-001). Verification: `PortalFeeTest::testTheFormsFeeReplacesTheAmountAndKeepsThePayAction`, `::testAFormFeeWithoutAPayActionIsNoFee`, `PortalIntakePaymentsTest::testThePayRouteChargesTheFormsFee`, `PortalFormBindingResolverTest::testTheRenderCarriesTheFormsFee`.

## The screen

- [x] **T06**: The fee line, "Pay {amount} now", top-window navigation from the embed (its Vue `EmbeddedForm.vue`, not the React one), the return page states and the sign-in message on the confirmation surfaces (REQ-IPS-002, REQ-IPS-005). Verification: `tests/intake-pay.spec.mjs`. The embed frame is not changed (it renders its own confirmation) and the Playwright run with a stub case app is not run: needs a live instance.
  - Spec written 28 Nov 2026: `tests/e2e/intake-pay-on-submit.spec.ts` (the four REQ-IPS-001/002/005 scenarios that name it). The anonymous sign-in message and the status route's payment state run on any instance with dev-login; the sent request with its fee and the return page need a `substantial` session (`PORTALIQ_E2E_SUBSTANTIAL_BEARER`, `PORTALIQ_E2E_SUBSTANTIAL_SUBJECT`) and are skipped without one. Not run.
  - Run live 28 Nov 2026 (Nextcloud 34 on MariaDB, OpenRegister main, portaliq/buildiq/integriq development, seeded by `tests/e2e/ci-seed.sh`; the `substantial` session minted in the sandbox through `PortalSessionService::issueSession()`): 4 of 5 green. Fixed on the way: the spec seeded the form's `typeValue` with the case type's slug while the resolver matches the case type object's id (`no_published_form_for_audience`), and filled `intake-field-…` through an inner `input` while a text field carries the test id itself; the APP red was the return page: `lookUpStatus()` sent no bearer, so the status route (bearer-gated by `PortalAuthMiddleware`) answered 401 and the page never showed Paid or failed. It now sends the resident's bearer. Still red: the anonymous visitor's sign-in message, because `PortalAuthMiddleware` gates the `form` route without a session (left out of the 25 Nov catalogue/address decision); queued as a question.
  - 29 Nov 2026: decided (28 Nov, option a): `PortalIntakeController::form` joins `PortalAuthMiddleware::PUBLIC_READS` with its own `#[AnonRateLimit(60/60)]`; the render keeps deciding per binding what a session needs, so a signed-out visitor of a sign-in form gets the 401 `sign_in_required` body with the fee that the sign-in message reads. Verification: `PortalAuthMiddlewareTest::testTheIntakeFormRenderAnswersWithoutASession`. The e2e scenario is not re-run here.

## Docs, strings and validation

- [x] **T07**: English and Dutch strings ("This request costs {amount}.", "Pay {amount} now", "Paid", "Not paid yet", "The payment failed", "We cannot show the payment yet", "You cannot pay right now. Try again later.", "Log in to submit this request. It has a fee of {amount}."); a docs page for administrators on `paymentHosts` and for case app authors on `portalFee`. Verification: `npm run lint`, `test:l10n`.
- [x] **T08**: `openspec validate intake-pay-on-submit --strict`. Valid once the spec's `status` frontmatter, which strict validation reports as text above the first section, was removed.

## Build notes

- The fee, the allowed checkout host and the payment states live in `PortalFee`; the payment record is read by `PortalPaymentIntents`. Both are optional constructor arguments of `PortalIntakeController`, so a portal without them offers no payment.
- The administrator docs page is `docs/operations/intake-payment.md`.
- The admin settings page for `paymentHosts` is not built; the list is edited on the portal object.
