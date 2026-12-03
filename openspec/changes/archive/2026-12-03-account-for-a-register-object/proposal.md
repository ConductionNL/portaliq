# Proposal: account-for-a-register-object

## Why

A clerk who registers a business wants to give that business a way into the portal straight
away, from the organisation's own page (KVK movie step 4, 2 Dec 2026: Sanne creates an account
for Bakkerij De Gouden Korst, Fenna Roelofs then signs in to the business portal with it).

Portaliq can already hold such an account: an active `portalAccount` in the `nextcloud` sign-in
mode, whose `subjectRef` is a Nextcloud user id (`an-app-provisions-a-nextcloud-account`). But
only an app's PHP can ask for one (the provision event), the Nextcloud user must exist first, and
nothing ties the account to the record it acts for. A clerk has no button for it.

## What changes

- **`POST /api/accounts/for-object`** (staff, action `portal.provision`): an account for a
  register object. The clerk names the object (`register`, `schema`, `objectId`), the portal and
  an e-mail address. Portaliq:
  1. reads the object as the clerk (OpenRegister RBAC applies), refusing an unknown one;
  2. finds the Nextcloud user whose id is the address, or creates it with a random initial
     password, the address as its e-mail and the person's name (else the object's name) as its
     display name;
  3. provisions the active `nextcloud`-mode account through the existing provisioner, with the
     portal's organisation and the asked audience (default `supplier`);
  4. writes the account's claims under `portaliq`: `organisationName` (the object's name, which the
     session already names), `objectRegister`, `objectSchema`, `objectId`, and every claim the
     caller maps from an object field (`claimFields`, e.g. `{"kvkNumber": "kvkNumber"}`).
  The answer carries the login name, the initial password ONCE (only for a user it created) and a
  sentence for the clerk's dialog.
- **`GET /api/accounts/for-object`** answers whether the clerk can create accounts here: the app
  setting `object_account_portal` names a published portal and the clerk holds the right. A
  button gates on it, so an instance that names no portal (Zuiddrecht, La Frankendesk) draws
  nothing new. A create without `portal` uses the named one.
- A user it created is deleted again when the provisioner refuses, so a refusal leaves nothing.
- Nothing is named after a register or a sector: the object's name comes from `nameField` or the
  first filled of `tradeName`, `naam`, `name`, `title`, `displayName`.

## How a deployment configures it (KVK)

dossiq's organisation page gets a header action that opens `CnActionDialog` with an e-mail field
and posts `{register: "dossiq", schema: "kvkCompany", objectId, audience: "supplier", claimFields:
{"kvkNumber": "kvkNumber"}}` to this route, visible when the GET answers `available`. The KVK
deployment sets `occ config:app:set portaliq object_account_portal --value=<kvk portal slug>`; that
portal declares the `nextcloud` sign-in mode.

## Decisions to confirm

- The initial password is shown once to the clerk, never stored or logged by portaliq, and never
  mailed. Nextcloud's own welcome mail (with a set-password link) needs the settings app's private
  mailer; the clerk passes the password on instead, as an administrator does today. A follow-up
  can mail a reset link once a public route for it exists.
- The Nextcloud user id is the e-mail address, lower-cased: the person knows it, and a second
  account for the same address finds the same user instead of a twin.

## Out of scope

- The portal pages that read the claims (`business-portal-overview`, lane KMC item 2).
- Withdrawing such an account (the existing account administration does that).
