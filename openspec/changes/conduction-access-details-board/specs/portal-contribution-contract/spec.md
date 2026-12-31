## ADDED Requirements

### Requirement: mijn-conduction's access details page carries the board's summary, highlight and recipients

The own area of portal `mijn-conduction` SHALL draw, on keepiq's `credentialHandovers` page, a
summary line above the list that counts the handovers that wait, rotate and have expired, a
"Staat klaar" highlight filled from the first handover that waits with a button that opens its
reveal action, and under "Wie mag bekijken" the distinct recipients of the handovers, in Dutch and
in English.

#### Scenario: Summary line
- **GIVEN** portal `mijn-conduction` and two handovers with status `sent`, one `rotation_requested` and one `expired`
- **WHEN** the access details page is opened
- **THEN** above the list stands "Staat klaar: 2 · Rotatie loopt: 1 · Verlopen: 1"; in English "Ready: 2 · Rotation running: 1 · Expired: 1"
- @e2e exclude covered by tests/conduction-access-details.spec.mjs (node)

#### Scenario: Staat klaar highlight
- **GIVEN** the first handover with status `sent` is "API-sleutel", expiring on 30 December 2026
- **WHEN** the access details page is opened
- **THEN** above the list stands "Staat klaar" with "API-sleutel, verloopt" and the date, the warning to open the password vault first, and the button "Nu bekijken" that opens `revealCredential` for that row; nothing is drawn when no handover waits
- @e2e exclude covered by tests/conduction-access-details.spec.mjs (node); the reveal dialog needs a signed-in client stack

#### Scenario: Who may view
- **GIVEN** handovers whose recipients are Anna de Wit and Bram Smit
- **WHEN** the access details page is opened
- **THEN** "Wie mag bekijken" reads "Contactpersonen met de rol beheer: Anna de Wit en Bram Smit."; in English "Contacts with the administrator role: Anna de Wit and Bram Smit."
- @e2e exclude covered by tests/conduction-access-details.spec.mjs (node)
