# Tasks: contributed-blocks-keep-one-heading

- [x] **T1**: a `cards` block renders its label as a section heading (`showsHeading`/`headingOf`, labelled section).
  - `node --test tests/site-look/collection-label.spec.mjs` ("a cards block is headed by its label too")
- [x] **T2**: a `tasks` block without a label shows its rows without a heading and nothing when empty; loading and failure still show.
  - `node --test tests/mijn-components.spec.mjs` ("a tasks block without a label continues the block above it")
- [x] **T3**: the phone toggle badge reads the count-badge tokens.
  - `node --test tests/site-look/toggle-badge-contrast.spec.mjs`
- [x] **T4**: live: learniq `tests/e2e/portal-design/wilgenboom.spec.ts` on a sandbox Nextcloud 34.0.6 (MariaDB, php -S), OpenRegister main, portaliq this branch, thematiq and learniq development (learniq's label change applied), po set loaded, Fatima through the stub DigiD broker: 16 passed, 2 skipped, 0 failed (desktop and phone). Before: phone MijnOverzicht missed "Mijn kinderen", and MijnOverzicht and Documenten had a serious color-contrast finding on the toggle badge.
