# Tasks

- [x] T01 `ObjectAccountInvitations::resetFor` and `ObjectAccountService::reset`: mail the set-password link to an invited or active holder of the portal, nothing to anyone else.
- [x] T02 `PasswordResetRequestJob` and `PasswordResetController::request` with route `passwordReset#request`: same answer for every well-formed address, 404 without the account way in, 400 for a malformed address, rate limited.
- [x] T03 The in-page sign-in form's "Vergeten?" opens the portal's own reset form, never Nextcloud's lost-password page.
- [x] T04 Render the signed-out reset path on both conduction and commonground portals. (The signed-out render check on the demo is part of ConductionNL/portaliq#5303.)
