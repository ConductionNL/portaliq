# The papers of the client's contract beside its invoices

Board commonground/PtInvoices draws a "Documenten" card in the aside of the invoices page, between "Je contract" and "Factuuradres": the signed agreement, the processing agreement, the service-level appendix, the BIO certificates and the export agreement. mijn-commonground did not show it, because no widget could list a record's papers inside a block note. `nlOwnRecordList` reads rows, not the files on a row.

The papers already have a source. pipelinq's `clientContracts` collection declares `documents` (provider `contractDocuments`), which lists the released files on a contract through portaliq's per-object route, after the contract is proven to be the organisation's. The contracts page draws them with a `documents` block (`eachRecord`, `together`).

This change adds a generic signed-in widget, `nlOwnPapers`, that draws that same documents block over the visitor's own rows of a named collection. It reads through the shell's subject-scoped api, shows a sign-in prompt signed out (REQ-SNW-012), and draws nothing for a collection that declares no `documents`. mijn-commonground places it as a widget note in the invoices aside, on `pipelinq` / `clientContracts`, headed "Documenten" ("Documents" in English).

What the card lists is whatever files the contract carries: the seeded example contract carries none yet, so the card stays empty on a fresh example install until papers are released on it.

Story: ConductionNL/portaliq#5268. Content stays configuration in `lib/Settings/sites/mijn-commonground.json` over a generic widget (ADR-109, ADR-017).
