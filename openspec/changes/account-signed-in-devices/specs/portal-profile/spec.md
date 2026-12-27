## ADDED Requirements

### Requirement: The account page lists where the person is signed in (REQ-IPP-008)

The sign-in protection card MAY list, when its placement sets `showDevices`, every device the signed-in person is signed in on, read from their own sessions only (REQ-IWI-015). Each row MUST name the device and when it was last used. The current device MUST be marked "Dit apparaat" and carry no sign-out button; every other device MUST carry a "Log uit" button that signs out that device alone and reads the list again. When the list cannot be read the card MUST say so and keep the rest of the card. The account page of mijn-conduction MUST turn the list on in Dutch and in English, as board conduction/PtAccount draws it.

#### Scenario: Fatima sees her two devices
- GIVEN Fatima is signed in on her computer and on her phone
- WHEN she opens the account page on her computer
- THEN the Beveiliging card lists "Waar je bent ingelogd" with the computer marked "Dit apparaat" and the phone with a "Log uit" button
- @e2e exclude covered by tests/own-security.spec.mjs (node) until the signed-in render

#### Scenario: Fatima signs her phone out
- GIVEN the list shows her phone
- WHEN she presses "Log uit" beside it
- THEN only that device's session is revoked and the list is read again without it
- @e2e exclude covered by tests/own-security.spec.mjs (node) until the signed-in render

#### Scenario: The list cannot be read
- GIVEN the devices route does not answer
- WHEN the account page opens
- THEN the card says the devices could not be loaded and still shows the way in and the second step
- @e2e exclude covered by tests/own-security.spec.mjs (node)
