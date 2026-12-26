## Why

Staff keep a client and its contacts in pipelinq. On 18 Dec Ruben decided how a contact gets into
the client's portal: the clerk presses "Portaalaccount aanmaken" on the contact on pipelinq's client
page (board conduction/PqCustomer), the contact gets a mail with a link to set their own password,
and the account is made on the portal the client uses. Today `POST /api/accounts/for-object` does
the account part, but it returns a random password to the clerk, and it only knows one portal, the
app setting `object_account_portal`. A Nextcloud user without a portal account who signs in sees the
raw JSON `{"error":"no_portal_account"}` (Ruben hit this on 18 Dec).

## What Changes

- **The portal comes from the ask.** `POST /api/accounts/for-object` takes the client's portal;
  `object_account_portal` stays as the default for an ask that names none. Availability answers per
  portal: `GET /api/accounts/for-object?portal=<slug>`.
- **An invitation instead of a password.** A user the route creates gets no password in the answer.
  Portaliq mails the address a set-password link through Nextcloud's own lost-password mechanism,
  with the portal's name and sign-in address in the mail. A user that already existed gets the same
  mail only when it has never signed in.
- **Pending until the first sign-in, re-send on demand.** The availability answer per object and
  address carries the account's state (`none`, `invited`, `active`), and
  `POST /api/accounts/for-object/resend` sends the link again. Refusals: `mail_not_sent`,
  `unknown_portal`, `mode_not_offered`, `conflict`, each with a Dutch and English sentence.
- **A page instead of raw JSON.** A Nextcloud user without a portal account lands on the portal's
  own sign-in page with a sentence that the account has no access to this portal yet and whom to
  ask.
- pipelinq draws the button and keeps the client's portal (its own change,
  `client-portal-account`); this change is portaliq's part.

## Boards

conduction/PqCustomer (contact row action "Portaalaccount aanmaken", "Uitnodiging opnieuw sturen",
state), commonground/Login and conduction/Login (the sign-in page with the no-access sentence).

## Impact

- `lib/Controller/ObjectAccountController.php`, `lib/Service/Identity/ObjectAccountService.php`,
  the session route's `no_portal_account` answer, the identity mailer's templates, l10n.
- Breaking for a caller that read `initialPassword` from the create answer: it is no longer sent.
  The only caller is the KVK example; its clerk's screen shows the "invitation sent" sentence
  instead.
