# Tasks: an app provisions on the portal's organisation

- [x] 1. `NextcloudAccountProvisioner::provision()`: an empty organisation with a portal takes the portal's organisation (memoised, then fresh); `unknown_portal` and `no_organisation` refusals.
- [x] 2. Docblocks of the event and `NextcloudAccountProvisionerInterface` say the organisation may be empty.
- [x] 3. `NextcloudAccountProvisionerTest`: the portal's organisation is taken; unknown and unbound portals are refused; a portal bound after the memoised read is read fresh.
- [x] 4. stackiq (change `portal-actions-and-sign-in`) dispatches the event without an organisation. Done on stackiq development: `lib/Portal/PortalSignIn.php` `provisionAndClaim()` passes `organisation: ''` and claims the contact's organisation afterwards.
