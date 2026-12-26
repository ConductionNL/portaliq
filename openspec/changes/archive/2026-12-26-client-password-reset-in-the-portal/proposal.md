# Client password reset in the portal

## Why
A client of a portal that signs in with an account (`nextcloud` mode with the fields in the page)
pressed "Vergeten?" and landed on Nextcloud's own login page, the staff login ("Log in op je
werkplek, Voor medewerkers van ..."). A client must never see that page (env-portal-match-1220,
boards conduction/PtSignIn and commonground/PtSignIn).

## What changes
- `POST /portal/api/identity/password-reset {email}`: anonymous, rate limited, answers `{sent: true}`
  for every well-formed address and queues one job; the job mails a fresh set-password link to an
  invited or active holder of the portal, the same Nextcloud link a new holder gets
  (client-account-invitation REQ-PIS-OBJ-005). Nothing is mailed to anyone else.
- The portal's in-page sign-in form shows "Vergeten?" as its own small form (address, send, a calm
  confirmation that says nothing about whether the address has an account) instead of a link to
  Nextcloud's lost-password page.

## Not in this change
- Passwords stay Nextcloud's (ADR-005): the link opens Nextcloud's own set-password form.
- Staff sign-in is unchanged.
