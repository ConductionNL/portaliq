## Context

`ObjectAccountService` finds or creates the Nextcloud user whose id is the address, provisions a
`nextcloud`-mode account through `NextcloudAccountProvisionerInterface`, and writes the object's
claims. It sets a random password from `ISecureRandom` and hands it back. The invitation flow of
the `email` and `organisation` account kinds (`PortalInvitationService`) mails a portaliq secret.

## Decisions

1. **Nextcloud's own set-password link, not portaliq's invitation secret.** A `nextcloud`-mode
   account signs in with the Nextcloud password, so the link must end in a Nextcloud password.
   Nextcloud's lost-password controller already issues a time-limited token (stored encrypted with
   `ICrypto` on the user's `core/lostpassword` preference) and serves the set-password form. The
   service creates that token the way `LostController` does and mails the link with portaliq's
   mailer template, so the mail names the portal and its address. No password is generated: a user
   created here gets an unguessable random password from `ISecureRandom` that nobody is told, and
   the link replaces it.
2. **The portal is a parameter.** The create ask and the availability ask take `portal`.
   `object_account_portal` stays as the default, so the KVK deployment keeps working unchanged.
3. **State from the account and the user.** `invited` = the account exists and the Nextcloud user
   never signed in (`getLastLogin() === 0`); `active` = signed in at least once; `none` = no
   account for that address on that portal. No new field is stored.
4. **Re-send is throttled.** `IThrottler` on `portaliq_object_account_resend`, keyed on the
   address, as Nextcloud throttles its own lost-password mail.
5. **The no-access page is the portal's sign-in page.** The session route redirects a browser to
   the portal's sign-in page with `?notice=no_portal_account`; an XHR still gets the JSON. The
   sentence names the organisation of the portal as whom to ask, never an operator.

## Risks

- Nextcloud's lost-password token format is not public API. The service goes through
  `\OC\Core\Controller\LostController`'s token generator only via `OCP` where it exists
  (`IVerificationToken` with the `lostpassword` subject); if that interface is missing on the
  running Nextcloud, the create answers `mail_not_sent` and writes nothing.
