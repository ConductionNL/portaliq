# Tasks: handover-log-block

- [x] 1.1 `logOf`, `rowIdsFor` and `mergeLog` in handoverLog.js: shape `log`, pick the rows, merge, order and cap the lines.
- [x] 1.2 ContributionPage reads the log per row through `api.forwardRowAction` and draws it (`logJobs`, `readHandoverLog`, LogLines.vue).
- [x] 1.3 `BlockNoteLogFilter` keeps a well-formed `log` (the sensitive-action refusal is `logOf` in the browser, which knows the app's actions); register schema `log`; PortalBlockNotesTest unchanged.
- [x] 1.4 mijn-commonground log block (nl + en) under the access details list.
- [x] 1.5 node spec tests/handover-log.spec.mjs and BlockNoteLogFilterTest.
- [x] 1.6 A row action a note reads as its log gets no button on the rows (`buttonActionsOf`), so keepiq can offer `credentialLog` as a row action (keepiq story for `rowField: itemId`).
- [x] 1.7 An own-area page title breaks a word too long for a 390px phone (`overflow-wrap`, `hyphens`), so the access details page does not overflow.
- [x] 1.8 Block notes take `display: cards` (BlockNote.vue, blockNotes.js, PortalBlockNotes::DISPLAYS, register schema); mijn-commonground's "Zo werkt het" stands as three cards above the list, as the board draws it.
- [ ] 2.1 Render check signed in at 1440 and 390 against board commonground/PtCredentials.
