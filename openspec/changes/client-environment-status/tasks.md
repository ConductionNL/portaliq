# Tasks: client environment status

- [x] 0. Decide design.md Q1 (owner of the environment inventory): stackiq, 12 Dec 2026. Q2 is partly open; blocks reading unanswered services show "unknown".
- [x] 1. Read the stackiq collections `clientEnvironments`, `clientEnvironmentChecks`, `clientEnvironmentAvailability`, `clientEnvironmentBackups`, `clientMaintenance` and `clientEnvironmentEvents`, scoped on `pipelinq.clientId` (REQ-CES-001; contract in stackiq `environment-status-feed`). portaliq side done on feat/client-portal-pages: both client portals place the collections under Omgeving, the pipelinq client claims are stamped by `clientLink`, and mijn-commonground drops `hostingParty` on the server (`hiddenFields`). The rows come once stackiq contributes them.
- [ ] 2. Signed-in page type `environment` with the facts, apps, storage, availability, back-up, changes and domain blocks (REQ-CES-002 to REQ-CES-006, REQ-CES-008 to REQ-CES-010).
- [x] 3. App store reader for the newest version per app and Nextcloud version, cached, answering "cannot read" on failure (REQ-CES-005). `appStore: {field, platformField}` on a collection (AppStoreVersions).
- [ ] 4. Health block on the overview with the one-line summary (REQ-CES-003).
- [ ] 5. Maintenance block with agree and move, each answering or opening a `pipelinq:clientRequests` ticket (REQ-CES-007).
- [ ] 6. Honest absence for every block (REQ-CES-011). Menu groups show only once their app contributes the page; an endpoint-read collection that does not answer lists nothing. The per-block wording waits on stackiq's pages.
- [ ] 7. Self-hosted variant (REQ-CES-012), after Q5.
- [ ] 8. Overview tiles as site configuration, each tile naming its source (REQ-CES-013).
- [ ] 9. Tests: PHPUnit for the readers and the scoping, Playwright per scenario; drop each `@e2e exclude` line as its test lands. Done so far: PHPUnit for AppStoreVersions, PortalHiddenFields, EndpointCollectionSource and ClientContactLink; node specs for the reveal block and the waiting-count badge (`badge.where`, keepiq contract item 4).
