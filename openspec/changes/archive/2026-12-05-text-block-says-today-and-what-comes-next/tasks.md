# Tasks: text-block-says-today-and-what-comes-next

- [x] **1**: `status` and `next` kept on a template block (`CardStatusKeys`, `TemplateNextKeys`, `PortalBlockResolver::linkBlock`); PHPUnit `TemplateTodayKeysTest`
- [x] **2**: `{today}`, `{nextTime}`, `{nextTitle}` and the tone on the record page (`todayLine.js`, `ContributionPage`, `collectionLoader`); node `tests/site-today-line.spec.mjs`
- [x] **3**: Live: Nextcloud 34 + PostgreSQL 16, OpenRegister main, learniq po set with the child page declaring the line (learniq PR), Fatima signed in with DigiD through learniq's stub broker (substantial): on a Thursday (browser clock) Vera's page reads 'Vera is vandaag op school.' on a full-width line in the success tone under the two buttons; on Saturday 5 December the line is left out; 0 page errors. The `next` half is pinned by node and PHPUnit only: learniq has no guardian collection over the group's lessons yet (NOTE to the learniq lane)
