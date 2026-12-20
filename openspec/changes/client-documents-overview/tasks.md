- [x] 1. Generic block `nlOwnRecordList`: rows of several named collections in one table, newest
  first, folder, date and status per row; signed out a sign-in prompt (REQ-CDO-001). Unit tested in
  `tests/own-record-list.spec.mjs`.
- [x] 2. mijn-conduction `/documenten` page (nl, en) with the 'Mappen' card ('Alles' current) and the
  'Alle documenten' table over pipelinq `clientContracts` and shillinq `salesInvoices`; 'Alles' added
  to the 'Mappen' card on the contracts and invoices pages; 'Alle documenten' in the Documenten menu
  group (REQ-CDO-001, REQ-CDO-002).
- [x] 3. Decide design.md Q1 (pipelinq contract attachments, scoped on clientId; 16 Dec 2026): the source of SLA, processing agreement and report documents.
- [ ] 4. Once pipelinq exposes the contract attachments collection: the SLA, Privacy and Rapportages folders as sources of the same table.
- [ ] 5. Render check in the conduction demo: Documenten as fatima, nl and en.
- [x] 6. The table counts its documents in the line under the heading (`{count}`), and an empty
  table says the site's sentence with an action to ask for a document through a ticket (REQ-CDO-003,
  board conduction/PtDocuments). Unit tested in `tests/own-record-list.spec.mjs`.
