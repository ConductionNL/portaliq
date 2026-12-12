# Tasks: client environment status

- [ ] 0. Decide design.md Q1 (owner of the environment inventory) and Q2 (monitoring source). Nothing below that reads them starts before.
- [ ] 1. Contribution contract: describe the collections `clientEnvironments`, `clientEnvironmentChecks` and `clientMaintenance` for the owning app, scoped by organisation (REQ-CES-001).
- [ ] 2. Signed-in page type `environment` with the facts, apps, storage, availability, back-up, changes and domain blocks (REQ-CES-002 to REQ-CES-006, REQ-CES-008 to REQ-CES-010).
- [ ] 3. App store reader for the newest version per app and Nextcloud version, cached, answering "cannot read" on failure (REQ-CES-005).
- [ ] 4. Health block on the overview with the one-line summary (REQ-CES-003).
- [ ] 5. Maintenance block with agree and move, each answering or opening a `pipelinq:clientRequests` ticket (REQ-CES-007).
- [ ] 6. Honest absence for every block (REQ-CES-011).
- [ ] 7. Self-hosted variant (REQ-CES-012), after Q5.
- [ ] 8. Overview tiles as site configuration, each tile naming its source (REQ-CES-013).
- [ ] 9. Tests: PHPUnit for the readers and the scoping, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
