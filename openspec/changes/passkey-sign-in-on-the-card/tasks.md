# Tasks

- [x] 1. Find how Nextcloud's passwordless WebAuthn login (`/login/webauthn/start`, `/login/webauthn/finish`) can be driven from the portal's own sign-in page: both routes are public, need the request token and the login name, and keep their state in the session, so the page posts to them with the token the password form already fetches.
- [x] 2. A `passkey` option on the account card (`modeLabels.nextcloud.passkey`) and the button on `PasswordSignIn`.
- [x] 3. Turn it on for Mijn Zuiddrecht.
