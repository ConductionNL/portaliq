# Proposal: open-invoice-card-files

## Why

The open-invoice cards on the documents page (open-invoice-cards, REQ-CDO-015) offer PDF and UBL
links only when the source names fields that hold a browser address. shillinq's invoice projection
has none. `sourceDocumentUri` is a `docudesk://` reference and `ublRef` is a stored file's id, so
the cards on board conduction/PtDocuments 'Facturen' show no files.

shillinq already releases an invoice's files to the portal (its `InvoiceDocuments` contract), and
portaliq lists and streams those for the contract papers.

## What changes

- A card whose row names no `download` or `ubl` address reads that invoice's released documents
  once, and offers the first pdf as PDF and the first XML file as UBL.
- Those files open through the portal api's download, which sends the bearer, never as a plain link,
  and the file reference never reaches the page.
- A card whose invoice has no such file shows no button for it.

## Impact

- `src/site/widgets/nlOwnRecordList/records.js` and `NlOwnRecordList.vue`.
- No configuration change: the Facturen placements of mijn-conduction already use `open-cards`.
