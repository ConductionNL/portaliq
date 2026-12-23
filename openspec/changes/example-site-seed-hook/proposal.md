# Proposal: example-site-seed-hook

## Why

The Zuiddrecht example set now installs from one config line (`openregister.example_sets`)
or from the setup wizard; OpenRegister runs every app's fragment and then each fragment's
seed hook. portaliq's fragment still assumed that `tenant/setup.sh` ran
`occ portaliq:example-site:install zuiddrecht` first. On an instance without setup.sh (the
zuiddrecht-prod tenant since 23 Dec 2026) the portal `zuiddrecht` never exists and the site
shows the empty "Portaal" shell.

## What changes

- New `ExampleSiteSeedHook` (apply installs the shipped example site named by the seed id,
  revert removes what that install recorded).
- portaliq's `lib/Settings/example-sets/zuiddrecht.json` declares
  `seed: {hook: ExampleSiteSeedHook, seed: zuiddrecht}`.

## Impact

Hooks run after the set's content, so on the very first install the objects that name the
portal (one page) arrive with the next run (the daily refresh). `occ portaliq:example-site:install`
keeps working; the install never changes existing content, so running both is harmless.
