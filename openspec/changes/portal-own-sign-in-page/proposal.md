# Residents sign in on the portal's own sign-in page

## Why

On 31 Dec 2026 "Mijn Zuiddrecht" sent a signed-out visitor to Nextcloud's `/login?redirect_url=/apps/portaliq/portal/api/session/nextcloud?...`, which shows the staff workplace login ("Inloggen bij de werkplek"). The same fault was seen on mijn.conduction.nl on 20 Dec 2026. Residents must sign in on a page in the portal's own house style; Nextcloud accounts stay underneath (decision Ruben, 31 Dec 2026; story portaliq#6047, epic .github#1298).

## What changes

- Every way into the own area (the header account link, a page of the own area, an "Inloggen" link on the site) opens the portal's sign-in page on the portal host. `session/nextcloud` is only the return step after the "Met een account" card has signed the visitor in.
- The card signs in without showing a Nextcloud page, also for a wrong password, which the card reports in "u" form while keeping the e-mail address.
- "Wachtwoord vergeten" asks for and sets a new password on portal pages; the mail links back to the portal host.
- Staff on the workplace host keep the workplace login.

## Impact

Amends `portal-nextcloud-account-login` and `portal-session-idle-and-sso`. Code: `src/site/lib/authApi.js` (the `nextcloud` way's href), `src/site/lib/wayLink.js`, `src/site/components/BrandHeader.vue`, `src/site/components/chrome/PasswordSignIn.vue`, `src/site/lib/passwordSignIn.js`, `lib/Controller/SessionController.php` (`nextcloud()`), `lib/Settings/sites/zuiddrecht.json`.
