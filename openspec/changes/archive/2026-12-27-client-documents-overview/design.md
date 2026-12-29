## Context

The coordinator's decision of 16 Dec 2026 on the remaining PtDocuments work: no new data source is
invented for the portal; 'Alle documenten' shows only the document kinds that have a source today
(contracts and invoices); SLA, privacy and report rows stay off the page, not as placeholders; a
short proposal records each missing source.

## Sources per folder

| Folder (board) | Documents | Source today |
| --- | --- | --- |
| Contracten | contracts | pipelinq `clientContracts` (salesContract, scoped by `clientRef` on the `clientId` claim) |
| Facturen | invoices | shillinq `salesInvoices` (ARInvoice, scoped by `customerId`, issued states only) |
| SLA | service level agreement, attachment to the contract | **none** (Q1) |
| Privacy | processing agreement | **none** (Q1) |
| Rapportages | monthly reports, runbooks, usage overviews | **none** (Q1) |

## Decisions

- **One generic block, sources as configuration.** `nlOwnRecordList` takes a list of sources
  `{app, collection, folder, title, meta, date, status, statuses, href}`. It reads each through
  `ownCollection`/`ownRows`, the same subject-scoped reads every Mijn omgeving block uses, so a
  placement cannot point at a collection the visitor was not handed (REQ-SNW-012).
- **A status shows only with a label.** A source maps the values it wants shown to words
  (`statuses`); any other value shows nothing, so a back-office state never reaches the page as a
  raw code.
- **Rows link to their folder's page.** A row opens the collection page of its folder, where the
  existing row actions (open, pay, download) live; the overview adds no actions of its own.

## Decisions taken later

- **Q1 decided (coordinator, 16 Dec 2026).** The SLA and processing agreement are pipelinq contract
  attachments, exposed to the portal as a collection scoped on the stamped `clientId`. Reports come
  later from stackiq. Nothing else is exposed. Reason: it keeps data exposure scoped to the client's
  own records and reuses an existing app as configuration. pipelinq exposes it as the `documents` of
  its `clientContracts` collection, grouped by folder; a source with `documents: "<group>"` lists them
  (task 4).

## Open questions

- **Q1 (decided above). Which app holds the documents Conduction hands a client?** The SLA and the processing
  agreement belong to the contract; reports come from stackiq (uptime, tickets, usage) and from
  people. Candidates: pipelinq contract attachments exposed as a scoped collection, or a document
  collection in an app that already shares files with clients (keepiq). Until decided, the SLA,
  Privacy and Rapportages folders stay off the page.
