## Why

stackiq gives each supplier contact a Nextcloud account and wants that contact to sign in through
Portaliq, so stackiq can retire the old single-page app flows (accepting claimed usage, the sign-in
links in its mails). The `nextcloud` sign-in mode needs an active portal account whose `subjectRef`
is the Nextcloud user id, and the provision event can write one (`an-app-provisions-a-nextcloud-account`).
But the event also asks for the organisation slug of the portal, and stackiq does not know it: it
only knows which portal its contacts sign in to, a setting of its own. Reading Portaliq's portal
objects to find the slug would couple stackiq to Portaliq's register.

## What Changes

- With `nextcloudUid` and `portal`, the provision event may leave `organisation` empty. Portaliq then
  takes the organisation of that published portal, read fresh when the memoised list does not have
  the portal or has it unbound, and provisions exactly as before.
- New refusals on that path only: `unknown_portal` when no published portal has the slug,
  `no_organisation` when the portal is bound to none.
- A dispatcher that names the organisation keeps today's behaviour, `portal_mismatch` included.

## Impact

- `NextcloudAccountProvisioner::provision()` gains one branch and one private helper; the event and
  the interface only change their docblocks. No schema change, no route.
- Consumer: stackiq change `portal-actions-and-sign-in` dispatches the event with the portal it signs
  its contacts in to and no organisation. Merge this change first.
