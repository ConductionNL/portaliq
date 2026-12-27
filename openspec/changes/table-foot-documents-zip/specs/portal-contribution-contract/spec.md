## ADDED Requirements

### Requirement: A table foot may download the documents of its rows as one zip

When a collection table's layout entry declares a `foot` with `download`
words and the collection declares a `documents` provider, the portal SHALL
draw a link in the foot that fetches one zip with the documents of every row
the table holds for its tab, search and filters. The portal SHALL put in the
zip only documents of rows the signed-in subject may open one by one, and
SHALL leave out a document that needs accepted terms. When the rows or their
documents exceed 100 rows or 50 MB, the portal SHALL answer with a sentence
and no zip. When the collection has no `documents` provider, the foot SHALL
draw no link.

#### Scenario: A client downloads the invoices of the year
- **GIVEN** mijn-commonground lays its invoices table out with a foot whose download words are "alles downloaden (zip)"
- **AND** the client's invoices each carry a released pdf
- **WHEN** the client follows "alles downloaden (zip)"
- **THEN** one zip arrives holding the pdf of every invoice the table holds, named after the invoice
- @e2e exclude Live: needs a signed-in client with released invoice pdfs in an installed portal; pinned by CollectionDocumentsZipTest::testPacksEveryFileNamedAfterItsRow, PortalCollectionDocumentsControllerTest::testTheZipPacksOnlyTheSubjectsOwnRows and tests/table-foot-documents-zip.spec.mjs (the page draws the link and asks the zip for the held rows)

#### Scenario: A forged row id
- **GIVEN** a request for the zip names an invoice of another organisation
- **WHEN** the portal packs the zip
- **THEN** that invoice's files are not in it
- @e2e exclude refusal at the server seam; pinned by PortalCollectionDocumentsControllerTest::testTheZipPacksOnlyTheSubjectsOwnRows

#### Scenario: Too many documents
- **GIVEN** the table holds 140 rows
- **WHEN** the client follows the link
- **THEN** no zip arrives and the page says "Te veel documenten voor een zip; kies een kortere periode."
- @e2e exclude bound at the server seam; pinned by PortalCollectionDocumentsControllerTest::testTheZipRefusesTooManyRowsBeforeReadingAny and CollectionDocumentsZipTest::testBoundsAndEmptyRows

#### Scenario: A collection without documents
- **GIVEN** a table foot with download words over a collection without a documents provider
- **WHEN** the table is drawn
- **THEN** the foot draws no link
- @e2e exclude Node: tests/table-foot-documents-zip.spec.mjs (the line offers the download only over a collection that lists documents)
