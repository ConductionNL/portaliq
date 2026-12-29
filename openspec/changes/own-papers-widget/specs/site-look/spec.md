## ADDED Requirements

### Requirement: A CMS page may show the papers of the visitor's own records in one card

A page or block note MAY place the signed-in widget `nlOwnPapers`, naming an app and one of its collections. It MUST draw one documents card with the papers of every row of that collection the visitor reads, each listed and opened through the collection's own documents route, so a paper only shows for a record that is the visitor's. It MUST draw nothing for a collection that declares no `documents`, and MUST show the sign-in prompt and read nothing when no one is signed in. mijn-commonground MUST place it on pipelinq's `clientContracts` in the aside of the invoices page, headed "Documenten" ("Documents" in English), between "Je contract" and "Factuuradres", as board commonground/PtInvoices does.

#### Scenario: The client reads the papers of its contract beside the invoices
- GIVEN a signed-in contact of a client whose contract carries released papers on mijn-commonground
- WHEN the invoices page is opened in Dutch or in English
- THEN the aside shows "Je contract", then a "Documenten" card listing the contract's papers, then "Factuuradres"
- @e2e exclude covered by tests/own-papers.spec.mjs (node) until a seeded contract carries papers on the signed-in stack

#### Scenario: Signed out
- GIVEN no one is signed in
- WHEN a page with the card is opened
- THEN the card shows the sign-in prompt and reads no papers
- @e2e exclude covered by tests/own-papers.spec.mjs and tests/mijn-widgets.spec.mjs (node)

#### Scenario: A collection without papers
- GIVEN the card names a collection that declares no documents
- WHEN the page is opened signed in
- THEN the card draws nothing
- @e2e exclude covered by tests/own-papers.spec.mjs (node)
