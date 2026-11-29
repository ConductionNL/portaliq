# Delta: portal-intake-payment

## ADDED Requirements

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
