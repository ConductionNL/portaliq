# Proposal: leges-step-in-the-portal-journey

## Why

Shillinq's `leges-at-intake` task 2.2 asks for a `payment` step in an intake
journey: once an earlier step has written the application, the applicant sees
the fee from the published fee schedule, and `payAtIntake: required` holds
them until it is paid. nextcloud-vue has the step kind (`CnJourney`,
`registerJourneyPaymentRenderer`, nextcloud-vue#3211 and #3219) and its run
store now speaks OpenRegister's journey-run API (nextcloud-vue#3230).
Shillinq has the route that decides the step (`POST /api/journey/payment-step`,
shillinq#3672) and a renderer of its own that calls it from the browser.

On the portal that renderer cannot be used. The resident's browser holds a
portal bearer, not a Nextcloud session, and Ruben decided on 7 Dec 2026
(FINISH-ORDER DECISIONS 10:36:31Z, option (b)): portaliq bundles the payment
renderer and proxies to shillinq through its existing forward assertion, so
the browser never calls shillinq; one origin, portaliq's verified-session
forwarding and fail-closed scoping, no cross-app script loading.

## What changes

- **Renderer**: the site bundle registers its own renderer for `payment`
  steps of provider `shillinq` (`src/site/journey/`). It sends the step through
  the row-action forward portaliq already has,
  `POST /portal/api/collections/{register}/{schema}/{id}/actions/{action}`,
  for the object the earlier step wrote. That forward proves the resident owns
  the row, checks the action's trust and endpoint, and mints the signed
  `X-Portal-Subject` assertion; no new server route and no amount from the
  browser. The answer (`outcome`, `requestId`, `request`) becomes the step's
  outcome in the journey's vocabulary (`noFee`, `complete`, `blocked`,
  `unpriced`); anything else is a failure the resident can retry, never an
  outcome.
- **What shillinq declares** (shillinq, not built here): an endpoint row
  action `journeyPaymentStep`, attached to the collections whose objects carry
  a fee (REQ-WJE-004), whose endpoint verifies the assertion and answers what
  `JourneyPaymentStepController::evaluate` answers.
- **Mounting the journey** (later task): a portal page that mounts
  `CnJourney`, with the journey-run calls going through a portal-session
  proxy, since a resident is not a Nextcloud user.

## Impact

- New: `src/site/journey/paymentStep.js`, `PortalPaymentStep.vue`,
  `registerPaymentSteps.js`; one line in `src/site/main.js`.
- New (mounting, task 4): `lib/Controller/PortalJourneyRunController.php`,
  `lib/Service/Intake/PortalJourneyRuns.php` and its contract, four routes under
  `/portal/api/journeys/{journeyId}`; `src/site/journey/journeyPage.js`,
  `loadJourneyBundle.js`, `JourneyPage.vue` and the site page kind `journey` in
  `src/site/pages/registry.js`; the journey bundle `src/journey/journeyMain.js`
  (`js/portaliq-journey.js`, a fourth config in `webpack.site.js`).
- Test: `tests/journey-payment-step.spec.mjs` (`npm run check:journey-payment-step`),
  `tests/journey-page.spec.mjs` (`npm run check:journey-page`),
  `tests/Unit/Controller/PortalJourneyRunControllerTest.php`.
- No register or manifest change.
