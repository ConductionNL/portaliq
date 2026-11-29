# Tasks: mijn-taken-lists-contributed-tasks

- [x] **T1**: `src/site/pages/inbox/contributedTasks.js`: `contributedTaskSources()`, `matchesDefaultFilters()`, `contributedTaskEntries()`
  - node `tests/tasks-page.spec.mjs` "my tasks reads every collection an app shows in a tasks block, once"
- [x] **T2**: `TasksPage.vue` reads them beside the portal tasks and opens each on its page
  - node `tests/tasks-page.spec.mjs` "my tasks lists what an app asks beside the portal tasks, and is empty only when both are"
- [x] **T3**: Live check on the rehearsal: Sanne's "Mijn taken" lists "Stuur de bouwtekening van uw dakkapel"
  - Run live 28 Nov 2026 (b-portaliq; sandbox Nextcloud 34.0.6 on MariaDB + Redis, OpenRegister main with openregister#11400 (example-set BSN lookups) and #11407, opencatalogi, dossiq and portaliq development, Zuiddrecht example site and set, demo sign-in). Sandbox steps: the set's dossiq and portaliq resident rows were moved from Default Organisation into `zuiddrecht` (the installer's active organisation decides theirs; COORDINATOR-QUEUE example-resident-zuiddrecht 6), and the site was served on 127.0.0.1 because `seed-cms.sh`'s open-tilburg claims `localhost`.
  - Sanne signs in; the menu shows "Mijn taken 3 open" and the page lists "Stuur een kopie van uw ID-bewijs" (voor 9 december), "Lees en onderteken de verklaring bij uw bewonersvergunning" (voor 11 december), "Kies of u het besluit per post wilt ontvangen" (nog 4 dagen) and the contributed dossiq question "Stuur de bouwtekening van uw dakkapel" (voor 12 december). No failed request.
