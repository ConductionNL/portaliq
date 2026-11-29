## 1. The fragment

- [x] 1.1 `lib/Settings/example-sets/zuiddrecht.json`: portal account, the old ten objects with `{{cast:sanne.uid}}`, the sign-in change, `after: ["dossiq"]`, `exampleResident`
- [x] 1.2 `tests/example-resident.spec.mjs` checks the fragment: placeholders, the account against `portalAccount`, the card's house rules, the five cases

- [x] 1.3 Portal accounts for henk, linda, fatima (citizen), janwillem and mark (supplier); mandates Linda for Henk, Jan-Willem and Mark for their companies; the node test checks them against `portalAccount` and `portalMandate`

## 2. The demo sign-in

- [x] 2.1 `ExampleSetResidents`: the resident of a portal from OpenRegister's example-set record, refusing an account the set did not make or adopt
- [x] 2.2 `ExampleResidentSignIn` and `PortalRuntimeConfigResolver` read it; controller, resolver and sign-in tests follow

## 3. Retire the install

- [x] 3.1 Remove `ExampleResidentInstall`, `ExampleResidentInstaller`, `ExampleResidentObjects`, `ExampleResidentValues`, `ExampleResidentCatalogue`, `lib/Settings/sites/residents/zuiddrecht.json` and their tests; drop the command from `appinfo/info.xml`
- [x] 3.2 Keep `example-resident:remove` one release: `--portal`, points at the loader
- [x] 3.3 Update `docs/Installation/example-site-zuiddrecht.md`

## 4. Verification

- [x] 4.1 Unit and node tests of the touched classes
- [ ] 4.2 Live: install the set on an instance with portaliq, dossiq and OpenRegister #4603, sign in as Sanne with one click, remove the set
  - Tried live 29 Nov 2026 (b-portaliq; sandbox Nextcloud 34.0.6 on MariaDB + Redis, OpenRegister main with openregister#11400 and #11407, opencatalogi, dossiq and portaliq development). Install and the one-click sign-in pass: `occ openregister:example-set:install zuiddrecht` writes the set (refusals only for apps not installed: Deck, Talk, Collectives, and one grant), and "Inloggen als Sanne de Vries" signs Sanne in on Mijn Zuiddrecht with her tasks and cases. The remove is RED, not on portaliq's side: `occ openregister:example-set:remove zuiddrecht` removes the accounts, memberships and portaliq rows, but dossiq refuses two cases ("The retention period of this case has not ended") and four published case types ("A published case type cannot be deleted"), and OpenRegister keeps the brp and kvk import jobs; the command ends "Some of the set is still here". Whether a set's removal may override a retention period is a data-deletion decision (COORDINATOR-QUEUE QUESTION, 29 Nov). Left open.
