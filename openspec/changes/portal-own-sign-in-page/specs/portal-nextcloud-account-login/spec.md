## ADDED Requirements

### Requirement: A signed-out resident always reaches the portal's own sign-in page

A signed-out visitor who asks for the own area, by any route, MUST be shown the portal's sign-in page on the portal host in the portal's theme. The browser MUST NOT be sent to the platform's `/login` page; `session/nextcloud` is only the return step after a successful sign-in on the portal's card.

#### Scenario: Every way in opens the portal's own sign-in page
- GIVEN a signed-out visitor on zuiddrecht.nl
- WHEN they press "Mijn Zuiddrecht" in the header, open a page of the own area, or press "Inloggen" anywhere on the site
- THEN the portal's sign-in page opens on the portal host, in the Zuiddrecht theme, with the ways in the portal offers (DigiD, eHerkenning, "Met een account"), and the browser is never sent to `/login?redirect_url=/apps/portaliq/portal/api/session/nextcloud...`
- @e2e portaliq-cms::every-way-in-opens-the-portals-own-sign-in-page (tests/e2e/mijn-kvk-password-sign-in.spec.ts, the account route for a signed-out browser); covered in part by tests/Unit/Service/Identity/NextcloudSignInTest.php::testASignedOutVisitorGoesToThePortalsOwnSignInPageNeverTheWorkplaceLogin and tests/Unit/Controller/SessionControllerTest.php::testNextcloudSignInSendsAnAnonymousVisitorToThePortalsOwnSignInPage (phpunit: the `session/nextcloud` route answers a signed-out browser with a 302 to the own area's sign-in page); the header and guard links are covered by the site specs, and the live check on the deployed build is still to do

#### Scenario: An account signs in on the card
- GIVEN a resident with a portal account (a Nextcloud account underneath)
- WHEN they fill e-mail address and password on the "Met een account" card and press "Inloggen"
- THEN they are signed in and land on the page they wanted, on the portal host, without seeing a Nextcloud page in between
- @e2e portaliq-cms::fenna-signs-in-on-mijn-kvk (tests/e2e/mijn-kvk-password-sign-in.spec.ts), and node tests/password-sign-in.spec.mjs for the outcome reading

#### Scenario: A wrong password stays on the portal page
- GIVEN the same card
- WHEN the password is wrong
- THEN the card says so in "u" form and keeps the e-mail address, on the portal's sign-in page
- @e2e portaliq-cms::a-wrong-password (tests/e2e/mijn-kvk-password-sign-in.spec.ts)

#### Scenario: Forgotten password in the portal's look
- GIVEN the card's "Wachtwoord vergeten" link
- WHEN the resident uses it
- THEN they ask for and set a new password on portal pages in the portal's house style; the mail they get links back to the portal host, with the token in the address fragment that the page removes on load
- @e2e exclude the set step is covered by tests/Unit/Service/Identity/PasswordSetTest.php, tests/Unit/Service/Identity/PasswordSetupLinkTest.php and tests/password-set.spec.mjs (the fragment is read and taken out of the address bar); the mail needs a live mailer, so no browser test runs it

#### Scenario: Staff keep the workplace login
- GIVEN the workplace host cloud.zuiddrecht.nl
- WHEN a member of staff signs in there
- THEN they see the workplace login as today
- @e2e exclude the workplace login is Nextcloud's own page and this change leaves it untouched; no new behaviour to test
