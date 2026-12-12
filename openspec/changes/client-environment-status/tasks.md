# Tasks: client environment status

- [x] 0. Decide design.md Q1 (owner of the environment inventory): stackiq, 12 Dec 2026. Q2 is partly open; blocks reading unanswered services show "unknown".
- [ ] 1. Read the stackiq collections `clientEnvironments`, `clientEnvironmentChecks`, `clientEnvironmentAvailability`, `clientEnvironmentBackups`, `clientMaintenance` and `clientEnvironmentEvents`, scoped on `pipelinq.clientId` (REQ-CES-001; contract in stackiq `environment-status-feed`).
- [ ] 2. Signed-in page type `environment` with the facts, apps, storage, availability, back-up, changes and domain blocks (REQ-CES-002 to REQ-CES-006, REQ-CES-008 to REQ-CES-010).
- [ ] 3. App store reader for the newest version per app and Nextcloud version, cached, answering "cannot read" on failure (REQ-CES-005).
- [ ] 4. Health block on the overview with the one-line summary (REQ-CES-003).
- [ ] 5. Maintenance block with agree and move, each answering or opening a `pipelinq:clientRequests` ticket (REQ-CES-007).
- [ ] 6. Honest absence for every block (REQ-CES-011).
- [ ] 7. Self-hosted variant (REQ-CES-012), after Q5.
- [ ] 8. Overview tiles as site configuration, each tile naming its source (REQ-CES-013).
- [ ] 9. Tests: PHPUnit for the readers and the scoping, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
