# portal-intake-payment Specification

**Status**: implemented
**Scope**: portaliq
**OpenSpec changes**:

- [intake-pay-on-submit](../../changes/archive/2026-11-29-intake-pay-on-submit/) _(archived 2026-11-29)_

## Purpose

A resident pays the fee for a request as part of submitting it, and sees
whether the payment went through. The case app sets the fee and takes the
payment through integriq; portaliq shows it and forwards. Buildiq matrix row
`form-payment` (TenderNed 382064) and portaliq matrix row `cmp-int-pay`.

## Requirements

### Requirement: The fee comes from the case type (REQ-IPS-001)

Portaliq SHALL read a request's fee only from `portalCaseType.portalFee` of
the binding's case type. The amount forwarded to the case app SHALL be the
declared amount, and any amount in the request body SHALL be ignored.

When the published form the binding resolves to serves its own `fee`
(buildiq `forms-fee-on-submit`, REQ-OBRF-010), the form's `amount`,
`currency` and `description` SHALL replace the case type's, and the
`payAction` SHALL still come from the case type's `portalFee`. A form fee on a
case type that declares no `payAction` SHALL be no fee: there is nothing to
take the payment. The form page, the catalogue and the pay route SHALL all
read the same fee.

#### Scenario: A resident sees the declared fee
- **GIVEN** a parking permit form whose case type declares a fee of 38.50 EUR
- **WHEN** a signed-in resident submits it
- **THEN** the confirmation says "Deze aanvraag kost € 38,50" and offers "Nu € 38,50 betalen"
- e2e: `tests/e2e/intake-pay-on-submit.spec.ts`

#### Scenario: The browser cannot lower the fee
- **GIVEN** the same form
- **WHEN** a crafted pay request carries `amount: "0.01"`
- **THEN** the case app receives `amount: "38.50"`
- @e2e exclude Tamper assertion on a crafted body; pinned by PortalIntakeControllerTest::testPayForwardsTheDeclaredAmount

#### Scenario: A form's own fee is the fee
- **GIVEN** a case type whose `portalFee` declares 38.50 EUR and `payAction` `create-payment`
- **AND** the published form for it serves `fee` 25 EUR "Leges standplaats"
- **WHEN** a signed-in resident opens the form, reads the catalogue entry and pays
- **THEN** all three show and forward 25.00 EUR "Leges standplaats" through `create-payment`
- @e2e exclude Fee resolution between two declarations; pinned by PortalFeeTest::testTheFormsFeeReplacesTheAmountAndKeepsThePayAction and PortalIntakePaymentsTest::testThePayRouteChargesTheFormsFee

### Requirement: A fee-bearing form asks the visitor to sign in first (REQ-IPS-002)

A binding whose case type declares a fee SHALL require a portal session at
`substantial` trust. An anonymous visitor SHALL see "Voor deze aanvraag betaalt u
{amount} leges." and "Log eerst in." before the first question.

#### Scenario: An anonymous visitor is asked to sign in
- **GIVEN** a visitor without a session on a fee-bearing form
- **WHEN** the form loads
- **THEN** they see the sign-in message with the amount and no questions
- e2e: `tests/e2e/intake-pay-on-submit.spec.ts`

### Requirement: Only the submitter can pay, once (REQ-IPS-003)

`POST /portal/api/intake/pay` SHALL return 401 without a session, 404 when
the reference is not the subject's own, 409 when the case type declares no
fee or the submission is already paid, and 403 when the declared pay action
is not in the subject's own manifest. It SHALL forward nothing on any of
these.

#### Scenario: A resident cannot pay for someone else's request
- **GIVEN** two residents and a reference that belongs to the first
- **WHEN** the second calls the pay route with it
- **THEN** the response is 404 and nothing is forwarded
- @e2e exclude Server-side refusal; pinned by PortalIntakeControllerTest

### Requirement: The portal redirects only to a declared payment host (REQ-IPS-004)

The pay route SHALL return a `checkoutUrl` only when it uses `https` and its
host is in the portal's `paymentHosts`. Any other URL SHALL give 502
`payment_unavailable`, and the resident SHALL see "U kunt nu niet betalen" with
"Probeer het later opnieuw." (board BetalingResultaat).

#### Scenario: A checkout on an unknown host is refused
- **GIVEN** a portal whose `paymentHosts` is `["www.mollie.com"]` and a case app that returns `https://pay.example.org/checkout`
- **WHEN** the resident presses "Pay now"
- **THEN** they stay on the portal and see "U kunt nu niet betalen" and "Probeer het later opnieuw."
- @e2e exclude Redirect guard; pinned by PortalIntakeControllerTest::testUndeclaredCheckoutHostIsRefused

### Requirement: The result is read from the payment record (REQ-IPS-005)

The status route SHALL report the payment state read from integriq's
`payment_intent` object for the submission's `paymentIntentId`, and the
return page SHALL show "Paid", "Not paid yet", "The payment failed" or "We
cannot show the payment yet". A query-string status SHALL NOT change what is
shown.

#### Scenario: A resident comes back after paying
- **GIVEN** a resident whose payment intent reads `paid`
- **WHEN** they land on the return page
- **THEN** the page shows their reference and "Paid"
- e2e: `tests/e2e/intake-pay-on-submit.spec.ts`

#### Scenario: A resident who cancelled can pay again
- **GIVEN** a resident whose payment intent reads `canceled`
- **WHEN** they land on the return page
- **THEN** the page shows "The payment failed" and "Pay now"
- e2e: `tests/e2e/intake-pay-on-submit.spec.ts`

### Requirement: The payment returns to the page the resident paid from (REQ-IPS-006)

"Pay now" SHALL send the site route of the page the resident is on with the reference. The pay route SHALL build the return address from the portal's own site address with that route when it is a plain site path (letters, digits, `-` and `_`, separated by `/`, at most 512 characters). With no route, or with any other value, it SHALL use the binding's route. No amount SHALL be taken from the browser.

#### Scenario: Back on the form page after paying

- **GIVEN** a form bound on route `aanvragen/evenement` and shown on the site page `/e2e/evenement`
- **WHEN** the resident pays from that page
- **THEN** the payment returns to `?route=/e2e/evenement&reference=<reference>` on the portal's site address

#### Scenario: A route that is not a plain path is ignored

- **GIVEN** a pay call whose `returnRoute` is `https://evil.example/` or `/a/../b`
- **WHEN** the return address is built
- **THEN** it uses the binding's route on the portal's site address

### Requirement: The return page reads the payment state live from the case app (REQ-IPS-007)

A case type's `portalFee` MAY name a `statusAction`: the id of an endpoint action in the case app's contribution that answers `{paymentState}` for a reference (coordinator decision 29 Nov 2026, option c; dossiq `feeStatus`). When the signed-in subject asks the status of their own object, and the binding stamps that subject on it, the portal SHALL forward only `{reference}` to that action in the subject's own manifest and report its `paymentState` (`paid` reads paid, `outstanding` unpaid). The portal SHALL NOT ask it for anyone else, and SHALL keep the state the object holds when no status action is named, the call fails, or the answer is unreadable or `stale`. The state SHALL never be read from the address the resident returned on.

#### Scenario: Back from paying, the page says paid at once

- **GIVEN** a case type whose `portalFee.statusAction` is `feeStatus`, and the resident's case still holds `outstanding`
- **AND** the case app answers `feeStatus` with `paymentState` `paid`
- **WHEN** the resident, signed in, comes back on the form page with their reference
- **THEN** the status reports the payment as `paid`

#### Scenario: A stale ledger is no news

- **GIVEN** the case app answers `paymentState` `stale`
- **WHEN** the status is asked
- **THEN** it reports the state the case holds, never `paid`

#### Scenario: Nobody signed in is never forwarded

- **GIVEN** no portal session
- **WHEN** the status of a reference is asked
- **THEN** the case app is not asked, and the state the case holds is reported
