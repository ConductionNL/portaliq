## Why

A client of Mijn Conduction or Mijn Common Ground who signs in through the portal's password form
is signed in to Nextcloud and then refused with 403 `no_portal_account`. The Nextcloud way in only
mints a session for an existing account (REQ-NCL-003). The one exception is a resident group, and
the two client portals declare none. Even with a group, the provisioner stores the address as
unverified, and a client account is only linked to its contact (and so to its tickets) through a
verified address. So no client can use either client portal.

A registration group is the wrong door for clients. Whoever is in the group becomes a client of the
portal, and a Nextcloud user can change their own e-mail address, so that address proves nothing
about which organisation's contact they are. A client account has to exist before the first sign-in,
created by someone who knows who the client is.

## What Changes

- The provisioner of `an-app-provisions-a-nextcloud-account` takes an optional `verifiedEmail`.
  It defaults to false, so every existing caller (an app's provision event, the resident group)
  keeps storing the address unverified.
- New command `occ portaliq:account:provision --portal <slug> --uid <uid> [--audience client]
  [--email <address>] [--verified-email]`. It writes the active account through that provisioner,
  recorded as provisioned by `occ`. The address is the one given, else the user's Nextcloud address,
  and it is stored as verified only with `--verified-email`, where the operator vouches for it. The
  provisioner's refusals are kept: an address another account in the organisation holds, an unknown
  portal, a portal without the Nextcloud way in.
- Seeds and operators use the command. The staff provision and invitation endpoints stay as they
  are, for accounts whose subject is not a Nextcloud user.

## Impact

- `lib/Kernel/Contracts/NextcloudAccountProvisionerInterface.php`,
  `lib/Service/Identity/NextcloudAccountProvisioner.php`, `lib/Command/AccountProvision.php`,
  `appinfo/info.xml`.
- Spec `portal-nextcloud-account-login`: new REQ-NCL-009.
- The conduction demo seed (ConductionNL/workspace-demo) provisions its client users with the command.
