# Proposal: a resident signs in with a passkey on the account card

Board portaliq/SignIn draws "Inloggen met passkey" on the "Met een account" card. A resident with a passkey registered in Nextcloud presses it after typing their e-mail address, confirms on their device, and is signed in to the portal as after the password form.

The portal does not hold passkeys itself. It drives the instance's own passwordless sign-in (`/login/webauthn/start` and `/login/webauthn/finish`) with the same request token the password form posts, and on success sends the browser to the account route, which mints the portal session. A card turns the button on with `passkey` (its text) next to `form: password`; a browser without WebAuthn shows no button. Every failed ending shows the password form's own message.

Mijn Zuiddrecht turns it on. Its account card asks for the fields in the page once ConductionNL/portaliq#5747 is merged; until then the card stays a link and shows no button.

Refs ConductionNL/portaliq#5742
