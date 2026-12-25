## Why

Board conduction/PtDocuments draws one page with every document a client has: the contract, the
SLA, the processing agreement, every invoice and the monthly reports, in one table under 'Alle
documenten', with a 'Mappen' card that filters by folder. Mijn Conduction shows contracts (pipelinq)
and invoices (shillinq) on their own collection pages, each with the 'Mappen' card (#4631), but there
is no page that lists both together, and three of the board's folders (SLA, Privacy, Rapportages)
have no source at all: no app holds those documents for a client today.

## What Changes

- New capability `client-documents-overview`.
- **The overview.** A documents page lists the client's own rows of every collection the site names
  in one table, newest first, with the folder, the date and the status (REQ-CDO-001). It is drawn by
  a generic signed-in block, `nlOwnRecordList`, that reads each named collection through the
  visitor's own subject-scoped reads; which collections, folders and fields is site configuration.
  On mijn-conduction it lists pipelinq `clientContracts` and shillinq `salesInvoices`.
- **No folder without a source.** A folder the board draws but no app holds stays off the page, not
  as a placeholder (REQ-CDO-002). SLA, Privacy and Rapportages are such folders today.
- **The missing source.** The SLA, the processing agreement and the reports are files Conduction
  hands a client. Which app holds them, scoped to the client organisation, is open question Q1 in
  design.md; it is decided before any of those folders is built.

## Boards

conduction/PtDocuments ('Alle documenten', 'Mappen').

## Impact

- `src/site/widgets/nlOwnRecordList/` (new block), widget registry, labels and coverage record.
- `lib/Settings/sites/mijn-conduction.json`: the `/documenten` page (nl, en), an 'Alles' row in the
  'Mappen' card and an 'Alle documenten' entry in the Documenten menu group.
- No new data source and no new API: the block reads what the visitor's contributions already
  declare.
