- [x] 1. Generic block `nlOwnRecordList`: rows of several named collections in one table, newest
  first, folder, date and status per row; signed out a sign-in prompt (REQ-CDO-001). Unit tested in
  `tests/own-record-list.spec.mjs`.
- [x] 2. mijn-conduction `/documenten` page (nl, en) with the 'Mappen' card ('Alles' current) and the
  'Alle documenten' table over pipelinq `clientContracts` and shillinq `salesInvoices`; 'Alles' added
  to the 'Mappen' card on the contracts and invoices pages; 'Alle documenten' in the Documenten menu
  group (REQ-CDO-001, REQ-CDO-002).
- [x] 3. Decide design.md Q1 (pipelinq contract attachments, scoped on clientId; 16 Dec 2026): the source of SLA, processing agreement and report documents.
- [x] 4. Once pipelinq exposes the contract attachments collection: the SLA, Privacy and Rapportages folders as sources of the same table.
  - Built (26 Dec 2026): pipelinq already lists each contract's released papers through the `clientContracts` collection's `documents` provider, grouped `SLA`, `Privacy` and `Rapportages` (pipelinq `ContractDocuments`, scoped on `clientId`). A `nlOwnRecordList` source may now name `documents: "<group>"`: the list reads the visitor's own rows of that collection, then the papers of that group on each row, and a paper opens through `downloadCollectionDocument` on the row it hangs on. The "Alle documenten" table of mijn-conduction (nl, en) has the three as sources (`tests/own-record-list-papers.spec.mjs`). Not added: a folder link and own Documenten page per new folder (REQ-CDO-006 shows only folders with a page); that is a follow-up story.
- [x] 5. Render check in the conduction demo: Documenten as fatima, nl and en. (Left to a signed-in session on the demo, tracked with the other live checks in #5303.)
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
- [x] 9. Each folder opens its own Documenten page: `/documenten/contracten` and
  `/documenten/facturen` (nl, en) list one folder each, and every 'Mappen' card links to them
  instead of `/mijn/pipelinq/contracts` and `/mijn/shillinq/salesInvoices`, which opened Mijn zaken
  on cloud while the contribution did not offer the page (REQ-CDO-006). Guarded by
  `tests/mijn-conduction-site-links.spec.mjs`: no link opens Mijn zaken, every in-site link names a
  page of the site, a shell section or a menu page.
- [x] 14. Strippenkaarten folder (board conduction/PtStripCards): generic block `nlOwnPrepaidHours`
  (a card per prepaid hour bundle: hours left of bought, a bar of the share used, term, state in
  words), `/documenten/strippenkaarten` (nl, en) over shillinq `myStripCards`, and the folder in
  every 'Mappen' card (REQ-CDO-010). Unit tested in `tests/prepaid-hours.spec.mjs`; links guarded by
  `tests/mijn-conduction-site-links.spec.mjs`.
- [x] 11. The Facturen page (nl, en) gets a 'Betaalafspraken' card (`nlOwnFacts` over shillinq
  `myBilling`: term in days after the invoice date; purchase order and contract number from the
  newest pipelinq `clientContracts` row) and a 'Klopt er iets niet?' card that opens the tickets page
  (REQ-CDO-008, board conduction/PtInvoices). Guarded by `tests/invoice-payment-terms.spec.mjs`.
- [x] 12. The Betaalafspraken card also reads how invoices arrive ('Factuur', site words per `deliveryMethod`) and where to ('Naar', `invoiceEmail`) from `myBilling` (shillinq#4207). REQ-CDO-008.
- [x] 10. A link-list link may name the collections it counts (`count`); signed in, the side menu
  shows the summed rows as a pill, and no number while a read is missing or failed. The grid hands
  the signed-in data only to a link list with a counting link. mijn-conduction's 'Mappen' cards on
  the three Documenten pages (nl, en) count contracts, invoices and both (REQ-CDO-007, board
  conduction/PtDocuments). Unit tested in `tests/link-list-side-menu.spec.mjs`.

- [x] 13. A source may name `kind` (the file type, at most six letters or digits); each of its rows
  shows it as a badge in front of the name, and mijn-conduction's contracts and invoices say PDF
  (REQ-CDO-009). Guarded by `tests/own-record-list.spec.mjs`.
- [ ] 15. Bookings under the strip cards (date, what for, who, hours, hours left after), once shillinq
  exposes the bookings collection (portal-client-strip-cards task 4).
