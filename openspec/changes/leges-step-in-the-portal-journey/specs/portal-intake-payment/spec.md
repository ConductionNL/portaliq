# portal-intake-payment Delta: leges-step-in-the-portal-journey

**Status**: draft
**Scope**: the `payment` step of an intake journey on the portal site (ADR-085 Decision 8, shillinq leges-at-intake 2.2, decision 7 Dec 2026 10:36:31Z option (b)).

## ADDED Requirements

### Requirement: A journey's payment step is answered through the portal's own forward (REQ-IPS-008)

The portal site SHALL render a `payment` journey step of provider `shillinq` with a renderer of its own bundle. The renderer SHALL ask for the step's outcome through the portal's row-action forward for the object an earlier step wrote (`POST /portal/api/collections/{register}/{schema}/{id}/actions/{action}`, `action` from the step, default `journeyPaymentStep`), so the resident's browser never calls shillinq and the forward proves the row and signs the subject assertion. The request SHALL carry the run id and the request id the run recorded for the step before, and SHALL NOT carry an amount. Only a 2xx answer naming `noFee`, `complete`, `blocked` or `unpriced` SHALL become the step's outcome; any other answer SHALL keep the resident on the step with a retry.

#### Scenario: The fee is looked up for the written application
- **GIVEN** a journey whose earlier step wrote application `A` in register `r`, schema `s`
- **WHEN** the resident reaches its `payment` step of provider `shillinq`
- **THEN** the site posts to `/portal/api/collections/r/s/A/actions/journeyPaymentStep` with the portal bearer, the run id and no amount
- **AND** the answer's outcome and request id become the step's outcome

#### Scenario: A refused or failed lookup is no outcome
- **GIVEN** the forward answers 403, 502 or an outcome outside the four
- **WHEN** the step renders the answer
- **THEN** no outcome is emitted and the resident can try again

#### Scenario: A required fee holds the resident until paid
- **GIVEN** the step answers `blocked`
- **WHEN** the resident has paid and checks again
- **THEN** the next answer `complete` becomes the step's outcome
