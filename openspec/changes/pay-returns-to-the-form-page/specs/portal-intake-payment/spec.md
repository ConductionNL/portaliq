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
