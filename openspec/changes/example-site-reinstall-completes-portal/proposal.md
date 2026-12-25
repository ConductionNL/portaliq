# Example site reinstall completes the portal

## Why

A coordinator check on 15 Dec 2026 found the signed-out header of Mijn Conduction on the cloud
instance still drew the set's wordmark, with no emblem. The site declares `logoAsset` since
portaliq#4566, and a fresh install (the demo) shows the emblem. But the cloud instance already had
the portal, and a reinstall keeps an existing portal exactly as it was. So a key added to a
declaration after the first install never reaches an instance that has the portal: the logo, and
likewise any new region, token or page head.

## What changes

- On a reinstall, the portal this site installed earlier (the id in its install record) gets the
  declared keys it does not hold yet. A key it holds is never changed, so what an administrator set
  stays.
- A portal that was there before the install is not touched at all.
- `ExampleSiteStore::update` saves an existing row whole under its id.

## Impact

`lib/Service/ExampleSite/ExampleSiteInstaller.php`, `ExampleSiteStore.php`, their unit tests. No
change to the declarations. Run `occ portaliq:example-site:install mijn-conduction` (or the setup
API) once on an instance that has the portal to bring the logo over.
