# Tasks: client account invitation

- [x] 1. `portal` on the create and availability asks of `/api/accounts/for-object`; `object_account_portal` as the default. Verify: PHPUnit `ObjectAccountServiceTest`, `ObjectAccountControllerTest`.
- [x] 2. No password in the create answer; a set-password link mailed through `IVerificationToken` (`lostpassword`) and the identity mailer's template `password-setup`, sent by `AccountInvitation` for a user who never signed in; `503 mail_not_sent` when it does not leave (the account stays for a re-send). Verify: PHPUnit `AccountInvitationTest`, `PasswordSetupLinkTest`, `PortalIdentityMailerTest`, `ObjectAccountServiceTest`, `ObjectAccountControllerTest`; mail caught in a local Nextcloud still to do.
- [x] 3. Account state per address (`none`, `invited`, `active`) on the availability answer (`?email=`), and `POST /api/accounts/for-object/resend` behind `portal.provision`, throttled per address (3 an hour, Nextcloud's `ILimiter`), refusals `unknown_account` 404, `already_active` 400, `throttled` 429, `mail_not_sent` 503 (`ObjectAccountInvitations`). Verify: PHPUnit `ObjectAccountInvitationsTest`, `ObjectAccountControllerTest`.
- [x] 4. Refusal sentences in en and nl in `l10n/source`; `npm run l10n:build`. Verify: `npm run check:l10n-js`.
- [ ] 5. The session route sends a browser without a portal account to the portal's sign-in page with the no-access sentence. Verify: PHPUnit, node spec for the sign-in page, a screenshot.
- [ ] 6. Merge order: this change first, then pipelinq `client-portal-account`. Verify: both PR bodies say so.
