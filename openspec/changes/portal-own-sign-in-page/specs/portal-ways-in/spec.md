## ADDED Requirements

### Requirement: A client sets the new password on the portal's own sign-in page

The mail's link SHALL open the portal's sign-in page on the portal host with the account and the token in the address fragment (`/mijn#resetUser=&resetToken=`), in the fragment so no server log or referrer holds it, and the page SHALL take it out of the address bar on load, and the page SHALL ask for the new password in its own card. `POST /portal/api/identity/password-reset/set` SHALL take the account, the token and the new password, check the token as Nextcloud's own lost-password verification token (its expiry, single use and tie to the e-mail address stay the platform's), and set the password. It SHALL answer `{done: true}` on success, 400 `invalid_link` for an unknown account or a bad, expired or used token (the same answer for each), 422 `password_refused` when the platform's password rules refuse the password (the token is then kept for another try), and 404 `mode_not_offered` on a portal without the `nextcloud` mode. It SHALL be rate limited per client. A portal without a verified domain keeps Nextcloud's own link.

#### Scenario: A good link sets the password
- GIVEN Fenna has a mailed link whose token is good
- WHEN she posts a password the platform accepts
- THEN the answer is `{done: true}`, the password is set and the token is used up
- @e2e exclude covered by PasswordSetTest::testAGoodLinkSetsThePasswordAndUsesTheTokenUp and PasswordResetControllerTest::testTheSetStepAnswersEachOutcome (phpunit)

#### Scenario: A bad link
- GIVEN an unknown account, or a token that is wrong, expired or used
- WHEN a password is posted
- THEN the answer is 400 `invalid_link` and nothing is set
- @e2e exclude covered by PasswordSetTest::testAnUnknownAccountOrEmptyInputIsInvalid and PasswordSetTest::testARejectedTokenIsInvalidAndSetsNothing (phpunit)

#### Scenario: A refused password keeps the link
- GIVEN a good link
- WHEN the platform's password rules refuse the password
- THEN the answer is 422 `password_refused` and the token still works
- @e2e exclude covered by PasswordSetTest::testARefusedPasswordKeepsTheToken (phpunit)

#### Scenario: A portal without accounts
- GIVEN a portal that does not offer the `nextcloud` mode
- WHEN a password is posted
- THEN the answer is 404 `mode_not_offered` and the password check never runs
- @e2e exclude covered by PasswordResetControllerTest::testTheSetStepIsNotFoundOnAPortalWithoutAccounts (phpunit)
