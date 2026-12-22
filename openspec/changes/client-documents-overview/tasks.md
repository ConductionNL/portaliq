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
- [x] 7. A source may name an `amount` field (euros, own column only when a row has one); the
  documents page gets the 'Facturen' card with the three latest invoices (shillinq `grossAmount`)
  above 'Alle documenten' (REQ-CDO-004, board conduction/PtDocuments).
- [x] 8. A placement may set `search: true`: 'Zoek in documenten' above the table narrows the rows
  to those holding every word typed (title, note, folder, status; case and accents ignored), with
  its own no-match sentence; mijn-conduction's 'Alle documenten' (nl, en) sets it (REQ-CDO-005,
  board conduction/PtDocuments). Unit tested in `tests/own-record-list.spec.mjs`.
