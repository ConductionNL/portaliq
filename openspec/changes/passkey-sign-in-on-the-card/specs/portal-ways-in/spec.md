## ADDED Requirements

### Requirement: A resident may sign in with a passkey on the account card

An account card that asks for its fields in the page (`form: password`) and names a `passkey` text SHALL show a passkey button with that text in a browser that supports WebAuthn. The button SHALL sign the resident in through the instance's own passwordless sign-in for the login name typed on the card and SHALL then return through the account route, as the password form does. A card without `passkey`, or a browser without WebAuthn, SHALL show no passkey button. A passkey sign-in that does not end signed in SHALL show the password form's own failure message and change nothing else.

#### Scenario: A resident signs in with a passkey
- **GIVEN** a portal account with a passkey registered in Nextcloud
- **WHEN** the resident presses "Inloggen met passkey" on the account card and confirms on their device
- **THEN** they are signed in to the portal, as after the password form

#### Scenario: No passkey support offers no button
- **GIVEN** a portal whose account card does not turn passkeys on, or a browser without WebAuthn
- **WHEN** the sign-in page loads
- **THEN** the account card shows no passkey button

#### Scenario: A failed passkey sign-in says so plainly
- **GIVEN** a resident who cancels or whose passkey is not known
- **WHEN** the passkey sign-in ends
- **THEN** the card shows the same failed-sign-in message as the password form, and nothing else changes
