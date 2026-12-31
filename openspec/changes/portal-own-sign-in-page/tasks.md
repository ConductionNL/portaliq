# Tasks

- [x] Find every place that sends a signed-out visitor to `session/nextcloud` and from there to Nextcloud's `/login` (header account link, own-area guard, `authApi.js` `nextcloud` href, `SessionController`) and send them to the portal's sign-in page instead; `session/nextcloud` stays only as the return step after a successful sign-in. Done for `SessionController::nextcloud()` (a signed-out browser goes to the own area's sign-in page, `NextcloudSignIn::signInPageRedirect`, NextcloudSignInTest); the header account link, the own-area guard and the `authApi.js` hrefs already lead to the page when the way has its fields in it (`wayLinkHref`), still to be checked against the deployed build.
- [x] Make sure the card's password form (`PasswordSignIn.vue`, `passwordSignIn.js`) signs in without showing Nextcloud's page, also when the account has a second step; decide in design.md what a second step shows. Done: the card posts with fetch and reads the outcome (`loginOutcome`); design.md decides the second step.
- [ ] A portal reset-password flow (ask, mail, set) on portal pages, built on Nextcloud's lost-password backend, with the mail link on the portal host.
- [ ] `lib/Settings/sites/zuiddrecht.json`: the header account link and the own-area guard point at the sign-in page; texts in "u" form.
- [ ] Tests.
