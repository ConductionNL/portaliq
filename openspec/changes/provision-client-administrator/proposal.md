# Proposal: an operator appoints a client's first administrator

## Why

keepiq lists a client's credential handovers only for a contact whose portal
account has `clientRole: administrator`: portaliq's `ClientContactsListener`
answers keepiq's `ClientContactsRequestedEvent` from that field, and keepiq's
portal gate refuses every other subject at its `role` check with a 404. The
role is written only by a team invite or a role change, and both need an
administrator already. On a fresh instance no account can reach that role, so
no client ever sees its handovers (found while rendering portaliq#5380).

## What changes

- `occ portaliq:account:provision <portal> <uid>` gains `--client-role`,
  `administrator` or `member`. After the account is provisioned, or found
  active, the command writes that role through `ClientTeamAccounts::setRole`,
  the same writer the team page uses, and says so.
- Any other value is refused before anything is provisioned.
- Without the option nothing about the role changes.

The operator who runs the command is the proof, as for `--verified-email`: the
command is occ-only, so only someone with shell access to the instance can
appoint an administrator this way.

## Out of scope

- A staff screen for client roles.
- Writing the `clientOrganisation` claim: the client link does that on sign-in
  when the contact's address matches.
