## ADDED Requirements

### Requirement: A client resets the password from the portal's own sign-in page

A portal whose account way in asks for its fields in the page SHALL offer its own reset:
`POST /portal/api/identity/password-reset` SHALL take an address, answer `{sent: true}` for every
well-formed address whether or not it has an account, and queue one job that mails Nextcloud's
set-password link to the address's holder when that holder has an invited or active account in the
portal's organisation. It SHALL NOT mail anyone else, SHALL answer 404 `mode_not_offered` on a portal
without the `nextcloud` mode and 400 `invalid_email` for a malformed address, and SHALL be rate
limited per client. The sign-in form's "Vergeten?" SHALL lead to this reset, never to Nextcloud's
lost-password or login page.

#### Scenario: A holder asks for a reset
- **GIVEN** an active account `fenna@example.org` on portal `mijn-conduction`
- **WHEN** `fenna@example.org` is posted to the reset from that portal
- **THEN** the answer is `{sent: true}` and one job is queued
- **AND** the job mails Fenna a fresh set-password link that names the portal

#### Scenario: An unknown address
- **WHEN** an address without an account on the portal is posted
- **THEN** the answer is the same `{sent: true}` and no mail leaves

#### Scenario: A portal without accounts

<!-- @e2e exclude covered by PasswordResetControllerTest::testAPortalWithoutAccountsAnswersNotFound (phpunit) -->

- **GIVEN** a portal that does not offer the `nextcloud` mode
- **WHEN** an address is posted
- **THEN** the answer is 404 `mode_not_offered` and nothing is queued
