# Tasks: client account invitation

- [x] 1. `portal` on the create and availability asks of `/api/accounts/for-object`; `object_account_portal` as the default. Verify: PHPUnit `ObjectAccountServiceTest`, `ObjectAccountControllerTest`.
- [ ] 2. No password in the create answer; a set-password link mailed through `IVerificationToken` (`lostpassword`) and the identity mailer's new template `object-account-invitation`. Verify: PHPUnit, mail caught in a local Nextcloud. (2a done: `PasswordSetupLink` makes Nextcloud's own lost-password link, `PasswordSetupLinkTest`; 2b done: the mail template `password-setup` whose button is that link, `PortalIdentityMailerTest`; 2c, calling both from `ObjectAccountService` and dropping `initialPassword`, is next.)
- [ ] 3. Account state per address (`none`, `invited`, `active`) on the availability answer, and `POST /api/accounts/for-object/resend`, throttled. Verify: PHPUnit.
- [ ] 4. Refusal sentences in en and nl in `l10n/source`; `npm run l10n:build`. Verify: `npm run check:l10n-js`.
- [ ] 5. The session route sends a browser without a portal account to the portal's sign-in page with the no-access sentence. Verify: PHPUnit, node spec for the sign-in page, a screenshot.
- [ ] 6. Merge order: this change first, then pipelinq `client-portal-account`. Verify: both PR bodies say so.
