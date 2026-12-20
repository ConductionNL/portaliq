# Proposal: example-set-wizard-step

## Summary

The setup wizard's example-data step offers, next to Portaliq's own demo data,
the OpenRegister example sets Portaliq ships (`lib/Settings/example-sets/*.json`:
frankendesk, kvk, voorbeeldzaken, wilgenboom, zuiddrecht, zuidwaard) and its example
sites (`lib/Settings/sites/*.json`: mijn-commonground, mijn-conduction,
mijn-kvk, ...). Load installs a set through OpenRegister's example-set
installer (as `occ openregister:example-set:install`) and a site through
Portaliq's ExampleSiteInstaller (as `occ portaliq:example-site:install`).

## Motivation

Example data and example sites load only from occ today. Ruben (14 Dec 2026):
every app should work like decidiq. Together with nextcloud-vue's "Run the
setup wizard again" (nextcloud-vue#3573) an admin loads them from the browser.

## What changes

- `ExampleSetLoaderInterface` + `ExampleSetLoader`, the same as pipelinq#5228
  and dossiq#9960: lists the shipped sets, loads one through OpenRegister
  in-process, one install at a time (`ILockingProvider`), passwords of new
  accounts returned once and stored nowhere.
- A site's choice id is `site:<id>`, because a set and a site may share a
  name (zuiddrecht). Its label and description come from the site file.
- The pick is recorded only after a successful load. A fresh install loads
  nothing.

## Affected projects

- [x] `portaliq`: SetupController, new loader, DI binding, tests.
