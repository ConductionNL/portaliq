# Tasks: aside-note-counts

- [x] 1.1 `countsOf` / `countRows` / `noteWithCounts` in blockNotes.js; `noteIn` keeps counts and the collection.
- [x] 1.2 ContributionPage fills counting notes from the loaded rows (`countedRowsOf`).
- [x] 1.3 `PortalBlockNotes::counting()` keeps well-formed counts; register schema `counts`.
- [x] 1.4 mijn-conduction 'Deze maand' note (nl + en).
- [x] 1.5 node spec tests/aside-note-counts.spec.mjs (check:aside-note-counts) and PortalBlockNotesTest.
- [ ] 2.1 Render check on the conduction demo (mijn-conduction tickets page).
- [x] 2.2 'Reactietijd' and 'Tevredenheid' once pipelinq projects a measured value. Built by aside-note-average-duration: counts `average {from: occurredAt, to: firstResponseAt}` and `mean {field: satisfaction}` over pipelinq's projected clientRequests fields; mijn-conduction's 'Deze maand' note carries both (tests/aside-note-counts.spec.mjs).
