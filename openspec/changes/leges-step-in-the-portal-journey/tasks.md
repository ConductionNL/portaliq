# Tasks: leges-step-in-the-portal-journey

- [x] 1. Bundle the `payment` step renderer for provider `shillinq` in the site (`src/site/journey/`), sending the step through the row-action forward for the written subject and mapping the answer to the journey's outcome; register it from `src/site/main.js` (REQ-IPS-008)
- [x] 2. Node spec `tests/journey-payment-step.spec.mjs`: the request names the subject's row and the step's action, carries the run and the earlier request and never an amount; only the four outcomes become an outcome; a refusal, a transport failure or an unknown outcome is a retryable failure (REQ-IPS-008)
- [ ] 3. Shillinq declares the endpoint row action `journeyPaymentStep` attached to the fee-bearing collections, its endpoint verifying `X-Portal-Subject` and answering as `JourneyPaymentStepController::evaluate` (shillinq leges-at-intake 2.2; queued for the shillinq lanes)
- [ ] 4. A portal page mounts `CnJourney` for a published journey, with the journey-run calls (`/api/journeys/{id}/runs/answer|save|resume`) through a portal-session proxy; then a live run on the sandbox: written application, leges step, `required` holds until paid (REQ-IPS-008)
