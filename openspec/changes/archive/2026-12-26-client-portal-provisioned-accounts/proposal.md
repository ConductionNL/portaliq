## Why

Measured on 14 Dec 2026 on the conduction demo (portaliq main 0ab89169): a client of Mijn Conduction signs in through the portal's password form, Nextcloud accepts the password, and the portal answers 403 `no_portal_account`. The two client portals (`mijn-conduction`, `mijn-commonground`) name no `registration.residentGroup` or `businessGroup`, so REQ-NCL-003 admits nobody, as written. Even a group would not help: the provisioner stores the user's address unverified, and the client link (client-organisation-users) matches only a verified address to a pipelinq contact, so the client would see no tickets.

A group is also the wrong door for a client portal. A Nextcloud user can change their own e-mail address, so that address proves nothing, and matching it would let one client claim another organisation's contact.

## What Changes

- Staff provisions the client before the first sign-in. New command `occ portaliq:account:provision <portal> <uid> [--audience=client] [--email=<address>] [--verified-email]` writes the active account (`subjectRef` the user id, the portal's organisation) through the existing Nextcloud account provisioner. It is idempotent and refuses everything the provisioner refuses.
- `--verified-email` is the operator's word that the address in `--email` belongs to this person. Only then is the address stored verified. The command refuses the flag without `--email`, so the user's own Nextcloud address is never taken as verified. An app's provision event keeps storing it unverified.
- No change to REQ-NCL-003: sign-in still only finds an existing account. The portals stay without a registration group.

## Impact

- `NextcloudAccountProvisioner(Interface)::provision` gets an optional `verifiedEmail` (default false), so no caller changes.
- New `lib/Command/AccountProvision.php`, registered in `appinfo/info.xml`.
- Seeds and operators (the conduction demo's `seed.sh`) use the command for their client accounts.
